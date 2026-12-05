<?php

namespace app\admin\controller\accompany;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\accompany\Accompany as AccompanyModel;
use app\common\service\AccompanyService;
use app\common\service\UserProfileService;
use app\common\service\HomeFeatureService;

/**
 * 陪玩管理
 */
class Accompany extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var AccompanyModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['mobile', 'email'];

    protected array|string $defaultSortField = 'id,desc';

    protected array $withJoinTable = ['user', 'type', 'game', 'defaultLevel'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'mobile'],
        'type' => ['id', 'name'],
        'game' => ['id', 'name'],
        'defaultLevel' => ['id', 'level_name'],
    ];

    protected AccompanyService $accompanyService;
    protected UserProfileService $userProfileService;

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new AccompanyModel();
        $this->accompanyService = new AccompanyService();
        $this->userProfileService = new UserProfileService();
    }

    /**
     * 设置/取消"热门陪玩"(最多3个)
     * @throws Throwable
     */
    public function setHot(): void
    {
        $id    = (int)$this->request->param('id', 0);
        $value = (int)$this->request->param('value', 0);
        if ($id <= 0) {
            $this->error('陪玩ID不能为空');
        }

        try {
            (new HomeFeatureService())->toggleAccompanyHot($id, $value);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success(__('Update successful'));
    }

    /**
     * 审核通过
     * @throws Throwable
     */
    public function auditPass(): void
    {
        $ids = $this->request->post('ids', '');
        if (!$ids) {
            $this->error(__('Parameter %s can not be empty', ['ids']));
        }

        $ids = explode(',', $ids);
        $this->model->startTrans();
        try {
            foreach ($ids as $id) {
                $row = $this->model->find($id);
                if (!$row) {
                    continue;
                }

                $row->audit_status = 'pass';
                $row->audit_time = time();
                $row->save();

                // 同步生日到用户表（如果陪玩记录有生日）
                try {
                    if ($row->birthday) {
                        $birthdayDate = date('Y-m-d', $row->birthday);
                        \app\common\model\User::where('id', $row->user_id)
                            ->update(['birthday' => $birthdayDate]);
                    }
                } catch (\Exception $e) {
                    // 如果同步生日失败，记录日志但不影响审核通过
                    \think\facade\Log::error('陪玩审核通过后同步生日到用户表失败：' . $e->getMessage());
                }

                // 同步更新用户身份标识
                try {
                    $this->userProfileService->syncUserIdentity($row->user_id, true, null);
                } catch (\Exception $e) {
                    // 如果更新身份标识失败，记录日志但不影响审核通过
                    \think\facade\Log::error('陪玩审核通过后更新用户身份标识失败：' . $e->getMessage());
                }

                // 审核通过后，自动为选择的游戏创建认证记录（状态为pass）
                try {
                    $this->accompanyService->createGameAuthAfterAuditPass($row->id);
                } catch (\Exception $e) {
                    // 如果创建游戏认证失败，记录日志但不影响审核通过
                    \think\facade\Log::error('陪玩审核通过后创建游戏认证失败：' . $e->getMessage());
                }
            }
            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            $this->error($e->getMessage());
        }

        $this->success(__('Update successful'));
    }

    /**
     * 审核拒绝
     * @throws Throwable
     */
    public function auditReject(): void
    {
        $ids = $this->request->post('ids', '');
        $remark = $this->request->post('remark', '');
        
        if (!$ids) {
            $this->error(__('Parameter %s can not be empty', ['ids']));
        }

        $ids = explode(',', $ids);
        $this->model->startTrans();
        try {
            foreach ($ids as $id) {
                $row = $this->model->find($id);
                if (!$row) {
                    continue;
                }

                // 如果之前审核状态是 pass，需要将 is_accompany 设置为 0
                $oldAuditStatus = $row->audit_status;

                $row->audit_status = 'reject';
                $row->audit_remark = $remark;
                $row->audit_time = time();
                $row->save();

                // 如果之前审核通过，现在被拒绝，需要更新用户身份标识
                if ($oldAuditStatus === 'pass') {
                    try {
                        $this->userProfileService->syncUserIdentity($row->user_id, false, null);
                    } catch (\Exception $e) {
                        // 如果更新身份标识失败，记录日志但不影响审核拒绝
                        \think\facade\Log::error('陪玩审核拒绝后更新用户身份标识失败：' . $e->getMessage());
                    }
                }
            }
            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            $this->error($e->getMessage());
        }

        $this->success(__('Update successful'));
    }

    /**
     * 获取保证金信息（用于管理保证金弹窗）
     * @throws Throwable
     */
    public function getDepositInfo(): void
    {
        $id = (int)$this->request->param('id', 0);
        if ($id <= 0) {
            $this->error('陪玩ID不能为空');
        }

        $row = $this->model->find($id);
        if (!$row) {
            $this->error('陪玩信息不存在');
        }

        $currentDeposit = (float)($row->deposit ?? 0);
        $requiredAmount = (float)get_sys_config('deposit_accompany_amount', 'deposit', false, 0);
        $depositStatus = $row->deposit_status ?? 'unpaid';

        $this->success('', [
            'current_deposit' => $currentDeposit,
            'required_amount' => $requiredAmount,
            'deposit_status' => $depositStatus,
        ]);
    }

    /**
     * 管理保证金（增加或减少）
     * @throws Throwable
     */
    public function manageDeposit(): void
    {
        $id = (int)$this->request->post('id', 0);
        $amount = (float)$this->request->post('amount', 0);
        $memo = trim($this->request->post('memo', ''));

        if ($id <= 0) {
            $this->error('陪玩ID不能为空');
        }

        if ($amount == 0) {
            $this->error('变动金额不能为0');
        }

        if (empty($memo)) {
            $this->error('备注不能为空');
        }

        $row = $this->model->find($id);
        if (!$row) {
            $this->error('陪玩信息不存在');
        }

        try {
            $incomeService = new \app\common\service\IncomeService();
            $result = $incomeService->manageDeposit('accompany', $id, $amount, $memo);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $actionText = $amount > 0 ? '增加' : '扣除';
        $this->success($actionText . '保证金成功', $result);
    }
}
