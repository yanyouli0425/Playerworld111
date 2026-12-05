<?php

namespace app\api\controller;

use Throwable;
use ba\PayLib;
use think\facade\Log;
use Yansongda\Pay\Pay;
use app\common\controller\Frontend;
use app\common\service\TeamService;
use app\common\service\IncomeService;
use app\common\service\VipService;
use app\common\service\ScoreMallService;
use app\common\service\ThirdPartyPaySyncService;
use Psr\Http\Message\ResponseInterface;

class PayNotify extends Frontend
{
    protected array $noNeedLogin = [
        'accompanyWechat', 'accompanyAlipay',
        'rechargeWechat', 'rechargeAlipay',
        'vipWechat', 'vipAlipay',
        'gameZoneWechat', 'gameZoneAlipay',
        'scoreMallWechat', 'scoreMallAlipay',
    ];

    /**
     * @throws Throwable
     */
    public function initialize(): void
    {
        parent::initialize();
    }

    /**
     * 陪玩订单 - 微信支付回调
     * @throws Throwable
     */
    public function accompanyWechat(): ResponseInterface
    {
        try {
            Pay::config(PayLib::getConfig());
            $result = Pay::wechat()->callback();
            $resultArray = is_array($result) ? $result : (method_exists($result, 'toArray') ? $result->toArray() : (method_exists($result, 'all') ? $result->all() : []));
            
            $orderNo = $this->extractOrderNo($resultArray);
            if ($orderNo === '') {
                Log::warning('陪玩订单微信支付回调订单号为空', ['result' => $resultArray]);
                return Pay::wechat()->success();
            }

            if (!ThirdPartyPaySyncService::accompanyCallbackAmountOk($orderNo, 'wechat', $resultArray)) {
                Log::warning('陪玩订单微信支付回调金额校验失败', ['order_no' => $orderNo, 'result' => $resultArray]);
                return Pay::wechat()->success();
            }

            $teamService = new TeamService();
            $teamService->handleAccompanyOrderPaySuccess($orderNo);
            Log::info('陪玩订单微信支付成功处理完成', ['order_no' => $orderNo]);
        } catch (Throwable $e) {
            Log::error('陪玩订单微信支付回调异常：' . $e->getMessage());
        }

        return Pay::wechat()->success();
    }

    /**
     * 陪玩订单 - 支付宝支付回调
     * @throws Throwable
     */
    public function accompanyAlipay(): ResponseInterface
    {
        try {
            Pay::config(PayLib::getConfig());
            $result = Pay::alipay()->callback();
            $resultArray = is_array($result) ? $result : (method_exists($result, 'toArray') ? $result->toArray() : (method_exists($result, 'all') ? $result->all() : []));
            
            $orderNo = $resultArray['out_trade_no'] ?? '';
            if (empty($orderNo)) {
                Log::warning('陪玩订单支付宝支付回调订单号为空', ['result' => $resultArray]);
                return Pay::alipay()->success();
            }

            if (!ThirdPartyPaySyncService::accompanyCallbackAmountOk($orderNo, 'alipay', $resultArray)) {
                Log::warning('陪玩订单支付宝支付回调金额校验失败', ['order_no' => $orderNo, 'result' => $resultArray]);
                return Pay::alipay()->success();
            }

            $teamService = new TeamService();
            $teamService->handleAccompanyOrderPaySuccess($orderNo);
            Log::info('陪玩订单支付宝支付成功处理完成', ['order_no' => $orderNo]);
        } catch (Throwable $e) {
            Log::error('陪玩订单支付宝支付回调异常：' . $e->getMessage());
        }

        return Pay::alipay()->success();
    }

