<?php

namespace app\api\controller;

use Throwable;
use think\facade\Db;
use app\common\controller\Frontend;
use app\admin\model\accompany\ClubMember;
use app\merchant\model\Merchant;
use app\common\model\User;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("陪玩俱乐部")]
class AccompanyClub extends Frontend
{
    protected array $noNeedLogin = ['getClubList'];

    /**
     * 获取俱乐部列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取俱乐部列表"),
        Apidoc\Tag("陪玩俱乐部"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/accompanyClub/getClubList"),
        Apidoc\Query(name:"keyword",type: "string",require: false,desc: "搜索关键词"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Returned(name:"list",type: "array",desc: "俱乐部列表",children:[
            ["name" => "id", "type" => "int", "desc" => "俱乐部ID"],
            ["name" => "club_name", "type" => "string", "desc" => "俱乐部名称"],
            ["name" => "logo", "type" => "string", "desc" => "俱乐部Logo"],
            ["name" => "description", "type" => "string", "desc" => "俱乐部描述"],
            ["name" => "member_count", "type" => "int", "desc" => "成员数量"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数"),
    ]
    public function getClubList(): void
    {
        $keyword = $this->request->get('keyword', '');
        $page = max(1, (int)$this->request->get('page', 1));
        $limit = min(50, max(1, (int)$this->request->get('limit', 10)));

        $query = Merchant::where('is_complete', 1)
            ->where('status', 'enable');

        if (!empty($keyword)) {
            $query->whereLike('club_name', "%{$keyword}%");
        }

        $res = $query->field(['id', 'club_name', 'logo', 'description'])
            ->order('id', 'desc')
            ->paginate(['page' => $page, 'list_rows' => $limit]);

        // 批量获取成员数量，避免循环查询
        $merchantIds = array_column($res->items(), 'id');
        $memberCounts = [];
        if (!empty($merchantIds)) {
            $counts = ClubMember::whereIn('merchant_id', $merchantIds)
                ->where('member_status', 'active')
                ->group('merchant_id')
                ->field('merchant_id, COUNT(*) as count')
                ->select();
            foreach ($counts as $count) {
                $memberCounts[$count->merchant_id] = (int)$count->count;
            }
        }

        $list = [];
        foreach ($res->items() as $item) {
            $row = $item->toArray();
            $row['member_count'] = $memberCounts[$item->id] ?? 0;
            $list[] = $row;
        }

        $this->success('', [
            'list' => $list,
            'total' => $res->total(),
        ]);
    }

    /**
     * 获取我的俱乐部状态
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取我的俱乐部状态"),
        Apidoc\Tag("陪玩俱乐部"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/accompanyClub/getMyClubStatus"),
        Apidoc\Returned(name:"status",type: "string",desc: "当前状态:club=已加入俱乐部,pending=待审核申请,rejected=被驳回申请,none=无状态"),
        Apidoc\Returned(name:"data",type: "object",desc: "状态对应的数据(根据status返回不同结构)",children:[
            ["name" => "id", "type" => "int", "desc" => "俱乐部ID"],
            ["name" => "club_name", "type" => "string", "desc" => "俱乐部名称"],
            ["name" => "logo", "type" => "string", "desc" => "俱乐部Logo"],
            ["name" => "join_time", "type" => "string", "desc" => "入驻时间(status=club时返回)"],
            ["name" => "apply_time", "type" => "string", "desc" => "申请时间(status=pending时返回)"],
            ["name" => "audit_remark", "type" => "string", "desc" => "驳回原因(status=rejected时返回)"],
        ]),
    ]
    public function getMyClubStatus(): void
    {
        $userId = $this->auth->id;

        // 检查是否是陪玩
        $user = User::find($userId);
        if (!$user || $user->is_accompany != 1) {
            $this->error('您不是陪玩身份');
        }

        // 查询当前俱乐部、待审核申请和被驳回申请（一次查询）
        $records = ClubMember::with(['merchant'])
            ->where('user_id', $userId)
            ->where(function ($query) {
                $query->where('member_status', 'active')
                    ->whereOr('apply_status', 'pending')
                    ->whereOr('apply_status', 'reject');
            })
            ->select();

        $status = 'none';
        $data = null;

        foreach ($records as $record) {
            if (!$record->merchant) {
                continue;
            }

            // 优先级：club > pending > rejected
            if ($record->member_status === 'active' && $status !== 'club') {
                $status = 'club';
                $data = [
                    'id' => $record->merchant->id,
                    'club_name' => $record->merchant->club_name,
                    'logo' => $record->merchant->logo ?? '',
                    'join_time' => date('Y-m-d H:i:s', $record->join_time),
                ];
            } elseif ($record->apply_status === 'pending' && $status === 'none') {
                $status = 'pending';
                $data = [
                    'id' => $record->merchant_id,
                    'club_name' => $record->merchant->club_name,
                    'logo' => $record->merchant->logo ?? '',
                    'apply_time' => date('Y-m-d H:i:s', $record->apply_time),
                ];
            } elseif ($record->apply_status === 'reject' && $status === 'none') {
                $status = 'rejected';
                $data = [
                    'id' => $record->merchant_id,
                    'club_name' => $record->merchant->club_name,
                    'logo' => $record->merchant->logo ?? '',
                    'audit_remark' => $record->audit_remark ?? '',
                ];
            }
        }

        $this->success('', [
            'status' => $status,
            'data' => $data,
        ]);
    }

    /**
     * 申请入驻俱乐部
     * @throws Throwable
     */
    #[
        Apidoc\Title("申请入驻俱乐部"),
        Apidoc\Tag("陪玩俱乐部"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/accompanyClub/apply"),
        Apidoc\Param(name:"merchant_id",type: "int",require: true,desc: "俱乐部ID"),
        Apidoc\Param(name:"apply_remark",type: "string",require: false,desc: "申请备注/自我介绍"),
    ]
    public function apply(): void
    {
        $userId = $this->auth->id;
        $merchantId = (int)$this->request->post('merchant_id', 0);
        $applyRemark = $this->request->post('apply_remark', '');

        if ($merchantId <= 0) {
            $this->error('请选择俱乐部');
        }

        // 检查是否是陪玩
        $user = User::find($userId);
        if (!$user || $user->is_accompany != 1) {
            $this->error('您不是陪玩身份，请先申请成为陪玩');
        }

        // 检查俱乐部是否存在
        $merchant = Merchant::where('id', $merchantId)
            ->where('is_complete', 1)
            ->where('status', 'enable')
            ->find();

        if (!$merchant) {
            $this->error('俱乐部不存在或未开放');
        }

        // 申请备注机审（开关开启时）：命中风险拦截
        if ($applyRemark !== '') {
            $moderation = new \app\common\service\ContentModerationService();
            if ($moderation->isEnabled()) {
                try {
                    $moderation->assertPassOrThrow([$applyRemark]);
                } catch (\Throwable $e) {
                    $this->error($e->getMessage());
                }
            }
        }

        Db::startTrans();
        try {
            // 检查是否已在其他俱乐部或有待审核申请
            $existRecord = ClubMember::where('user_id', $userId)
                ->where(function ($query) {
                    $query->where('member_status', 'active')
                        ->whereOr('apply_status', 'pending');
                })
                ->lock(true)
                ->find();

            if ($existRecord) {
                if ($existRecord->member_status === 'active') {
                    throw new \Exception('您已加入俱乐部，请先退出后再申请');
                }
                if ($existRecord->apply_status === 'pending') {
                    throw new \Exception('您有待审核的申请，请等待审核结果');
                }
            }

            // 查找是否有该俱乐部的历史记录
            $record = ClubMember::where('user_id', $userId)
                ->where('merchant_id', $merchantId)
                ->lock(true)
                ->find();

            $now = time();
            if ($record) {
                // 更新现有记录
                $record->apply_status = 'pending';
                $record->apply_time = $now;
                $record->apply_remark = $applyRemark;
                $record->audit_time = null;
                $record->audit_remark = '';
                $record->member_status = 'none';
                $record->save();
            } else {
                // 创建新记录
                ClubMember::create([
                    'user_id' => $userId,
                    'merchant_id' => $merchantId,
                    'apply_status' => 'pending',
                    'apply_time' => $now,
                    'apply_remark' => $applyRemark,
                    'member_status' => 'none',
                ]);
            }

            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }

        $this->success('申请成功，请等待俱乐部审核');
    }

