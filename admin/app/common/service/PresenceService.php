<?php

namespace app\common\service;

use app\admin\model\accompany\Order as AccompanyOrder;
use app\admin\model\accompany\OrderParticipant as AccompanyOrderParticipant;
use app\admin\model\accompany\Accompany;
use think\facade\Cache;
use think\facade\Log;

/**
 * 陪玩在线态（Presence + TTL）与工作态（接单中，Redis）
 */
class PresenceService
{
    private const KEY_PRESENCE = 'presence:accompany:';

    private const KEY_WORK = 'work:accompany:';

    public function presenceTtlSeconds(): int
    {
        $t = (int)(get_sys_config('presence_ttl_seconds') ?: 90);

        return $t >= 30 ? $t : 90;
    }

    public function heartbeatAccompany(int $accompanyUserId, array $meta = []): void
    {
        if ($accompanyUserId <= 0) {
            return;
        }
        $key = self::KEY_PRESENCE . $accompanyUserId;
        $payload = json_encode(array_merge(['ts' => time()], $meta), JSON_UNESCAPED_UNICODE);
        try {
            Cache::set($key, $payload, $this->presenceTtlSeconds());
        } catch (\Throwable $e) {
            Log::warning('presence heartbeat 写入缓存失败：' . $e->getMessage(), ['user_id' => $accompanyUserId]);
        }
    }

    public function offlineAccompany(int $accompanyUserId): void
    {
        if ($accompanyUserId <= 0) {
            return;
        }
        try {
            Cache::delete(self::KEY_PRESENCE . $accompanyUserId);
        } catch (\Throwable $e) {
            Log::warning('presence offline 删除缓存失败：' . $e->getMessage(), ['user_id' => $accompanyUserId]);
        }
    }

