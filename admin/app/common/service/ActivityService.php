<?php

namespace app\common\service;

use Exception;
use think\facade\Db;
use think\facade\Log;
use app\admin\model\activity\Activity;
use app\admin\model\activity\ActivityReward;
use app\admin\model\activity\ActivityRegistration;
use app\admin\model\coupon\Coupon as CouponTemplate;
use app\common\model\User;

/**
 * 活动服务层
 */
class ActivityService
{
    /**
     * 执行开奖（定时任务调用）
     * @return array 开奖结果统计
     */
    public function runDraw(): array
    {
        $result = [
            'total' => 0,
            'success' => 0,
            'failed' => 0,
            'activities' => [],
        ];

        // 获取配置的开奖时间
        $drawTime = get_sys_config('activity_draw_time', 'activity', false, '20:00:00');
        $now = time();
        $todayDrawTime = strtotime(date('Y-m-d') . ' ' . $drawTime);

        // 如果当前时间还没到今天的开奖时间，则不执行
        if ($now < $todayDrawTime) {
            return $result;
        }

        // 查询所有已结束且未开奖的活动（排除普通活动）
        $activities = Activity::where('end_time', '<=', $now)
            ->where('is_drawn', 0)
            ->where('type', '<>', 'normal')
            ->where('status', 'enable')
            ->select();

        $result['total'] = count($activities);

        foreach ($activities as $activity) {
            try {
                $this->drawActivity($activity->id);
                $result['success']++;
                $result['activities'][] = [
                    'id' => $activity->id,
                    'title' => $activity->title,
                    'status' => 'success',
                ];
            } catch (Exception $e) {
                $result['failed']++;
                $result['activities'][] = [
                    'id' => $activity->id,
                    'title' => $activity->title,
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                ];
                Log::error('活动开奖失败', [
                    'activity_id' => $activity->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $result;
    }

    /**
     * 执行单个活动开奖
     * @param int $activityId 活动ID
     * @throws Exception
     */
    public function drawActivity(int $activityId): void
    {
        Db::startTrans();
        try {
            // 获取活动并加锁
            $activity = Activity::where('id', $activityId)->lock(true)->find();
            if (!$activity) {
                throw new Exception('活动不存在');
            }

            if ($activity->is_drawn == 1) {
                throw new Exception('活动已开奖');
            }

            if ($activity->type == 'normal') {
                throw new Exception('普通活动无需开奖');
            }

            // 获取奖励列表（按权重排序）
            $rewards = ActivityReward::where('activity_id', $activityId)
                ->order('weigh', 'desc')
                ->select();

            if ($rewards->isEmpty()) {
                // 没有奖励，直接标记为已开奖
                $activity->is_drawn = 1;
                $activity->draw_time = time();
                $activity->save();
                Db::commit();
                return;
            }

            // 获取所有报名用户
            $registrations = ActivityRegistration::where('activity_id', $activityId)
                ->order('create_time', 'asc')
                ->select();

            if ($registrations->isEmpty()) {
                // 没有报名用户，直接标记为已开奖
                $activity->is_drawn = 1;
                $activity->draw_time = time();
                $activity->save();
                Db::commit();
                return;
            }

            if ($activity->type == 'lottery') {
                // 抽奖活动：随机抽取
                $this->drawLottery($registrations->toArray(), $rewards->toArray());
            } else {
                // 百分百中奖：按报名时间顺序分配
                $this->drawGuaranteed($registrations->toArray(), $rewards->toArray());
            }

            // 更新活动状态
            $activity->is_drawn = 1;
            $activity->draw_time = time();
            $activity->save();

            Db::commit();
        } catch (Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 抽奖活动开奖逻辑
     * @param array $registrations 报名列表
     * @param array $rewards 奖励列表
     */
    private function drawLottery(array $registrations, array $rewards): void
    {
        // 计算总中奖名额
        $totalWinners = 0;
        foreach ($rewards as $reward) {
            $totalWinners += $reward['reward_quantity'];
        }

        // 随机打乱报名列表
        shuffle($registrations);

        // 取前N个作为中奖者
        $winners = array_slice($registrations, 0, $totalWinners);

        // 分配奖品
        $winnerIndex = 0;
        foreach ($rewards as $reward) {
            $grantedCount = 0;
            for ($i = 0; $i < $reward['reward_quantity'] && $winnerIndex < count($winners); $i++) {
                $registration = $winners[$winnerIndex];
                $this->assignReward($registration['id'], $reward);
                $grantedCount++;
                $winnerIndex++;
            }

            // 更新已发放数量
            ActivityReward::where('id', $reward['id'])->update(['granted_count' => $grantedCount]);
        }
    }

    /**
     * 百分百中奖活动开奖逻辑
     * @param array $registrations 报名列表（已按时间排序）
     * @param array $rewards 奖励列表（已按权重排序）
     */
    private function drawGuaranteed(array $registrations, array $rewards): void
    {
        $rewardIndex = 0;
        $rewardGranted = [];

        foreach ($rewards as $index => $reward) {
            $rewardGranted[$index] = 0;
        }

        foreach ($registrations as $registration) {
            // 找到还有剩余的奖品
            while ($rewardIndex < count($rewards)) {
                $reward = $rewards[$rewardIndex];
                if ($rewardGranted[$rewardIndex] < $reward['reward_quantity']) {
                    // 分配奖品
                    $this->assignReward($registration['id'], $reward);
                    $rewardGranted[$rewardIndex]++;
                    break;
                }
                $rewardIndex++;
            }

            // 所有奖品都已分配完毕
            if ($rewardIndex >= count($rewards)) {
                break;
            }
        }

        // 更新各奖品的已发放数量
        foreach ($rewards as $index => $reward) {
            ActivityReward::where('id', $reward['id'])->update(['granted_count' => $rewardGranted[$index]]);
        }
    }

    /**
     * 分配奖品给用户
     * @param int $registrationId 报名ID
     * @param array $reward 奖励信息
     */
    private function assignReward(int $registrationId, array $reward): void
    {
        $rewardName = $reward['reward_name'];
        if (empty($rewardName)) {
            switch ($reward['reward_type']) {
                case 'score':
                    $rewardName = $reward['reward_value'] . '积分';
                    break;
                case 'diamond':
                    $rewardName = $reward['reward_value'] . '钻石';
                    break;
                case 'coupon':
                    $tpl = CouponTemplate::find((int)($reward['reward_value'] ?? 0));
                    $rewardName = $tpl ? $tpl->name : '优惠券';
                    break;
                default:
                    $rewardName = '奖品';
            }
        }

        ActivityRegistration::where('id', $registrationId)->update([
            'is_winner' => 1,
            'reward_id' => $reward['id'],
            'reward_type' => $reward['reward_type'],
            'reward_name' => $rewardName,
            'reward_value' => $reward['reward_value'],
            'grant_status' => 'pending',
        ]);
    }

    /**
     * 手动标记中奖
     * @param int $registrationId 报名ID
     * @param int $rewardId 奖励ID
     * @throws Exception
     */
    public function markWinner(int $registrationId, int $rewardId): void
    {
        $registration = ActivityRegistration::find($registrationId);
        if (!$registration) {
            throw new Exception('报名记录不存在');
        }

        if ($registration->is_winner == 1) {
            throw new Exception('该用户已中奖');
        }

        $reward = ActivityReward::find($rewardId);
        if (!$reward) {
            throw new Exception('奖励不存在');
        }

        if ($reward->activity_id != $registration->activity_id) {
            throw new Exception('奖励与活动不匹配');
        }

        $this->assignReward($registrationId, $reward->toArray());
    }

    /**
     * 发放奖励
     * @param int $registrationId 报名ID
     * @param string $remark 备注
     * @throws Exception
     */
    public function grantReward(int $registrationId, string $remark = ''): void
    {
        Db::startTrans();
        try {
            $registration = ActivityRegistration::where('id', $registrationId)->lock(true)->find();
            if (!$registration) {
                throw new Exception('报名记录不存在');
            }

            if ($registration->is_winner != 1) {
                throw new Exception('该用户未中奖');
            }

            if ($registration->grant_status == 'success') {
                throw new Exception('奖励已发放');
            }

            $user = User::where('id', $registration->user_id)->lock(true)->find();
            if (!$user) {
                throw new Exception('用户不存在');
            }

            // 根据奖励类型发放
            switch ($registration->reward_type) {
                case 'score':
                    // 发放积分
                    $user->score = bcadd($user->score, $registration->reward_value, 0);
                    $user->save();

                    // 记录积分日志
                    \app\common\model\UserScoreLog::create([
                        'user_id' => $user->id,
                        'score' => $registration->reward_value,
                        'before' => bcsub($user->score, $registration->reward_value, 0),
                        'after' => $user->score,
                        'memo' => '活动中奖奖励：' . $registration->reward_name,
                    ]);
                    break;

                case 'diamond':
                    // 发放钻石
                    $user->money = bcadd($user->money, $registration->reward_value, 2);
                    $user->save();

                    // 记录钻石日志
                    \app\common\model\UserMoneyLog::create([
                        'user_id' => $user->id,
                        'money' => $registration->reward_value,
                        'before' => bcsub($user->money, $registration->reward_value, 2),
                        'after' => $user->money,
                        'memo' => '活动中奖奖励：' . $registration->reward_name,
                    ]);
                    break;

                case 'gift':
                    // 线下礼物，仅标记状态
                    break;

                case 'coupon':
                    (new CouponService())->grantCouponByTemplateId((int)$user->id, (int)$registration->reward_value);
                    break;
            }

            // 更新发放状态
            $registration->grant_status = 'success';
            $registration->grant_time = time();
            $registration->grant_remark = $remark ?: '管理员发放';
            $registration->save();

            Db::commit();

            GoEasyMessageService::notifyCouponActivityRewardSuccess(
                (int)$registration->user_id,
                (string)$registration->reward_name
            );
        } catch (Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 检查用户是否满足参与条件
     * @param int $userId 用户ID
     * @param Activity $activity 活动
     * @return bool
     * @throws Exception
     */
    public function checkParticipation(int $userId, Activity $activity): bool
    {
        switch ($activity->participation_type) {
            case 'direct':
                return true;

            case 'post_tag':
                if ($activity->participation_tag_id <= 0) {
                    return true;
                }
                $postCount = \app\admin\model\post\Post::where('user_id', $userId)
                    ->where('tag_id', $activity->participation_tag_id)
                    ->where('status', 'enable')
                    ->count();
                if ($postCount <= 0) {
                    throw new Exception('您需要先发布指定标签的帖子才能参与该活动');
                }
                return true;

            case 'post_view':
                if ($activity->participation_view_count <= 0) {
                    return true;
                }
                $post = \app\admin\model\post\Post::where('user_id', $userId)
                    ->where('view_count', '>=', $activity->participation_view_count)
                    ->where('status', 'enable')
                    ->find();
                if (!$post) {
                    throw new Exception('您需要先发布达到指定浏览量的帖子才能参与该活动');
                }
                return true;

            default:
                return true;
        }
    }

    /**
     * 用户报名活动
     * @param int $userId 用户ID
     * @param int $activityId 活动ID
     * @param string $name 姓名
     * @param string $mobile 手机号
     * @return int 报名ID
     * @throws Exception
     */
    public function register(int $userId, int $activityId, string $name, string $mobile): int
    {
        $activity = Activity::where('id', $activityId)
            ->where('status', 'enable')
            ->find();

        if (!$activity) {
            throw new Exception('活动不存在或已禁用');
        }

        $now = time();
        if ($activity->start_time > $now) {
            throw new Exception('活动尚未开始');
        }
        if ($activity->end_time < $now) {
            throw new Exception('活动已结束');
        }

        // 检查是否已报名
        $existing = ActivityRegistration::where('activity_id', $activityId)
            ->where('user_id', $userId)
            ->find();

        if ($existing) {
            throw new Exception('您已报名该活动');
        }

        // 检查参与条件
        $this->checkParticipation($userId, $activity);

        // 创建报名记录
        $registration = ActivityRegistration::create([
            'activity_id' => $activityId,
            'user_id' => $userId,
            'name' => $name,
            'mobile' => $mobile,
            'is_winner' => 0,
            'reward_id' => 0,
            'reward_type' => '',
            'reward_name' => '',
            'reward_value' => 0,
            'grant_status' => 'pending',
        ]);

        return $registration->id;
    }

    /**
     * 发帖时自动报名活动（根据标签匹配）
     * 当用户发布帖子时调用此方法，检查是否有需要该标签的活动
     * @param int $userId 用户ID
     * @param int $tagId 帖子标签ID
     * @return array 自动报名的活动ID列表
     */
    public function autoRegisterByPostTag(int $userId, int $tagId): array
    {
        $registeredActivityIds = [];
        $now = time();

        try {
            // 查询需要该标签的进行中活动
            $activities = Activity::where('participation_type', 'post_tag')
                ->where('participation_tag_id', $tagId)
                ->where('status', 'enable')
                ->where('start_time', '<=', $now)
                ->where('end_time', '>=', $now)
                ->select();

            if ($activities->isEmpty()) {
                return $registeredActivityIds;
            }

            // 获取用户信息
            $user = User::find($userId);
            if (!$user) {
                return $registeredActivityIds;
            }

            foreach ($activities as $activity) {
                try {
                    // 检查是否已报名
                    $existing = ActivityRegistration::where('activity_id', $activity->id)
                        ->where('user_id', $userId)
                        ->find();

                    if ($existing) {
                        continue;
                    }

                    // 自动报名
                    ActivityRegistration::create([
                        'activity_id' => $activity->id,
                        'user_id' => $userId,
                        'name' => $user->nickname ?: $user->username,
                        'mobile' => $user->mobile ?: '',
                        'is_winner' => 0,
                        'reward_id' => 0,
                        'reward_type' => '',
                        'reward_name' => '',
                        'reward_value' => 0,
                        'grant_status' => 'pending',
                    ]);

                    $registeredActivityIds[] = $activity->id;

                    Log::info('用户自动报名活动（发布标签帖子）', [
                        'user_id' => $userId,
                        'activity_id' => $activity->id,
                        'tag_id' => $tagId,
                    ]);
                } catch (Exception $e) {
                    Log::error('用户自动报名活动失败', [
                        'user_id' => $userId,
                        'activity_id' => $activity->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        } catch (Exception $e) {
            Log::error('查询标签匹配活动失败', [
                'user_id' => $userId,
                'tag_id' => $tagId,
                'error' => $e->getMessage(),
            ]);
        }

        return $registeredActivityIds;
    }

    /**
     * 帖子浏览量达标时自动报名活动
     * 当帖子浏览量更新时调用此方法，检查是否达到活动要求
     * @param int $userId 用户ID（帖子作者）
     * @param int $viewCount 帖子浏览量
     * @return array 自动报名的活动ID列表
     */
    public function autoRegisterByPostView(int $userId, int $viewCount): array
    {
        $registeredActivityIds = [];
        $now = time();

        try {
            // 查询浏览量要求的进行中活动
            $activities = Activity::where('participation_type', 'post_view')
                ->where('participation_view_count', '<=', $viewCount)
                ->where('participation_view_count', '>', 0)
                ->where('status', 'enable')
                ->where('start_time', '<=', $now)
                ->where('end_time', '>=', $now)
                ->select();

            if ($activities->isEmpty()) {
                return $registeredActivityIds;
            }

            // 获取用户信息
            $user = User::find($userId);
            if (!$user) {
                return $registeredActivityIds;
            }

            foreach ($activities as $activity) {
                try {
                    // 检查是否已报名
                    $existing = ActivityRegistration::where('activity_id', $activity->id)
                        ->where('user_id', $userId)
                        ->find();

                    if ($existing) {
                        continue;
                    }

                    // 自动报名
                    ActivityRegistration::create([
                        'activity_id' => $activity->id,
                        'user_id' => $userId,
                        'name' => $user->nickname ?: $user->username,
                        'mobile' => $user->mobile ?: '',
                        'is_winner' => 0,
                        'reward_id' => 0,
                        'reward_type' => '',
                        'reward_name' => '',
                        'reward_value' => 0,
                        'grant_status' => 'pending',
                    ]);

                    $registeredActivityIds[] = $activity->id;

                    Log::info('用户自动报名活动（帖子浏览量达标）', [
                        'user_id' => $userId,
                        'activity_id' => $activity->id,
                        'view_count' => $viewCount,
                    ]);
                } catch (Exception $e) {
                    Log::error('用户自动报名活动失败', [
                        'user_id' => $userId,
                        'activity_id' => $activity->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        } catch (Exception $e) {
            Log::error('查询浏览量匹配活动失败', [
                'user_id' => $userId,
                'view_count' => $viewCount,
                'error' => $e->getMessage(),
            ]);
        }

        return $registeredActivityIds;
    }
}
