<?php

namespace app\merchant\service;

use app\admin\model\user\Withdraw;
use app\admin\model\merchant\Club;
use app\common\model\User;
use app\merchant\model\PaymentAccount;
use think\facade\Db;
use think\facade\Log;
use Exception;
use Throwable;

use app\admin\model\merchant\MoneyLog as MerchantMoneyLog;

/**
 * 商家端提现服务类
 */
class WithdrawService
{
    /**
     * 申请提现
     * @param int $merchantId 商家ID(俱乐部ID)
     * @param array $data 提现数据
     * @return Withdraw
     * @throws Exception
     */
    public function applyWithdraw(int $merchantId, array $data): Withdraw
    {
        if ($merchantId <= 0) {
            throw new Exception('商家ID不能为空');
        }

        // 获取俱乐部信息
        $club = Club::where('id', $merchantId)->find();
        if (!$club) {
            throw new Exception('俱乐部不存在');
        }

        $amount = $data['amount'] ?? 0;
        $paymentAccountId = $data['payment_account_id'] ?? 0;
        $type = $data['type'] ?? 'money'; // money=余额(收益), deposit=保证金

        if ($amount <= 0) {
            throw new Exception('提现金额必须大于0');
        }

        if ($paymentAccountId <= 0) {
            throw new Exception('请选择收款账户');
        }

        // 验证收款账户
        $paymentAccount = PaymentAccount::where('id', $paymentAccountId)
            ->where('merchant_id', $merchantId)
            ->where('status', 'enable')
            ->find();

        if (!$paymentAccount) {
            throw new Exception('收款账户不存在或已禁用');
        }

        Db::startTrans();
        try {
            // 使用行锁获取俱乐部信息（防止并发问题）
            $club = Club::where('id', $merchantId)->lock(true)->find();
            
            if ($type === 'deposit') {
                // 保证金提现逻辑
                $availableDeposit = isset($club->deposit) ? (float)$club->deposit : 0;
                if ($availableDeposit < $amount) {
                    throw new Exception('保证金余额不足');
                }
                
                // 扣除保证金
                $club->deposit = bcsub((string)$club->deposit, (string)$amount, 2);
                $club->save();
                
                // 记录日志
                // MerchantMoneyLog::create([...]); // 可选：记录保证金变动日志
                
                $withdrawType = 'deposit';
                
            } else {
                // 收益余额提现逻辑
                $availableMoney = isset($club->money) ? (float)$club->money : 0;
                if ($availableMoney < $amount) {
                    throw new Exception('可提现收益不足');
                }
                
                // 扣除余额
                $beforeMoney = $club->money;
                $club->money = bcsub((string)$club->money, (string)$amount, 2);
                $club->save();
                
                // 记录资金变动日志
                MerchantMoneyLog::create([
                    'merchant_id' => $club->id,
                    'money' => -$amount,
                    'before' => $beforeMoney,
                    'after' => $club->money,
                    'type' => 'withdraw',
                    'memo' => '商家收益提现申请',
                ]);
                
                $withdrawType = 'income';
            }

            // 计算手续费
            $fee = $this->calculateWithdrawFee($merchantId, $amount, $type);
            $actualAmount = bcsub((string)$amount, (string)$fee, 2);

            // 创建提现记录
            $withdraw = Withdraw::create([
                'withdraw_type' => $withdrawType,
                'target_type' => 'club',
                'target_id' => $merchantId,
                'user_id' => $club->user_id,
                'payment_account_id' => $paymentAccountId,
                'amount' => $amount,
                'fee' => $fee,
                'actual_amount' => $actualAmount,
                'status' => 'pending',
                'audit_remark' => '',
                'audit_time' => 0,
                'pay_time' => 0,
            ]);

            Db::commit();
            return $withdraw;
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('申请提现失败：' . $e->getMessage(), [
                'merchant_id' => $merchantId,
                'data' => $data,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * 计算提现手续费
     * @param int $merchantId 商家ID
     * @param float $amount 提现金额
     * @param string $type 提现类型
     * @return float
     */
    private function calculateWithdrawFee(int $merchantId, float $amount, string $type = 'money'): float
    {
        // 保证金提现免手续费
        if ($type === 'deposit') {
            return 0.00;
        }

        // 获取俱乐部信息
        $club = Club::where('id', $merchantId)->find();
        if (!$club) {
            return 0.00;
        }

        // 获取提现抽成比例（优先级：俱乐部配置 > 平台配置）
        $withdrawRate = null;
        if ($club->withdraw_rate !== null) {
            $withdrawRate = (float)$club->withdraw_rate;
        } else {
            $withdrawRate = (float)get_sys_config('platform_withdraw_rate', 0.05);
        }

        if ($withdrawRate <= 0) {
            return 0.00;
        }

        // 计算手续费
        $fee = bcmul((string)$amount, (string)$withdrawRate, 2);
        
        return (float)$fee;
    }

    /**
     * 获取提现列表
     * @param int $merchantId 商家ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array
     */
    public function getWithdrawList(int $merchantId, int $page = 1, int $limit = 10): array
    {
        if ($merchantId <= 0) {
            return ['list' => [], 'total' => 0];
        }

        try {
            $list = Withdraw::where('target_type', 'club')
                ->where('target_id', $merchantId)
                ->order('create_time', 'desc')
                ->paginate([
                    'list_rows' => $limit,
                    'page' => $page,
                ]);

            return [
                'list' => $list->items(),
                'total' => $list->total(),
            ];
        } catch (Throwable $e) {
            Log::error('获取提现列表失败：' . $e->getMessage(), [
                'merchant_id' => $merchantId,
                'error' => $e->getMessage(),
            ]);
            return ['list' => [], 'total' => 0];
        }
    }

    /**
     * 获取可提现金额
     * @param int $merchantId 商家ID(俱乐部ID)
     * @param string $type 提现类型: money=余额, deposit=保证金
     * @return float
     * @throws Exception
     */
    public function getAvailableAmount(int $merchantId, string $type = 'money'): float
    {
        if ($merchantId <= 0) {
            throw new Exception('商家ID不能为空');
        }

        try {
            $club = Club::where('id', $merchantId)->find();
            if (!$club) {
                return 0.00;
            }
            
            if ($type === 'deposit') {
                return isset($club->deposit) ? (float)$club->deposit : 0.00;
            } else {
                return isset($club->money) ? (float)$club->money : 0.00;
            }
        } catch (Throwable $e) {
            Log::error('获取可提现金额失败：' . $e->getMessage(), [
                'merchant_id' => $merchantId,
                'error' => $e->getMessage(),
            ]);
            throw new Exception('获取可提现金额失败：' . $e->getMessage());
        }
    }

    /**
     * 获取提现配置信息
     * @param int $merchantId 商家ID(俱乐部ID)
     * @param string $type 提现类型
     * @return array
     */
    public function getWithdrawConfig(int $merchantId, string $type = 'money'): array
    {
        // 保证金提现免手续费
        if ($type === 'deposit') {
            return [
                'fee_rate' => 0,
                'min_amount' => (float)get_sys_config('withdraw_min_amount', 0.01),
                'max_amount' => (float)get_sys_config('withdraw_max_amount', 0),
            ];
        }

        // 获取俱乐部信息
        $club = Club::where('id', $merchantId)->find();
        if (!$club) {
            return [
                'fee_rate' => 0,
                'min_amount' => 0.01,
                'max_amount' => 0,
            ];
        }

        // 获取提现抽成比例（优先级：俱乐部配置 > 平台配置）
        $feeRate = 0;
        if ($club->withdraw_rate !== null) {
            $feeRate = (float)$club->withdraw_rate;
        } else {
            $feeRate = (float)get_sys_config('platform_withdraw_rate', 0.05);
        }

        // 获取最小/最大提现金额（从系统配置获取，如果没有则使用默认值）
        $minAmount = (float)get_sys_config('withdraw_min_amount', 0.01);
        $maxAmount = (float)get_sys_config('withdraw_max_amount', 0); // 0表示不限制

        return [
            'fee_rate' => $feeRate,
            'min_amount' => $minAmount,
            'max_amount' => $maxAmount,
        ];
    }

    /**
     * 计算提现手续费（公开方法，供前端调用）
     * @param int $merchantId 商家ID
     * @param float $amount 提现金额
     * @param string $type 提现类型
     * @return float
     */
    public function calculateFee(int $merchantId, float $amount, string $type = 'money'): float
    {
        return $this->calculateWithdrawFee($merchantId, $amount, $type);
    }
}