    /**
     * @param list<int> $accompanyUserIds
     * @return array<int, array{presence_status:string,last_seen:int}>
     */
    public function batchPresenceAccompany(array $accompanyUserIds): array
    {
        $out = [];
        foreach ($accompanyUserIds as $uid) {
            $uid = (int)$uid;
            if ($uid <= 0) {
                continue;
            }
            $presence = 'offline';
            $lastSeen = 0;
            try {
                $raw = Cache::get(self::KEY_PRESENCE . $uid);
                if ($raw !== null && $raw !== false && $raw !== '') {
                    $presence = 'online';
                    if (is_string($raw)) {
                        $arr = json_decode($raw, true);
                        if (is_array($arr) && isset($arr['ts'])) {
                            $lastSeen = (int)$arr['ts'];
                        }
                    } elseif (is_array($raw) && isset($raw['ts'])) {
                        $lastSeen = (int)$raw['ts'];
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('presence 读取失败：' . $e->getMessage(), ['user_id' => $uid]);
            }
            $out[$uid] = ['presence_status' => $presence, 'last_seen' => $lastSeen];
        }

        return $out;
    }

    public function getWorkStatus(int $accompanyUserId): string
    {
        if ($accompanyUserId <= 0) {
            return 'idle';
        }
        try {
            $v = Cache::get(self::KEY_WORK . $accompanyUserId);
            if ($v === 'busy' || $v === 'idle') {
                return $v;
            }
        } catch (\Throwable $e) {
            Log::warning('work_status 读取失败：' . $e->getMessage(), ['user_id' => $accompanyUserId]);
        }

        return 'idle';
    }

    public function setWorkStatus(int $accompanyUserId, string $status): void
    {
        if ($accompanyUserId <= 0) {
            return;
        }
        if (!in_array($status, ['idle', 'busy'], true)) {
            return;
        }
        try {
            // 0 表示不过期（与 config/cache file 驱动一致）
            Cache::set(self::KEY_WORK . $accompanyUserId, $status, 0);
        } catch (\Throwable $e) {
            Log::warning('work_status 写入失败：' . $e->getMessage(), ['user_id' => $accompanyUserId, 'status' => $status]);
        }
    }

    /**
     * 根据未结束订单重算指定陪玩用户的 work_status
     *
     * 「接单中」覆盖维度（任一命中即 busy）：
     *   - 作为单陪玩订单主单的 accompany_user_id 持有人（order_type ∈ accompany|game_zone，is_multi_accompany=0）
     *   - 作为多陪玩订单 participant 的 accompany_user_id（order_type ∈ accompany|game_zone，is_multi_accompany=1，
     *     且 participant.status ∉ declined/refunded/finished）
     * 主单状态需 pay_status=paid 且 order_status ∈ accepted/playing/waiting_confirmation
     */
    public function syncWorkStatusByUserId(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        $busy = AccompanyOrder::where('accompany_user_id', $userId)
            ->where('is_multi_accompany', 0)
            ->whereIn('order_type', ['accompany', 'game_zone'])
            ->where('pay_status', 'paid')
            ->whereIn('order_status', ['accepted', 'playing', 'waiting_confirmation'])
            ->count() > 0;

        if (!$busy) {
            $busy = AccompanyOrderParticipant::alias('p')
                ->join('site_accompany_order o', 'o.id = p.order_id')
                ->where('p.accompany_user_id', $userId)
                ->whereNotIn('p.status', ['declined', 'refunded', 'finished'])
                ->whereIn('o.order_type', ['accompany', 'game_zone'])
                ->where('o.is_multi_accompany', 1)
                ->where('o.pay_status', 'paid')
                ->whereIn('o.order_status', ['accepted', 'playing', 'waiting_confirmation'])
                ->count() > 0;
        }

        $this->setWorkStatus($userId, $busy ? 'busy' : 'idle');
    }

    /**
     * 兼容入口：基于 accompany_id 触发同步
     * 内部解析为 user_id 后转发到 {@see syncWorkStatusByUserId()}，
     * 覆盖维度与 syncWorkStatusByUserId 完全一致（accompany / game_zone、单陪玩 / 多陪玩 participants）。
     */
    public function syncWorkStatusByAccompanyId(int $accompanyId): void
    {
        if ($accompanyId <= 0) {
            return;
        }
        $acc = Accompany::where('id', $accompanyId)->find();
        if (!$acc) {
            return;
        }
        $this->syncWorkStatusByUserId((int)$acc->user_id);
    }

    /**
     * @return array{presence_status:string,work_status:string,online_state:string,last_seen:int}
     */
    public function getOnlineState(int $accompanyUserId): array
    {
        $p = $this->batchPresenceAccompany([$accompanyUserId]);
        $presence = $p[$accompanyUserId]['presence_status'] ?? 'offline';
        $lastSeen = (int)($p[$accompanyUserId]['last_seen'] ?? 0);
        $work = $this->getWorkStatus($accompanyUserId);
        $onlineState = $this->mergeOnlineState($presence, $work);

        return [
            'presence_status' => $presence,
            'work_status' => $work,
            'online_state' => $onlineState,
            'last_seen' => $lastSeen,
        ];
    }

    public function mergeOnlineState(string $presenceStatus, string $workStatus): string
    {
        if ($presenceStatus !== 'online') {
            return 'offline';
        }

        return $workStatus === 'busy' ? 'busy' : 'online';
    }

    /**
     * @param list<int> $accompanyUserIds
     * @return array<int, array{presence_status:string,work_status:string,online_state:string,last_seen:int}>
     */
    public function batchGetOnlineState(array $accompanyUserIds): array
    {
        $accompanyUserIds = array_values(array_unique(array_filter(array_map('intval', $accompanyUserIds))));
        if ($accompanyUserIds === []) {
            return [];
        }
        $pres = $this->batchPresenceAccompany($accompanyUserIds);
        $out = [];
        foreach ($accompanyUserIds as $uid) {
            $presence = $pres[$uid]['presence_status'] ?? 'offline';
            $lastSeen = (int)($pres[$uid]['last_seen'] ?? 0);
            $work = $this->getWorkStatus($uid);
            $out[$uid] = [
                'presence_status' => $presence,
                'work_status' => $work,
                'online_state' => $this->mergeOnlineState($presence, $work),
                'last_seen' => $lastSeen,
            ];
        }

        return $out;
    }

    /**
     * 统计「presence 在线」的陪玩用户数量（用于俱乐部统计等）
     *
     * @param list<int> $accompanyUserIds
     */
    public function countOnlineAmongUserIds(array $accompanyUserIds): int
    {
        $batch = $this->batchGetOnlineState($accompanyUserIds);
        $n = 0;
        foreach ($batch as $row) {
            if (($row['presence_status'] ?? '') === 'online') {
                $n++;
            }
        }

        return $n;
    }
}