    /**
     * 充值订单 - 微信支付回调
     * @throws Throwable
     */
    public function rechargeWechat(): ResponseInterface
    {
        try {
            Pay::config(PayLib::getConfig());
            $result = Pay::wechat()->callback();
            $resultArray = is_array($result) ? $result : (method_exists($result, 'toArray') ? $result->toArray() : (method_exists($result, 'all') ? $result->all() : []));
            $orderNo = $this->extractOrderNo($resultArray);
            if ($orderNo === '') {
                Log::warning('充值订单微信支付回调订单号为空', ['result' => $resultArray]);
                return Pay::wechat()->success();
            }

            if (!IncomeService::rechargeCallbackAmountOk($orderNo, 'wechat', $resultArray)) {
                Log::warning('充值订单微信支付回调金额校验失败', ['order_no' => $orderNo, 'result' => $resultArray]);
                return Pay::wechat()->success();
            }

            $incomeService = new IncomeService();
            $incomeService->handleRechargePaySuccess($orderNo);
            Log::info('充值订单微信支付成功处理完成', ['order_no' => $orderNo]);
        } catch (Throwable $e) {
            Log::error('充值订单微信支付回调异常：' . $e->getMessage());
        }

        return Pay::wechat()->success();
    }

    /**
     * 从支付回调结果中提取订单号
     * 兼容直接字段与微信V3 resource 嵌套字段结构，避免数组误传导致 Array to string conversion。
     */
    private function extractOrderNo(array $resultArray): string
    {
        $candidates = [
            $resultArray['out_trade_no'] ?? null,
            $resultArray['resource']['out_trade_no'] ?? null,
            $resultArray['resource']['ciphertext']['out_trade_no'] ?? null,
            $resultArray['data']['out_trade_no'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '') {
                return trim($candidate);
            }
            if (is_numeric($candidate)) {
                return (string)$candidate;
            }
            if (is_array($candidate)) {
                $nestedOrderNo = $this->findOrderNoRecursively($candidate);
                if ($nestedOrderNo !== '') {
                    return $nestedOrderNo;
                }
            }
        }

        return $this->findOrderNoRecursively($resultArray);
    }

    /**
     * 递归查找 out_trade_no，兼容不同支付平台/SDK回调结构。
     */
    private function findOrderNoRecursively(array $data): string
    {
        foreach ($data as $key => $value) {
            if ($key === 'out_trade_no') {
                if (is_string($value) && $value !== '') {
                    return trim($value);
                }
                if (is_numeric($value)) {
                    return (string)$value;
                }
                continue;
            }

            if (is_array($value)) {
                $nestedOrderNo = $this->findOrderNoRecursively($value);
                if ($nestedOrderNo !== '') {
                    return $nestedOrderNo;
                }
            }
        }

        return '';
    }

    /**
     * 充值订单 - 支付宝支付回调
     * @throws Throwable
     */
    public function rechargeAlipay(): ResponseInterface
    {
        try {
            Pay::config(PayLib::getConfig());
            $result = Pay::alipay()->callback();
            $resultArray = is_array($result) ? $result : (method_exists($result, 'toArray') ? $result->toArray() : (method_exists($result, 'all') ? $result->all() : []));
            
            $orderNo = $resultArray['out_trade_no'] ?? '';
            if (empty($orderNo)) {
                Log::warning('充值订单支付宝支付回调订单号为空', ['result' => $resultArray]);
                return Pay::alipay()->success();
            }

            if (!IncomeService::rechargeCallbackAmountOk($orderNo, 'alipay', $resultArray)) {
                Log::warning('充值订单支付宝支付回调金额校验失败', ['order_no' => $orderNo, 'result' => $resultArray]);
                return Pay::alipay()->success();
            }

            $incomeService = new IncomeService();
            $incomeService->handleRechargePaySuccess($orderNo);
            Log::info('充值订单支付宝支付成功处理完成', ['order_no' => $orderNo]);
        } catch (Throwable $e) {
            Log::error('充值订单支付宝支付回调异常：' . $e->getMessage());
        }

        return Pay::alipay()->success();
    }

