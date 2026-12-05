<?php

namespace app\common\service;

use app\admin\model\consume\Level as ConsumeLevelModel;
use app\admin\model\vip\UserVip as UserVipModel;
use app\admin\model\vip\Vip as VipModel;
use app\common\model\User;

/**
 * 用户消费等级服务
 *
 * 约定：
 * - cumulative_consumed_diamonds 存实际钻石数，不使用 money 字段的 *100 存储规则。
 * - 陪玩单/玩法单订单完成时按净消费(实付-退款)累计经验；退款时冲正。
 */
class UserConsumeLevelService
{
    /**
     * 记录用户实际消费钻石数（只累计，不升级）
     */
    public function recordConsumption(int $userId, int $diamonds): void
    {
        if ($userId <= 0 || $diamonds <= 0) {
            return;
        }

        /** @var User|null $user */
        $user = User::where('id', $userId)->lock(true)->find();
        if (!$user) {
            return;
        }

        $current = (int)($user->cumulative_consumed_diamonds ?? 0);
        $user->cumulative_consumed_diamonds = $current + $diamonds;
        $user->save();
    }

    /**
     * 冲正用户消费钻石经验（退款等场景）
     */
    public function reverseConsumption(int $userId, int $diamonds): void
    {
        if ($userId <= 0 || $diamonds <= 0) {
            return;
        }

        /** @var User|null $user */
        $user = User::where('id', $userId)->lock(true)->find();
        if (!$user) {
            return;
        }

        $current = (int)($user->cumulative_consumed_diamonds ?? 0);
        $user->cumulative_consumed_diamonds = max(0, $current - $diamonds);
        $user->save();
    }

    /**
     * 按订单净消费与已计入差额结算经验
     */
    public function settleOrderConsumeExp(int $userId, int $targetNetDiamonds, int $alreadyRecorded): void
    {
        $delta = $targetNetDiamonds - $alreadyRecorded;
        if ($delta > 0) {
            $this->recordConsumption($userId, $delta);
        } elseif ($delta < 0) {
            $this->reverseConsumption($userId, abs($delta));
        }
    }

    /**
     * 根据累计消费同步当前等级，并授予满足条件的最高永久 VIP
     */
    public function syncLevelAndVip(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        /** @var User|null $user */
        $user = User::where('id', $userId)->lock(true)->find();
        if (!$user) {
            return null;
        }

        $consumed = (int)($user->cumulative_consumed_diamonds ?? 0);
        $level = ConsumeLevelModel::where('status', 'enable')
            ->where('min_consumed_diamonds', '<=', $consumed)
            ->order('min_consumed_diamonds', 'desc')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->find();

        $levelId = $level ? (int)$level->id : 0;
        if ((int)($user->consume_level_id ?? 0) !== $levelId) {
            $user->consume_level_id = $levelId;
            $user->save();
        }

        $vip = $this->resolveQualifiedVip($levelId);
        if ($vip) {
            $this->grantPermanentVip($userId, (int)$vip->id);
        }

        return [
            'consume_level_id' => $levelId,
            'consume_level_name' => $level ? (string)$level->name : '',
            'cumulative_consumed_diamonds' => $consumed,
            'vip_id' => $vip ? (int)$vip->id : 0,
            'vip_name' => $vip ? (string)$vip->name : '',
        ];
    }

    /**
     * 计算升级进度相关字段（距下一档剩余钻石、是否满级、进度百分比）
     *
     * @param int $consumed 累计消费钻石
     * @param array{id:int,name:string,min_consumed_diamonds:int}|null $currentLevel 当前正式等级(DB consume_level_id)
     * @param ConsumeLevelModel|null $nextLevelModel 下一档等级模型
     * @return array{remaining_diamonds_to_upgrade:int,is_max_level:bool,progress_percent:int}
     */
    private function buildProgressFields(int $consumed, ?array $currentLevel, ?ConsumeLevelModel $nextLevelModel): array
    {
        if ($nextLevelModel === null) {
            return [
                'remaining_diamonds_to_upgrade' => 0,
                'is_max_level' => true,
                'progress_percent' => 100,
            ];
        }

        $remaining = max(0, (int)$nextLevelModel->min_consumed_diamonds - $consumed);
        $currentMin = $currentLevel ? (int)$currentLevel['min_consumed_diamonds'] : 0;
        $nextMin = (int)$nextLevelModel->min_consumed_diamonds;
        $span = $nextMin - $currentMin;
        $progressPercent = 0;
        if ($span > 0) {
            $progressPercent = (int)floor(($consumed - $currentMin) / $span * 100);
            $progressPercent = max(0, min(100, $progressPercent));
        }

        return [
            'remaining_diamonds_to_upgrade' => $remaining,
            'is_max_level' => false,
            'progress_percent' => $progressPercent,
        ];
    }

