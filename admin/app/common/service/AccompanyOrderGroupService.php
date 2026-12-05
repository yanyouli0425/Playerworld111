<?php

namespace app\common\service;

use app\admin\model\accompany\Order;
use app\admin\model\accompany\OrderChatMember;
use app\admin\model\accompany\OrderParticipant;
use app\common\model\User;
use think\facade\Db;
use think\facade\Log;
use Throwable;

/**
 * 多陪玩订单群聊服务（基于 fan-out 私聊模拟群聊）
 *
 * 设计思路：
 * - 群聊关系全部存在本系统的 chat_group_id / OrderChatMember 表里
 * - 实际下发依然走 GoEasy 私聊，每条消息 payload 携带 group_id，由前端按 group_id 聚合到同一会话窗口
 * - 这样可以避免直接依赖 GoEasy 原生群聊（前端/后端均无完整接入）
 */
class AccompanyOrderGroupService
{
    /**
     * 为多陪玩订单创建群聊：写主订单 chat_group_id、写群成员、推送「群聊已创建」消息
     *
     * @return string 群聊 ID（写入主订单 chat_group_id 字段）
     */
    public function createForOrder(Order $order): string
    {
        if ((int)$order->is_multi_accompany !== 1) {
            return (string)($order->chat_group_id ?? '');
        }

        $groupId = (string)$order->chat_group_id;
        if ($groupId === '') {
            $groupId = 'accompany_g_' . (int)$order->id . '_' . substr(bin2hex(random_bytes(4)), 0, 6);
        }

        $now = time();
        Db::startTrans();
        try {
            $order->chat_group_id = $groupId;
            $order->save();

            $buyerGoEasyId = GoEasyMessageService::endUserGoEasyId((int)$order->user_id);
            $this->upsertMember($groupId, (int)$order->id, $buyerGoEasyId, 'buyer', $now);

            $participants = OrderParticipant::where('order_id', $order->id)
                ->whereNotIn('status', ['declined', 'refunded'])
                ->select();
            foreach ($participants as $p) {
                $goeasyId = GoEasyMessageService::endUserGoEasyId((int)$p->accompany_user_id);
                $this->upsertMember($groupId, (int)$order->id, $goeasyId, 'accompany', $now);
            }
            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('创建陪玩订单群聊失败：' . $e->getMessage(), [
                'order_id' => $order->id,
            ]);
            throw $e;
        }

        try {
            $members = $this->collectActiveMembers($groupId);
            (new GoEasyMessageService())->sendAccompanyGroupMessage(
                $groupId,
                $members,
                [
                    'scene' => GoEasyMessageService::SCENE_ACCOMPANY_GROUP_CREATED,
                    'order_id' => (int)$order->id,
                    'order_no' => (string)$order->order_no,
                    'text' => '订单 #' . $order->order_no . ' 群聊已创建',
                    'notify_time' => $now,
                ]
            );
        } catch (Throwable $e) {
            Log::error('陪玩订单群聊创建消息下发失败：' . $e->getMessage(), [
                'order_id' => $order->id,
                'group_id' => $groupId,
            ]);
        }

        return $groupId;
    }

    /**
     * 标记某陪玩从订单群聊中移除 + 推送系统消息
     *
     * @param string $reason 移除原因(用于消息文案)
     */
    public function removeMember(int $orderId, int $accompanyUserId, string $reason = ''): void
    {
        $order = Order::find($orderId);
        if (!$order || (int)$order->is_multi_accompany !== 1) {
            return;
        }
        $groupId = (string)$order->chat_group_id;
        if ($groupId === '') {
            return;
        }
        $goeasyId = GoEasyMessageService::endUserGoEasyId($accompanyUserId);
        OrderChatMember::where('order_id', $orderId)
            ->where('goeasy_id', $goeasyId)
            ->update([
                'status' => 'removed',
                'removed_time' => time(),
            ]);

        try {
            $user = User::find($accompanyUserId);
            $nickname = $user ? (string)($user->nickname ?? '') : '';
            $text = ($nickname !== '' ? $nickname : '陪玩') . ' 已退出群聊';
            if ($reason !== '') {
                $text .= '（' . $reason . '）';
            }
            $members = $this->collectActiveMembers($groupId);
            // 也通知被移除者本人「您已退出群聊」
            $members[] = ['id' => $goeasyId, 'data' => ['avatar' => '', 'name' => $nickname]];
            (new GoEasyMessageService())->sendAccompanyGroupMessage(
                $groupId,
                $members,
                [
                    'scene' => GoEasyMessageService::SCENE_ACCOMPANY_GROUP_MEMBER_REMOVED,
                    'order_id' => $orderId,
                    'order_no' => (string)$order->order_no,
                    'accompany_user_id' => $accompanyUserId,
                    'text' => $text,
                    'notify_time' => time(),
                ]
            );
        } catch (Throwable $e) {
            Log::error('陪玩订单群聊移除成员消息下发失败：' . $e->getMessage(), [
                'order_id' => $orderId,
                'accompany_user_id' => $accompanyUserId,
            ]);
        }
    }