    /**
     * VIP订单 - 微信支付回调
     * @throws Throwable
     */
    public function vipWechat(): ResponseInterface
    {
        try {
            Pay::config(PayLib::getConfig());
            $result = Pay::wechat()->callback();
            $resultArray = is_array($result) ? $result : (method_exists($result, 'toArray') ? $result->toArray() : (method_exists($result, 'all') ? $result->all() : []));
            
            $orderNo = $this->extractOrderNo($resultArray);
            if ($orderNo === '') {
                Log::warning('VIP订单微信支付回调订单号为空', ['result' => $resultArray]);
                return Pay::wechat()->success();
            }

            $vipService = new VipService();
            $vipService->completePayOrder($orderNo);
            Log::info('VIP订单微信支付成功处理完成', ['order_no' => $orderNo]);
        } catch (Throwable $e) {
            Log::error('VIP订单微信支付回调异常：' . $e->getMessage());
        }

        return Pay::wechat()->success();
    }

    /**
     * VIP订单 - 支付宝支付回调
     * @throws Throwable
     */
    public function vipAlipay(): ResponseInterface
    {
        try {
            Pay::config(PayLib::getConfig());
            $result = Pay::alipay()->callback();
            $resultArray = is_array($result) ? $result : (method_exists($result, 'toArray') ? $result->toArray() : (method_exists($result, 'all') ? $result->all() : []));
            
            $orderNo = $resultArray['out_trade_no'] ?? '';
            if (empty($orderNo)) {
                Log::warning('VIP订单支付宝支付回调订单号为空', ['result' => $resultArray]);
                return Pay::alipay()->success();
            }

            $vipService = new VipService();
            $vipService->completePayOrder($orderNo);
            Log::info('VIP订单支付宝支付成功处理完成', ['order_no' => $orderNo]);
        } catch (Throwable $e) {
            Log::error('VIP订单支付宝支付回调异常：' . $e->getMessage());
        }

        return Pay::alipay()->success();
    }

    /**
     * 玩法专区订单 - 微信支付回调
     * @throws Throwable
     */
    public function gameZoneWechat(): ResponseInterface
    {
        try {
            Pay::config(PayLib::getConfig());
            $result = Pay::wechat()->callback();
            $resultArray = is_array($result) ? $result : (method_exists($result, 'toArray') ? $result->toArray() : (method_exists($result, 'all') ? $result->all() : []));
            
            $orderNo = $this->extractOrderNo($resultArray);
            if ($orderNo === '') {
                Log::warning('玩法专区订单微信支付回调订单号为空', ['result' => $resultArray]);
                return Pay::wechat()->success();
            }

            if (!ThirdPartyPaySyncService::accompanyCallbackAmountOk($orderNo, 'wechat', $resultArray)) {
                Log::warning('玩法专区订单微信支付回调金额校验失败', ['order_no' => $orderNo, 'result' => $resultArray]);
                return Pay::wechat()->success();
            }

            $teamService = new TeamService();
            $teamService->handleAccompanyOrderPaySuccess($orderNo);
            Log::info('玩法专区订单微信支付成功处理完成', ['order_no' => $orderNo]);
        } catch (Throwable $e) {
            Log::error('玩法专区订单微信支付回调异常：' . $e->getMessage());
        }

        return Pay::wechat()->success();
    }

    /**
     * 玩法专区订单 - 支付宝支付回调
     * @throws Throwable
     */
    public function gameZoneAlipay(): ResponseInterface
    {
        try {
            Pay::config(PayLib::getConfig());
            $result = Pay::alipay()->callback();
            $resultArray = is_array($result) ? $result : (method_exists($result, 'toArray') ? $result->toArray() : (method_exists($result, 'all') ? $result->all() : []));
            
            $orderNo = $resultArray['out_trade_no'] ?? '';
            if (empty($orderNo)) {
                Log::warning('玩法专区订单支付宝支付回调订单号为空', ['result' => $resultArray]);
                return Pay::alipay()->success();
            }

            if (!ThirdPartyPaySyncService::accompanyCallbackAmountOk($orderNo, 'alipay', $resultArray)) {
                Log::warning('玩法专区订单支付宝支付回调金额校验失败', ['order_no' => $orderNo, 'result' => $resultArray]);
                return Pay::alipay()->success();
            }

            $teamService = new TeamService();
            $teamService->handleAccompanyOrderPaySuccess($orderNo);
            Log::info('玩法专区订单支付宝支付成功处理完成', ['order_no' => $orderNo]);
        } catch (Throwable $e) {
            Log::error('玩法专区订单支付宝支付回调异常：' . $e->getMessage());
        }

        return Pay::alipay()->success();
    }

