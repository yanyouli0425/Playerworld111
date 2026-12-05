<?php

namespace app\common\service;

use ba\PayLib;
use Exception;
use think\facade\Cache;
use think\facade\Log;
use app\admin\model\user\RechargeOrder;
use app\admin\model\accompany\Order as AccompanyOrder;
use app\admin\model\scoreMall\Order as ScoreMallOrder;
use Throwable;

/**
 * 第三方支付（微信/支付宝）主动查单与 PC 页支付状态同步
 */
class ThirdPartyPaySyncService
{
    /** @var list<string> */
    public const BIZ_TYPES = ['recharge', 'team', 'game_zone', 'score_mall'];

    /**
     * PC/前端轮询：同步订单支付状态（本地已付则直接返回；未付则查网关，成功则入账）
     *
     * @return array{order_no:string,pay_status:string,pay_type:string,synced:bool,message:string}
     * @throws Exception
     */
    public function syncPayStatus(int $userId, string $bizType, string $orderNo, ?string $payType = null): array
    {
        $bizType = strtolower(trim($bizType));
        $orderNo = trim($orderNo);
        $payType = $payType !== null ? strtolower(trim($payType)) : null;
        if (!in_array($bizType, self::BIZ_TYPES, true)) {
            throw new Exception('业务类型错误');
        }
        if ($orderNo === '') {
            throw new Exception('订单号不能为空');
        }

        $this->assertRateLimit($userId, $bizType, $orderNo);

        $context = $this->loadOrderContext($userId, $bizType, $orderNo);
        if (($context['pay_type'] ?? '') === '' && $payType !== null && $payType !== '') {
            $context['pay_type'] = $payType;
        }
        if ($bizType === 'score_mall' && ($context['pay_type'] ?? '') === '') {
            throw new Exception('积分商城查单请传入 pay_type：wechat 或 alipay');
        }
        if ($context['already_paid']) {
            return $this->buildResponse($orderNo, 'paid', $context['pay_type'], true, '支付成功');
        }

        $payType = $context['pay_type'];
        if (!in_array($payType, ['wechat', 'alipay'], true)) {
            throw new Exception('该订单不是微信/支付宝支付');
        }

        if (($context['terminal_status'] ?? '') === 'cancelled') {
            return $this->buildResponse($orderNo, 'cancelled', $payType, true, '订单已取消');
        }

        $gatewayOutTradeNo = $context['gateway_out_trade_no'];
        try {
            $gatewayRow = $payType === 'wechat'
                ? PayLib::queryWechatTrade($gatewayOutTradeNo)
                : PayLib::queryAlipayTrade($gatewayOutTradeNo);
        } catch (Throwable $e) {
            Log::warning('支付查单失败', [
                'biz_type' => $bizType,
                'order_no' => $orderNo,
                'out_trade_no' => $gatewayOutTradeNo,
                'pay_type' => $payType,
                'error' => $e->getMessage(),
            ]);

            return $this->buildResponse($orderNo, 'unpaid', $payType, false, '查单中，请稍后重试');
        }

        $gatewayStatus = $payType === 'wechat'
            ? PayLib::resolveWechatTradeStatus($gatewayRow)
            : PayLib::resolveAlipayTradeStatus($gatewayRow);

        if ($gatewayStatus !== 'paid') {
            return $this->buildResponse($orderNo, $gatewayStatus, $payType, true, $this->statusMessage($gatewayStatus));
        }

        if (!$this->gatewayAmountMatchesOrder($bizType, $context, $payType, $gatewayRow)) {
            Log::warning('支付查单金额校验失败', [
                'biz_type' => $bizType,
                'order_no' => $orderNo,
                'pay_type' => $payType,
            ]);

            return $this->buildResponse($orderNo, 'unpaid', $payType, true, '支付金额校验失败，请联系客服');
        }

        $this->completeOrderPay($bizType, $orderNo);

        return $this->buildResponse($orderNo, 'paid', $payType, true, '支付成功');
    }

