<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\ThirdPartyPaySyncService;
use hg\apidoc\annotation as Apidoc;

/**
 * 支付通用接口（PC 二维码查单同步等）
 */
#[Apidoc\Title('支付')]
class Pay extends Frontend
{
    protected array $noNeedLogin = [];

    protected ThirdPartyPaySyncService $paySyncService;

    public function initialize(): void
    {
        parent::initialize();
        $this->paySyncService = new ThirdPartyPaySyncService();
    }

    /**
     * PC 二维码支付：轮询同步支付状态（回调 + 主动查单）
     */
    #[
        Apidoc\Title('同步第三方支付状态'),
        Apidoc\Tag('支付'),
        Apidoc\Method('POST'),
        Apidoc\Url('/api/pay/syncPayStatus'),
        Apidoc\Param(name: 'biz_type', type: 'string', require: true, desc: '业务类型:recharge=充值/保证金,team=组队,game_zone=玩法专区,score_mall=积分商城运费'),
        Apidoc\Param(name: 'order_no', type: 'string', require: true, desc: '商户订单号（积分商城为订单号不含_freight）'),
        Apidoc\Param(name: 'pay_type', type: 'string', require: false, desc: '支付方式:wechat|alipay；积分商城未落库时必填'),
        Apidoc\Returned(name: 'order_no', type: 'string', desc: '订单号'),
        Apidoc\Returned(name: 'pay_status', type: 'string', desc: 'unpaid=未支付,paying=支付中,paid=已支付,closed=已关闭,cancelled=已取消'),
        Apidoc\Returned(name: 'pay_type', type: 'string', desc: 'wechat|alipay'),
        Apidoc\Returned(name: 'synced', type: 'bool', desc: '是否完成一次有效同步（查单失败为 false，可继续轮询）'),
        Apidoc\Returned(name: 'message', type: 'string', desc: '提示文案'),
    ]
    public function syncPayStatus(): void
    {
        $userId = (int)$this->auth->id;
        $bizType = (string)$this->request->post('biz_type', '');
        $orderNo = (string)$this->request->post('order_no', '');
        $payType = (string)$this->request->post('pay_type', '');
        $payType = $payType !== '' ? $payType : null;

        try {
            $data = $this->paySyncService->syncPayStatus($userId, $bizType, $orderNo, $payType);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }

        $this->success('', $data);
    }
}
