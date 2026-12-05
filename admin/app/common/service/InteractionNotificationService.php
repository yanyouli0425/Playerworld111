<?php

namespace app\common\service;

use Throwable;
use think\facade\Db;
use app\common\model\InteractionNotification;
use app\common\model\User;
use app\common\service\GoEasyQueueService;

/**
 * 互动通知服务类
 */
class InteractionNotificationService
{
    /**
     * 创建互动通知
     * @param int $actorId 操作人ID
     * @param int $notifyUserId 被通知人ID
     * @param string $actionType 操作类型:like=点赞,collect=收藏,follow=关注
     * @param string $relationType 关联类型:post=帖子
     * @param int $relationId 关联ID(如帖子ID等)
     * @param string $description 描述
     * @return int 通知ID
     * @throws Throwable
     */
    public function createNotification(
        int $actorId,
        int $notifyUserId,
        string $actionType,
        string $relationType,
        int $relationId,
        string $description
    ): int {
        // 不能给自己发通知
        if ($actorId === $notifyUserId) {
            return 0;
        }

        // 创建通知记录
        $notification = InteractionNotification::create([
            'actor_id' => $actorId,
            'notify_user_id' => $notifyUserId,
            'action_type' => $actionType,
            'relation_type' => $relationType,
            'relation_id' => $relationId,
            'description' => $description,
            'is_read' => 0,
        ]);

        // 将通知任务加入队列
        try {
            $this->pushNotificationToQueue($notification->id, $actorId, $notifyUserId, $actionType);
        } catch (Throwable $e) {
            // 入队失败不影响通知创建，只记录日志
            \think\facade\Log::error('互动通知入队失败：' . $e->getMessage());
        }

        return $notification->id;
    }

    /**
     * 将通知任务加入队列
     * @param int $notificationId 通知ID
     * @param int $actorId 操作人ID
     * @param int $notifyUserId 被通知人ID
     * @param string $actionType 操作类型
     * @return void
     * @throws Throwable
     */
    private function pushNotificationToQueue(
        int $notificationId,
        int $actorId,
        int $notifyUserId,
        string $actionType
    ): void {
        // 获取操作人信息
        $actor = User::where('id', $actorId)
            ->field('id,nickname,avatar')
            ->find();

        if (!$actor) {
            return;
        }

        // 获取被通知人信息
        $notifyUser = User::where('id', $notifyUserId)
            ->field('id,nickname,avatar')
            ->find();

        if (!$notifyUser) {
            return;
        }

        // 构建通知数据
        $interactionData = [
            'notification_id' => $notificationId,
            'actor_id' => $actorId,
            'actor_name' => $actor->nickname ?? '用户',
            'actor_avatar' => $actor->avatar ?? '',
        ];

        // 构建通知内容
        $notification = [
            'title' => '互动通知',
            'body' => $actor->nickname . ' ' . $this->getActionDescription($actionType),
        ];

        // 加入队列
        $queueService = new GoEasyQueueService();
        $queueService->push(
            GoEasyQueueService::TYPE_INTERACTION,
            [
                'receiver_id' => $notifyUserId,
                'receiver_data' => [
                    'avatar' => $notifyUser->avatar ?? '',
                    'name' => $notifyUser->nickname ?? '用户',
                ],
                'interaction_data' => $interactionData,
                'notification' => $notification,
            ]
        );
    }

    /**
     * 获取操作描述
     * @param string $actionType 操作类型
     * @return string
     */
    private function getActionDescription(string $actionType): string
    {
        $descriptions = [
            InteractionNotification::ACTION_LIKE => '赞了你的帖子',
            InteractionNotification::ACTION_COLLECT => '收藏了你的帖子',
            InteractionNotification::ACTION_FOLLOW => '关注了你',
        ];

        return $descriptions[$actionType] ?? '与你互动';
    }

    /**
     * 获取通知列表
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @param int $isRead 是否已读（0=未读,1=已读,null=全部）
     * @return array
     * @throws Throwable
     */
    public function getNotificationList(int $userId, int $page = 1, int $limit = 20, ?int $isRead = null): array
    {
        $query = InteractionNotification::where('notify_user_id', $userId)
            ->with(['actor' => function ($query) {
                $query->field('id,nickname,avatar');
            }])
            ->order('create_time', 'desc');

        // 筛选已读状态
        if ($isRead !== null) {
            $query->where('is_read', $isRead);
        }

        $list = $query->paginate([
            'page' => $page,
            'list_rows' => $limit,
        ])->toArray();

        // 处理返回数据
        foreach ($list['data'] as &$item) {
            $item['actor_name'] = $item['actor']['nickname'] ?? '用户';
            $item['actor_avatar'] = $item['actor']['avatar'] ?? '';
            unset($item['actor']);
        }

        return [
            'list' => $list['data'],
            'total' => $list['total'],
        ];
    }

    /**
     * 标记通知为已读
     * @param int $notificationId 通知ID
     * @param int $userId 用户ID（用于验证权限）
     * @return bool
     * @throws Throwable
     */
    public function markAsRead(int $notificationId, int $userId): bool
    {
        $notification = InteractionNotification::where('id', $notificationId)
            ->where('notify_user_id', $userId)
            ->find();

        if (!$notification) {
            throw new \Exception('通知不存在或无权限');
        }

        if ($notification->is_read == 1) {
            return true;
        }

        $notification->is_read = 1;
        $notification->read_time = time();
        return $notification->save();
    }

    /**
     * 批量标记为已读
     * @param int $userId 用户ID
     * @param array $notificationIds 通知ID数组（为空则标记所有）
     * @return int 标记数量
     * @throws Throwable
     */
    public function markAllAsRead(int $userId, array $notificationIds = []): int
    {
        $query = InteractionNotification::where('notify_user_id', $userId)
            ->where('is_read', 0);

        if (!empty($notificationIds)) {
            $query->where('id', 'in', $notificationIds);
        }

        return $query->update([
            'is_read' => 1,
            'read_time' => time(),
        ]);
    }

    /**
     * 获取未读通知数量
     * @param int $userId 用户ID
     * @return int
     * @throws Throwable
     */
    public function getUnreadCount(int $userId): int
    {
        return InteractionNotification::where('notify_user_id', $userId)
            ->where('is_read', 0)
            ->count();
    }
}
