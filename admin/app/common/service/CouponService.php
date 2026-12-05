<?php

namespace app\common\service;

use app\admin\model\coupon\Coupon;
use app\admin\model\coupon\CouponActivity;
use app\admin\model\coupon\UserCoupon;
use app\admin\model\vip\UserVip as UserVipModel;
use app\admin\model\vip\UserVipOrder as UserVipOrderModel;
use app\common\model\User;
use think\facade\Db;
use Exception;
use Throwable;

class CouponService
{
    /**
     * ba_site_user_coupon 字段存在性缓存
     * @var array<string, bool>
     */
    private static $userCouponColumnCache = [];

    /**
     * 判断用户券表字段是否存在（兼容未执行迁移的库）
     */
    public static function userCouponHasColumn(string $column): bool
    {
        $table = (new UserCoupon())->getTable();
        $cacheKey = $table . ':' . $column;
        if (array_key_exists($cacheKey, self::$userCouponColumnCache)) {
            return self::$userCouponColumnCache[$cacheKey];
        }

        try {
            $tableEscaped = str_replace('`', '``', $table);
            $columnEscaped = str_replace('`', '``', $column);
            $rows = Db::query("SHOW COLUMNS FROM `{$tableEscaped}` LIKE '{$columnEscaped}'");
            self::$userCouponColumnCache[$cacheKey] = !empty($rows);
        } catch (Throwable $e) {
            self::$userCouponColumnCache[$cacheKey] = false;
        }

        return self::$userCouponColumnCache[$cacheKey];
    }

    /**
     * 计算用户券生效时间
     */
    private function calculateValidStartTime(Coupon $coupon, int $obtainTime): int
    {
        $validityMode = (string)($coupon->validity_mode ?? 'fixed_range');
        if ($validityMode === 'natural_day') {
            return $obtainTime;
        }

        $fixedStart = (int)($coupon->valid_start_time ?? 0);
        return $fixedStart > 0 ? $fixedStart : $obtainTime;
    }

    /**
     * 解析活动配置的VIP卡ID列表
     * @param string $targetVipIds
     * @return array<int>
     */
    public function parseTargetVipIds(string $targetVipIds): array
    {
        if ($targetVipIds === '') {
            return [];
        }

        $ids = array_map('intval', explode(',', $targetVipIds));
        $ids = array_filter($ids, static fn ($id) => $id > 0);

        return array_values(array_unique($ids));
    }

    /**
     * 生成发券幂等键（活动ID+用户ID+周期）
     */
    public function buildIssueKey(int $activityId, int $userId, string $periodKey = ''): string
    {
        if ($periodKey === '') {
            return '';
        }

        return sprintf('%d:%d:%s', $activityId, $userId, $periodKey);
    }

    /**
     * 计算用户券过期时间
     * 优先自然日策略，其次固定结束时间
     */
    private function calculateExpireTime(Coupon $coupon, int $obtainTime): int
    {
        $validityMode = (string)($coupon->validity_mode ?? 'fixed_range');
        $naturalDays = (int)($coupon->valid_natural_days ?? 0);

        if ($validityMode === 'natural_day' && $naturalDays > 0) {
            $startOfDay = strtotime(date('Y-m-d 00:00:00', $obtainTime));
            $targetDay = $startOfDay + (($naturalDays - 1) * 86400);
            return $targetDay + 86399;
        }

        return (int)($coupon->valid_end_time ?? 0);
    }

    /**
     * 用户券记录的生效时间（兼容历史数据）
     */
    private function resolveUserCouponValidStart(UserCoupon $userCoupon): int
    {
        $validStart = (int)($userCoupon->valid_start_time ?? 0);
        if ($validStart > 0) {
            return $validStart;
        }

        return (int)($userCoupon->obtain_time ?? 0);
    }

