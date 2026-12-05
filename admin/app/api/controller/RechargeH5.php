<?php

namespace app\api\controller;

use Throwable;
use think\facade\Cache;
use app\common\controller\Frontend;
use app\common\service\IncomeService;
use hg\apidoc\annotation as Apidoc;

/**
 * H5 外链充值（支付宝手机网站 / 微信 MWEB），与 App 内 `Income::createRechargeOrder` 区分，固定走 `pay_client=h5`。
 */
#[Apidoc\Title('H5 外链充值')]
class RechargeH5 extends Frontend
{
    protected array $noNeedLogin = [];

    protected IncomeService $incomeService;

    public function initialize(): void
    {
        parent::initialize();
        $this->incomeService = new IncomeService();
    }

    /**
     * 获取 H5 收银台跳转链接（来自系统配置 ba_config 分组 recharge_h5）
     */
    #[
        Apidoc\Title('获取 H5 充值跳转链接'),
        Apidoc\Tag('H5 外链充值'),
        Apidoc\Method('GET'),
        Apidoc\Url('/api/rechargeH5/getJumpLink'),
        Apidoc\Returned(name: 'h5_jump_url', type: 'string', desc: 'App WebView 应打开的 H5 收银台完整 URL（recharge_h5_jump_url）'),
        Apidoc\Returned(name: 'wap_url_configured', type: 'bool', desc: '是否已配置有效的 https recharge_h5_wap_url（供微信 H5 下单）'),
        Apidoc\Returned(name: 'tips', type: 'string', desc: '支付结果提示文案'),
    ]
    public function getJumpLink(): void
    {
        $userId = (int)$this->auth->id;
        $rateKey = 'api:rechargeH5Jump:' . $userId;
        $n = (int)Cache::get($rateKey, 0);
        if ($n >= 60) {
            $this->error('操作过于频繁，请稍后再试');
            return;
        }
        Cache::set($rateKey, $n + 1, 60);

        try {
            $data = $this->incomeService->getH5JumpLinkPayload();
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }
        $this->success('', $data);
    }

    /**
     * 创建 H5 充值订单并返回拉起支付所需数据（支付宝为 HTML 表单字符串，微信为含 mweb_url 的 JSON）
     * @throws Throwable
     */
    #[
        Apidoc\Title('创建 H5 充值订单'),
        Apidoc\Tag('H5 外链充值'),
        Apidoc\Method('POST'),
        Apidoc\Url('/api/rechargeH5/createOrder'),
        Apidoc\Param(name: 'recharge_type', type: 'string', require: false, desc: '充值类型:diamond=钻石充值,deposit_accompany=陪玩保证金充值,deposit_club=俱乐部保证金充值', default: 'diamond'),
        Apidoc\Param(name: 'package_id', type: 'int', require: false, desc: '充值套餐ID(钻石充值时必填)'),
        Apidoc\Param(name: 'target_id', type: 'int', require: false, desc: '目标ID(保证金充值时必填)'),
        Apidoc\Param(name: 'amount', type: 'float', require: false, desc: '充值金额(元,保证金时必填)'),
        Apidoc\Param(name: 'pay_type', type: 'string', require: true, desc: '支付方式:wechat=微信 H5,alipay=支付宝手机网站'),
        Apidoc\Returned(name: 'order_id', type: 'int', desc: '订单ID'),
        Apidoc\Returned(name: 'order_no', type: 'string', desc: '订单号'),
        Apidoc\Returned(name: 'amount', type: 'float', desc: '支付金额'),
        Apidoc\Returned(name: 'pay_client', type: 'string', desc: '固定为 h5'),
        Apidoc\Returned(name: 'pay_params', type: 'string', desc: '支付宝为表单 HTML；微信为 JSON，含 mweb_url 跳转链接'),
        Apidoc\Returned(name: 'pay_type', type: 'string', desc: '支付方式'),
        Apidoc\Returned(name: 'pay_status', type: 'string', desc: 'unpaid=未支付'),
    ]
    public function createOrder(): void
    {
        $userId = (int)$this->auth->id;
        $rateKey = 'api:rechargeH5:' . $userId;
        $n = (int)Cache::get($rateKey, 0);
        if ($n >= 15) {
            $this->error('操作过于频繁，请稍后再试');
            return;
        }
        Cache::set($rateKey, $n + 1, 60);

        $data = $this->request->only(['recharge_type', 'package_id', 'target_id', 'amount', 'pay_type']);
        $data['pay_client'] = 'h5';

        $payType = $data['pay_type'] ?? '';
        if (!in_array($payType, ['wechat', 'alipay'], true)) {
            $this->error('H5 充值仅支持 wechat 或 alipay');
            return;
        }

        try {
            $result = $this->incomeService->createRechargeOrder($userId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }
        $this->success('订单创建成功', $result);
    }
}