    /**
     * 获取用户消费等级概览（正式等级读 DB；进度按累计消费实时计算）
     */
    public function getUserConsumeInfo(int $userId): array
    {
        $user = $userId > 0 ? User::where('id', $userId)->find() : null;
        if (!$user) {
            return [
                'consume_level_id' => 0,
                'cumulative_consumed_diamonds' => 0,
                'consume_level' => null,
                'next_level' => null,
                'remaining_diamonds_to_upgrade' => 0,
                'is_max_level' => false,
                'progress_percent' => 0,
            ];
        }

        $consumed = (int)($user->cumulative_consumed_diamonds ?? 0);
        $level = ((int)($user->consume_level_id ?? 0) > 0)
            ? ConsumeLevelModel::where('id', (int)$user->consume_level_id)->find()
            : null;
        $currentLevelArr = $level ? [
            'id' => (int)$level->id,
            'name' => (string)$level->name,
            'min_consumed_diamonds' => (int)$level->min_consumed_diamonds,
        ] : null;
        $nextLevel = ConsumeLevelModel::where('status', 'enable')
            ->where('min_consumed_diamonds', '>', $consumed)
            ->order('min_consumed_diamonds', 'asc')
            ->order('weigh', 'desc')
            ->order('id', 'asc')
            ->find();

        $progress = $this->buildProgressFields($consumed, $currentLevelArr, $nextLevel ?: null);

        return array_merge([
            'consume_level_id' => (int)($user->consume_level_id ?? 0),
            'cumulative_consumed_diamonds' => $consumed,
            'consume_level' => $currentLevelArr,
            'next_level' => $nextLevel ? [
                'id' => (int)$nextLevel->id,
                'name' => (string)$nextLevel->name,
                'min_consumed_diamonds' => (int)$nextLevel->min_consumed_diamonds,
                'remaining_diamonds' => $progress['remaining_diamonds_to_upgrade'],
            ] : null,
        ], $progress);
    }

    /**
     * 获取启用的消费等级阶梯列表（VIP 页展示全档位）
     *
     * @param int $userId 登录用户 ID，0 表示未登录（不返回 is_reached/is_current）
     * @return array{list: array<int, array<string, mixed>>}
     */
    public function getEnabledLevelList(int $userId = 0): array
    {
        $levels = ConsumeLevelModel::where('status', 'enable')
            ->order('min_consumed_diamonds', 'asc')
            ->order('weigh', 'desc')
            ->order('id', 'asc')
            ->select();

        $consumed = 0;
        $consumeLevelId = 0;
        if ($userId > 0) {
            $user = User::where('id', $userId)->field('id,cumulative_consumed_diamonds,consume_level_id')->find();
            if ($user) {
                $consumed = (int)($user->cumulative_consumed_diamonds ?? 0);
                $consumeLevelId = (int)($user->consume_level_id ?? 0);
            }
        }

        $list = [];
        foreach ($levels as $level) {
            $item = [
                'id' => (int)$level->id,
                'name' => (string)$level->name,
                'min_consumed_diamonds' => (int)$level->min_consumed_diamonds,
            ];
            if ($userId > 0) {
                $item['is_reached'] = $consumed >= (int)$level->min_consumed_diamonds;
                $item['is_current'] = $consumeLevelId === (int)$level->id;
            }
            $list[] = $item;
        }

        return ['list' => $list];
    }

    /**
     * 查找当前消费等级可获得的最高 VIP
     */
    public function resolveQualifiedVip(int $consumeLevelId): ?VipModel
    {
        if ($consumeLevelId <= 0) {
            return null;
        }

        $currentLevel = ConsumeLevelModel::where('id', $consumeLevelId)
            ->where('status', 'enable')
            ->find();
        if (!$currentLevel) {
            return null;
        }

        $levelIds = ConsumeLevelModel::where('status', 'enable')
            ->where('min_consumed_diamonds', '<=', (int)$currentLevel->min_consumed_diamonds)
            ->order('min_consumed_diamonds', 'desc')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->column('id');

        foreach ($levelIds as $levelId) {
            $vip = VipModel::where('status', 'enable')
                ->where('consume_level_id', (int)$levelId)
                ->order('weigh', 'desc')
                ->order('id', 'desc')
                ->find();
            if ($vip) {
                return $vip;
            }
        }

        return null;
    }

    /**
     * 授予或更新永久 VIP（expire_time=0）
     */
    public function grantPermanentVip(int $userId, int $vipId): void
    {
        if ($userId <= 0 || $vipId <= 0) {
            return;
        }

        $now = time();
        $userVip = UserVipModel::where('user_id', $userId)
            ->where('status', 'active')
            ->lock(true)
            ->find();

        if ($userVip) {
            $userVip->vip_id = $vipId;
            $userVip->start_time = $userVip->start_time ?: $now;
            $userVip->expire_time = 0;
            $userVip->status = 'active';
            $userVip->save();
            return;
        }

        UserVipModel::create([
            'user_id' => $userId,
            'vip_id' => $vipId,
            'start_time' => $now,
            'expire_time' => 0,
            'status' => 'active',
        ]);
    }
}
