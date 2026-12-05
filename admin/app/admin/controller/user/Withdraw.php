<?php

namespace app\admin\controller\user;

use app\common\controller\Backend;
use app\common\service\IncomeService;
use app\admin\model\user\Withdraw as WithdrawModel;
use Throwable;

/**
 * 用户提现管理
 */
class Withdraw extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var WithdrawModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['memo'];

    protected array|string $defaultSortField = 'create_time,desc';

    protected array $withJoinTable = ['user', 'paymentAccount', 'accompany', 'club'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'mobile'],
        'paymentAccount' => ['id', 'type', 'account', 'real_name'],
        'accompany' => ['id', 'user_id'],
        'club' => ['id', 'club_name', 'user_id'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new WithdrawModel();
    }

    /**
     * 审核通过
     * @throws Throwable
     */
    public function auditPass(): void
    {
        if ($this->request->isPost()) {
            $ids = $this->request->post('ids', '');

            if (empty($ids)) {
                $this->error('请选择要审核的记录');
            }

            $ids = explode(',', $ids);
            $now = time();

            try {
                $this->model->startTrans();
                foreach ($ids as $id) {
                    $withdraw = $this->model->find($id);
                    if (!$withdraw) {
                        continue;
                    }
                    if ($withdraw->status !== 'pending') {
                        continue;
                    }

                    // 收益提现：在审核通过时扣除收益（按钻石计），提现记录金额按现金（元）存储
                    if ($withdraw->withdraw_type === 'income') {
                        $user = \app\common\model\User::where('id', $withdraw->user_id)->lock(true)->find();
                        if (!$user) {
                            throw new \Exception('用户不存在');
                        }

                        // 根据提现记录金额（元）反推本次对应的钻石数量：钻石 = 金额 * 比例
                        $diamondCashRatio = (int)(get_sys_config('diamond_cash_ratio') ?: 10);
                        if ($diamondCashRatio <= 0) {
                            $diamondCashRatio = 10;
                        }
                        $diamondAmount = (float)bcmul((string)$withdraw->amount, (string)$diamondCashRatio, 2);

                        $incomeAmount = isset($user->income_amount) ? (float)$user->income_amount : 0;
                        if ($incomeAmount < $diamondAmount) {
                            throw new \Exception('用户收益金额不足，无法审核通过');
                        }

                        $before = $incomeAmount;
                        $after = bcsub((string)$incomeAmount, (string)$diamondAmount, 2);
                        $user->income_amount = $after;
                        $user->save();

                        // 记录收益变动（按钻石计）
                        \app\admin\model\user\IncomeLog::create([
                            'user_id' => $withdraw->user_id,
                            'type' => 'withdraw',
                            'amount' => -$diamondAmount, // 负数表示支出
                            'before' => $before,
                            'after' => $after,
                            'relation_id' => $withdraw->id,
                            'memo' => '收益提现审核通过',
                        ]);
                    }

                    $withdraw->status = 'pass';
                    $withdraw->audit_time = $now;
                    $withdraw->save();
                }
                $this->model->commit();
            } catch (Throwable $e) {
                $this->model->rollback();
                $this->error('审核失败：' . $e->getMessage());
            }

            $this->success('审核成功');
        }
    }

    /**
     * 审核拒绝
     * @throws Throwable
     */
    public function auditReject(): void
    {
        if ($this->request->isPost()) {
            $ids = $this->request->post('ids', '');
            $auditRemark = $this->request->post('audit_remark', '');

            if (empty($ids)) {
                $this->error('请选择要审核的记录');
            }

            if (empty($auditRemark)) {
                $this->error('请填写审核备注');
            }

            $ids = explode(',', $ids);
            $now = time();

            try {
                $this->model->startTrans();
                /** @var list<array{user_id:int,target_type:string,target_id:int,old:string,new:string,before:float,after:float,memo:string}> $depositNotifies */
                $depositNotifies = [];
                foreach ($ids as $id) {
                    $withdraw = $this->model->find($id);
                    if (!$withdraw) {
                        continue;
                    }
                    if ($withdraw->status !== 'pending') {
                        continue;
                    }
                    
                    // 如果是保证金提现被拒绝，需要退回保证金
                    if ($withdraw->withdraw_type === 'deposit' && $withdraw->target_id > 0) {
                        if ($withdraw->target_type === 'accompany') {
                            $target = \app\admin\model\accompany\Accompany::where('id', $withdraw->target_id)
                                ->lock(true)
                                ->find();
                            if ($target) {
                                $oldDepositStatus = (string)($target->deposit_status ?? 'unpaid');
                                $before = (float)$target->deposit;
                                $after = bcadd((string)$before, (string)$withdraw->amount, 2);
                                $target->deposit = $after;
                                // 更新保证金状态
                                $requiredAmount = get_sys_config('deposit_accompany_amount', 'deposit', false, 0);
                                if ($after >= $requiredAmount) {
                                    $target->deposit_status = 'paid';
                                } elseif ($after > 0) {
                                    $target->deposit_status = 'insufficient';
                                }
                                $target->save();

                                $depositNotifies[] = [
                                    'user_id' => (int)$withdraw->user_id,
                                    'target_type' => 'accompany',
                                    'target_id' => (int)$withdraw->target_id,
                                    'old' => $oldDepositStatus,
                                    'new' => (string)($target->deposit_status ?? 'unpaid'),
                                    'before' => $before,
                                    'after' => $after,
                                    'memo' => '提现审核拒绝退回',
                                ];

                                // 记录保证金变动
                                \app\admin\model\deposit\DepositLog::create([
                                    'user_id' => $withdraw->user_id,
                                    'target_type' => 'accompany',
                                    'target_id' => $withdraw->target_id,
                                    'type' => 'refund',
                                    'amount' => $withdraw->amount,
                                    'before' => $before,
                                    'after' => $after,
                                    'relation_id' => $withdraw->id,
                                    'memo' => '提现审核拒绝，退回保证金：' . $auditRemark,
                                ]);
                            }
                        } elseif ($withdraw->target_type === 'club') {
                            $target = \app\admin\model\merchant\Club::where('id', $withdraw->target_id)
                                ->lock(true)
                                ->find();
                            if ($target) {
                                $oldDepositStatus = (string)($target->deposit_status ?? 'unpaid');
                                $before = (float)$target->deposit;
                                $after = bcadd((string)$before, (string)$withdraw->amount, 2);
                                $target->deposit = $after;
                                // 更新保证金状态
                                $requiredAmount = get_sys_config('deposit_club_amount', 'deposit', false, 0);
                                if ($after >= $requiredAmount) {
                                    $target->deposit_status = 'paid';
                                } elseif ($after > 0) {
                                    $target->deposit_status = 'insufficient';
                                }
                                $target->save();

                                $depositNotifies[] = [
                                    'user_id' => (int)$withdraw->user_id,
                                    'target_type' => 'club',
                                    'target_id' => (int)$withdraw->target_id,
                                    'old' => $oldDepositStatus,
                                    'new' => (string)($target->deposit_status ?? 'unpaid'),
                                    'before' => $before,
                                    'after' => $after,
                                    'memo' => '提现审核拒绝退回',
                                ];

                                // 记录保证金变动
                                \app\admin\model\deposit\DepositLog::create([
                                    'user_id' => $withdraw->user_id,
                                    'target_type' => 'club',
                                    'target_id' => $withdraw->target_id,
                                    'type' => 'refund',
                                    'amount' => $withdraw->amount,
                                    'before' => $before,
                                    'after' => $after,
                                    'relation_id' => $withdraw->id,
                                    'memo' => '提现审核拒绝，退回保证金：' . $auditRemark,
                                ]);
                            }
                        }
                    }
                    // 收益提现被拒绝：无需退回，因为申请时未扣款

                    $withdraw->status = 'reject';
                    $withdraw->audit_remark = $auditRemark;
                    $withdraw->audit_time = $now;
                    $withdraw->save();
                }
                $this->model->commit();

                foreach ($depositNotifies as $n) {
                    try {
                        IncomeService::notifyUserDepositStatusChanged(
                            $n['user_id'],
                            $n['target_type'],
                            $n['target_id'],
                            $n['old'],
                            $n['new'],
                            $n['before'],
                            $n['after'],
                            $n['memo']
                        );
                    } catch (Throwable $e) {
                        \think\facade\Log::error('提现拒绝退回保证金GoEasy通知失败：' . $e->getMessage(), $n);
                    }
                }
            } catch (Throwable $e) {
                $this->model->rollback();
                $this->error('审核失败：' . $e->getMessage());
            }

            $this->success('审核成功');
        }
    }

    /**
     * 标记已打款
     * @throws Throwable
     */
    public function markPaid(): void
    {
        if ($this->request->isPost()) {
            $ids = $this->request->post('ids', '');

            if (empty($ids)) {
                $this->error('请选择要标记的记录');
            }

            $ids = explode(',', $ids);
            $now = time();

            try {
                $this->model->startTrans();
                foreach ($ids as $id) {
                    $withdraw = $this->model->find($id);
                    if (!$withdraw) {
                        continue;
                    }
                    if ($withdraw->status !== 'pass') {
                        continue;
                    }
                    $withdraw->status = 'paid';
                    $withdraw->pay_time = $now;
                    $withdraw->save();
                }
                $this->model->commit();
            } catch (Throwable $e) {
                $this->model->rollback();
                $this->error('标记失败：' . $e->getMessage());
            }

            $this->success('标记成功');
        }
    }
}
