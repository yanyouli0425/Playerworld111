<?php

namespace app\merchant\controller\clubMember;

use Throwable;
use think\facade\Db;
use app\merchant\controller\Backend;
use app\admin\model\accompany\ClubMember as ClubMemberModel;
use app\admin\model\merchant\Club as ClubModel;
use app\common\service\GoEasyMessageService;

/**
 * 俱乐部成员管理（商家端）
 */
class Member extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var ClubMemberModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['user.nickname', 'user.mobile'];

    protected array|string $defaultSortField = 'join_time,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new ClubMemberModel();
    }

    /**
     * 列表
     * @throws Throwable
     */
    public function index(): void
    {
        if ($this->request->param('select')) {
            $this->select();
        }

        list($where, $alias, $limit, $order) = $this->queryBuilder();

        // 只查询当前俱乐部的正常成员
        $res = $this->model
            ->withJoin(['user' => ['id', 'nickname', 'avatar', 'mobile']])
            ->where('merchant_id', $this->auth->id)
            ->where('member_status', 'active')
            ->where($where)
            ->order($order)
            ->paginate($limit);

        $this->success('', [
            'list' => $res->items(),
            'total' => $res->total(),
            'remark' => '',
        ]);
    }

    /**
     * 踢出成员
     * @throws Throwable
     */
    public function kick(): void
    {
        if ($this->request->isPost()) {
            $ids = $this->request->post('ids', '');
            $leaveReason = $this->request->post('leave_reason', '俱乐部踢出');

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
                        ->where('merchant_id', $this->auth->id)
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
