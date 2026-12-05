<?php

namespace app\api\controller;

use Throwable;
use think\facade\Log;
use app\common\controller\Frontend;
use app\common\service\RealnameService;
use app\api\validate\Realname as RealnameValidate;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("实名认证")]
class Realname extends Frontend
{
    protected array $noNeedLogin = ['notify'];

    protected RealnameService $realnameService;

    public function initialize(): void
    {
        parent::initialize();
        $this->realnameService = new RealnameService();
    }

    /**
     * 发起阿里云金融级刷脸认证
     * @throws Throwable
     */
    #[
        Apidoc\Title("发起实名认证(刷脸)"),
        Apidoc\Tag("实名认证"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/realname/init"),
        Apidoc\Param(name:"type",type: "string",require: true,desc: "认证类型:pc=桌面应用",mock:""),
        Apidoc\Param(name:"cert_name",type: "string",require: true,desc: "姓名",mock:"张三"),
        Apidoc\Param(name:"cert_no",type: "string",require: true,desc: "身份证号",mock:"110101199001010011"),
        Apidoc\Param(name:"meta_info",type: "string",require: false,desc: "阿里云MetaInfo(建议客户端传递)",mock:""),
        Apidoc\Returned(name:"outer_order_no",type: "string",desc: "外部订单号"),
        Apidoc\Returned(name:"certify_id",type: "string",desc: "阿里云CertifyId"),
        Apidoc\Returned(name:"certify_url",type: "string",desc: "认证跳转URL"),
    ]
    public function init(): void
    {
        $userId = $this->auth->id;
        $data = $this->request->only(['type', 'cert_name', 'cert_no', 'meta_info']);
        $this->validate($data, RealnameValidate::class . '.init');

        $result = [];
        try {
            $result = $this->realnameService->initFaceVerify(
                $userId,
                (string)isset($data['type']) ? $data['type'] : '',
                (string)$data['cert_name'],
                (string)$data['cert_no'],
                $data['meta_info']
            );
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', $result);
    }

    /**
     * 查询实名认证结果
     * @throws Throwable
     */
    #[
        Apidoc\Title("查询实名认证结果"),
        Apidoc\Tag("实名认证"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/realname/query"),
        Apidoc\Query(name:"certify_id",type: "string",require: true,desc: "阿里云CertifyId"),
        Apidoc\Returned(name:"certify_id",type: "string",desc: "CertifyId"),
        Apidoc\Returned(name:"status",type: "string",desc: "状态:pending=处理中,pass=通过,reject=失败"),
        Apidoc\Returned(name:"success",type: "string",desc: "阿里云Success"),
        Apidoc\Returned(name:"passed",type: "string",desc: "阿里云Passed"),
        Apidoc\Returned(name:"sub_code",type: "string",desc: "阿里云SubCode"),
    ]
    public function query(): void
    {
        $userId = $this->auth->id;
        $certifyId = (string)$this->request->param('certify_id', '');
        $this->validate(['certify_id' => $certifyId], RealnameValidate::class . '.query');

        $result = [];
        try {
            $result = $this->realnameService->queryFaceVerify($userId, $certifyId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', $result);
    }

    /**
     * 阿里云回调（可选）
     * - 如果你配置了 CallbackUrl，则阿里云会回调到此接口
     * - 这里不依赖回调参数细节，建议只传 certify_id，然后由服务端主动查询
     * @throws Throwable
     */
    #[
        Apidoc\Title("实名认证回调(阿里云)"),
        Apidoc\Tag("实名认证"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/realname/notify"),
        Apidoc\Param(name:"certify_id",type: "string",require: true,desc: "阿里云CertifyId"),
    ]
    public function notify(): void
    {
        // 阿里云回调可能直接 POST JSON 数据，也可能通过参数传递
        $postData = $this->request->post();
        $certifyId = (string)($postData['certify_id'] ?? $postData['certifyId'] ?? '');
        
        // 如果直接是 JSON 字符串，解析它（阿里云可能直接 POST JSON）
        if ($certifyId === '' && !empty($this->request->getContent())) {
            $jsonData = json_decode($this->request->getContent(), true);
            if ($jsonData && isset($jsonData['result'])) {
                $certifyId = (string)($jsonData['certify_id'] ?? $jsonData['certifyId'] ?? '');
                // 如果有 result 数据，直接处理（避免再次查询）
                if ($certifyId !== '') {
                    try {
                        $this->realnameService->handleCallbackData($certifyId, $jsonData);
                    } catch (Throwable $e) {
                        // 回调不抛错给阿里云，避免重复回调风暴
                        Log::error('实名认证回调处理失败: ' . $e->getMessage(), [
                            'certify_id' => $certifyId,
                            'callback_data' => $jsonData,
                        ]);
                    }
                    $this->success('ok');
                    return;
                }
            }
        }
        
        if ($certifyId === '') {
            $this->error('certify_id不能为空');
        }

        // 根据 certify_id 找到记录的 user_id，再进行查询落库
        $log = \app\admin\model\user\RealnameLog::where('certify_id', $certifyId)->find();
        if (!$log) {
            $this->success('ok');
        }

        try {
            $this->realnameService->queryFaceVerify((int)$log->user_id, $certifyId);
        } catch (Throwable $e) {
            // 回调不抛错给阿里云，避免重复回调风暴
            Log::error('实名认证回调处理失败: ' . $e->getMessage(), [
                'certify_id' => $certifyId,
            ]);
        }

        $this->success('ok');
    }
}

