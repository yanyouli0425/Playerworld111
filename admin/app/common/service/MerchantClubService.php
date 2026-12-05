<?php

namespace app\common\service;

use app\admin\model\merchant\Club as ClubModel;
use app\admin\model\merchant\Tag as MerchantTagModel;
use app\admin\model\merchant\TagRelation as TagRelationModel;
use app\admin\model\accompany\ClubMember;
use app\admin\model\accompany\GameCard;
use app\admin\model\accompany\Accompany;
use app\admin\model\accompany\GameAuth;
use app\admin\model\accompany\Type;
use app\admin\model\gameZone\GameZone as GameZoneModel;
use app\admin\model\accompany\Order as OrderModel;
use app\admin\model\accompany\Review as AccompanyReviewModel;
use app\admin\model\accompany\AfterSale as AfterSaleModel;
use app\admin\model\activity\Activity as ActivityModel;
use app\admin\model\user\Withdraw as WithdrawModel;
use app\common\model\User;
use app\merchant\model\MerchantGroupAccess;
use think\facade\Db;

/**
 * 俱乐部(商家)服务类
 */
class MerchantClubService
{
    /**
     * 同步商家标签（调用方可自行控制事务）
     * @param int $merchantId 商家ID
     * @param array $tagIds 标签ID数组
     * @return void
     * @throws \Exception
     */
    public function syncMerchantTags(int $merchantId, array $tagIds): void
    {
        if ($merchantId <= 0) {
            throw new \Exception('商家ID不能为空');
        }

        $tagIds = array_values(array_unique(array_filter(array_map('intval', $tagIds), fn($v) => $v > 0)));

        // 校验标签是否存在（只允许启用标签）
        if (!empty($tagIds)) {
            $existsIds = MerchantTagModel::whereIn('id', $tagIds)
                ->where('status', 'enable')
                ->column('id');
            $existsIds = array_map('intval', $existsIds);
            $tagIds = array_values(array_intersect($tagIds, $existsIds));
        }

        // 先清空，再写入（受 UNIQUE(merchant_id,tag_id) 约束保护）
        TagRelationModel::where('merchant_id', $merchantId)->delete();
        foreach ($tagIds as $tagId) {
            TagRelationModel::create([
                'merchant_id' => $merchantId,
                'tag_id'      => $tagId,
            ]);
        }
    }