    /**
     * 陪玩/玩法订单回调金额校验
     */
    public static function accompanyCallbackAmountOk(string $orderNo, string $channel, array $notifyArray): bool
    {
        $order = AccompanyOrder::where('order_no', $orderNo)->find();
        if (!$order) {
            return false;
        }
        if (($order->pay_status ?? '') === 'paid') {
            return true;
        }

        $expectedYuan = self::accompanyExpectedCashYuan($order);
        if ($expectedYuan === null) {
            return false;
        }

        return self::notifyAmountMatchesYuan($channel, $notifyArray, $expectedYuan);
    }

    /**
     * 积分商城运费回调金额校验（notify 中 out_trade_no 可能带 _freight）
     */
    public static function scoreMallFreightCallbackAmountOk(string $gatewayOrderNo, string $channel, array $notifyArray): bool
    {
        $orderNo = str_ends_with($gatewayOrderNo, '_freight')
            ? substr($gatewayOrderNo, 0, -8)
            : $gatewayOrderNo;
        $order = ScoreMallOrder::where('order_no', $orderNo)->find();
        if (!$order) {
            return false;
        }
        if (($order->order_status ?? '') !== 'unpaid') {
            return true;
        }

        $expected = sprintf('%.2f', (float)$order->freight);

        return self::notifyAmountMatchesYuan($channel, $notifyArray, (float)$expected);
    }

    /**
     * @throws Exception
     */
    private function assertRateLimit(int $userId, string $bizType, string $orderNo): void
    {
        $rateKey = 'pay_sync:' . $userId . ':' . $bizType . ':' . $orderNo;
        $n = (int)Cache::get($rateKey, 0);
        if ($n >= 30) {
            throw new Exception('操作过于频繁，请稍后再试');
        }
        Cache::set($rateKey, $n + 1, 60);
    }

    /**
     * @return array{
     *   pay_type:string,
     *   already_paid:bool,
     *   terminal_status?:string,
     *   gateway_out_trade_no:string,
     *   expected_yuan:float,
     *   order_type?:string
     * }
     * @throws Exception
     */
    private function loadOrderContext(int $userId, string $bizType, string $orderNo): array
    {
        if ($bizType === 'recharge') {
            $order = RechargeOrder::where('order_no', $orderNo)->where('user_id', $userId)->find();
            if (!$order) {
                throw new Exception('订单不存在');
            }
            $payStatus = (string)($order->pay_status ?? '');
            $terminal = $payStatus === 'cancelled' ? 'cancelled' : '';

            return [
                'pay_type' => (string)($order->pay_type ?? ''),
                'already_paid' => $payStatus === 'paid',
                'terminal_status' => $terminal,
                'gateway_out_trade_no' => $orderNo,
                'expected_yuan' => (float)$order->amount,
            ];
        }

        if ($bizType === 'team' || $bizType === 'game_zone') {
            $expectedType = $bizType === 'team' ? 'accompany' : 'game_zone';
            $order = AccompanyOrder::where('order_no', $orderNo)
                ->where('user_id', $userId)
                ->where('order_type', $expectedType)
                ->find();
            if (!$order) {
                throw new Exception('订单不存在');
            }
            $payStatus = (string)($order->pay_status ?? '');
            $terminal = in_array($payStatus, ['cancelled', 'refunded'], true) ? 'cancelled' : '';
            $expectedYuan = self::accompanyExpectedCashYuan($order);
            if ($expectedYuan === null) {
                throw new Exception('订单支付金额无效');
            }

            return [
                'pay_type' => (string)($order->pay_type ?? ''),
                'already_paid' => $payStatus === 'paid',
                'terminal_status' => $terminal,
                'gateway_out_trade_no' => $orderNo,
                'expected_yuan' => $expectedYuan,
                'order_type' => $expectedType,
            ];
        }

        // score_mall
        $order = ScoreMallOrder::where('order_no', $orderNo)->where('user_id', $userId)->find();
        if (!$order) {
            throw new Exception('订单不存在');
        }
        $orderStatus = (string)($order->order_status ?? '');
        $terminal = $orderStatus === 'cancelled' ? 'cancelled' : '';
        $freight = (float)$order->freight;
        if ($freight <= 0) {
            throw new Exception('该订单无需支付运费');
        }

        return [
            'pay_type' => (string)($order->pay_type ?? ''),
            'already_paid' => $orderStatus !== 'unpaid',
            'terminal_status' => $terminal,
            'gateway_out_trade_no' => $orderNo . '_freight',
            'expected_yuan' => $freight,
        ];
    }

