<?php

namespace app\common\service;

use Throwable;
use app\admin\model\consume\Level as ConsumeLevelModel;
use app\admin\model\user\Follow as UserFollowModel;
use app\admin\model\vip\UserVip as UserVipModel;
use app\common\service\InteractionNotificationService;
use app\common\model\InteractionNotification;
use think\facade\Db;
use think\facade\Log;

/**
 * 用户关注服务类
 */
class UserFollowService
{
    /**
     * 检查用户关注状态
     * @param int $followerUserId 关注者用户ID
     * @param int $followedUserId 被关注者用户ID
     * @return bool
     */
    public function checkFollowStatus(int $followerUserId, int $followedUserId): bool
    {
        // 参数验证：用户ID必须大于0，且不能关注自己
        if ($followerUserId <= 0 || $followedUserId <= 0 || $followerUserId === $followedUserId) {
            return false;
        }

        try {
            // 使用Model进行数据库操作，符合项目规范
            return UserFollowModel::where('user_id', $followerUserId)
                ->where('follow_user_id', $followedUserId)
                ->find() ? true : false;
        } catch (\Throwable $e) {
            // 异常处理：记录错误日志，但不影响主流程
            Log::error('检查用户关注状态失败：' . $e->getMessage(), [
                'follower_user_id' => $followerUserId,
                'followed_user_id' => $followedUserId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }

    /**
     * 切换关注状态（关注/取关）
     * @param int $followerUserId 关注者用户ID
     * @param int $followedUserId 被关注者用户ID
     * @return array
     * @throws \Exception
     */
    public function toggleFollow(int $followerUserId, int $followedUserId): array
    {
        // 参数验证
        if ($followerUserId <= 0 || $followedUserId <= 0) {
            throw new \Exception('用户ID不能为空');
        }

        if ($followerUserId === $followedUserId) {
            throw new \Exception('不能对自己进行操作');
        }

        // 检查用户是否存在
        $followerUser = \app\common\model\User::find($followerUserId);
        $followedUser = \app\common\model\User::find($followedUserId);

        if (!$followerUser || !$followedUser) {
            throw new \Exception('用户不存在');
        }

        // 检查当前关注状态
        $isFollowed = $this->checkFollowStatus($followerUserId, $followedUserId);

        if ($isFollowed) {
            // 已关注 -> 执行取关
            $this->unfollowUser($followerUserId, $followedUserId);
            return ['is_followed' => false, 'msg' => '取关成功'];
        } else {
            // 未关注 -> 执行关注
            $this->followUser($followerUserId, $followedUserId);
            return ['is_followed' => true, 'msg' => '关注成功'];
        }
    }

    /**
     * 关注用户
     * @param int $followerUserId 关注者用户ID
     * @param int $followedUserId 被关注者用户ID
     * @return bool
     * @throws \Exception
     */
    public function followUser(int $followerUserId, int $followedUserId): bool
    {
        // 参数验证
        if ($followerUserId <= 0 || $followedUserId <= 0) {
            throw new \Exception('用户ID不能为空');
        }

        if ($followerUserId === $followedUserId) {
            throw new \Exception('不能关注自己');
        }

        // 检查用户是否存在
        $followerUser = \app\common\model\User::find($followerUserId);
        $followedUser = \app\common\model\User::find($followedUserId);

        if (!$followerUser || !$followedUser) {
            throw new \Exception('用户不存在');
        }

        // 检查是否已经关注
        if ($this->checkFollowStatus($followerUserId, $followedUserId)) {
            throw new \Exception('已经关注过该用户');
        }

        Db::startTrans();
        try {
            // 创建关注记录
            UserFollowModel::create([
                'user_id' => $followerUserId,
                'follow_user_id' => $followedUserId,
            ]);

            Db::commit();

            // 创建互动通知
            try {
                $notificationService = new InteractionNotificationService();
                $actor = \app\common\model\User::find($followerUserId);
                $actorName = $actor ? ($actor->nickname ?: '用户') : '用户';
                $notificationService->createNotification(
                    $followerUserId,
                    $followedUserId,
                    InteractionNotification::ACTION_FOLLOW,
                    InteractionNotification::RELATION_USER,
                    $followedUserId,
                    $actorName . '关注了你'
                );
            } catch (Throwable $e) {
                // 通知创建失败不影响关注操作，只记录日志
                Log::error('关注通知创建失败：' . $e->getMessage());
            }

            return true;
        } catch (\Throwable $e) {
            Db::rollback();
            Log::error('关注用户失败：' . $e->getMessage(), [
                'follower_user_id' => $followerUserId,
                'followed_user_id' => $followedUserId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw new \Exception('关注失败，请稍后重试');
        }
    }

    /**
     * 取关用户
     * @param int $followerUserId 关注者用户ID
     * @param int $followedUserId 被关注者用户ID
     * @return bool
     * @throws \Exception
     */
    public function unfollowUser(int $followerUserId, int $followedUserId): bool
    {
        // 参数验证
        if ($followerUserId <= 0 || $followedUserId <= 0) {
            throw new \Exception('用户ID不能为空');
        }

        if ($followerUserId === $followedUserId) {
            throw new \Exception('不能对自己进行取关操作');
        }

        Db::startTrans();
        try {
            // 删除关注记录
            $deleted = UserFollowModel::where('user_id', $followerUserId)
                ->where('follow_user_id', $followedUserId)
                ->delete();

            if ($deleted === 0) {
                throw new \Exception('未关注该用户');
            }

            Db::commit();
            return true;
        } catch (\Throwable $e) {
            Db::rollback();
            Log::error('取关用户失败：' . $e->getMessage(), [
                'follower_user_id' => $followerUserId,
                'followed_user_id' => $followedUserId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw new \Exception('取关失败，请稍后重试');
        }
    }

    /**
     * 获取用户的关注列表
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array
     */
    public function getFollowingList(int $userId, int $page = 1, int $limit = 20): array
    {
        if ($userId <= 0) {
            return ['list' => [], 'total' => 0];
        }

        try {
            $query = UserFollowModel::with(['followedUser'])
                ->where('user_id', $userId)
                ->order('create_time', 'desc');

            $total = $query->count();
            $list = $query->page($page, $limit)->select();

            $result = [];
            foreach ($list as $follow) {
                if ($follow->followedUser) {
                    $user = $follow->followedUser;
                    // 检查是否互相关注
                    $isMutualFollowing = $this->checkFollowStatus($user->id, $userId);
                    $result[] = [
                        'user_id' => $user->id,
                        'nickname' => $user->nickname,
                        'avatar' => $user->avatar,
                        'invite_code' => $user->invite_code ?? '',
                        'gender' => intval($user->gender ?? 0),
                        'gender_text' => $this->getGenderText($user->gender ?? 0),
                        'followed_at' => $follow->create_time,
                        'is_mutual_following' => $isMutualFollowing,
                    ];
                }
            }

            return [
                'list' => $result,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
            ];
        } catch (\Throwable $e) {
            Log::error('获取关注列表失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'page' => $page,
                'limit' => $limit,
                'error' => $e->getMessage(),
            ]);
            return ['list' => [], 'total' => 0];
        }
    }

    /**
     * 获取用户的粉丝列表
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array
     */
    public function getFollowerList(int $userId, int $page = 1, int $limit = 20): array
    {
        if ($userId <= 0) {
            return ['list' => [], 'total' => 0];
        }

        try {
            $query = UserFollowModel::with(['followerUser'])
                ->where('follow_user_id', $userId)
                ->order('create_time', 'desc');

            $total = $query->count();
            $list = $query->page($page, $limit)->select();

            // 提取粉丝ID列表
            $followerIds = [];
            foreach ($list as $follow) {
                if ($follow->user_id) {
                    $followerIds[] = $follow->user_id;
                }
            }

            // 批量查询我关注了哪些粉丝（互相关注）
            $mutualFollowingIds = [];
            if (!empty($followerIds)) {
                $mutualFollowingIds = UserFollowModel::where('user_id', $userId)
                    ->whereIn('follow_user_id', $followerIds)
                    ->column('follow_user_id');
            }

            $result = [];
            foreach ($list as $follow) {
                if ($follow->followerUser) {
                    $user = $follow->followerUser;
                    $result[] = [
                        'user_id' => $user->id,
                        'nickname' => $user->nickname,
                        'avatar' => $user->avatar,
                        'invite_code' => $user->invite_code ?? '',
                        'gender' => intval($user->gender ?? 0),
                        'gender_text' => $this->getGenderText($user->gender ?? 0),
                        'signature' => $user->signature ?? '',
                        'followed_at' => $follow->create_time,
                        'is_mutual_following' => in_array($user->id, $mutualFollowingIds),
                    ];
                }
            }

            return [
                'list' => $result,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
            ];
        } catch (\Throwable $e) {
            Log::error('获取粉丝列表失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'page' => $page,
                'limit' => $limit,
                'error' => $e->getMessage(),
            ]);
            return ['list' => [], 'total' => 0];
        }
    }

    /**
     * 获取用户关注统计
     * @param int $userId 用户ID
     * @return array
     */
    public function getFollowStats(int $userId): array
    {
        if ($userId <= 0) {
            return ['following_count' => 0, 'follower_count' => 0];
        }

        try {
            $followingCount = UserFollowModel::where('user_id', $userId)->count();
            $followerCount = UserFollowModel::where('follow_user_id', $userId)->count();

            return [
                'following_count' => $followingCount,
                'follower_count' => $followerCount,
            ];
        } catch (\Throwable $e) {
            Log::error('获取关注统计失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            return ['following_count' => 0, 'follower_count' => 0];
        }
    }

    /**
     * 获取用户主页信息
     * @param int $userId 用户ID
     * @param int $currentUserId 当前登录用户ID（用于判断是否关注）
     * @return array
     */
    public function getUserProfile(int $userId, int $currentUserId = 0): array
    {
        if ($userId <= 0) {
            return [];
        }

        try {
            // 获取用户基本信息
            $user = \app\common\model\User::find($userId);
            if (!$user) {
                return [];
            }

            // 获取关注统计
            $stats = $this->getFollowStats($userId);

            // 判断是否是陪玩（通过is_accompany字段）
            $isAccompany = isset($user->is_accompany) && $user->is_accompany == 1;

            // 判断当前用户是否关注了该用户
            $isFollowed = false;
            if ($currentUserId > 0 && $currentUserId !== $userId) {
                $isFollowed = $this->checkFollowStatus($currentUserId, $userId);
            }

            $vipPublic = $this->formatPublicVip((new VipService())->getUserVip($userId));
            $consumeInfo = (new UserConsumeLevelService())->getUserConsumeInfo($userId);
            $consumeLevelPublic = $consumeInfo['consume_level'] ?? null;

            return [
                'user_id' => $user->id,
                'nickname' => $user->nickname ?? '',
                'avatar' => $user->avatar ?? '',
                'invite_code' => $user->invite_code ?? '',
                'background_image' => $user->background_image ?? '',
                'accompany_home_background' => $user->accompany_home_background ?? '',
                'following_count' => $stats['following_count'] ?? 0,
                'follower_count' => $stats['follower_count'] ?? 0,
                'is_accompany' => $isAccompany,
                'is_followed' => $isFollowed,
                'vip' => $vipPublic,
                'consume_level' => $consumeLevelPublic,
            ];
        } catch (\Throwable $e) {
            Log::error('获取用户主页信息失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'current_user_id' => $currentUserId,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * 批量获取用户 VIP / 消费等级展示信息（按入参顺序返回，批量查库避免 N+1）
     *
     * @param array<int, int> $userIds 用户 ID 列表
     * @return array<int, array{user_id:int,vip:?array,consume_level:?array}>
     */
    public function getUsersVipConsumeLevel(array $userIds): array
    {
        $orderedIds = [];
        $seen = [];
        foreach ($userIds as $id) {
            $id = (int)$id;
            if ($id <= 0) {
                continue;
            }
            if (!isset($seen[$id])) {
                $seen[$id] = true;
                $orderedIds[] = $id;
            }
        }
        if (empty($orderedIds)) {
            return [];
        }

        $users = \app\common\model\User::whereIn('id', $orderedIds)
            ->field('id,consume_level_id')
            ->select();
        $userMap = [];
        $levelIds = [];
        foreach ($users as $user) {
            $uid = (int)$user->id;
            $userMap[$uid] = $user;
            $clid = (int)($user->consume_level_id ?? 0);
            if ($clid > 0) {
                $levelIds[] = $clid;
            }
        }

        $userVipRows = UserVipModel::whereIn('user_id', $orderedIds)
            ->where('status', 'active')
            ->with(['vip.consumeLevel'])
            ->order('expire_time', 'desc')
            ->select();
        $vipByUserId = [];
        foreach ($userVipRows as $row) {
            $uid = (int)$row->user_id;
            if (!isset($vipByUserId[$uid])) {
                $vipByUserId[$uid] = $row;
                $vipConsumeLevel = $row->vip->consumeLevel ?? null;
                if ($vipConsumeLevel) {
                    $levelIds[] = (int)$vipConsumeLevel->id;
                }
            }
        }

        $levelMap = [];
        $levelIds = array_values(array_unique(array_filter($levelIds)));
        if (!empty($levelIds)) {
            $levels = ConsumeLevelModel::whereIn('id', $levelIds)->select();
            foreach ($levels as $level) {
                $levelMap[(int)$level->id] = $this->formatConsumeLevelPublic($level);
            }
        }

        $list = [];
        foreach ($orderedIds as $userId) {
            $user = $userMap[$userId] ?? null;
            $vipPublic = isset($vipByUserId[$userId])
                ? $this->formatPublicVipFromUserVip($vipByUserId[$userId], $levelMap)
                : null;
            $consumeLevelPublic = null;
            if ($user && (int)($user->consume_level_id ?? 0) > 0) {
                $consumeLevelPublic = $levelMap[(int)$user->consume_level_id] ?? null;
            }
            $list[] = [
                'user_id' => $userId,
                'vip' => $vipPublic,
                'consume_level' => $consumeLevelPublic,
            ];
        }

        return $list;
    }

    /**
     * 从 VipService::getUserVip 全量结果裁剪对外展示字段
     */
    private function formatPublicVip(?array $vipInfo): ?array
    {
        if (!$vipInfo) {
            return null;
        }
        return [
            'id' => (int)($vipInfo['id'] ?? 0),
            'vip_id' => (int)($vipInfo['vip_id'] ?? 0),
            'vip_name' => (string)($vipInfo['vip_name'] ?? ''),
            'is_permanent' => (bool)($vipInfo['is_permanent'] ?? false),
            'consume_level' => $vipInfo['consume_level'] ?? null,
        ];
    }

    /**
     * 从 UserVip 模型组装对外展示 VIP 字段（批量路径，不触发 getUserVip 写库副作用）
     *
     * @param array<int, array<string, mixed>> $levelMap
     */
    private function formatPublicVipFromUserVip(UserVipModel $userVip, array $levelMap): ?array
    {
        $vip = $userVip->vip ?? null;
        $consumeLevel = null;
        if ($vip) {
            $clid = (int)($vip->consume_level_id ?? 0);
            if ($clid > 0 && isset($levelMap[$clid])) {
                $consumeLevel = $levelMap[$clid];
            } elseif ($vip->consumeLevel ?? null) {
                $consumeLevel = $this->formatConsumeLevelPublic($vip->consumeLevel);
            }
        }
        return [
            'id' => (int)$userVip->id,
            'vip_id' => (int)$userVip->vip_id,
            'vip_name' => (string)($vip->name ?? ''),
            'is_permanent' => true,
            'consume_level' => $consumeLevel,
        ];
    }

    /**
     * 消费等级对外展示字段
     */
    private function formatConsumeLevelPublic($level): ?array
    {
        if (!$level) {
            return null;
        }
        if (is_array($level)) {
            return [
                'id' => (int)($level['id'] ?? 0),
                'name' => (string)($level['name'] ?? ''),
                'min_consumed_diamonds' => (int)($level['min_consumed_diamonds'] ?? 0),
            ];
        }
        return [
            'id' => (int)$level->id,
            'name' => (string)$level->name,
            'min_consumed_diamonds' => (int)$level->min_consumed_diamonds,
        ];
    }

    /**
     * 获取性别文本
     * @param int $gender 性别值
     * @return string
     */
    private function getGenderText(int $gender): string
    {
        $genderMap = [
            0 => '未知',
            1 => '男',
            2 => '女',
        ];
        return $genderMap[$gender] ?? '未知';
    }
}