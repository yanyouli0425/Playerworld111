<?php

namespace app\common\service;

use app\common\model\BackendNotify;
use GatewayWorker\Lib\Gateway;
use think\facade\Config;
use think\facade\Db;
use Throwable;

/**
 * 后台管理端通知:持久化 + GatewayWorker 推送
 */
class BackendNotifyPushService
{
    /** 平台管理员接收订单类 WS 推送所需权限节点 name */
    public const PLATFORM_RECEIVE_RULE_NAME = 'routine/backendOrderNotify/receive';

    public const RECEIVER_PLATFORM = 'platform';

    public const RECEIVER_MERCHANT = 'merchant';

    /**
     * 向指定商家 merchant_id 推送一条通知(所有有权限连接WS的该俱乐部账号均为同一 uid)
     */
    public static function pushMerchant(
        int $merchantId,
        string $scene,
        string $title,
        string $summary,
        array $payload = []
    ): void {
        if ($merchantId <= 0) {
            return;
        }
        self::persistAndPushUid(
            self::RECEIVER_MERCHANT,
            $merchantId,
            $scene,
            $title,
            $summary,
            $payload,
            self::wsUidMerchant($merchantId)
        );
    }

    /**
     * 向拥有平台接收权限的管理员各推送一条记录并 WS 推送
     */
    public static function pushPlatformByReceiveRule(
        string $scene,
        string $title,
        string $summary,
        array $payload = []
    ): void {
        $adminIds = self::getAdminIdsByRuleName(self::PLATFORM_RECEIVE_RULE_NAME);
        foreach ($adminIds as $aid) {
            self::persistAndPushUid(
                self::RECEIVER_PLATFORM,
                (int)$aid,
                $scene,
                $title,
                $summary,
                $payload,
                self::wsUidPlatformAdmin((int)$aid)
            );
        }
    }

    public static function wsUidPlatformAdmin(int $adminId): string
    {
        return 'platform_admin:' . $adminId;
    }

    public static function wsUidMerchant(int $merchantId): string
    {
        return 'merchant:' . $merchantId;
    }

    /**
     * @return int[]
     */
    public static function getAdminIdsByRuleName(string $ruleName): array
    {
        $ruleId = Db::name('admin_rule')->where('name', $ruleName)->where('status', '1')->value('id');
        if (!$ruleId) {
            return [];
        }
        $ruleIdStr = (string)$ruleId;
        $groups    = Db::name('admin_group')->where('status', '1')->field('id,rules')->select()->toArray();
        $groupIds  = [];
        foreach ($groups as $g) {
            $rules = trim((string)($g['rules'] ?? ''), ',');
            if ($rules === '*') {
                $groupIds[] = (int)$g['id'];
                continue;
            }
            if ($rules === '') {
                continue;
            }
            $parts = array_filter(explode(',', $rules));
            if (in_array($ruleIdStr, $parts, true)) {
                $groupIds[] = (int)$g['id'];
            }
        }
        if ($groupIds === []) {
            return [];
        }
        $uids = Db::name('admin_group_access')->whereIn('group_id', $groupIds)->column('uid');
        $uids = array_unique(array_map('intval', $uids));

        return array_values(array_filter($uids));
    }

    private static function persistAndPushUid(
        string $receiverType,
        int $receiverId,
        string $scene,
        string $title,
        string $summary,
        array $payload,
        string $wsUid
    ): void {
        try {
            $row = BackendNotify::create([
                'receiver_type' => $receiverType,
                'receiver_id'     => $receiverId,
                'scene'           => $scene,
                'title'           => $title,
                'summary'         => mb_substr($summary, 0, 500),
                'payload'         => $payload,
                'is_read'         => 0,
            ]);
            self::gatewaySendToUid($wsUid, [
                'id'      => $row->id,
                'scene'   => $scene,
                'title'   => $title,
                'summary' => $summary,
                'payload' => $payload,
            ]);
        } catch (Throwable $e) {
            \think\facade\Log::error('BackendNotifyPushService: ' . $e->getMessage(), [
                'receiver_type' => $receiverType,
                'receiver_id'   => $receiverId,
                'scene'         => $scene,
            ]);
        }
    }

    /**
     * @param array<string,mixed> $data
     */
    private static function gatewaySendToUid(string $uid, array $data): void
    {
        try {
            $ws = Config::get('worker_ws');
            if (empty($ws['register']['ip']) || empty($ws['register']['port'])) {
                return;
            }
            Gateway::$registerAddress = $ws['register']['ip'] . ':' . $ws['register']['port'];
            $body = json_encode([
                'type' => 'backend_notify',
                'data' => $data,
                'path' => '',
                'time' => time(),
            ], JSON_UNESCAPED_UNICODE);
            if (class_exists(Gateway::class) && $body !== false) {
                Gateway::sendToUid($uid, $body);
            }
        } catch (Throwable $e) {
            \think\facade\Log::error('Gateway sendToUid: ' . $e->getMessage(), ['uid' => $uid]);
        }
    }
}