    /**
     * 审核通过（生成商家端账号密码）
     * @param array $ids 商家ID列表
     * @return void
     * @throws \Throwable
     */
    public function auditPass(array $ids): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($v) => $v > 0)));
        if (empty($ids)) {
            throw new \Exception('请选择要审核的记录');
        }

        $now = time();

        $settleNotifyPass = [];

        Db::startTrans();
        try {
            foreach ($ids as $id) {
                /** @var ClubModel|null $merchant */
                $merchant = ClubModel::where('id', $id)->lock(true)->find();
                if (!$merchant) {
                    continue;
                }
                if (($merchant->account_type ?? 'main') !== 'main') {
                    continue;
                }
                if (($merchant->audit_status ?? 'pending') !== 'pending') {
                    continue;
                }
                // 强制主账号=俱乐部
                $merchant->account_type = 'main';
                $merchant->club_id = 0;

                // 生成账号（审核通过后生成）
                if (empty($merchant->username)) {
                    $merchant->username = 'club' . ($merchant->leader_mobile ?? $merchant->id); // <=20字符
                }

                // 设置昵称/联系方式，便于商家端展示（不强制覆盖已有值）
                if (empty($merchant->nickname)) {
                    $merchant->nickname = $merchant->club_name ?? '';
                }
                if (empty($merchant->mobile) && !empty($merchant->leader_mobile)) {
                    $merchant->mobile = $merchant->leader_mobile;
                }
                if (empty($merchant->email) && !empty($merchant->leader_email)) {
                    $merchant->email = $merchant->leader_email;
                }
                if (empty($merchant->avatar) && !empty($merchant->logo)) {
                    $merchant->avatar = $merchant->logo;
                }

                // 初始密码：使用商家ID生成 6 位数字（便于线下交付，首次登录建议修改）
                // 注意：如需更高安全性，后续可改为随机密码+短信/邮件通知
                $initPassword = $merchant->leader_mobile ?? str_pad((string)$merchant->id, 6, '0', STR_PAD_LEFT);
                if (empty($merchant->password)) {
                    $merchant->password = hash_password($initPassword);
                    $merchant->salt = '';
                }

                $merchant->audit_status = 'pass';
                $merchant->audit_remark = '';
                $merchant->audit_time = $now;
                $merchant->status = 'enable';
                $merchant->is_complete = intval($merchant->is_complete ?? 0);
                $merchant->save();

                // 赋予商家端默认分组（避免登录后无菜单/无权限）
                $hasGroup = MerchantGroupAccess::where('uid', intval($merchant->id))->find();
                if (!$hasGroup) {
                    MerchantGroupAccess::insert([
                        'uid' => intval($merchant->id),
                        'group_id' => 1,
                    ]);
                }

                // 同步用户身份标识
                if (intval($merchant->user_id) > 0) {
                    $user = \app\common\model\User::where('id', intval($merchant->user_id))->lock(true)->find();
                    if ($user && intval($user->is_merchant ?? 0) !== 1) {
                        $user->is_merchant = 1;
                        $user->save();
                    }
                }

                if (intval($merchant->user_id) > 0) {
                    $settleNotifyPass[] = [
                        'user_id' => (int)$merchant->user_id,
                        'merchant_id' => (int)$merchant->id,
                    ];
                }
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }

        foreach ($settleNotifyPass as $n) {
            try {
                GoEasyMessageService::notifyUserOrderChannelSimple(
                    $n['user_id'],
                    'merchant_settle_pass',
                    '入驻审核',
                    '您的俱乐部入驻申请已通过审核，请登录商家端使用。',
                    ['merchant_id' => $n['merchant_id']]
                );
            } catch (\Throwable $e) {
                \think\facade\Log::error('商家入驻通过GoEasy通知用户失败：' . $e->getMessage(), $n);
            }
        }
    }

    /**
     * 重新计算并更新商家的好评率与体验人数（基于已审核通过的评价）
     * @param int $merchantId 商家ID
     * @return void
     * @throws \Throwable
     */
    public function recalcPraiseRate(int $merchantId): void
    {
        if ($merchantId <= 0) {
            throw new \Exception('商家ID不能为空');
        }

        Db::startTrans();
        try {
            /** @var ClubModel|null $merchant */
            $merchant = ClubModel::where('id', $merchantId)->lock(true)->find();
            if (!$merchant) {
                throw new \Exception('商家不存在');
            }

            // 获取该商家下的订单ID（陪玩订单）
            $orderIds = OrderModel::where('merchant_id', $merchantId)->column('id');
            if (empty($orderIds)) {
                $orderIds = [0];
            }

            // 获取该商家下的玩法专区ID
            $zoneIds = GameZoneModel::where('merchant_id', $merchantId)->column('id');
            if (empty($zoneIds)) {
                $zoneIds = [0];
            }

            // 统计审核通过的评价总数与好评数
            $accompanyTotal = AccompanyReviewModel::where('review_type', 'accompany')
                ->where('audit_status', 'pass')
                ->whereIn('order_id', $orderIds)
                ->count();
            $accompanyGood = AccompanyReviewModel::where('review_type', 'accompany')
                ->where('audit_status', 'pass')
                ->whereIn('order_id', $orderIds)
                ->where('rating', '>=', 4)
                ->count();

            $zoneTotal = AccompanyReviewModel::where('review_type', 'game_zone')
                ->where('audit_status', 'pass')
                ->whereIn('zone_id', $zoneIds)
                ->count();
            $zoneGood = AccompanyReviewModel::where('review_type', 'game_zone')
                ->where('audit_status', 'pass')
                ->whereIn('zone_id', $zoneIds)
                ->where('rating', '>=', 4)
                ->count();

            $total = (int)$accompanyTotal + (int)$zoneTotal;
            $good = (int)$accompanyGood + (int)$zoneGood;

            $praiseRate = $total > 0 ? round(($good / $total) * 100, 1) : 0.0;

            // 更新商家字段
            $merchant->praise_rate = $praiseRate;
            $merchant->experience_count = $total;
            $merchant->save();

            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }

    }

    /**
     * 审核拒绝
     * @param array $ids 商家ID列表
     * @param string $remark 审核备注
     * @return void
     * @throws \Throwable
     */
    public function auditReject(array $ids, string $remark): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($v) => $v > 0)));
        if (empty($ids)) {
            throw new \Exception('请选择要审核的记录');
        }
        if (trim($remark) === '') {
            throw new \Exception('请填写审核备注');
        }

        $now = time();

        $settleNotifyReject = [];

        Db::startTrans();
        try {
            foreach ($ids as $id) {
                /** @var ClubModel|null $merchant */
                $merchant = ClubModel::where('id', $id)->lock(true)->find();
                if (!$merchant) {
                    continue;
                }
                if (($merchant->account_type ?? 'main') !== 'main') {
                    continue;
                }
                if (($merchant->audit_status ?? 'pending') !== 'pending') {
                    continue;
                }
                $merchant->audit_status = 'reject';
                $merchant->audit_remark = $remark;
                $merchant->audit_time = $now;
                $merchant->save();

                if (intval($merchant->user_id) > 0) {
                    $settleNotifyReject[] = [
                        'user_id' => (int)$merchant->user_id,
                        'merchant_id' => (int)$merchant->id,
                    ];
                }
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }

        foreach ($settleNotifyReject as $n) {
            try {
                GoEasyMessageService::notifyUserOrderChannelSimple(
                    $n['user_id'],
                    'merchant_settle_reject',
                    '入驻审核',
                    '您的俱乐部入驻申请未通过。原因：' . mb_substr($remark, 0, 200),
                    ['merchant_id' => $n['merchant_id'], 'audit_remark' => $remark]
                );
            } catch (\Throwable $e) {
                \think\facade\Log::error('商家入驻拒绝GoEasy通知用户失败：' . $e->getMessage(), $n);
            }
        }
    }

    /**
     * 获取俱乐部列表（用户端）
     * @param array $params 查询参数
     * @return array
     */
    public function getClubList(array $params = []): array
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $keyword = $params['keyword'] ?? '';
        $tagId = $params['tag_id'] ?? 0;

        $query = ClubModel::where('account_type', 'main')
            ->where('audit_status', 'pass')
            ->where('is_complete', 1) // 只显示完善信息的俱乐部
            ->where('status', 'enable');

        // 关键词搜索（俱乐部名称）
        if (!empty($keyword)) {
            $query->where('club_name', 'like', '%' . $keyword . '%');
        }

        // 标签筛选
        if ($tagId > 0) {
            $merchantIds = TagRelationModel::where('tag_id', $tagId)->column('merchant_id');
            if (empty($merchantIds)) {
                // 如果没有找到匹配的俱乐部，返回空结果
                return [
                    'list' => [],
                    'total' => 0,
                    'page' => $page,
                    'limit' => $limit,
                ];
            }
            $query->where('id', 'in', $merchantIds);
        }

        // 排序：好评率 > 体验人数 > ID
        $query->order('praise_rate', 'desc')
              ->order('experience_count', 'desc')
              ->order('id', 'desc');

        $list = $query->paginate([
            'list_rows' => $limit,
            'page' => $page,
        ]);

        $result = [];
        foreach ($list->items() as $item) {
            // 获取标签
            $tagIds = TagRelationModel::where('merchant_id', $item->id)->column('tag_id');
            $tags = [];
            if (!empty($tagIds)) {
                $tagList = MerchantTagModel::whereIn('id', $tagIds)
                    ->where('status', 'enable')
                    ->order('weigh', 'desc')
                    ->select();
                foreach ($tagList as $tag) {
                    $tags[] = [
                        'id' => $tag->id,
                        'name' => $tag->name,
                    ];
                }
            }

            $result[] = [
                'id' => $item->id,
                'club_name' => $item->club_name,
                'logo' => $item->logo,
                'intro' => $item->intro,
                'description' => $item->description,
                'praise_rate' => floatval($item->praise_rate ?? 0),
                'experience_count' => intval($item->experience_count ?? 0),
                'tags' => $tags,
            ];
        }

        return [
            'list' => $result,
            'total' => $list->total(),
            'page' => $page,
            'limit' => $limit,
        ];
    }

    /**
     * 获取俱乐部详情（用户端）
     * @param int $id 俱乐部ID
     * @return array|null
     */
    public function getClubDetail(int $id): ?array
    {
        $club = ClubModel::where('id', $id)
            ->where('account_type', 'main')
            ->where('audit_status', 'pass')
            ->where('is_complete', 1) // 只显示完善信息的俱乐部
            ->where('status', 'enable')
            ->find();

        if (!$club) {
            return null;
        }

        // 获取标签
        $tagIds = TagRelationModel::where('merchant_id', $club->id)->column('tag_id');
        $tags = [];
        if (!empty($tagIds)) {
            $tagList = MerchantTagModel::whereIn('id', $tagIds)
                ->where('status', 'enable')
                ->order('weigh', 'desc')
                ->select();
            foreach ($tagList as $tag) {
                $tags[] = [
                    'id' => $tag->id,
                    'name' => $tag->name,
                ];
            }
        }

        return [
            'id' => $club->id,
            'club_name' => $club->club_name,
            'logo' => $club->logo,
            'intro' => $club->intro,
            'description' => $club->description,
            'praise_rate' => floatval($club->praise_rate ?? 0),
            'experience_count' => intval($club->experience_count ?? 0),
            'tags' => $tags,
        ];
    }

    /**
     * 获取俱乐部陪玩游戏卡片列表
     * @param int $merchantId 俱乐部ID
     * @param array $params 查询参数
     * @return array
     */
    public function getClubGameCardList(int $merchantId, array $params = []): array
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $gameId = $params['game_id'] ?? 0;
        $typeId = $params['type_id'] ?? 0;
        $gender = $params['gender'] ?? 0;
        $keyword = $params['keyword'] ?? '';

        // 验证俱乐部是否存在
        $club = ClubModel::where('id', $merchantId)
            ->where('account_type', 'main')
            ->where('audit_status', 'pass')
            ->where('status', 'enable')
            ->find();

        if (!$club) {
            return [
                'list' => [],
                'total' => 0,
                'page' => $page,
                'limit' => $limit,
            ];
        }

        // 获取俱乐部的所有正常成员的用户ID
        $memberUserIds = ClubMember::where('merchant_id', $merchantId)
            ->where('member_status', 'active')
            ->column('user_id');

        if (empty($memberUserIds)) {
            return [
                'list' => [],
                'total' => 0,
                'page' => $page,
                'limit' => $limit,
            ];
        }

        // 获取这些用户的陪玩ID
        $accompanyIds = Accompany::where('user_id', 'in', $memberUserIds)
            ->where('status', 'enable')
            ->where('audit_status', 'pass')
            ->column('id');

        if (empty($accompanyIds)) {
            return [
                'list' => [],
                'total' => 0,
                'page' => $page,
                'limit' => $limit,
            ];
        }

        // 构建查询条件
        $where = [
            ['status', '=', 'enable'],
            ['is_complete', '=', 1],
            ['price_audit_status', 'in', ['none', 'pass']],
            ['accompany_id', 'in', $accompanyIds],
        ];

        // 统一以游戏名片为主，关联陪玩、用户、游戏和等级
        $query = GameCard::with(['accompany', 'user', 'game', 'level'])
            ->where($where);

        // 游戏筛选
        if ($gameId > 0) {
            $query->where('game_id', $gameId);
        }

        // 陪玩类型筛选：直接使用游戏名片上的 type_id（原陪玩类型表ID）
        if ($typeId > 0) {
            $query->where('type_id', $typeId);
        }

        // 性别筛选
        if ($gender > 0) {
            $genderUserIds = User::where('gender', '=', $gender)->column('id');
            if (empty($genderUserIds)) {
                return [
                    'list' => [],
                    'total' => 0,
                    'page' => $page,
                    'limit' => $limit,
                ];
            }
            $query->where('user_id', 'in', $genderUserIds);
        }

        // 关键词搜索（昵称）
        if (!empty($keyword)) {
            $keywordUserIds = User::where('nickname', 'like', '%' . $keyword . '%')->column('id');
            if (empty($keywordUserIds)) {
                return [
                    'list' => [],
                    'total' => 0,
                    'page' => $page,
                    'limit' => $limit,
                ];
            }
            $query->where('user_id', 'in', $keywordUserIds);
        }

        // 排序：优先展示 > ID
        $query->order('is_priority', 'desc')
            ->order('id', 'desc');

        $list = $query->paginate([
            'list_rows' => $limit,
            'page' => $page,
        ]);

        $result = [];
        foreach ($list->items() as $item) {
            $user = $item->user;
            $game = $item->game;
            $accompany = $item->accompany;

            // 计算年龄
            $age = 0;
            if ($user && !empty($user->birthday)) {
                $birthday = is_numeric($user->birthday) ? $user->birthday : strtotime($user->birthday);
                if ($birthday > 0) {
                    $age = date('Y') - date('Y', $birthday);
                    if (date('md', $birthday) > date('md')) {
                        $age--;
                    }
                }
            }

            // 获取陪玩类型信息（直接使用名片上的 type_id）
            $typeId = (int)($item->type_id ?? 0);
            $typeName = '';
            if ($typeId > 0) {
                $type = Type::find($typeId);
                $typeName = $type ? $type->name : '';
            }

            // 计算评分
            $rating = 0;
            if ($accompany) {
                $rating = floatval($accompany->rating ?? 0);
            }

            // 等级信息（来自名片的 level_id）
            $level = $item->level;

            $result[] = [
                'id' => $item->id,
                'accompany_id' => $item->accompany_id,
                'user_id' => $item->user_id,
                'game_id' => $item->game_id,
                'game_name' => $game->name ?? '',
                'game_icon' => $game->icon ?? '',
                'price_unit' => $game->price_unit ?? 'hour',
                'type_id' => $typeId,
                'type_name' => $typeName,
                'level_id' => $level->id ?? 0,
                'level_code' => $level->level_code ?? '',
                'level_name' => $level->level_name ?? '',
                'level_min_price' => $level ? (float)$level->min_price : 0.0,
                'level_max_price' => $level ? (float)$level->max_price : 0.0,
                'intro' => $item->intro ?? '',
                'price' => floatval($item->price ?? 0),
                'age' => $age,
                'gender' => $user->gender ?? 0,
                'gender_text' => ($user->gender ?? 0) == 1 ? '男' : (($user->gender ?? 0) == 2 ? '女' : '未知'),
                'nickname' => $user->nickname ?? '',
                'avatar' => $user->avatar ?? '',
                'rating' => $rating,
                'rank_tag' => $item->rank_tag ?? '',
                'voice_intro' => $item->voice_intro ?? '',
                'voice_intro_duration' => intval($item->voice_intro_duration ?? 0),
                'home_image' => $item->home_image ?? '',
                'is_priority' => intval($item->is_priority ?? 0),
            ];
        }

        return [
            'list' => $result,
            'total' => $list->total(),
            'page' => $page,
            'limit' => $limit,
        ];
    }

    /**
     * 获取俱乐部玩法专区列表
     * @param int $merchantId 俱乐部ID
     * @param array $params 查询参数
     * @return array
     */
    public function getClubGameZoneList(int $merchantId, array $params = []): array
    {
        $params['merchant_id'] = $merchantId;
        $gameZoneService = new \app\common\service\GameZoneService();
        return $gameZoneService->getGameZoneList($params);
    }

    /**
     * 获取俱乐部近期活动列表
     * @param int $merchantId 俱乐部ID
     * @param array $params 查询参数
     * @param int $userId 用户ID（可选，用于判断是否已参加）
     * @return array
     */
    public function getClubActivityList(int $merchantId, array $params = [], int $userId = 0): array
    {
        $type = $params['type'] ?? '';
        $keyword = $params['keyword'] ?? '';

        // 验证俱乐部是否存在
        $club = ClubModel::where('id', $merchantId)
            ->where('account_type', 'main')
            ->where('audit_status', 'pass')
            ->where('status', 'enable')
            ->find();

        if (!$club) {
            return [
                'list' => [],
            ];
        }

        $where = [
            ['status', '=', 'enable'],
            ['scope', '=', 'club'],
            ['merchant_id', '=', $merchantId],
        ];

        // 活动类型筛选
        if (!empty($type)) {
            $where[] = ['type', '=', $type];
        }

        // 关键词搜索
        if (!empty($keyword)) {
            $where[] = ['title|description', 'like', '%' . $keyword . '%'];
        }

        // 只查询未结束的活动（end_time >= 当前时间）
        $now = time();
        $where[] = ['end_time', '>=', $now];

        $list = ActivityModel::where($where)
            ->order('weigh', 'desc')
            ->order('start_time', 'asc')
            ->order('id', 'desc')
            ->select();

        $result = [];
        foreach ($list as $item) {
            // 计算活动状态
            $activityStatus = 'ongoing';
            if ($item->start_time > $now) {
                $activityStatus = 'upcoming';
            } elseif ($item->end_time < $now) {
                $activityStatus = 'ended';
            }

            // 报名人数
            $registrationCount = \app\admin\model\activity\ActivityRegistration::where('activity_id', $item->id)->count();

            // 检查当前用户是否已报名
            $isRegistered = false;
            if ($userId > 0) {
                $registration = \app\admin\model\activity\ActivityRegistration::where('activity_id', $item->id)
                    ->where('user_id', $userId)
                    ->find();
                $isRegistered = !empty($registration);
            }

            $result[] = [
                'id' => $item->id,
                'type' => $item->type ?? '',
                'scope' => $item->scope ?? '',
                'merchant_id' => intval($item->merchant_id ?? 0),
                'merchant_name' => $club->club_name ?? '',
                'cover' => $item->cover ?? '',
                'title' => $item->title ?? '',
                'description' => $item->description ?? '',
                'start_time' => $item->start_time ? date('Y-m-d H:i:s', $item->start_time) : '',
                'end_time' => $item->end_time ? date('Y-m-d H:i:s', $item->end_time) : '',
                'is_drawn' => intval($item->is_drawn ?? 0),
                'participation_type' => $item->participation_type ?? '',
                'registration_count' => $registrationCount,
                'activity_status' => $activityStatus,
                'is_registered' => $isRegistered,
            ];
        }

        return [
            'list' => $result,
        ];
    }

    /**
     * 俱乐部统计（仅商家可调用，按当前商家ID统计）
     * @param int $merchantId 商家ID(俱乐部ID)
     * @return array
     */
    public function getClubStatistics(int $merchantId): array
    {
        if ($merchantId <= 0) {
            return $this->emptyStatistics();
        }

        /** @var ClubModel|null $club */
        $club = ClubModel::find($merchantId);
        if (!$club) {
            return $this->emptyStatistics();
        }

        $todayStart = strtotime(date('Y-m-d 00:00:00'));
        $todayEnd = $todayStart + 86400 - 1;

        // 今日订单数、总订单数（已支付）
        $todayOrderCount = OrderModel::where('merchant_id', $merchantId)
            ->where('pay_status', 'paid')
            ->where('create_time', '>=', $todayStart)
            ->where('create_time', '<=', $todayEnd)
            ->count();
        $totalOrderCount = OrderModel::where('merchant_id', $merchantId)
            ->where('pay_status', 'paid')
            ->count();

        // 已提现金额（已打款）、提现中金额（待审核）
        $withdrawnAmount = (float) WithdrawModel::where('target_type', 'club')
            ->where('target_id', $merchantId)
            ->where('status', 'paid')
            ->sum('actual_amount');
        $withdrawingAmount = (float) WithdrawModel::where('target_type', 'club')
            ->where('target_id', $merchantId)
            ->where('status', 'pending')
            ->sum('amount');

        // 陪玩师总数（成员状态正常且审核通过）
        $memberUserIds = ClubMember::where('merchant_id', $merchantId)
            ->where('member_status', 'active')
            ->where('apply_status', 'pass')
            ->column('user_id');
        $companionTotal = empty($memberUserIds) ? 0 : Accompany::where('user_id', 'in', $memberUserIds)
            ->where('status', 'enable')
            ->where('audit_status', 'pass')
            ->count();

        // 当前陪玩在线总数（心跳在线，非库字段）
        $companionOnlineTotal = 0;
        if (!empty($memberUserIds)) {
            $companionOnlineTotal = (new PresenceService())->countOnlineAmongUserIds(array_map('intval', $memberUserIds));
        }

        // 当前客户投诉数量（售后处理中）
        $orderIds = OrderModel::where('merchant_id', $merchantId)->column('id');
        $complaintCount = 0;
        if (!empty($orderIds)) {
            $complaintCount = AfterSaleModel::whereIn('order_id', $orderIds)
                ->where('status', 'processing')
                ->count();
        }

        // 当前异常订单数量（已取消或已退款）
        $abnormalOrderCount = OrderModel::where('merchant_id', $merchantId)
            ->where(function ($q) {
                $q->where('pay_status', 'refunded')->whereOr('order_status', 'cancelled');
            })
            ->count();

        return [
            'current_income' => round((float)($club->money ?? 0), 2),
            'total_income' => round((float)($club->total_money ?? 0), 2),
            'today_order_count' => (int) $todayOrderCount,
            'total_order_count' => (int) $totalOrderCount,
            'withdrawn_amount' => round($withdrawnAmount, 2),
            'withdrawing_amount' => round($withdrawingAmount, 2),
            'companion_total' => (int) $companionTotal,
            'companion_online_total' => (int) $companionOnlineTotal,
            'complaint_count' => (int) $complaintCount,
            'abnormal_order_count' => (int) $abnormalOrderCount,
        ];
    }

    /**
     * @return array
     */
    private function emptyStatistics(): array
    {
        return [
            'current_income' => 0,
            'total_income' => 0,
            'today_order_count' => 0,
            'total_order_count' => 0,
            'withdrawn_amount' => 0,
            'withdrawing_amount' => 0,
            'companion_total' => 0,
            'companion_online_total' => 0,
            'complaint_count' => 0,
            'abnormal_order_count' => 0,
        ];
    }

    /**
     * 俱乐部订单列表（仅商家可调用）
     * @param int $merchantId 商家ID(俱乐部ID)
     * @param array $params 分页及筛选
     * @return array
     */
    public function getClubOrderList(int $merchantId, array $params = []): array
    {
        $page = (int)($params['page'] ?? 1);
        $limit = (int)($params['limit'] ?? 10);
        $limit = min(max($limit, 1), 100);
        $orderStatus = $params['order_status'] ?? '';
        $payStatus = $params['pay_status'] ?? '';

        $query = OrderModel::where('merchant_id', $merchantId)
            ->with(['user', 'accompanyUser', 'game', 'merchant'])
            ->order('id', 'desc');

        if ($orderStatus !== '') {
            $query->where('order_status', $orderStatus);
        }
        if ($payStatus !== '') {
            $query->where('pay_status', $payStatus);
        }

        $list = $query->paginate([
            'list_rows' => $limit,
            'page' => $page,
        ]);

        $result = [];
        foreach ($list->items() as $item) {
            $result[] = [
                'id' => (int) $item->id,
                'order_no' => $item->order_no ?? '',
                'order_type' => $item->order_type ?? 'accompany',
                'user_id' => (int) $item->user_id,
                'user_nickname' => $item->user->nickname ?? '',
                'accompany_user_id' => (int) $item->accompany_user_id,
                'accompany_nickname' => $item->accompanyUser->nickname ?? '',
                'game_id' => (int) $item->game_id,
                'game_name' => $item->game->name ?? '',
                'unit_price' => round((float)($item->unit_price ?? 0), 2),
                'price_unit' => $item->price_unit ?? 'hour',
                'duration' => (float)($item->duration ?? 0),
                'total_amount' => round((float)($item->total_amount ?? 0), 2),
                'pay_amount' => round((float)($item->pay_amount ?? 0), 2),
                'merchant_income' => round((float)($item->merchant_income ?? 0), 2),
                'pay_status' => $item->pay_status ?? '',
                'order_status' => $item->order_status ?? '',
                'pay_time' => $item->pay_time ? (int) $item->pay_time : null,
                'create_time' => $item->create_time ? date('Y-m-d H:i:s', $item->create_time) : '',
            ];
        }

        return [
            'list' => $result,
            'total' => (int) $list->total(),
            'page' => $page,
            'limit' => $limit,
        ];
    }
}