    private static function accompanyExpectedCashYuan(AccompanyOrder $order): ?float
    {
        $diamondCashRatio = (int)(get_sys_config('diamond_cash_ratio') ?: 10);
        if ($diamondCashRatio <= 0) {
            $diamondCashRatio = 10;
        }
        $payAmount = (string)($order->pay_amount ?? '0');
        if (bccomp($payAmount, '0', 2) <= 0) {
            return null;
        }

        return (float)bcdiv($payAmount, (string)$diamondCashRatio, 2);
    }

    /**
     * @param array<string, mixed> $context
     * @param array<string, mixed> $gatewayRow
     */
    private function gatewayAmountMatchesOrder(string $bizType, array $context, string $payType, array $gatewayRow): bool
    {
        $expected = sprintf('%.2f', (float)$context['expected_yuan']);
        $gotYuan = $payType === 'wechat'
            ? PayLib::extractWechatPaidAmountYuan($gatewayRow)
            : PayLib::extractAlipayPaidAmountYuan($gatewayRow);
        if ($gotYuan === null) {
            return false;
        }

        return bccomp(sprintf('%.2f', $gotYuan), $expected, 2) === 0;
    }

    /**
     * @throws Exception
     */
    private function completeOrderPay(string $bizType, string $orderNo): void
    {
        if ($bizType === 'recharge') {
            (new IncomeService())->handleRechargePaySuccess($orderNo);

            return;
        }
        if ($bizType === 'team' || $bizType === 'game_zone') {
            (new TeamService())->handleAccompanyOrderPaySuccess($orderNo);

            return;
        }
        (new ScoreMallService())->handleFreightPaySuccess($orderNo);
    }

    /**
     * @param array<string, mixed> $notifyArray
     */
    private static function notifyAmountMatchesYuan(string $channel, array $notifyArray, float $expectedYuan): bool
    {
        $notifyArray = json_decode(json_encode($notifyArray, JSON_UNESCAPED_UNICODE), true) ?: [];
        $expected = sprintf('%.2f', $expectedYuan);
        if ($channel === 'alipay') {
            $got = $notifyArray['total_amount'] ?? '';
            if ($got === '' && isset($notifyArray['receipt_amount'])) {
                $got = $notifyArray['receipt_amount'];
            }
            if ($got === '') {
                return false;
            }

            return bccomp(sprintf('%.2f', (float)$got), $expected, 2) === 0;
        }
        if ($channel === 'wechat') {
            $resource = $notifyArray['resource'] ?? null;
            if (!is_array($resource)) {
                $gotYuan = PayLib::extractWechatPaidAmountYuan($notifyArray);
                if ($gotYuan === null) {
                    return false;
                }

                return bccomp(sprintf('%.2f', $gotYuan), $expected, 2) === 0;
            }
            $amountBlock = $resource['amount'] ?? null;
            if (!is_array($amountBlock)) {
                return false;
            }
            $cents = $amountBlock['total'] ?? $amountBlock['payer_total'] ?? null;
            if ($cents === null) {
                return false;
            }
            $expectedCents = (int)round($expectedYuan * 100);

            return (int)$cents === $expectedCents;
        }

        return false;
    }

    private function statusMessage(string $status): string
    {
        return match ($status) {
            'paying' => '支付处理中，请稍候',
            'closed' => '订单已关闭',
            'cancelled' => '订单已取消',
            'paid' => '支付成功',
            default => '等待支付',
        };
    }

    /**
     * @return array{order_no:string,pay_status:string,pay_type:string,synced:bool,message:string}
     */
    private function buildResponse(string $orderNo, string $payStatus, string $payType, bool $synced, string $message): array
    {
        return [
            'order_no' => $orderNo,
            'pay_status' => $payStatus,
            'pay_type' => $payType,
            'synced' => $synced,
            'message' => $message,
        ];
    }
}
