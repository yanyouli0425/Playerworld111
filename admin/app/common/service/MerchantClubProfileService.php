<?php

namespace app\common\service;

use app\admin\model\merchant\Club as ClubModel;
use think\facade\Db;

/**
 * 俱乐部资料完善服务（商家端使用）
 */
class MerchantClubProfileService
{
    protected MerchantClubService $merchantClubService;

    public function __construct()
    {
        $this->merchantClubService = new MerchantClubService();
    }

    /**
     * 计算是否完善信息（完善后用户端才展示）
     * @param array $data
     * @return int 0/1
     */
    public function calculateIsComplete(array $data): int
    {
        $logo = trim((string)($data['logo'] ?? ''));
        $intro = trim((string)($data['intro'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $tagIds = $data['tag_ids'] ?? [];
        if (!is_array($tagIds)) {
            $tagIds = [];
        }
        $tagIds = array_values(array_unique(array_filter(array_map('intval', $tagIds), fn($v) => $v > 0)));

        return ($logo !== '' && $intro !== '' && $description !== '' && !empty($tagIds)) ? 1 : 0;
    }

    /**
     * 获取俱乐部主账号ID
     * @param int $merchantId 当前登录商家账号ID
     * @return int
     */
    public function getClubIdByMerchant(int $merchantId): int
    {
        $merchant = ClubModel::where('id', $merchantId)->find();
        if (!$merchant) {
            return 0;
        }
        $type = $merchant->account_type ?? 'main';
        if ($type === 'main') {
            return intval($merchant->id);
        }
        return intval($merchant->club_id ?? 0);
    }

    /**
     * 获取俱乐部资料（主账号记录）
     * @param int $merchantId 当前登录商家账号ID
     * @return array
     * @throws \Exception
     */
    public function getProfile(int $merchantId): array
    {
        $clubId = $this->getClubIdByMerchant($merchantId);
        if ($clubId <= 0) {
            throw new \Exception('俱乐部信息不存在');
        }

        /** @var ClubModel|null $club */
        $club = ClubModel::where('id', $clubId)->where('account_type', 'main')->find();
        if (!$club) {
            throw new \Exception('俱乐部信息不存在');
        }

        return [
            'id' => intval($club->id),
            'club_name' => $club->club_name ?? '',
            'logo' => $club->logo ?? '',
            'intro' => $club->intro ?? '',
            'description' => $club->description ?? '',
            'tag_ids' => $club->tag_ids ?? [],
            'is_complete' => intval($club->is_complete ?? 0),
            'audit_status' => $club->audit_status ?? 'pending',
            'game_zone_commission_rate' => $club->game_zone_commission_rate !== null && $club->game_zone_commission_rate !== '' ? (float)$club->game_zone_commission_rate : '',
            'accompany_commission_rate' => $club->accompany_commission_rate !== null && $club->accompany_commission_rate !== '' ? (float)$club->accompany_commission_rate : '',
            'default_game_zone_commission_rate'  => (float)get_sys_config('platform_game_zone_club_commission_rate', 0.10),
            'default_accompany_commission_rate'  => (float)get_sys_config('platform_accompany_club_commission_rate', 0.10),
            'money' => $club->money ?? '0.00',
            'deposit' => $club->deposit ?? '0.00',
            'total_money' => $club->total_money ?? '0.00',
            'goeasy_tpl_order_pay_merchant' => (string)($club->goeasy_tpl_order_pay_merchant ?? ''),
            'goeasy_tpl_order_accepted_user' => (string)($club->goeasy_tpl_order_accepted_user ?? ''),
            'goeasy_tpl_order_confirmed_user' => (string)($club->goeasy_tpl_order_confirmed_user ?? ''),
            'goeasy_tpl_after_sale' => (string)($club->goeasy_tpl_after_sale ?? ''),
        ];
    }

    /**
     * 保存俱乐部资料（只能在审核通过后完善）
     * @param int $merchantId 当前登录商家账号ID
     * @param array $data
     * @return int is_complete
     * @throws \Throwable
     */
    public function saveProfile(int $merchantId, array $data): int
    {
        $clubId = $this->getClubIdByMerchant($merchantId);
        if ($clubId <= 0) {
            throw new \Exception('俱乐部信息不存在');
        }

        // 机审（logo图片 + 简介/描述/消息模板文本）：命中风险拦截
        $moderation = new ContentModerationService();
        if ($moderation->isEnabled()) {
            $texts = array_filter([
                (string)($data['intro'] ?? ''),
                (string)($data['description'] ?? ''),
                (string)($data['goeasy_tpl_order_pay_merchant'] ?? ''),
                (string)($data['goeasy_tpl_order_accepted_user'] ?? ''),
                (string)($data['goeasy_tpl_order_confirmed_user'] ?? ''),
                (string)($data['goeasy_tpl_after_sale'] ?? ''),
            ]);
            $images = !empty($data['logo']) ? [(string)$data['logo']] : [];
            $moderation->assertPassOrThrow($texts, $images);
        }

        Db::startTrans();
        try {
            /** @var ClubModel|null $club */
            $club = ClubModel::where('id', $clubId)->where('account_type', 'main')->lock(true)->find();
            if (!$club) {
                throw new \Exception('俱乐部信息不存在');
            }
            if (($club->audit_status ?? 'pending') !== 'pass') {
                throw new \Exception('俱乐部审核未通过，无法完善信息');
            }

            $club->logo = (string)($data['logo'] ?? '');
            $club->intro = (string)($data['intro'] ?? '');
            $club->description = (string)($data['description'] ?? '');

            // 同步头像用于商家端展示
            if (!empty($club->logo)) {
                $club->avatar = $club->logo;
            }

            $tagIds = $data['tag_ids'] ?? [];
            if (!is_array($tagIds)) {
                $tagIds = [];
            }
            $this->merchantClubService->syncMerchantTags(intval($club->id), $tagIds);

            $isComplete = $this->calculateIsComplete([
                'logo' => $club->logo,
                'intro' => $club->intro,
                'description' => $club->description,
                'tag_ids' => $tagIds,
            ]);
            $club->is_complete = $isComplete;
            
            // 玩法订单抽成、陪玩订单抽成：空表示使用默认比例（存为 null），否则存为具体数值
            foreach (['game_zone_commission_rate', 'accompany_commission_rate'] as $key) {
                if (!array_key_exists($key, $data)) {
                    continue;
                }
                $rate = $data[$key];
                if ($rate === '' || $rate === null) {
                    $club->$key = null;
                } else {
                    $rate = (float)$rate;
                    if ($rate < 0 || $rate > 0.5) {
                        throw new \Exception('抽成比例范围错误(0~0.5)');
                    }
                    $club->$key = $rate;
                }
            }
            foreach (['goeasy_tpl_order_pay_merchant', 'goeasy_tpl_order_accepted_user', 'goeasy_tpl_order_confirmed_user', 'goeasy_tpl_after_sale'] as $tplKey) {
                if (!array_key_exists($tplKey, $data)) {
                    continue;
                }
                $v = $data[$tplKey];
                $club->$tplKey = $v === null ? '' : (string)$v;
            }
            $club->save();

            Db::commit();
            return $isComplete;
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }
}
