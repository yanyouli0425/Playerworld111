<?php

namespace app\admin\controller\accompany;

use Throwable;
use think\facade\Db;
use app\common\controller\Backend;
use app\admin\model\accompany\ClubMember as ClubMemberModel;
use app\admin\model\merchant\Club as ClubModel;
use app\common\service\GoEasyMessageService;

/**
 * 陪玩俱乐部成员管理
 */
class ClubMember extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var ClubMemberModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['user.nickname', 'user.mobile', 'merchant.club_name'];

    protected array|string $defaultSortField = 'create_time,desc';

    protected array $withJoinTable = ['user', 'merchant'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'avatar', 'mobile'],
        'merchant' => ['id', 'club_name', 'nickname'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new ClubMemberModel();
    }

    /**
     * 远程下拉：携带 merchant_id 时仅返回该俱乐部已入驻成员
     * @throws Throwable
     */
    public function queryBuilder(): array
    {
        [$where, $alias, $limit, $order] = parent::queryBuilder();
        $mid = (int)$this->request->param('merchant_id', 0);
        if ($mid > 0) {
            $modelTable = strtolower($this->model->getTable());
            $ta = $alias[$modelTable] ?? '';
            if ($ta !== '') {
                $where[] = [$ta . '.merchant_id', '=', $mid];
            }
        }

        return [$where, $alias, $limit, $order];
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

            /** @var list<array{user_id:int,merchant_id:int}> $clubApplyPassNotifies */
            $clubApplyPassNotifies = [];

            Db::startTrans();
            try {
                $now = time();
                foreach ($ids as $id) {
                    $record = $this->model->where('id', $id)
                        ->where('apply_status', 'pending')
                        ->lock(true)
                        ->find();

                    if (!$record) {
                        continue;
                    }

                    // 检查该用户是否已有其他俱乐部
                    $existActive = $this->model->where('user_id', $record->user_id)
                        ->where('member_status', 'active')
                        ->where('id', '<>', $id)
                        ->find();

                    if ($existActive) {
                        throw new \Exception("用户ID:{$record->user_id} 已在其他俱乐部中");
                    }

                    // 更新申请状态
                    $record->apply_status = 'pass';
                    $record->audit_time = $now;
                    $record->member_status = 'active';
                    $record->join_time = $now;
                    $record->save();

                    // 更新用户的club_id
                    \app\common\model\User::where('id', $record->user_id)->update(['club_id' => $record->merchant_id]);

                    $clubApplyPassNotifies[] = [
                        'user_id' => (int)$record->user_id,
                        'merchant_id' => (int)$record->merchant_id,
                    ];
                }

                Db::commit();
            } catch (Throwable $e) {
                Db::rollback();
                $this->error('审核失败：' . $e->getMessage());
            }

            foreach ($clubApplyPassNotifies as $n) {
                try {
                    $club = ClubModel::find($n['merchant_id']);
                    $name = $club ? (string)($club->club_name ?: '俱乐部') : '俱乐部';
                    GoEasyMessageService::notifyUserOrderChannelSimple(
                        $n['user_id'],
                        'club_member_joined',
                        '俱乐部通知',
                        '您已成功加入「' . $name . '」。',
                        ['merchant_id' => $n['merchant_id']]
                    );
                } catch (Throwable $e) {
                    \think\facade\Log::error('俱乐部申请通过GoEasy通知失败：' . $e->getMessage(), $n);
                }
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

            $ids = explode(',', $ids);

            /** @var list<array{user_id:int,merchant_id:int}> $clubApplyRejectNotifies */
            $clubApplyRejectNotifies = [];

            Db::startTrans();
            try {
                $now = time();
                foreach ($ids as $id) {
                    $record = $this->model->where('id', $id)
                        ->where('apply_status', 'pending')
                        ->lock(true)
                        ->find();

                    if (!$record) {
                        continue;
                    }

                    $record->apply_status = 'reject';
                    $record->audit_time = $now;
                    $record->audit_remark = $auditRemark;
                    $record->save();

                    $clubApplyRejectNotifies[] = [
                        'user_id' => (int)$record->user_id,
                        'merchant_id' => (int)$record->merchant_id,
                    ];
                }

                Db::commit();
            } catch (Throwable $e) {
                Db::rollback();
                $this->error('审核失败：' . $e->getMessage());
            }

            foreach ($clubApplyRejectNotifies as $n) {
                try {
                    $club = ClubModel::find($n['merchant_id']);
                    $name = $club ? (string)($club->club_name ?: '俱乐部') : '俱乐部';
                    GoEasyMessageService::notifyUserOrderChannelSimple(
                        $n['user_id'],
                        'club_apply_reject',
                        '俱乐部通知',
                        '您加入「' . $name . '」的申请未通过。原因：' . mb_substr((string)$auditRemark, 0, 200),
                        ['merchant_id' => $n['merchant_id'], 'audit_remark' => $auditRemark]
                    );
                } catch (Throwable $e) {
                    \think\facade\Log::error('俱乐部申请拒绝GoEasy通知失败：' . $e->getMessage(), $n);
                }
            }

            $this->success('审核成功');
        }
    }

    /**
     * 踢出成员
     * @throws Throwable
     */
    public function kick(): void
    {
        if ($this->request->isPost()) {
            $ids = $this->request->post('ids', '');
            $leaveReason = $this->request->post('leave_reason', '管理员踢出');

            if (empty($ids)) {
                $this->error('请选择要踢出的成员');
            }

            $ids = explode(',', $ids);

            /** @var list<array{user_id:int,merchant_id:int,leave_reason:string}> $kickNotifies */
            $kickNotifies = [];

            Db::startTrans();
            try {
                $now = time();
                foreach ($ids as $id) {
                    $record = $this->model->where('id', $id)
                        ->where('member_status', 'active')
                        ->lock(true)
                        ->find();

                    if (!$record) {
                        continue;
                    }

                    $record->member_status = 'kicked';
                    $record->leave_time = $now;
                    $record->leave_reason = $leaveReason;
                    $record->save();

                    // 清除用户的club_id
                    \app\common\model\User::where('id', $record->user_id)->update(['club_id' => 0]);

                    $kickNotifies[] = [
                        'user_id' => (int)$record->user_id,
                        'merchant_id' => (int)$record->merchant_id,
                        'leave_reason' => (string)$leaveReason,
                    ];
                }

                Db::commit();
            } catch (Throwable $e) {
                Db::rollback();
                $this->error('踢出失败：' . $e->getMessage());
            }

            foreach ($kickNotifies as $n) {
                try {
                    $club = ClubModel::find($n['merchant_id']);
                    $name = $club ? (string)($club->club_name ?: '俱乐部') : '俱乐部';
                    GoEasyMessageService::notifyUserOrderChannelSimple(
                        $n['user_id'],
                        'club_member_kicked',
                        '俱乐部通知',
                        '您已被移出「' . $name . '」。原因：' . mb_substr($n['leave_reason'], 0, 200),
                        ['merchant_id' => $n['merchant_id'], 'leave_reason' => $n['leave_reason']]
                    );
                } catch (Throwable $e) {
                    \think\facade\Log::error('俱乐部踢出GoEasy通知失败：' . $e->getMessage(), $n);
                }
            }

            $this->success('踢出成功');
        }
    }
}