    /**
     * 关闭订单群聊：标记所有成员 removed，并推送「群聊已关闭」
     */
    public function closeGroup(int $orderId, string $reason = ''): void
    {
        $order = Order::find($orderId);
        if (!$order || (int)$order->is_multi_accompany !== 1) {
            return;
        }
        $groupId = (string)$order->chat_group_id;
        if ($groupId === '') {
            return;
        }
        $members = $this->collectActiveMembers($groupId);

        OrderChatMember::where('order_id', $orderId)
            ->where('status', 'active')
            ->update([
                'status' => 'removed',
                'removed_time' => time(),
            ]);

        if (empty($members)) {
            return;
        }
        try {
            $text = '订单群聊已关闭';
            if ($reason !== '') {
                $text .= '（' . $reason . '）';
            }
            (new GoEasyMessageService())->sendAccompanyGroupMessage(
                $groupId,
                $members,
                [
                    'scene' => GoEasyMessageService::SCENE_ACCOMPANY_GROUP_CLOSED,
                    'order_id' => $orderId,
                    'order_no' => (string)$order->order_no,
                    'text' => $text,
                    'notify_time' => time(),
                ]
            );
        } catch (Throwable $e) {
            Log::error('陪玩订单群聊关闭消息下发失败：' . $e->getMessage(), [
                'order_id' => $orderId,
            ]);
        }
    }

    /**
     * 向某订单群聊广播一条消息（要求订单已是多陪玩订单）
     *
     * @param array<string, mixed> $extraPayload 合并进 payload，必须含 scene、text
     */
    public function broadcast(Order $order, array $extraPayload): void
    {
        if ((int)$order->is_multi_accompany !== 1) {
            return;
        }
        $groupId = (string)$order->chat_group_id;
        if ($groupId === '') {
            return;
        }
        $members = $this->collectActiveMembers($groupId);
        if (empty($members)) {
            return;
        }
        $payload = array_merge([
            'order_id' => (int)$order->id,
            'order_no' => (string)$order->order_no,
            'notify_time' => time(),
        ], $extraPayload);

        try {
            (new GoEasyMessageService())->sendAccompanyGroupMessage(
                $groupId,
                $members,
                $payload
            );
        } catch (Throwable $e) {
            Log::error('陪玩订单群聊广播失败：' . $e->getMessage(), [
                'order_id' => $order->id,
                'scene' => $extraPayload['scene'] ?? '',
            ]);
        }
    }

    /**
     * 获取群聊当前活跃成员列表，附带展示用昵称/头像
     *
     * 返回项同时提供两种结构:
     * - id/data: 原有结构,供 GoEasyMessageService::sendAccompanyGroupMessage fan-out 接收方使用
     * - user_id/role/avatar/nickname: 扁平字段,供 payload.member_avatars 注入使用
     *
     * @return array<int, array{
     *   id:string,
     *   data:array{avatar:string,name:string},
     *   user_id:int,
     *   role:string,
     *   avatar:string,
     *   nickname:string
     * }>
     */
    private function collectActiveMembers(string $groupId): array
    {
        $rows = OrderChatMember::where('group_id', $groupId)
            ->where('status', 'active')
            ->select();
        if ($rows->isEmpty()) {
            return [];
        }
        // 收集 user_id 用以批量取昵称
        $userIds = [];
        $items = [];
        foreach ($rows as $row) {
            $goeasyId = (string)$row->goeasy_id;
            $items[] = $row;
            if (ctype_digit($goeasyId)) {
                $userIds[] = (int)$goeasyId;
            }
        }
        $userMap = [];
        if (!empty($userIds)) {
            $users = User::whereIn('id', array_values(array_unique($userIds)))->select();
            foreach ($users as $u) {
                $userMap[(int)$u->id] = $u;
            }
        }

        $result = [];
        foreach ($items as $row) {
            $goeasyId = (string)$row->goeasy_id;
            $avatar = '';
            $name = '';
            $userId = ctype_digit($goeasyId) ? (int)$goeasyId : 0;
            if ($userId > 0 && isset($userMap[$userId])) {
                $u = $userMap[$userId];
                $avatar = (string)($u->avatar ?? '');
                $name = (string)($u->nickname ?? '');
            }
            $result[] = [
                'id'       => $goeasyId,
                'data'     => ['avatar' => $avatar, 'name' => $name],
                // 扁平字段:供 GoEasyMessageService 拼 payload.member_avatars 直接使用
                'user_id'  => $userId,
                'role'     => (string)$row->role,
                'avatar'   => $avatar,
                'nickname' => $name,
            ];
        }
        return $result;
    }

    /**
     * 写入/激活一条成员记录（同 group_id + goeasy_id 唯一）
     */
    private function upsertMember(string $groupId, int $orderId, string $goeasyId, string $role, int $now): void
    {
        $exists = OrderChatMember::where('group_id', $groupId)
            ->where('goeasy_id', $goeasyId)
            ->find();
        if ($exists) {
            if ($exists->status !== 'active') {
                $exists->status = 'active';
                $exists->removed_time = 0;
                $exists->save();
            }
            return;
        }
        OrderChatMember::create([
            'order_id' => $orderId,
            'group_id' => $groupId,
            'goeasy_id' => $goeasyId,
            'role' => $role,
            'status' => 'active',
            'removed_time' => 0,
            'create_time' => $now,
        ]);
    }
}
