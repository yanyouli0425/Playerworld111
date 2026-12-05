<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\InviteService;
use app\common\service\DistributionService;
use app\common\service\QrCodeService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("分销API")]
class Distribution extends Frontend
{
    protected InviteService $inviteService;
    protected DistributionService $distributionService;
    protected QrCodeService $qrCodeService;

    public function initialize(): void
    {
        parent::initialize();
        $this->inviteService = new InviteService();
        $this->distributionService = new DistributionService();
        $this->qrCodeService = new QrCodeService();
    }

    /**
     * 生成邀请二维码
     * @return void
     * @throws Throwable
     */
    #[
        Apidoc\Title("生成邀请二维码"),
        Apidoc\Tag("分销"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/distribution/generateQrCode"),
        Apidoc\Query(name:"size",type: "int",require: false,desc: "二维码尺寸(像素)",default:"300"),
        Apidoc\Returned(name:"invite_code",type: "string",desc: "邀请码"),
        Apidoc\Returned(name:"qr_code_base64",type: "string",desc: "二维码图片(base64格式)"),
        Apidoc\Returned(name:"qr_code_invite_url",type: "string",desc: "二维码邀请链接"),
    ]
    public function generateQrCode(): void
    {
        $userId = $this->auth->id;
        $size = (int)$this->request->param('size', 300);
        $data = [];

        try {
            // 确保用户有邀请码
            $invite = $this->inviteService->generateInviteCodeForUser($userId);
            
            // 获取分销网页地址
            $webUrl = get_sys_config('distribution_web_url', 'https://example.com/invite');
            
            // 拼接邀请链接
            $inviteUrl = $webUrl . '?code=' . $invite->invite_code;
            
            // 生成二维码（base64格式）
            $qrCodeBase64 = $this->qrCodeService->generateBase64($inviteUrl, $size);
            
            $data = [
                'invite_code' => $invite->invite_code,
                'qr_code_base64' => $qrCodeBase64,
                'qr_code_invite_url' => $inviteUrl,
            ];
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', $data);
    }

    /**
     * 获取邀请统计
     * @return void
     */
    #[
        Apidoc\Title("获取邀请统计"),
        Apidoc\Tag("分销"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/distribution/getInviteStats"),
        Apidoc\Returned(name:"invite_code",type: "string",desc: "邀请码"),
        Apidoc\Returned(name:"invite_count",type: "int",desc: "邀请人数"),
        Apidoc\Returned(name:"total_commission",type: "float",desc: "累计佣金(元)"),
    ]
    public function getInviteStats(): void
    {
        $userId = $this->auth->id;
        $stats = [];

        try {
            $stats = $this->inviteService->getInviteStats($userId);
        } catch (Throwable $e) {
            $this->error('获取邀请统计失败');
        }

        $this->success('', $stats);
    }

    /**
     * 获取分销收益记录
     * @return void
     */
    #[
        Apidoc\Title("获取分销收益记录"),
        Apidoc\Tag("分销"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/distribution/getCommissionLog"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Returned(name:"list",type: "array",desc: "分销收益记录列表"),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getCommissionLog(): void
    {
        $userId = $this->auth->id;
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);
        $result = [];

        try {
            $result = $this->distributionService->getCommissionLogList($userId, $page, $limit);
        } catch (Throwable $e) {
            $this->error('获取分销收益记录失败');
        }

        $this->success('', $result);
    }
}