    /**
     * 构建用户券数据行
     * @return array<int, array<string, mixed>>
     */
    private function buildUserCouponRows(CouponActivity $activity, int $userId, int $obtainTime, string $issueSource, string $issueKey): array
    {
        $hasValidStartTimeColumn = self::userCouponHasColumn('valid_start_time');
        $hasIssueSourceColumn = self::userCouponHasColumn('issue_source');
        $hasIssueKeyColumn = self::userCouponHasColumn('issue_key');
        $rows = [];
        foreach ($activity->details as $detail) {
            if (!$detail->coupon) {
                continue;
            }

            $expireTime = $this->calculateExpireTime($detail->coupon, $obtainTime);
            if ($expireTime > 0 && $expireTime < $obtainTime) {
                continue;
            }

            for ($i = 0; $i < (int)$detail->quantity; $i++) {
                $row = [
                    'user_id' => $userId,
                    'activity_id' => $activity->id,
                    'coupon_id' => $detail->coupon_id,
                    'coupon_name' => $detail->coupon->name,
                    'coupon_code' => uniqid() . rand(1000, 9999),
                    'type' => $detail->coupon->type,
                    'condition_amount' => $detail->coupon->condition_amount,
                    'deduct_amount' => $detail->coupon->deduct_amount,
                    'obtain_time' => $obtainTime,
                    'expire_time' => $expireTime,
                    'use_status' => 'unused',
                ];

                if ($hasValidStartTimeColumn) {
                    $row['valid_start_time'] = $this->calculateValidStartTime($detail->coupon, $obtainTime);
                }
                if ($hasIssueSourceColumn) {
                    $row['issue_source'] = $issueSource;
                }
                if ($hasIssueKeyColumn) {
                    $row['issue_key'] = $issueKey;
                }

                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * 发券成功后发送到账通知
     * @param array<int, array<string, mixed>> $rows
     */
    private function notifyCouponArrived(int $userId, array $rows): void
    {
        if (empty($rows)) {
            return;
        }

        $couponName = (string)($rows[0]['coupon_name'] ?? '优惠券');
        GoEasyMessageService::notifyCouponArrived($userId, $couponName, count($rows));
    }

    /**
     * 发放优惠券核心逻辑
     * @param int $userId 用户ID
     * @param int $activityId 活动ID
     * @param bool $checkReceived 是否检查已领取（默认检查）
     * @return bool
     * @throws Exception
     */
    /**
     * 按优惠券模板发放一张用户券（用于平台营销活动开奖等，非优惠券营销活动）
     * @throws Exception
     */
    public function grantCouponByTemplateId(int $userId, int $couponId): void
    {
        $coupon = Coupon::find($couponId);
        if (!$coupon) {
            throw new Exception('优惠券模板不存在');
        }

        $time = time();
        $expireTime = $this->calculateExpireTime($coupon, $time);

        if ($expireTime > 0 && $expireTime < $time) {
            throw new Exception('优惠券已过期，无法发放');
        }

        $createData = [
            'user_id' => $userId,
            'activity_id' => 0,
            'coupon_id' => $coupon->id,
            'coupon_name' => $coupon->name,
            'coupon_code' => uniqid() . rand(1000, 9999),
            'type' => $coupon->type,
            'condition_amount' => $coupon->condition_amount,
            'deduct_amount' => $coupon->deduct_amount,
            'obtain_time' => $time,
            'expire_time' => $expireTime,
            'use_status' => 'unused',
        ];
        if (self::userCouponHasColumn('valid_start_time')) {
            $createData['valid_start_time'] = $this->calculateValidStartTime($coupon, $time);
        }
        if (self::userCouponHasColumn('issue_source')) {
            $createData['issue_source'] = 'manual';
        }
        if (self::userCouponHasColumn('issue_key')) {
            $createData['issue_key'] = '';
        }

        UserCoupon::create($createData);

        $this->notifyCouponArrived($userId, [[
            'coupon_name' => $coupon->name,
        ]]);
    }

    /**
     * 发放优惠券核心逻辑
     */
    public function grantCoupon(int $userId, int $activityId, bool $checkReceived = true): bool
    {
        $activity = CouponActivity::with(['details.coupon'])->find($activityId);
        if (!$activity) {
            throw new Exception('活动不存在');
        }

        if ($activity->status !== 'enable') {
            throw new Exception('活动已禁用');
        }

        $time = time();
        if (($activity->start_time > 0 && $activity->start_time > $time) || 
            ($activity->end_time > 0 && $activity->end_time < $time)) {
            throw new Exception('不在活动时间内');
        }

        if ($checkReceived) {
            $hasReceived = UserCoupon::where('user_id', $userId)
                ->where('activity_id', $activityId)
                ->find();
            if ($hasReceived) {
                throw new Exception('您已参与过该活动');
            }
        }

        if ($activity->details->isEmpty()) {
            throw new Exception('活动未配置优惠券');
        }

        return $this->grantActivityCouponsForUser($activity, $userId, 'activity', '', $time);
    }

    /**
     * 为单个用户发放活动优惠券（支持幂等键）
     */
    public function grantActivityCouponsForUser(
        CouponActivity $activity,
        int $userId,
        string $issueSource = 'activity',
        string $issueKey = '',
        ?int $obtainTime = null
    ): bool {
        $time = $obtainTime ?: time();
        $hasIssueKeyColumn = self::userCouponHasColumn('issue_key');

        if ($issueKey !== '' && $hasIssueKeyColumn) {
            $issued = UserCoupon::where('issue_key', $issueKey)->find();
            if ($issued) {
                return false;
            }
        }

        Db::startTrans();
        try {
            $rows = $this->buildUserCouponRows($activity, $userId, $time, $issueSource, $issueKey);
            if (empty($rows)) {
                Db::rollback();
                return false;
            }

            (new UserCoupon())->saveAll($rows);
            Db::commit();
            $this->notifyCouponArrived($userId, $rows);
            return true;
        } catch (Throwable $e) {
            Db::rollback();
            throw new Exception($e->getMessage());
        }
    }

    /**
     * 检查并分发新用户注册奖励
     */
    public function checkAndGrantNewUser(int $userId): void
    {
        $time = time();
        $activities = CouponActivity::where('type', 'new_user')
            ->where('status', 'enable')
            ->where(function ($query) use ($time) {
                $query->where('start_time', 0)->whereOr('start_time', '<=', $time);
            })
            ->where(function ($query) use ($time) {
                $query->where('end_time', 0)->whereOr('end_time', '>=', $time);
            })
            ->select();

        foreach ($activities as $activity) {
            try {
                $this->grantCoupon($userId, $activity->id);
            } catch (Exception $e) {
                // 忽略错误（如不在时间范围内），继续下一个
                continue;
            }
        }
    }

    /**
     * CDK 兑换
     */
    public function exchangeCdk(int $userId, string $cdk): void
    {
        $activity = CouponActivity::where('type', 'cdk')
            ->where('limit_str', $cdk)
            ->where('status', 'enable')
            ->find();

        if (!$activity) {
            throw new Exception('无效的兑换码');
        }

        $this->grantCoupon($userId, $activity->id);
    }

    /**
     * 用户主动领取（限时领取/老用户福利）
     */
    public function receiveCoupon(int $userId, int $activityId): void
    {
        $activity = CouponActivity::find($activityId);
        if (!$activity) {
            throw new Exception('活动不存在');
        }

        if (!in_array($activity->type, ['time_limit', 'register_time'])) {
            throw new Exception('该活动不支持主动领取');
        }

        if ($activity->type === 'register_time') {
            $user = User::find($userId);
            if (!$user) {
                throw new Exception('用户不存在');
            }
            // limit_number 视为天数
            $registerDays = floor((time() - $user->create_time) / 86400);
            if ($registerDays < $activity->limit_number) {
                throw new Exception('注册时间未满 ' . $activity->limit_number . ' 天');
            }
        }

        $this->grantCoupon($userId, $activityId);
    }

    /**
     * 检查并分发下单金额奖励
     */
    public function checkAndGrantOrder(int $userId, float $amount): void
    {
        $time = time();
        $activities = CouponActivity::where('type', 'order_amount')
            ->where('status', 'enable')
            ->where('limit_number', '<=', $amount)
            ->where(function ($query) use ($time) {
                $query->where('start_time', 0)->whereOr('start_time', '<=', $time);
            })
            ->where(function ($query) use ($time) {
                $query->where('end_time', 0)->whereOr('end_time', '>=', $time);
            })
            ->select();

        foreach ($activities as $activity) {
            try {
                $this->grantCoupon($userId, $activity->id);
            } catch (Exception $e) {
                continue;
            }
        }
    }

    /**
     * 检查并分发邀请奖励
     */
    public function checkAndGrantInvite(int $inviterId): void
    {
        // 统计该用户已邀请的人数
        $count = User::where('inviter_id', $inviterId)->count();
        
        $time = time();
        $activities = CouponActivity::where('type', 'invite_count')
            ->where('status', 'enable')
            ->where('limit_number', '<=', $count)
            ->where(function ($query) use ($time) {
                $query->where('start_time', 0)->whereOr('start_time', '<=', $time);
            })
            ->where(function ($query) use ($time) {
                $query->where('end_time', 0)->whereOr('end_time', '>=', $time);
            })
            ->select();

        foreach ($activities as $activity) {
            try {
                $this->grantCoupon($inviterId, $activity->id);
            } catch (Exception $e) {
                continue;
            }
        }
    }

    /**
     * 获取目标VIP卡对应的有效VIP用户ID
     * @param array<int> $vipIds
     * @return array<int>
     */
    public function getActiveVipUserIds(array $vipIds): array
    {
        if (empty($vipIds)) {
            return [];
        }

        $time = time();
        $ids = UserVipModel::whereIn('vip_id', $vipIds)
            ->where('status', 'active')
            ->where('expire_time', '>=', $time)
            ->distinct(true)
            ->column('user_id');

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * 判断用户本月是否到达发券日（按购买会员卡日期计算）
     * 若当月无该日，则当月最后一天发放
     * @param array<int> $vipIds
     */
    public function isUserDueForMonthlyVipCoupon(int $userId, array $vipIds, int $now): bool
    {
        if ($userId <= 0 || empty($vipIds)) {
            return false;
        }

        $order = UserVipOrderModel::where('user_id', $userId)
            ->whereIn('vip_id', $vipIds)
            ->where('pay_status', 'paid')
            ->where('pay_time', '>', 0)
            ->order('pay_time', 'desc')
            ->find();

        if (!$order) {
            return false;
        }

        $purchaseDay = (int)date('j', (int)$order->pay_time);
        $today = (int)date('j', $now);
        $monthLastDay = (int)date('t', $now);
        $dispatchDay = min($purchaseDay, $monthLastDay);

        return $today === $dispatchDay;
    }

    /**
     * 执行一次性活动发放（全员或固定VIP直发）
     */
    public function dispatchImmediateActivity(int $activityId): int
    {
        $activity = CouponActivity::with(['details.coupon'])->find($activityId);
        if (!$activity || $activity->status !== 'enable') {
            return 0;
        }
        if (!in_array($activity->type, ['all_user_once', 'fixed_vip_once'], true)) {
            return 0;
        }
        if ((int)$activity->once_dispatched === 1) {
            return 0;
        }

        $userIds = [];
        if ($activity->type === 'all_user_once') {
            $userIds = User::where('id', '>', 0)->column('id');
        } else {
            $vipIds = $this->parseTargetVipIds((string)$activity->target_vip_ids);
            $userIds = $this->getActiveVipUserIds($vipIds);
        }

        $now = time();
        $periodKey = date('Y-m-d', $now);
        $successCount = 0;
        foreach ($userIds as $userId) {
            $issueKey = $this->buildIssueKey((int)$activity->id, (int)$userId, $periodKey);
            $granted = $this->grantActivityCouponsForUser($activity, (int)$userId, 'manual', $issueKey, $now);
            if ($granted) {
                $successCount++;
            }
        }

        $activity->once_dispatched = 1;
        $activity->last_dispatch_time = $now;
        $activity->save();

        return $successCount;
    }

    /**
     * 处理VIP购买当日自动发券
     */
    public function dispatchVipBuyTodayActivities(int $userId, int $vipId, int $payTime): int
    {
        $activities = CouponActivity::with(['details.coupon'])
            ->where('type', 'vip_buy_today')
            ->where('status', 'enable')
            ->where(function ($query) use ($payTime) {
                $query->where('start_time', 0)->whereOr('start_time', '<=', $payTime);
            })
            ->where(function ($query) use ($payTime) {
                $query->where('end_time', 0)->whereOr('end_time', '>=', $payTime);
            })
            ->select();

        $periodKey = date('Y-m-d', $payTime);
        $count = 0;
        foreach ($activities as $activity) {
            $vipIds = $this->parseTargetVipIds((string)$activity->target_vip_ids);
            if (!empty($vipIds) && !in_array($vipId, $vipIds, true)) {
                continue;
            }

            $issueKey = $this->buildIssueKey((int)$activity->id, $userId, $periodKey . ':vip_buy');
            $granted = $this->grantActivityCouponsForUser($activity, $userId, 'vip_pay', $issueKey, $payTime);
            if ($granted) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * 定时扫描固定VIP按月发券活动
     */
    public function dispatchVipMonthlyActivities(?int $currentTime = null): int
    {
        $now = $currentTime ?: time();
        $monthPeriod = date('Y-m', $now);
        $activities = CouponActivity::with(['details.coupon'])
            ->where('type', 'vip_monthly')
            ->where('status', 'enable')
            ->where('monthly_issue_enabled', 1)
            ->where(function ($query) use ($now) {
                $query->where('start_time', 0)->whereOr('start_time', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                $query->where('end_time', 0)->whereOr('end_time', '>=', $now);
            })
            ->select();

        $grantedCount = 0;
        foreach ($activities as $activity) {
            $vipIds = $this->parseTargetVipIds((string)$activity->target_vip_ids);
            if (empty($vipIds)) {
                continue;
            }

            $userIds = $this->getActiveVipUserIds($vipIds);
            foreach ($userIds as $userId) {
                if (!$this->isUserDueForMonthlyVipCoupon((int)$userId, $vipIds, $now)) {
                    continue;
                }
                $issueKey = $this->buildIssueKey((int)$activity->id, (int)$userId, $monthPeriod . ':vip_monthly');
                $granted = $this->grantActivityCouponsForUser($activity, (int)$userId, 'cron', $issueKey, $now);
                if ($granted) {
                    $grantedCount++;
                }
            }

            $activity->last_dispatch_time = $now;
            $activity->save();
        }

        return $grantedCount;
    }

    /**
     * 获取用户可领取的活动列表
     */
    public function getClaimableList(int $userId): array
    {
        $time = time();
        $activities = CouponActivity::whereIn('type', ['time_limit', 'register_time'])
            ->where('status', 'enable')
            ->where(function ($query) use ($time) {
                $query->where('start_time', 0)->whereOr('start_time', '<=', $time);
            })
            ->where(function ($query) use ($time) {
                $query->where('end_time', 0)->whereOr('end_time', '>=', $time);
            })
            ->with(['details.coupon'])
            ->select();

        $list = [];
        $user = User::find($userId);

        foreach ($activities as $activity) {
            // 检查是否已领取
            $hasReceived = UserCoupon::where('user_id', $userId)
                ->where('activity_id', $activity->id)
                ->find();
            
            if ($hasReceived) {
                continue;
            }

            // 检查注册时间条件
            if ($activity->type === 'register_time') {
                if (!$user) {
                    continue;
                }
                $registerDays = floor(($time - $user->create_time) / 86400);
                if ($registerDays < $activity->limit_number) {
                    continue;
                }
            }

            $list[] = $activity;
        }

        return $list;
    }

    /**
     * 获取用户优惠券列表
     * @param int $userId 用户ID
     * @param string $status 状态: unused=待使用, used=已使用, expired=已过期
     */
    public function getUserCoupons(int $userId, string $status = 'unused')
    {
        $time = time();
        $hasValidStartTimeColumn = self::userCouponHasColumn('valid_start_time');
        $query = UserCoupon::where('user_id', $userId);

        if ($status === 'unused') {
            $query->where('use_status', 'unused');
            if ($hasValidStartTimeColumn) {
                $query->where(function ($q) use ($time) {
                    $q->where('valid_start_time', 0)->whereOr('valid_start_time', '<=', $time);
                });
            }
            $query->where(function ($q) use ($time) {
                $q->where('expire_time', 0)->whereOr('expire_time', '>', $time);
            });
        } elseif ($status === 'not_started') {
            $query->where('use_status', 'unused');
            if ($hasValidStartTimeColumn) {
                $query->where('valid_start_time', '>', $time);
            } else {
                // 旧库无 valid_start_time 字段时，不存在“未生效”状态
                $query->whereRaw('1 = 0');
            }
            $query->where(function ($q) use ($time) {
                $q->where('expire_time', 0)->whereOr('expire_time', '>', $time);
            });
        } elseif ($status === 'used') {
            $query->where('use_status', 'used');
        } elseif ($status === 'expired') {
            $query->where(function ($q) use ($time) {
                $q->where('use_status', 'expired')
                    ->whereOr(function ($q2) use ($time) {
                        $q2->where('use_status', 'unused')
                           ->where('expire_time', '>', 0)
                           ->where('expire_time', '<=', $time);
                    });
            });
        }

        return $query->order('create_time', 'desc')->select();
    }

    /**
     * 使用优惠券
     * @param int $userId 用户ID
     * @param int $userCouponId 优惠券ID
     * @param float $orderAmount 订单金额
     * @return UserCoupon
     * @throws Exception
     */
    public function useCoupon(int $userId, int $userCouponId, float $orderAmount): UserCoupon
    {
        $userCoupon = UserCoupon::where('id', $userCouponId)
            ->where('user_id', $userId)
            ->where('use_status', 'unused')
            ->find();

        if (!$userCoupon) {
            throw new Exception('优惠券不存在或已使用');
        }

        $time = time();
        $validStartTime = $this->resolveUserCouponValidStart($userCoupon);
        if ($validStartTime > $time) {
            throw new Exception('优惠券未到生效时间');
        }

        if ($userCoupon->expire_time > 0 && $userCoupon->expire_time < $time) {
            throw new Exception('优惠券已过期');
        }

        if ($userCoupon->condition_amount > 0 && $orderAmount < $userCoupon->condition_amount) {
            throw new Exception('未满足使用条件：满 ' . $userCoupon->condition_amount . ' 可用');
        }

        // 标记为已使用（此时并未保存，由调用方在事务中保存）
        $userCoupon->use_status = 'used';
        $userCoupon->use_time = $time;
        
        return $userCoupon;
    }
}
