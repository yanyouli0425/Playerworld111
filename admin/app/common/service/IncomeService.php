<?php

namespace app\common\service;

use app\admin\model\user\IncomeLog;
use app\admin\model\user\PaymentAccount;
use app\admin\model\user\Withdraw;
use app\admin\model\user\TradePassword;
use app\admin\model\user\RechargeOrder;
use app\admin\model\accompany\Accompany;
use app\admin\model\merchant\Club;
use app\admin\model\deposit\DepositLog;
use app\common\model\User;
use app\common\model\UserMoneyLog;
use ba\PayLib;
use think\facade\Db;
use think\facade\Log;
use Exception;
use Throwable;

/**
 * 用户收益服务类
 */
class IncomeService
{
    /**
     * 保证金状态或保证金金额变化时通知归属用户
     * 状态未变但保证金变化时也会通知（如后台调额、充值后仍为已足额、提现拒绝退回等）
     *
     * @param float|null $beforeAmount 变动前保证金（元），与 $afterAmount 同时传入时可判定金额是否变化
     * @param float|null $afterAmount 变动后保证金（元）
     */
    public static function notifyUserDepositStatusChanged(
        int $userId,
        string $targetType,
        int $targetId,
        string $oldStatus,
        string $newStatus,
        ?float $beforeAmount = null,
        ?float $afterAmount = null,
        string $memo = ''
    ): void {
        if ($userId <= 0) {
            return;
        }
        $statusChanged = $oldStatus !== $newStatus;
        $amountChanged = false;
        if ($beforeAmount !== null && $afterAmount !== null) {
            $amountChanged = bccomp(
                sprintf('%.2f', (float)$beforeAmount),
                sprintf('%.2f', (float)$afterAmount),
                2
            ) !== 0;
        }
        if (!$statusChanged && !$amountChanged) {
            return;
        }

        $label = [
            'paid' => '已足额',
            'insufficient' => '不足额',
            'unpaid' => '未缴纳',
        ];
        $typeText = $targetType === 'accompany' ? '陪玩' : '俱乐部';
        $parts = [];
        if ($statusChanged) {
            $parts[] = '您的' . $typeText . '保证金状态已由「'
                . ($label[$oldStatus] ?? $oldStatus) . '」变为「'
                . ($label[$newStatus] ?? $newStatus) . '」';
        }
        if ($amountChanged && $beforeAmount !== null && $afterAmount !== null) {
            $parts[] = '保证金由' . $beforeAmount . '元变为' . $afterAmount . '元';
        }
        $text = implode('，', $parts) . '。';
        if ($memo !== '') {
            $text .= '（' . mb_substr($memo, 0, 80) . '）';
        }

        $extra = [
            'target_type' => $targetType,
            'target_id' => $targetId,
            'old_deposit_status' => $oldStatus,
            'deposit_status' => $newStatus,
        ];
        if ($beforeAmount !== null) {
            $extra['deposit_before'] = round((float)$beforeAmount, 2);
        }
        if ($afterAmount !== null) {
            $extra['deposit_after'] = round((float)$afterAmount, 2);
        }
        if ($memo !== '') {
            $extra['memo'] = $memo;
        }

        try {
            GoEasyMessageService::notifyUserOrderChannelSimple(
                $userId,
                'deposit_status_changed',
                '保证金通知',
                $text,
                $extra
            );
        } catch (Throwable $e) {
            Log::error('保证金状态变化GoEasy通知失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'target_type' => $targetType,
                'target_id' => $targetId,
            ]);
        }
    }

    /**
     * 获取我的收益记录列表
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @param string $type 类型筛选:income=收入,withdraw=提现
     * @return array
     */
    public function getMyIncomeLogList(int $userId, int $page = 1, int $limit = 10, string $type = ''): array
    {
        if ($userId <= 0) {
            return ['list' => [], 'total' => 0];
        }

        try {
            $query = IncomeLog::where('user_id', $userId)->where('is_rollback', 0);
            
            if ($type && in_array($type, ['income', 'withdraw'])) {
                $query->where('type', $type);
            }

            $list = $query->order('create_time', 'desc')
                ->paginate([
                    'list_rows' => $limit,
                    'page' => $page,
                ]);

            return [
                'list' => $list->items(),
                'total' => $list->total(),
            ];
        } catch (Throwable $e) {
            Log::error('获取收益记录列表失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            return ['list' => [], 'total' => 0];
        }
    }

    /**
     * 获取我的收款账户列表
     * @param int $userId 用户ID
     * @return array
     */
    public function getMyPaymentAccountList(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        try {
            $list = PaymentAccount::where('user_id', $userId)
                ->where('status', 'enable')
                ->order('is_default', 'desc')
                ->order('create_time', 'desc')
                ->select();

            // 显式返回字段，确保银行卡相关信息包含在接口返回中
            $result = [];
            foreach ($list as $item) {
                $result[] = [
                    'id' => $item->id,
                    'type' => $item->type,
                    'account' => $item->account,
                    'real_name' => $item->real_name,
                    'mobile' => $item->mobile,
                    'bank_name' => $item->bank_name,
                    'bank_account' => $item->bank_account,
                    'qr_code' => $item->qr_code,
                    'status' => $item->status,
                    'is_default' => (int)($item->is_default ?? 0),
                ];
            }

            return $result;
        } catch (Throwable $e) {
            Log::error('获取收款账户列表失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * 添加收款账户
     * @param int $userId 用户ID
     * @param array $data 账户数据
     * @return PaymentAccount
     * @throws Exception
     */
    public function addPaymentAccount(int $userId, array $data): PaymentAccount
    {
        if ($userId <= 0) {
            throw new Exception('用户ID不能为空');
        }

        // 验证类型：支持微信、支付宝、银行卡
        if (!in_array($data['type'] ?? '', ['wechat', 'alipay', 'bank'])) {
            throw new Exception('账户类型错误');
        }

        // 如果是微信，手机号必填
        if ($data['type'] === 'wechat' && empty($data['mobile'])) {
            throw new Exception('微信账户手机号不能为空');
        }

        // 如果是银行卡，银行名称和银行卡号必填
        if ($data['type'] === 'bank') {
            if (empty($data['bank_name'])) {
                throw new Exception('银行名称不能为空');
            }
            if (empty($data['bank_account'])) {
                throw new Exception('银行卡号不能为空');
            }
        }

        Db::startTrans();
        try {
            // 如果设置为默认，先取消其他默认账户
            if (isset($data['is_default']) && $data['is_default'] == 1) {
                PaymentAccount::where('user_id', $userId)
                    ->where('is_default', 1)
                    ->update(['is_default' => 0]);
            }

            $account = PaymentAccount::create([
                'user_id' => $userId,
                'type' => $data['type'],
                'account' => $data['account'] ?? '',
                'real_name' => $data['real_name'] ?? '',
                'mobile' => $data['mobile'] ?? '',
                'bank_name' => $data['bank_name'] ?? '',
                'bank_account' => $data['bank_account'] ?? '',
                'qr_code' => $data['qr_code'] ?? '',
                'status' => 'enable',
                'is_default' => $data['is_default'] ?? 0,
            ]);

            Db::commit();
            return $account;
        } catch (Throwable $e) {
            Db::rollback();
            throw new Exception('添加收款账户失败：' . $e->getMessage());
        }
    }

    /**
     * 编辑收款账户
     * @param int $userId 用户ID
     * @param int $accountId 账户ID
     * @param array $data 账户数据
     * @return PaymentAccount
     * @throws Exception
     */
    public function editPaymentAccount(int $userId, int $accountId, array $data): PaymentAccount
    {
        if ($userId <= 0 || $accountId <= 0) {
            throw new Exception('参数错误');
        }

        Db::startTrans();
        try {
            $account = PaymentAccount::where('id', $accountId)
                ->where('user_id', $userId)
                ->lock(true)
                ->find();

            if (!$account) {
                throw new Exception('收款账户不存在或无权操作');
            }

            // 如果设置为默认，先取消其他默认账户
            if (isset($data['is_default']) && $data['is_default'] == 1) {
                PaymentAccount::where('user_id', $userId)
                    ->where('id', '<>', $accountId)
                    ->where('is_default', 1)
                    ->update(['is_default' => 0]);
            }

            // 验证类型：支持微信、支付宝、银行卡
            if (isset($data['type']) && !in_array($data['type'], ['wechat', 'alipay', 'bank'])) {
                throw new Exception('账户类型错误');
            }

            // 如果是微信，手机号必填
            if (isset($data['type']) && $data['type'] === 'wechat' && empty($data['mobile'])) {
                throw new Exception('微信账户手机号不能为空');
            }

            // 如果是银行卡，银行名称和银行卡号必填
            if (isset($data['type']) && $data['type'] === 'bank') {
                if (empty($data['bank_name'])) {
                    throw new Exception('银行名称不能为空');
                }
                if (empty($data['bank_account'])) {
                    throw new Exception('银行卡号不能为空');
                }
            }

            // 更新字段
            if (isset($data['type'])) {
                $account->type = $data['type'];
            }
            if (isset($data['account'])) {
                $account->account = $data['account'];
            }
            if (isset($data['real_name'])) {
                $account->real_name = $data['real_name'];
            }
            if (isset($data['mobile'])) {
                $account->mobile = $data['mobile'];
            }
            if (isset($data['bank_name'])) {
                $account->bank_name = $data['bank_name'];
            }
            if (isset($data['bank_account'])) {
                $account->bank_account = $data['bank_account'];
            }
            if (isset($data['qr_code'])) {
                $account->qr_code = $data['qr_code'];
            }
            if (isset($data['status'])) {
                $account->status = $data['status'];
            }
            if (isset($data['is_default'])) {
                $account->is_default = $data['is_default'];
            }

            $account->save();

            Db::commit();
            return $account;
        } catch (Throwable $e) {
            Db::rollback();
            throw new Exception('编辑收款账户失败：' . $e->getMessage());
        }
    }

    /**
     * 删除收款账户
     * @param int $userId 用户ID
     * @param int $accountId 账户ID
     * @return bool
     * @throws Exception
     */
    public function deletePaymentAccount(int $userId, int $accountId): bool
    {
        if ($userId <= 0 || $accountId <= 0) {
            throw new Exception('参数错误');
        }

        Db::startTrans();
        try {
            $account = PaymentAccount::where('id', $accountId)
                ->where('user_id', $userId)
                ->lock(true)
                ->find();

            if (!$account) {
                throw new Exception('收款账户不存在或无权操作');
            }

            // 检查是否有提现记录使用此账户
            $hasWithdraw = Withdraw::where('payment_account_id', $accountId)->find();
            if ($hasWithdraw) {
                throw new Exception('该账户已被使用，无法删除');
            }

            $account->delete();

            Db::commit();
            return true;
        } catch (Throwable $e) {
            Db::rollback();
            throw new Exception('删除收款账户失败：' . $e->getMessage());
        }
    }

    /**
     * 设置默认收款账户
     * @param int $userId 用户ID
     * @param int $accountId 账户ID
     * @return bool
     * @throws Exception
     */
    public function setDefaultPaymentAccount(int $userId, int $accountId): bool
    {
        if ($userId <= 0 || $accountId <= 0) {
            throw new Exception('参数错误');
        }

        Db::startTrans();
        try {
            $account = PaymentAccount::where('id', $accountId)
                ->where('user_id', $userId)
                ->lock(true)
                ->find();

            if (!$account) {
                throw new Exception('收款账户不存在或无权操作');
            }

            // 取消其他默认账户
            PaymentAccount::where('user_id', $userId)
                ->where('id', '<>', $accountId)
                ->update(['is_default' => 0]);

            // 设置当前账户为默认
            $account->is_default = 1;
            $account->save();

            Db::commit();
            return true;
        } catch (Throwable $e) {
            Db::rollback();
            throw new Exception('设置默认账户失败：' . $e->getMessage());
        }
    }

    /**
     * 申请提现
     * @param int $userId 用户ID
     * @param array $data 提现数据
     * @return Withdraw
     * @throws Exception
     */
    public function applyWithdraw(int $userId, array $data): Withdraw
    {
        if ($userId <= 0) {
            throw new Exception('用户ID不能为空');
        }

        $withdrawType = $data['withdraw_type'] ?? 'income'; // income=收益提现, deposit=保证金提现
        $targetType = $data['target_type'] ?? 'user'; // user=普通用户, accompany=陪玩, club=俱乐部
        $targetId = isset($data['target_id']) ? intval($data['target_id']) : 0;
        $amount = $data['amount'] ?? 0;
        $paymentAccountId = $data['payment_account_id'] ?? 0;
        $tradePassword = $data['trade_password'] ?? '';

        if ($amount <= 0) {
            throw new Exception('提现金额必须大于0');
        }

        if ($paymentAccountId <= 0) {
            throw new Exception('请选择收款账户');
        }

        // 验证交易密码
        if (!$this->verifyTradePassword($userId, $tradePassword)) {
            throw new Exception('交易密码错误');
        }

        // 验证收款账户
        $paymentAccount = PaymentAccount::where('id', $paymentAccountId)
            ->where('user_id', $userId)
            ->where('status', 'enable')
            ->find();

        if (!$paymentAccount) {
            throw new Exception('收款账户不存在或已禁用');
        }

        Db::startTrans();
        try {
            $fee = 0;
            $actualAmount = $amount;
            /** @var array{user_id:int,target_type:string,target_id:int,old:string,new:string,before:float,after:float,memo:string}|null $depositWithdrawNotify */
            $depositWithdrawNotify = null;

            if ($withdrawType === 'deposit') {
                // 保证金提现：手续费为0
                $fee = 0;
                $actualAmount = $amount;

                // 验证目标类型和目标ID
                if (!in_array($targetType, ['accompany', 'club'])) {
                    throw new Exception('保证金提现必须指定陪玩或俱乐部');
                }

                if ($targetId <= 0) {
                    throw new Exception('目标ID不能为空');
                }

                // 验证保证金是否足够
                if ($targetType === 'accompany') {
                    $target = Accompany::where('id', $targetId)
                        ->where('user_id', $userId)
                        ->lock(true)
                        ->find();
                    if (!$target) {
                        throw new Exception('陪玩信息不存在');
                    }
                    if ($target->deposit < $amount) {
                        throw new Exception('保证金不足');
                    }
                    if ($target->deposit_status !== 'paid') {
                        throw new Exception('保证金未缴纳或状态异常');
                    }
                } elseif ($targetType === 'club') {
                    $target = Club::where('id', $targetId)
                        ->where('user_id', $userId)
                        ->lock(true)
                        ->find();
                    if (!$target) {
                        throw new Exception('俱乐部信息不存在');
                    }
                    if ($target->deposit < $amount) {
                        throw new Exception('保证金不足');
                    }
                    if ($target->deposit_status !== 'paid') {
                        throw new Exception('保证金未缴纳或状态异常');
                    }
                }
            } else {
                // 收益提现：按“钻石”计算收益余额，按现金金额做风控与手续费
                // $amount 视为本次要提现的钻石数量
                $diamondAmount = (float)$amount;

                // 获取钻石与现金的转换比例：每 1 元可购买多少钻石
                $diamondCashRatio = (int)(get_sys_config('diamond_cash_ratio') ?: 10);
                if ($diamondCashRatio <= 0) {
                    $diamondCashRatio = 10;
                }

                // 本次提现对应的现金金额 = 钻石数量 / 比例
                $cashAmount = (float)bcdiv((string)$diamondAmount, (string)$diamondCashRatio, 2);

                // 收益提现配置（单位：元）
                $config = $this->getWithdrawConfig();

                // 验证最小提现金额（按元）
                if ($cashAmount < $config['min_amount']) {
                    throw new Exception('提现金额不能小于' . $config['min_amount'] . '元');
                }

                // 验证最大提现金额（按元）
                if ($config['max_amount'] > 0 && $cashAmount > $config['max_amount']) {
                    throw new Exception('单次提现金额不能超过' . $config['max_amount'] . '元');
                }

                // 验证每日提现限额（按元）
                $todayWithdraw = $this->getTodayWithdrawAmount($userId);
                if ($todayWithdraw + $cashAmount > $config['daily_limit']) {
                    throw new Exception('今日提现额度不足，剩余额度：' . ($config['daily_limit'] - $todayWithdraw) . '元');
                }

                // 锁定用户
                $user = User::lock(true)->find($userId);
                if (!$user) {
                    throw new Exception('用户不存在');
                }

                // 验证收益钻石是否足够（收益统一按钻石累计）
                $incomeAmount = isset($user->income_amount) ? (float)$user->income_amount : 0;
                if ($incomeAmount < $diamondAmount) {
                    throw new Exception('收益金额不足');
                }

                // 计算手续费与实际到账金额（单位：元）
                $fee = $this->calculateWithdrawFee($cashAmount, $config);
                $actualAmount = bcsub((string)$cashAmount, (string)$fee, 2);

                // 为方便平台查看，提现记录中的金额统一按现金（元）存储
                $amount = $cashAmount;
            }

            // 创建提现记录（amount/fee/actual_amount 均为现金金额，单位：元）
            $withdraw = Withdraw::create([
                'withdraw_type' => $withdrawType,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'user_id' => $userId,
                'payment_account_id' => $paymentAccountId,
                'amount' => $amount,
                'fee' => $fee,
                'actual_amount' => $actualAmount,
                'status' => 'pending',
                'audit_remark' => '',
                'audit_time' => 0,
                'pay_time' => 0,
            ]);

            if ($withdrawType === 'deposit') {
                // 保证金提现：扣除保证金并记录
                if ($targetType === 'accompany') {
                    $oldStatusWithdraw = (string)($target->deposit_status ?? 'unpaid');
                    $before = (float)$target->deposit;
                    $after = bcsub((string)$before, (string)$amount, 2);
                    $target->deposit = $after;
                    // 更新保证金状态
                    if ($after <= 0) {
                        $target->deposit_status = 'unpaid';
                    } elseif ($after < get_sys_config('deposit_accompany_amount', 'deposit', false, 0)) {
                        $target->deposit_status = 'insufficient';
                    }
                    $target->save();

                    // 记录保证金变动
                    DepositLog::create([
                        'user_id' => $userId,
                        'target_type' => 'accompany',
                        'target_id' => $targetId,
                        'type' => 'withdraw',
                        'amount' => -$amount,
                        'before' => $before,
                        'after' => $after,
                        'relation_id' => $withdraw->id,
                        'memo' => '保证金提现申请：' . $withdraw->id,
                    ]);

                    $depositWithdrawNotify = [
                        'user_id' => $userId,
                        'target_type' => 'accompany',
                        'target_id' => $targetId,
                        'old' => $oldStatusWithdraw,
                        'new' => (string)($target->deposit_status ?? 'unpaid'),
                        'before' => $before,
                        'after' => (float)$after,
                        'memo' => '保证金提现申请已提交',
                    ];
                } elseif ($targetType === 'club') {
                    $oldStatusWithdraw = (string)($target->deposit_status ?? 'unpaid');
                    $before = (float)$target->deposit;
                    $after = bcsub((string)$before, (string)$amount, 2);
                    $target->deposit = $after;
                    // 更新保证金状态
                    if ($after <= 0) {
                        $target->deposit_status = 'unpaid';
                    } elseif ($after < get_sys_config('deposit_club_amount', 'deposit', false, 0)) {
                        $target->deposit_status = 'insufficient';
                    }
                    $target->save();

                    // 记录保证金变动
                    DepositLog::create([
                        'user_id' => $userId,
                        'target_type' => 'club',
                        'target_id' => $targetId,
                        'type' => 'withdraw',
                        'amount' => -$amount,
                        'before' => $before,
                        'after' => $after,
                        'relation_id' => $withdraw->id,
                        'memo' => '保证金提现申请：' . $withdraw->id,
                    ]);

                    $depositWithdrawNotify = [
                        'user_id' => $userId,
                        'target_type' => 'club',
                        'target_id' => $targetId,
                        'old' => $oldStatusWithdraw,
                        'new' => (string)($target->deposit_status ?? 'unpaid'),
                        'before' => $before,
                        'after' => (float)$after,
                        'memo' => '保证金提现申请已提交',
                    ];
                }
            }
            // 收益提现：不在申请时扣款，而是在审核通过后扣款

            Db::commit();

            if ($depositWithdrawNotify !== null) {
                self::notifyUserDepositStatusChanged(
                    $depositWithdrawNotify['user_id'],
                    $depositWithdrawNotify['target_type'],
                    $depositWithdrawNotify['target_id'],
                    $depositWithdrawNotify['old'],
                    $depositWithdrawNotify['new'],
                    $depositWithdrawNotify['before'],
                    $depositWithdrawNotify['after'],
                    $depositWithdrawNotify['memo']
                );
            }

            return $withdraw;
        } catch (Throwable $e) {
            Db::rollback();
            throw new Exception('申请提现失败：' . $e->getMessage());
        }
    }

    /**
     * 获取我的提现列表
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array
     */
    public function getMyWithdrawList(int $userId, int $page = 1, int $limit = 10): array
    {
        if ($userId <= 0) {
            return ['list' => [], 'total' => 0];
        }

        try {
            $list = Withdraw::with(['paymentAccount'])
                ->where('user_id', $userId)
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
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            return ['list' => [], 'total' => 0];
        }
    }

    /**
     * 获取提现详情
     * @param int $userId 用户ID
     * @param int $withdrawId 提现ID
     * @return Withdraw|null
     */
    public function getWithdrawDetail(int $userId, int $withdrawId): ?Withdraw
    {
        if ($userId <= 0 || $withdrawId <= 0) {
            return null;
        }

        try {
            $withdraw = Withdraw::with(['paymentAccount'])
                ->where('id', $withdrawId)
                ->where('user_id', $userId)
                ->find();

            return $withdraw;
        } catch (Throwable $e) {
            Log::error('获取提现详情失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'withdraw_id' => $withdrawId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * 设置交易密码
     * @param int $userId 用户ID
     * @param string $password 6位数字密码
     * @return bool
     * @throws Exception
     */
    public function setTradePassword(int $userId, string $password): bool
    {
        if ($userId <= 0) {
            throw new Exception('用户ID不能为空');
        }

        if (!preg_match('/^\d{6}$/', $password)) {
            throw new Exception('交易密码必须为6位数字');
        }

        Db::startTrans();
        try {
            // 检查是否已设置
            $tradePassword = TradePassword::where('user_id', $userId)->find();
            if ($tradePassword) {
                throw new Exception('交易密码已设置，请使用修改密码接口');
            }

            // 加密密码
            $hashedPassword = hash_password($password);

            TradePassword::create([
                'user_id' => $userId,
                'password' => $hashedPassword,
                'salt' => '',
            ]);

            Db::commit();
            return true;
        } catch (Throwable $e) {
            Db::rollback();
            throw new Exception('设置交易密码失败：' . $e->getMessage());
        }
    }

    /**
     * 修改交易密码
     * @param int $userId 用户ID
     * @param string $oldPassword 旧密码
     * @param string $newPassword 新密码
     * @return bool
     * @throws Exception
     */
    public function changeTradePassword(int $userId, string $oldPassword, string $newPassword): bool
    {
        if ($userId <= 0) {
            throw new Exception('用户ID不能为空');
        }

        if (!preg_match('/^\d{6}$/', $oldPassword) || !preg_match('/^\d{6}$/', $newPassword)) {
            throw new Exception('交易密码必须为6位数字');
        }

        Db::startTrans();
        try {
            $tradePassword = TradePassword::where('user_id', $userId)
                ->lock(true)
                ->find();

            if (!$tradePassword) {
                throw new Exception('交易密码未设置');
            }

            // 验证旧密码
            if (!verify_password($oldPassword, $tradePassword->password)) {
                throw new Exception('旧密码错误');
            }

            // 更新密码
            $tradePassword->password = hash_password($newPassword);
            $tradePassword->save();

            Db::commit();
            return true;
        } catch (Throwable $e) {
            Db::rollback();
            throw new Exception('修改交易密码失败：' . $e->getMessage());
        }
    }

    /**
     * 验证交易密码
     * @param int $userId 用户ID
     * @param string $password 密码
     * @return bool
     */
    public function verifyTradePassword(int $userId, string $password): bool
    {
        if ($userId <= 0 || empty($password)) {
            return false;
        }

        try {
            $tradePassword = TradePassword::where('user_id', $userId)->find();
            if (!$tradePassword) {
                return false;
            }

            return verify_password($password, $tradePassword->password);
        } catch (Throwable $e) {
            Log::error('验证交易密码失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * 获取提现配置
     * @return array
     */
    public function getWithdrawConfig(): array
    {
        $feeRate = (float)(get_sys_config('withdraw_fee_rate') ?? 0.01); // 默认1%
        $feeMin = (float)(get_sys_config('withdraw_fee_min') ?? 0);
        $feeMax = (float)(get_sys_config('withdraw_fee_max') ?? 0);
        $minAmount = (float)(get_sys_config('withdraw_min_amount') ?? 1);
        $maxAmount = (float)(get_sys_config('withdraw_max_amount') ?? 10000);
        $dailyLimit = (float)(get_sys_config('withdraw_daily_limit') ?? 50000);

        return [
            'fee_rate' => $feeRate,
            'fee_min' => $feeMin,
            'fee_max' => $feeMax,
            'min_amount' => $minAmount,
            'max_amount' => $maxAmount,
            'daily_limit' => $dailyLimit,
        ];
    }

    /**
     * 计算提现手续费
     * @param float $amount 提现金额
     * @param array $config 配置
     * @return float
     */
    private function calculateWithdrawFee(float $amount, array $config): float
    {
        // 按费率计算
        $fee = bcmul((string)$amount, (string)$config['fee_rate'], 2);

        // 应用最小手续费
        if ($config['fee_min'] > 0 && $fee < $config['fee_min']) {
            $fee = $config['fee_min'];
        }

        // 应用最大手续费
        if ($config['fee_max'] > 0 && $fee > $config['fee_max']) {
            $fee = $config['fee_max'];
        }

        return (float)$fee;
    }

    /**
     * 获取今日已提现金额
     * @param int $userId 用户ID
     * @return float
     */
    public function getTodayWithdrawAmount(int $userId): float
    {
        $todayStart = strtotime(date('Y-m-d 00:00:00'));
        $todayEnd = strtotime(date('Y-m-d 23:59:59'));

        $total = Withdraw::where('user_id', $userId)
            ->where('status', '<>', 'reject') // 拒绝的不计入
            ->where('create_time', '>=', $todayStart)
            ->where('create_time', '<=', $todayEnd)
            ->sum('amount');

        return (float)($total ?? 0);
    }

    /**
     * 创建充值订单
     * @param int $userId 用户ID
     * @param array $data 充值数据
     * @return array
     * @throws Exception
     */
    public function createRechargeOrder(int $userId, array $data): array
    {
        if ($userId <= 0) {
            throw new Exception('用户ID不能为空');
        }

        $rechargeType = $data['recharge_type'] ?? 'diamond'; // diamond=钻石充值, deposit_accompany=陪玩保证金充值, deposit_club=俱乐部保证金充值
        $packageId = isset($data['package_id']) ? intval($data['package_id']) : 0;
        $targetId = isset($data['target_id']) ? intval($data['target_id']) : 0;
        $amount = $data['amount'] ?? 0;
        $payType = $data['pay_type'] ?? 'wechat';
        $payClient = isset($data['pay_client']) ? strtolower((string)$data['pay_client']) : 'app';
        if (!in_array($payClient, PayLib::PAY_CLIENTS, true)) {
            throw new Exception('支付客户端类型错误');
        }
        if (in_array($payClient, ['h5', 'pc'], true) && $payType === 'apple') {
            throw new Exception('苹果内购仅支持 APP 支付');
        }

        if (!in_array($payType, ['wechat', 'alipay', 'apple'], true)) {
            throw new Exception('支付方式错误');
        }

        Db::startTrans();
        try {
            // 锁定用户
            $user = User::lock(true)->find($userId);
            if (!$user) {
                throw new Exception('用户不存在');
            }

            $diamondAmount = 0;
            $bonusDiamond = 0;
            $totalDiamond = 0;
            $subject = '钻石充值';

            if ($rechargeType === 'diamond') {
                // 钻石充值：需要套餐ID，金额从套餐获取
                if ($packageId <= 0) {
                    throw new Exception('请选择充值套餐');
                }
                $package = \app\admin\model\diamond\Package::where('id', $packageId)
                    ->where('status', 'enable')
                    ->find();
                if (!$package) {
                    throw new Exception('充值套餐不存在或已禁用');
                }
                if ($payType === 'apple') {
                    $appleProductId = trim((string)($package->apple_product_id ?? ''));
                    if ($appleProductId === '') {
                        throw new Exception('该套餐未配置苹果商品ID，暂不支持苹果内购');
                    }
                }
                $amount = (float)$package->pay_amount;
                $diamondAmount = intval($package->diamond_amount);
                $bonusDiamond = intval($package->bonus_diamond);
                $totalDiamond = intval($package->total_diamond);
                $subject = '钻石充值';
            } elseif ($rechargeType === 'deposit_accompany') {
                // 陪玩保证金充值
                if ($targetId <= 0) {
                    throw new Exception('陪玩ID不能为空');
                }
                $accompany = Accompany::where('id', $targetId)
                    ->where('user_id', $userId)
                    ->find();
                if (!$accompany) {
                    throw new Exception('陪玩信息不存在');
                }
                $subject = '陪玩保证金充值';
                // 保证金充值需要验证金额
                if ($amount <= 0) {
                    throw new Exception('充值金额必须大于0');
                }
                if ($payType === 'apple') {
                    throw new Exception('保证金充值不支持苹果内购');
                }
            } elseif ($rechargeType === 'deposit_club') {
                // 俱乐部保证金充值
                if ($targetId <= 0) {
                    throw new Exception('俱乐部ID不能为空');
                }
                $club = Club::where('id', $targetId)
                    ->where('user_id', $userId)
                    ->find();
                if (!$club) {
                    throw new Exception('俱乐部信息不存在');
                }
                $subject = '俱乐部保证金充值';
                // 保证金充值需要验证金额
                if ($amount <= 0) {
                    throw new Exception('充值金额必须大于0');
                }
                if ($payType === 'apple') {
                    throw new Exception('保证金充值不支持苹果内购');
                }
            }

            // 生成订单号
            $orderNo = date('YmdHis') . rand(10000, 99999) . $userId;

            // 创建充值订单
            $order = RechargeOrder::create([
                'recharge_type' => $rechargeType,
                'package_id' => $packageId,
                'target_id' => $targetId,
                'order_no' => $orderNo,
                'user_id' => $userId,
                'amount' => $amount,
                'diamond_amount' => $diamondAmount,
                'bonus_diamond' => $bonusDiamond,
                'total_diamond' => $totalDiamond,
                'pay_type' => $payType,
                'pay_client' => $payClient,
                'pay_status' => 'unpaid',
                'pay_time' => 0,
            ]);

            $payParams = '';
            $appleProductId = '';
            if ($payType === 'apple') {
                // 苹果内购：由客户端 StoreKit 发起购买，不生成第三方支付参数
                if ($rechargeType === 'diamond') {
                    $appleProductId = trim((string)($package->apple_product_id ?? ''));
                }
            } else {
                $notifyUrl = request()->domain() . '/index.php/api/payNotify/recharge' . ucfirst($payType);
                $payOptions = [];
                if ($payClient === 'h5') {
                    $payOptions['alipay_h5_urls'] = self::getRechargeH5AlipayUrls();
                    $payOptions['wechat_scene'] = self::getRechargeH5WechatScene();
                }
                $payParams = PayLib::buildThirdPartyPayParams($payType, $payClient, [
                    'out_trade_no' => $orderNo,
                    'notify_url' => $notifyUrl,
                    'subject' => $subject,
                    'description' => wechat_description_limit($subject),
                    'total_amount' => (float)$amount,
                ], $payOptions);
            }

            Db::commit();

            return [
                'order_id' => $order->id,
                'order_no' => $orderNo,
                'amount' => $amount,
                'diamond_amount' => $diamondAmount,
                'bonus_diamond' => $bonusDiamond,
                'total_diamond' => $totalDiamond,
                'pay_type' => $payType,
                'pay_client' => $payClient,
                'pay_status' => 'unpaid',
                'pay_params' => $payParams,
                'apple_product_id' => $appleProductId,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            throw new Exception('创建充值订单失败：' . $e->getMessage());
        }
    }

    /**
     * 获取我的充值订单列表
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array
     */
    public function getMyRechargeOrderList(int $userId, int $page = 1, int $limit = 10): array
    {
        if ($userId <= 0) {
            return ['list' => [], 'total' => 0];
        }

        try {
            $list = RechargeOrder::where('user_id', $userId)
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
            Log::error('获取充值订单列表失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            return ['list' => [], 'total' => 0];
        }
    }

    /**
     * 获取充值订单详情
     * @param int $userId 用户ID
     * @param int $orderId 订单ID
     * @return RechargeOrder|null
     */
    public function getRechargeOrderDetail(int $userId, int $orderId): ?RechargeOrder
    {
        if ($userId <= 0 || $orderId <= 0) {
            return null;
        }

        try {
            $order = RechargeOrder::where('id', $orderId)
                ->where('user_id', $userId)
                ->find();

            return $order;
        } catch (Throwable $e) {
            Log::error('获取充值订单详情失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * 处理充值订单支付成功（由支付回调调用）
     * @param string $orderNo 订单号
     * @return bool
     * @throws Exception
     */
    public function handleRechargePaySuccess(string $orderNo): bool
    {
        Db::startTrans();
        try {
            // 使用行锁获取订单
            $order = RechargeOrder::where('order_no', $orderNo)
                ->lock(true)
                ->find();

            if (!$order) {
                throw new Exception('订单不存在');
            }

            // 检查订单状态，防止重复处理
            if ($order->pay_status === 'paid') {
                Db::commit();
                return true; // 已处理，直接返回成功
            }

            if ($order->pay_status !== 'unpaid') {
                throw new Exception('订单状态错误');
            }

            // 锁定用户
            $user = User::lock(true)->find($order->user_id);
            if (!$user) {
                throw new Exception('用户不存在');
            }

            $rechargeType = $order->recharge_type ?? 'diamond';
            /** @var array{user_id:int,target_type:string,target_id:int,old:string,new:string,before:float,after:float}|null $depositNotifyAfterCommit */
            $depositNotifyAfterCommit = null;

            if ($rechargeType === 'diamond') {
                // 钻石充值：记录钻石变动（通过 UserMoneyLog 钩子自动增加钻石）
                UserMoneyLog::create([
                    'user_id' => $order->user_id,
                    'money' => intval($order->total_diamond),
                    'memo' => '钻石充值：' . $orderNo . '（充值：' . $order->diamond_amount . '，赠送：' . $order->bonus_diamond . '）',
                ]);
            } elseif ($rechargeType === 'deposit_accompany') {
                // 陪玩保证金充值
                if ($order->target_id <= 0) {
                    throw new Exception('陪玩ID不能为空');
                }
                $accompany = Accompany::where('id', $order->target_id)
                    ->where('user_id', $order->user_id)
                    ->lock(true)
                    ->find();
                if (!$accompany) {
                    throw new Exception('陪玩信息不存在');
                }

                $oldDepositStatus = (string)($accompany->deposit_status ?? 'unpaid');

                $before = (float)$accompany->deposit;
                $after = bcadd((string)$before, (string)$order->amount, 2);
                $accompany->deposit = $after;
                
                // 更新保证金状态：根据实际金额判断
                $requiredAmount = (float)get_sys_config('deposit_accompany_amount', 'deposit', false, 0);
                if ($after >= $requiredAmount) {
                    $accompany->deposit_status = 'paid';
                } elseif ($after > 0) {
                    $accompany->deposit_status = 'insufficient';
                } else {
                    $accompany->deposit_status = 'unpaid';
                }
                $accompany->save();

                $depositNotifyAfterCommit = [
                    'user_id' => (int)$order->user_id,
                    'target_type' => 'accompany',
                    'target_id' => (int)$order->target_id,
                    'old' => $oldDepositStatus,
                    'new' => (string)($accompany->deposit_status ?? 'unpaid'),
                    'before' => (float)$before,
                    'after' => (float)$after,
                ];

                // 记录保证金变动
                DepositLog::create([
                    'user_id' => $order->user_id,
                    'target_type' => 'accompany',
                    'target_id' => $order->target_id,
                    'type' => 'pay',
                    'amount' => $order->amount,
                    'before' => $before,
                    'after' => $after,
                    'relation_id' => $order->id,
                    'memo' => '保证金充值：' . $orderNo,
                ]);
            } elseif ($rechargeType === 'deposit_club') {
                // 俱乐部保证金充值
                if ($order->target_id <= 0) {
                    throw new Exception('俱乐部ID不能为空');
                }
                $club = Club::where('id', $order->target_id)
                    ->where('user_id', $order->user_id)
                    ->lock(true)
                    ->find();
                if (!$club) {
                    throw new Exception('俱乐部信息不存在');
                }

                $oldClubDepositStatus = (string)($club->deposit_status ?? 'unpaid');

                $before = (float)$club->deposit;
                $after = bcadd((string)$before, (string)$order->amount, 2);
                $club->deposit = $after;
                
                // 更新保证金状态：根据实际金额判断
                $requiredAmount = (float)get_sys_config('deposit_club_amount', 'deposit', false, 0);
                if ($after >= $requiredAmount) {
                    $club->deposit_status = 'paid';
                } elseif ($after > 0) {
                    $club->deposit_status = 'insufficient';
                } else {
                    $club->deposit_status = 'unpaid';
                }
                $club->save();

                $depositNotifyAfterCommit = [
                    'user_id' => (int)$order->user_id,
                    'target_type' => 'club',
                    'target_id' => (int)$order->target_id,
                    'old' => $oldClubDepositStatus,
                    'new' => (string)($club->deposit_status ?? 'unpaid'),
                    'before' => (float)$before,
                    'after' => (float)$after,
                ];

                // 记录保证金变动
                DepositLog::create([
                    'user_id' => $order->user_id,
                    'target_type' => 'club',
                    'target_id' => $order->target_id,
                    'type' => 'pay',
                    'amount' => $order->amount,
                    'before' => $before,
                    'after' => $after,
                    'relation_id' => $order->id,
                    'memo' => '保证金充值：' . $orderNo,
                ]);
            }

            // 更新订单状态
            $order->pay_status = 'paid';
            $order->pay_time = time();
            $order->save();

            Db::commit();

            if ($depositNotifyAfterCommit !== null) {
                self::notifyUserDepositStatusChanged(
                    $depositNotifyAfterCommit['user_id'],
                    $depositNotifyAfterCommit['target_type'],
                    $depositNotifyAfterCommit['target_id'],
                    $depositNotifyAfterCommit['old'],
                    $depositNotifyAfterCommit['new'],
                    $depositNotifyAfterCommit['before'],
                    $depositNotifyAfterCommit['after'],
                    ''
                );
            }

            return true;
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('处理充值订单支付成功失败：' . $e->getMessage(), [
                'order_no' => $orderNo,
                'error' => $e->getMessage(),
            ]);
            throw new Exception('处理充值订单失败：' . $e->getMessage());
        }
    }

    /**
     * 管理保证金（用于投诉管理等场景，支持增加或减少）
     * @param string $targetType 目标类型:accompany=陪玩,club=俱乐部
     * @param int $targetId 目标ID
     * @param float $amount 变动金额（正数为增加，负数为减少）
     * @param string $memo 备注
     * @param int $relationId 关联ID（如投诉ID）
     * @return array 返回操作结果，包含当前保证金、最大金额等信息
     * @throws Exception
     */
    public function manageDeposit(string $targetType, int $targetId, float $amount, string $memo = '', int $relationId = 0): array
    {
        if (!in_array($targetType, ['accompany', 'club'])) {
            throw new Exception('目标类型错误');
        }

        if ($targetId <= 0) {
            throw new Exception('目标ID不能为空');
        }

        if ($amount == 0) {
            throw new Exception('变动金额不能为0');
        }

        Db::startTrans();
        try {
            $requiredAmount = 0;
            $before = 0;
            $after = 0;
            $logType = '';
            $logAmount = 0;
            /** @var array{user_id:int,target_type:string,target_id:int,old:string,new:string}|null $depositStatusNotify */
            $depositStatusNotify = null;

            if ($targetType === 'accompany') {
                $target = Accompany::where('id', $targetId)
                    ->lock(true)
                    ->find();
                if (!$target) {
                    throw new Exception('陪玩信息不存在');
                }

                $oldDepositStatusForNotify = (string)($target->deposit_status ?? 'unpaid');

                $requiredAmount = (float)get_sys_config('deposit_accompany_amount', 'deposit', false, 0);
                $before = (float)$target->deposit;

                // 如果是减少，检查保证金是否足够
                if ($amount < 0 && $before < abs($amount)) {
                    throw new Exception('保证金不足，当前保证金：' . $before . '，需要扣除：' . abs($amount));
                }

                $after = bcadd((string)$before, (string)$amount, 2);
                if ($after < 0) {
                    $after = 0;
                }
                $target->deposit = $after;

                // 更新保证金状态
                if ($after <= 0) {
                    $target->deposit_status = 'unpaid';
                } elseif ($after < $requiredAmount) {
                    $target->deposit_status = 'insufficient';
                } else {
                    $target->deposit_status = 'paid';
                }
                $target->save();

                $depositStatusNotify = [
                    'user_id' => (int)$target->user_id,
                    'target_type' => 'accompany',
                    'target_id' => $targetId,
                    'old' => $oldDepositStatusForNotify,
                    'new' => (string)($target->deposit_status ?? 'unpaid'),
                ];

                // 记录类型和金额
                $logType = $amount > 0 ? 'pay' : 'deduct';
                $logAmount = $amount;

                // 记录保证金变动
                DepositLog::create([
                    'user_id' => $target->user_id,
                    'target_type' => 'accompany',
                    'target_id' => $targetId,
                    'type' => $logType,
                    'amount' => $logAmount,
                    'before' => $before,
                    'after' => $after,
                    'relation_id' => $relationId,
                    'memo' => $memo ?: ($amount > 0 ? '增加保证金' : '扣除保证金'),
                ]);
            } elseif ($targetType === 'club') {
                $target = Club::where('id', $targetId)
                    ->lock(true)
                    ->find();
                if (!$target) {
                    throw new Exception('俱乐部信息不存在');
                }

                $oldDepositStatusForNotify = (string)($target->deposit_status ?? 'unpaid');

                $requiredAmount = (float)get_sys_config('deposit_club_amount', 'deposit', false, 0);
                $before = (float)$target->deposit;

                // 如果是减少，检查保证金是否足够
                if ($amount < 0 && $before < abs($amount)) {
                    throw new Exception('保证金不足，当前保证金：' . $before . '，需要扣除：' . abs($amount));
                }

                $after = bcadd((string)$before, (string)$amount, 2);
                if ($after < 0) {
                    $after = 0;
                }
                $target->deposit = $after;

                // 更新保证金状态
                if ($after <= 0) {
                    $target->deposit_status = 'unpaid';
                } elseif ($after < $requiredAmount) {
                    $target->deposit_status = 'insufficient';
                } else {
                    $target->deposit_status = 'paid';
                }
                $target->save();

                $depositStatusNotify = [
                    'user_id' => (int)$target->user_id,
                    'target_type' => 'club',
                    'target_id' => $targetId,
                    'old' => $oldDepositStatusForNotify,
                    'new' => (string)($target->deposit_status ?? 'unpaid'),
                ];

                // 记录类型和金额
                $logType = $amount > 0 ? 'pay' : 'deduct';
                $logAmount = $amount;

                // 记录保证金变动
                DepositLog::create([
                    'user_id' => $target->user_id,
                    'target_type' => 'club',
                    'target_id' => $targetId,
                    'type' => $logType,
                    'amount' => $logAmount,
                    'before' => $before,
                    'after' => $after,
                    'relation_id' => $relationId,
                    'memo' => $memo ?: ($amount > 0 ? '增加保证金' : '扣除保证金'),
                ]);
            }

            Db::commit();

            if ($depositStatusNotify !== null) {
                self::notifyUserDepositStatusChanged(
                    $depositStatusNotify['user_id'],
                    $depositStatusNotify['target_type'],
                    $depositStatusNotify['target_id'],
                    $depositStatusNotify['old'],
                    $depositStatusNotify['new'],
                    $before,
                    $after,
                    $memo
                );
            }

            return [
                'before' => $before,
                'after' => $after,
                'required_amount' => $requiredAmount,
                'deposit_status' => $target->deposit_status ?? 'unpaid',
            ];
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('管理保证金失败：' . $e->getMessage(), [
                'target_type' => $targetType,
                'target_id' => $targetId,
                'amount' => $amount,
                'error' => $e->getMessage(),
            ]);
            throw new Exception('管理保证金失败：' . $e->getMessage());
        }
    }

    /**
     * 扣除保证金（保留原方法以兼容，内部调用manageDeposit）
     * @param string $targetType 目标类型:accompany=陪玩,club=俱乐部
     * @param int $targetId 目标ID
     * @param float $amount 扣除金额
     * @param string $memo 备注
     * @param int $relationId 关联ID（如投诉ID）
     * @return bool
     * @throws Exception
     */
    public function deductDeposit(string $targetType, int $targetId, float $amount, string $memo = '', int $relationId = 0): bool
    {
        $this->manageDeposit($targetType, $targetId, -$amount, $memo, $relationId);
        return true;
    }

    /**
     * 自动取消超时的未支付订单（所有订单类型）
     * @return array
     */
    public function autoCancelExpiredUnpaidOrders(): array
    {
        // 获取配置的自动关闭时间（分钟）
        $autoCloseTime = (int)get_sys_config('order_auto_close_time', 'order', true);
        
        // 如果配置为0，表示不自动关闭
        if ($autoCloseTime <= 0) {
            return [
                'count' => 0,
                'order_ids' => [],
            ];
        }

        // 计算过期时间戳（当前时间 - 配置的分钟数 * 60秒）
        $expireTime = time() - ($autoCloseTime * 60);

        $canceledIds = [];
        $canceledCount = 0;

        // 1. 处理陪玩订单
        $accompanyOrders = \app\admin\model\accompany\Order::where('pay_status', 'unpaid')
            ->where('create_time', '<', $expireTime)
            ->select();

        foreach ($accompanyOrders as $order) {
            try {
                Db::startTrans();
                
                // 重新锁定订单
                $order = \app\admin\model\accompany\Order::lock(true)->find($order->id);
                if (!$order || $order->pay_status !== 'unpaid') {
                    Db::rollback();
                    continue;
                }

                // 更新订单状态为已取消
                $order->pay_status = 'cancelled';
                $order->order_status = 'cancelled';
                $order->cancel_time = time();
                $order->cancel_reason = '系统自动取消：订单未在规定时间内支付';
                $order->save();

                Db::commit();
                $canceledIds[] = $order->id;
                $canceledCount++;
            } catch (Throwable $e) {
                Db::rollback();
                Log::error('自动取消陪玩订单失败', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // 2. 处理充值订单
        $rechargeOrders = RechargeOrder::where('pay_status', 'unpaid')
            ->where('create_time', '<', $expireTime)
            ->select();

        foreach ($rechargeOrders as $order) {
            try {
                Db::startTrans();
                
                // 重新锁定订单
                $order = RechargeOrder::lock(true)->find($order->id);
                if (!$order || $order->pay_status !== 'unpaid') {
                    Db::rollback();
                    continue;
                }

                // 更新订单状态为已取消
                $order->pay_status = 'cancelled';
                $order->save();

                Db::commit();
                $canceledIds[] = $order->id;
                $canceledCount++;
            } catch (Throwable $e) {
                Db::rollback();
                Log::error('自动取消充值订单失败', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'count' => $canceledCount,
            'order_ids' => $canceledIds,
        ];
    }

    /**
     * 校验支付网关异步通知中的金额与充值订单是否一致（已支付订单直接视为通过，避免重复通知误判）
     *
     * @param string $orderNo     商户订单号
     * @param string $channel     alipay|wechat
     * @param array  $notifyArray 支付宝为 callback 解析后的数组；微信为含解密后 resource 的数组
     */
    public static function rechargeCallbackAmountOk(string $orderNo, string $channel, array $notifyArray): bool
    {
        $notifyArray = json_decode(json_encode($notifyArray, JSON_UNESCAPED_UNICODE), true) ?: [];

        $order = RechargeOrder::where('order_no', $orderNo)->find();
        if (!$order) {
            return false;
        }
        if (($order->pay_status ?? '') === 'paid') {
            return true;
        }
        $expected = sprintf('%.2f', (float)$order->amount);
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
                return false;
            }
            $amountBlock = $resource['amount'] ?? null;
            if (!is_array($amountBlock)) {
                return false;
            }
            $cents = $amountBlock['total'] ?? $amountBlock['payer_total'] ?? null;
            if ($cents === null) {
                return false;
            }
            $expectedCents = (int)round((float)$order->amount * 100);

            return (int)$cents === $expectedCents;
        }

        return false;
    }

    /**
     * 用户端获取 H5 收银台跳转信息（配置来自 ba_config 分组 recharge_h5）
     *
     * @return array{h5_jump_url:string, wap_url_configured:bool, tips:string}
     * @throws Exception
     */
    public function getH5JumpLinkPayload(): array
    {
        $s = self::getRechargeH5DbSettings();
        if ($s['jump_url'] === '') {
            throw new Exception('未配置 H5 充值跳转链接：请在后台系统配置中「recharge_h5」分组填写 recharge_h5_jump_url');
        }

        return [
            'h5_jump_url' => $s['jump_url'],
            'wap_url_configured' => $s['wap_url'] !== '' && str_starts_with($s['wap_url'], 'https://'),
            'tips' => '支付结果以服务端异步通知为准，请勿仅依赖支付完成回跳页判断。',
        ];
    }

    /**
     * 从 ba_config（get_sys_config group=recharge_h5）读取 H5 相关配置
     *
     * @return array{jump_url:string, wap_url:string, wap_name:string, alipay_return_url:string, alipay_quit_url:string}
     */
    private static function getRechargeH5DbSettings(): array
    {
        try {
            $raw = get_sys_config('', 'recharge_h5', true);
        } catch (Throwable $e) {
            Log::error('读取 recharge_h5 系统配置失败：' . $e->getMessage());
            $raw = [];
        }
        if (!is_array($raw)) {
            $raw = [];
        }

        return [
            'jump_url' => trim((string)($raw['recharge_h5_jump_url'] ?? '')),
            'wap_url' => trim((string)($raw['recharge_h5_wap_url'] ?? '')),
            'wap_name' => trim((string)($raw['recharge_h5_wap_name'] ?? '')),
            'alipay_return_url' => trim((string)($raw['recharge_h5_alipay_return_url'] ?? '')),
            'alipay_quit_url' => trim((string)($raw['recharge_h5_alipay_quit_url'] ?? '')),
        ];
    }

    /**
     * @return array{return_url:string, quit_url:string}
     */
    private static function getRechargeH5AlipayUrls(): array
    {
        $cfg = self::getRechargeH5DbSettings();
        $returnUrl = $cfg['alipay_return_url'];
        $quitUrl = $cfg['alipay_quit_url'];
        if ($quitUrl === '') {
            $quitUrl = $returnUrl;
        }
        if ($quitUrl === '') {
            $wap = $cfg['wap_url'];
            if ($wap !== '') {
                $quitUrl = $wap;
                if ($returnUrl === '') {
                    $returnUrl = $wap;
                }
            }
        }
        if ($quitUrl === '') {
            throw new Exception('未配置支付宝 H5 退出地址：请在后台「recharge_h5」分组配置 recharge_h5_alipay_quit_url、recharge_h5_alipay_return_url 或 recharge_h5_wap_url');
        }

        return ['return_url' => $returnUrl, 'quit_url' => $quitUrl];
    }

    /**
     * @return array{wap_url:string, wap_name:string}
     */
    private static function getRechargeH5WechatScene(): array
    {
        $cfg = self::getRechargeH5DbSettings();
        $wapUrl = $cfg['wap_url'];
        $wapName = $cfg['wap_name'];
        if ($wapUrl === '' || !str_starts_with($wapUrl, 'https://')) {
            throw new Exception('未配置有效的微信 H5 recharge_h5_wap_url：需以 https 开头且与微信商户平台报备一致（后台系统配置 recharge_h5 分组）');
        }
        if ($wapName === '') {
            $wapName = '在线充值';
        }
        if (mb_strlen($wapName) > 64) {
            $wapName = mb_substr($wapName, 0, 64);
        }

        return ['wap_url' => $wapUrl, 'wap_name' => $wapName];
    }
}
