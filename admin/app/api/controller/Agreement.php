<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\AgreementService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("协议政策")]
class Agreement extends Frontend
{
    protected array $noNeedLogin = ['getList', 'getDetail', 'user', 'privacy'];

    protected AgreementService $agreementService;

    public function initialize(): void
    {
        parent::initialize();
        $this->agreementService = new AgreementService();
    }

    /**
     * 获取协议政策列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取协议政策列表"),
        Apidoc\Tag("协议政策"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/agreement/getList"),
        Apidoc\Returned(name:"list",type: "array",desc: "协议政策列表",children:[
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "title", "type" => "string", "desc" => "标题"],
            ["name" => "content", "type" => "string", "desc" => "内容"],
        ]),
    ]
    public function getList(): void
    {
        $list = $this->agreementService->getAgreementList();
        
        $this->success('', [
            'list' => $list,
        ]);
    }

    /**
     * 获取协议政策详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取协议政策详情"),
        Apidoc\Tag("协议政策"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/agreement/getDetail"),
        Apidoc\Query(name:"id",type: "int",require: true,desc: "协议政策ID"),
        Apidoc\Returned(name:"id",type: "int",desc: "ID"),
        Apidoc\Returned(name:"title",type: "string",desc: "标题"),
        Apidoc\Returned(name:"content",type: "string",desc: "内容"),
    ]
    public function getDetail(): void
    {
        $id = $this->request->param('id', 0);
        
        if (!$id) {
            $this->error('参数错误');
            return;
        }
        
        $agreement = $this->agreementService->getAgreementDetail((int)$id);
        
        if (!$agreement) {
            $this->error('协议政策不存在或已禁用');
            return;
        }
        
        $this->success('', $agreement);
    }

    /**
     * 用户协议
     */
    #[
        Apidoc\Title("用户协议"),
        Apidoc\Tag("协议政策"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/agreement/user"),
    ]
    public function user(): void
    {
        $agreement = $this->agreementService->getAgreementDetail(1);
        echo $agreement['content'];
    }

    /**
     * 隐私协议
     */
    #[
        Apidoc\Title("隐私协议"),
        Apidoc\Tag("协议政策"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/agreement/privacy"),
    ]
    public function privacy(): void
    {
        $agreement = $this->agreementService->getAgreementDetail(2);
        echo $agreement['content'];
    }
}