    /**
     * 取消申请
     * @throws Throwable
     */
    #[
        Apidoc\Title("取消申请"),
        Apidoc\Tag("陪玩俱乐部"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/accompanyClub/cancelApply"),
    ]
    public function cancelApply(): void
    {
        $userId = $this->auth->id;

        Db::startTrans();
        try {
            $record = ClubMember::where('user_id', $userId)
                ->where('apply_status', 'pending')
                ->lock(true)
                ->find();

            if (!$record) {
                throw new \Exception('没有待审核的申请');
            }

            $record->apply_status = 'reject';
            $record->audit_remark = '用户取消申请';
            $record->save();

            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }

        $this->success('取消成功');
    }

    /**
     * 退出俱乐部
     * @throws Throwable
     */
    #[
        Apidoc\Title("退出俱乐部"),
        Apidoc\Tag("陪玩俱乐部"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/accompanyClub/leave"),
        Apidoc\Param(name:"leave_reason",type: "string",require: false,desc: "退出原因",default:"主动退出"),
    ]
    public function leave(): void
    {
        $userId = $this->auth->id;
        $leaveReason = $this->request->post('leave_reason', '主动退出');

        Db::startTrans();
        try {
            $record = ClubMember::where('user_id', $userId)
                ->where('member_status', 'active')
                ->lock(true)
                ->find();

            if (!$record) {
                throw new \Exception('您未加入任何俱乐部');
            }

            $now = time();
            $record->member_status = 'left';
            $record->leave_time = $now;
            $record->leave_reason = $leaveReason;
            $record->save();

            // 清除用户的club_id
            User::where('id', $userId)->update(['club_id' => 0]);

            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }

        $this->success('退出成功');
    }
}