    /**
     * 积分商城订单 - 微信支付回调
     * @throws Throwable
     */
    public function scoreMallWechat(): ResponseInterface
    {
        try {
            Pay::config(PayLib::getConfig());
            $result = Pay::wechat()->callback();
            $resultArray = is_array($result) ? $result : (method_exists($result, 'toArray') ? $result->toArray() : (method_exists($result, 'all') ? $result->all() : []));
            
            $orderNo = $this->extractOrderNo($resultArray);
            if ($orderNo === '') {
                Log::warning('积分商城订单微信支付回调订单号为空', ['result' => $resultArray]);
                return Pay::wechat()->success();
            }

            if (!ThirdPartyPaySyncService::scoreMallFreightCallbackAmountOk($orderNo, 'wechat', $resultArray)) {
                Log::warning('积分商城订单微信支付回调金额校验失败', ['order_no' => $orderNo, 'result' => $resultArray]);
                return Pay::wechat()->success();
            }

            // 去除 _freight 后缀，获取原始订单号
            $scoreMallOrderNo = str_ends_with($orderNo, '_freight') ? substr($orderNo, 0, -8) : $orderNo;

            $scoreMallService = new ScoreMallService();
            $scoreMallService->handleFreightPaySuccess($scoreMallOrderNo);
            Log::info('积分商城订单微信支付成功处理完成', ['order_no' => $orderNo, 'original_order_no' => $scoreMallOrderNo]);
        } catch (Throwable $e) {
            Log::error('积分商城订单微信支付回调异常：' . $e->getMessage());
        }

        return Pay::wechat()->success();
    }

    /**
     * 积分商城订单 - 支付宝支付回调
     * @throws Throwable
     */
    public function scoreMallAlipay(): ResponseInterface
    {
        try {
            Pay::config(PayLib::getConfig());
            $result = Pay::alipay()->callback();
            $resultArray = is_array($result) ? $result : (method_exists($result, 'toArray') ? $result->toArray() : (method_exists($result, 'all') ? $result->all() : []));
            
            $orderNo = $resultArray['out_trade_no'] ?? '';
            if (empty($orderNo)) {
                Log::warning('积分商城订单支付宝支付回调订单号为空', ['result' => $resultArray]);
                return Pay::alipay()->success();
            }

            if (!ThirdPartyPaySyncService::scoreMallFreightCallbackAmountOk($orderNo, 'alipay', $resultArray)) {
                Log::warning('积分商城订单支付宝支付回调金额校验失败', ['order_no' => $orderNo, 'result' => $resultArray]);
                return Pay::alipay()->success();
            }

            // 去除 _freight 后缀，获取原始订单号
            $scoreMallOrderNo = str_ends_with($orderNo, '_freight') ? substr($orderNo, 0, -8) : $orderNo;

            $scoreMallService = new ScoreMallService();
            $scoreMallService->handleFreightPaySuccess($scoreMallOrderNo);
            Log::info('积分商城订单支付宝支付成功处理完成', ['order_no' => $orderNo, 'original_order_no' => $scoreMallOrderNo]);
        } catch (Throwable $e) {
            Log::error('积分商城订单支付宝支付回调异常：' . $e->getMessage());
        }

        return Pay::alipay()->success();
    }
}