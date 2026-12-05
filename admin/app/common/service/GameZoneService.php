<?php

namespace app\common\service;

use app\admin\model\gameZone\GameZone as GameZoneModel;
use app\admin\model\accompany\Order as AccompanyOrder;
use app\admin\model\accompany\OrderParticipant as AccompanyOrderParticipant;
use app\admin\model\accompany\Review as AccompanyReview;
use app\admin\model\accompany\ReviewTag;
use app\admin\model\accompany\ReviewTagRelation;
use app\admin\model\coupon\UserCoupon;
use app\common\model\User;
use app\common\model\UserMoneyLog;
use app\common\service\CouponService;
use app\common\service\GoEasyMessageService;
use ba\PayLib;
use think\facade\Db;
use think\facade\Log;
use Throwable;
use Exception;

use function bcmul;
use function bcsub;
use function bcadd;
use function bcdiv;

/**
 * 玩法专区服务类
 */
class GameZoneService
{
    /**
     * 审核通过
     * @param array $ids 玩法专区ID列表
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

        Db::startTrans();
        try {
            foreach ($ids as $id) {
                /** @var GameZoneModel|null $gameZone */
                $gameZone = GameZoneModel::where('id', $id)->lock(true)->find();
                if (!$gameZone) {
                    continue;
                }
                if (($gameZone->audit_status ?? 'pending') !== 'pending') {
                    continue;
                }

                $gameZone->audit_status = 'pass';
                $gameZone->audit_remark = '';
                $gameZone->audit_time = $now;
                $gameZone->status = 'enable';
                $gameZone->save();
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 审核拒绝
     * @param array $ids 玩法专区ID列表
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
        if (empty(trim($remark))) {
            throw new \Exception('请填写审核备注');
        }

        $now = time();

        Db::startTrans();
        try {
            foreach ($ids as $id) {
                /** @var GameZoneModel|null $gameZone */
                $gameZone = GameZoneModel::where('id', $id)->lock(true)->find();
                if (!$gameZone) {
                    continue;
                }
                if (($gameZone->audit_status ?? 'pending') !== 'pending') {
                    continue;
                }

                $gameZone->audit_status = 'reject';
                $gameZone->audit_remark = trim($remark);
                $gameZone->audit_time = $now;
                $gameZone->status = 'disable';
                $gameZone->save();
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 获取玩法专区列表（用户端）
     * @param array $params 查询参数
     * @return array
     */
    public function getGameZoneList(array $params = []): array
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $categoryId = $params['category_id'] ?? 0;
        $gameId = $params['game_id'] ?? 0;
        $merchantId = $params['merchant_id'] ?? 0;
        $isHot = $params['is_hot'] ?? 0; // 热门筛选：1=热门（按下单次数排序）
        $keyword = $params['keyword'] ?? '';

        $query = GameZoneModel::where('status', 'enable')
            ->where('audit_status', 'pass')
            ->where('merchant_status', 'online')
            ->with(['category', 'merchant', 'gameCategory', 'game']);

        // 分类筛选
        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        // 游戏筛选
        if ($gameId > 0) {
            $query->where('game_id', $gameId);
        }

        // 俱乐部筛选
        if ($merchantId > 0) {
            $query->where('merchant_id', $merchantId);
        }

        // 关键词搜索（标题、描述）
        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', '%' . $keyword . '%')
                  ->whereOr('description', 'like', '%' . $keyword . '%');
            });
        }

        // 排序
        if ($isHot == 1) {
            // 热门排序：按下单次数降序
            $query->order('order_count', 'desc')
                  ->order('view_count', 'desc')
                  ->order('is_admin_top', 'desc')
                  ->order('is_merchant_top', 'desc')
                  ->order('is_priority', 'desc')
                  ->order('id', 'desc');
        } else {
            // 默认排序：后台置顶 > 商家置顶 > 优先展示 > 权重 > ID
            $query->order('is_admin_top', 'desc')
                  ->order('is_merchant_top', 'desc')
                  ->order('is_priority', 'desc')
                  ->order('id', 'desc');
        }

        $list = $query->paginate([
            'list_rows' => $limit,
            'page' => $page,
        ]);

        $result = [];
        foreach ($list->items() as $item) {
            $result[] = [
                'id' => $item->id,
                'merchant_id' => $item->merchant_id,
                'merchant_name' => $item->merchant->club_name ?? '',
                'category_id' => $item->category_id,
                'category_name' => $item->category->name ?? '',
                'image' => $item->image,
                'title' => $item->title,
                'description' => $item->description,
                'images' => $item->images_array ?? [],
                'game_category_id' => $item->game_category_id,
                'game_category_name' => $item->gameCategory->name ?? '',
                'game_id' => $item->game_id,
                'game_name' => $item->game->name ?? '',
                'game_icon' => $item->game->icon ?? '',
                'price' => floatval($item->price),
                'view_count' => $item->view_count,
                'order_count' => $item->order_count,
                'is_merchant_top' => $item->is_merchant_top,
                'is_priority' => $item->is_priority,
            ];
        }

        // 基于当前用户标签进行个性化排序
        $currentUserId = (int)($params['current_user_id'] ?? 0);
        if ($currentUserId > 0 && !empty($result)) {
            $tagRecService = new \app\common\service\UserTagRecommendationService();
            $kw = $tagRecService->getUserTagKeywords($currentUserId, 10);
            $keywords = $kw['keywords'] ?? [];
            $weights = $kw['weights'] ?? [];
            if (!empty($keywords)) {
                $scored = [];
                foreach ($result as $row) {
                    $fields = [
                        mb_strtolower((string)($row['title'] ?? '')),
                        mb_strtolower((string)($row['description'] ?? '')),
                        mb_strtolower((string)($row['merchant_name'] ?? '')),
                        mb_strtolower((string)($row['game_name'] ?? '')),
                    ];
                    $score = 0;
                    foreach ($keywords as $kwd) {
                        if ($kwd === '') {
                            continue;
                        }
                        $w = (int)($weights[$kwd] ?? 1);
                        foreach ($fields as $text) {
                            if ($text !== '' && mb_strpos($text, $kwd) !== false) {
                                $score += $w;
                                break;
                            }
                        }
                    }
                    $scored[] = ['score' => $score, 'row' => $row];
                }
                usort($scored, function ($a, $b) {
                    if ($a['score'] === $b['score']) {
                        $ap = (int)($a['row']['is_priority'] ?? 0);
                        $bp = (int)($b['row']['is_priority'] ?? 0);
                        if ($ap === $bp) {
                            return ($b['row']['id'] ?? 0) <=> ($a['row']['id'] ?? 0);
                        }
                        return $bp <=> $ap;
                    }
                    return $b['score'] <=> $a['score'];
                });
                $result = array_map(fn($s) => $s['row'], $scored);
            }
        }

        return [
            'list' => $result,
            'total' => $list->total(),
            'page' => $page,
            'limit' => $limit,
        ];
    }

    /**
     * 获取玩法专区树状结构（用户端）
     * 分类+玩法专区树状结构，每个俱乐部的玩法专区只显示优先展示的
     * @return array
     */
    public function getGameZoneTree(): array
    {
        // 获取所有启用的分类
        $categories = \app\admin\model\gameZone\Category::where('status', 'enable')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->select();

        // 获取所有符合条件的玩法专区（只显示优先展示的）
        $gameZones = GameZoneModel::where('status', 'enable')
            ->where('audit_status', 'pass')
            ->where('merchant_status', 'online')
            ->where('is_priority', 1) // 只显示优先展示的
            ->with(['merchant', 'gameCategory', 'game'])
            ->order('is_admin_top', 'desc')
            ->order('is_merchant_top', 'desc')
            ->order('id', 'desc')
            ->select();

        // 按分类ID分组玩法专区，同时按俱乐部分组（每个俱乐部只显示一个优先展示的）
        $zonesByCategory = [];
        $merchantZoneMap = []; // 用于记录每个俱乐部在每个分类下已显示的玩法专区

        foreach ($gameZones as $zone) {
            $categoryId = $zone->category_id ?: 0;
            $merchantId = $zone->merchant_id;

            // 如果该俱乐部在该分类下还没有显示过玩法专区，则添加
            $key = $categoryId . '_' . $merchantId;
            if (!isset($merchantZoneMap[$key])) {
                if (!isset($zonesByCategory[$categoryId])) {
                    $zonesByCategory[$categoryId] = [];
                }
                $zonesByCategory[$categoryId][] = [
                    'id' => $zone->id,
                    'merchant_id' => $zone->merchant_id,
                    'merchant_name' => $zone->merchant->club_name ?? '',
                    'merchant_logo' => $zone->merchant->logo ?? '',
                    'image' => $zone->image,
                    'title' => $zone->title,
                    'description' => $zone->description,
                    'images' => $zone->images_array ?? [],
                    'game_category_id' => $zone->game_category_id,
                    'game_category_name' => $zone->gameCategory->name ?? '',
                    'game_id' => $zone->game_id,
                    'game_name' => $zone->game->name ?? '',
                    'game_icon' => $zone->game->icon ?? '',
                    'price' => floatval($zone->price),
                    'view_count' => $zone->view_count,
                    'order_count' => $zone->order_count,
                    'is_merchant_top' => $zone->is_merchant_top,
                ];
                $merchantZoneMap[$key] = true;
            }
        }

        // 构建树状结构
        $result = [];
        foreach ($categories as $category) {
            $categoryId = $category->id;
            $children = $zonesByCategory[$categoryId] ?? [];
            
            // 只返回有玩法专区的分类
            if (!empty($children)) {
                $result[] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'children' => $children,
                ];
            }
        }

        // 如果有未分类的玩法专区（category_id为0或null），也添加到结果中
        if (!empty($zonesByCategory[0])) {
            $result[] = [
                'id' => 0,
                'name' => '未分类',
                'children' => $zonesByCategory[0],
            ];
        }

        return $result;
    }

    /**
     * 获取玩法专区详情（用户端）
     * @param int $id 玩法专区ID
     * @return array|null
     */
    public function getGameZoneDetail(int $id): ?array
    {
        $gameZone = GameZoneModel::where('id', $id)
            ->where('status', 'enable')
            ->where('audit_status', 'pass')
            ->where('merchant_status', 'online')
            ->with(['category', 'merchant', 'gameCategory', 'game'])
            ->find();

        if (!$gameZone) {
            return null;
        }

        // 增加浏览次数
        $gameZone->view_count = ($gameZone->view_count ?? 0) + 1;
        $gameZone->save();

        // 关联游戏（可能为空或已下架，需安全处理）
        $game = $gameZone->game;
        $priceUnit = $game && !empty($game->price_unit) ? $game->price_unit : 'hour';

        return [
            'id' => $gameZone->id,
            'merchant_id' => $gameZone->merchant_id,
            'merchant_name' => $gameZone->merchant->club_name ?? '',
            'merchant_logo' => $gameZone->merchant->logo ?? '',
            'category_id' => $gameZone->category_id,
            'category_name' => $gameZone->category->name ?? '',
            'image' => $gameZone->image,
            'title' => $gameZone->title,
            'description' => $gameZone->description,
            'images' => $gameZone->images_array ?? [],
            'game_category_id' => $gameZone->game_category_id,
            'game_category_name' => $gameZone->gameCategory->name ?? '',
            'game_id' => $gameZone->game_id,
            'game_name' => $game ? $game->name : '',
            'game_icon' => $game ? $game->icon : '',
            'price' => floatval($gameZone->price),
            'price_unit' => $priceUnit,
            'accompany_count' => max(1, (int)($gameZone->accompany_count ?? 1)),
            'detail' => $gameZone->detail,
            'view_count' => $gameZone->view_count,
            'order_count' => $gameZone->order_count,
            'is_merchant_top' => $gameZone->is_merchant_top,
            'is_priority' => $gameZone->is_priority,
        ];
    }

    /**
     * 玩法专区下单（已切换为「扣单两段式」入口，禁止 C 端直接下单）
     *
     * - 必须由 WithholdService::createGameZoneOrderFromWithhold 注入 withhold_id 与 accompany_user_ids 后才能下单
     * - 老 C 端直接调用本接口 → 抛错提示升级 App
     *
     * @param int   $userId 用户ID
     * @param array $params 下单参数(必须包含 withhold_id + accompany_user_ids)
     * @return array
     * @throws Exception
     */
    public function placeOrder(int $userId, array $params): array
    {
        $withholdId = (int)($params['withhold_id'] ?? 0);
        if ($withholdId <= 0) {
            throw new Exception('玩法订单请使用「扣单流程」下单(WithholdOrder.createGameZoneOrder)，请升级 App 至最新版本');
        }

        $zoneId = (int)($params['zone_id'] ?? 0);
        $accompanyUserIds = isset($params['accompany_user_ids']) && is_array($params['accompany_user_ids'])
            ? array_values(array_unique(array_filter(array_map('intval', $params['accompany_user_ids']), fn($v) => $v > 0)))
            : [];
        $participantResponseMap = isset($params['participant_response_map']) && is_array($params['participant_response_map'])
            ? $params['participant_response_map']
            : [];
        $duration = (float)($params['duration'] ?? 0);
        $genderRequirement = (string)($params['gender_requirement'] ?? 'none');
        $couponId = (int)($params['coupon_id'] ?? 0);
        $remark = (string)($params['remark'] ?? '');

        if ($zoneId <= 0) {
            throw new Exception('玩法专区ID不能为空');
        }
        if ($duration <= 0) {
            throw new Exception('服务时长/局数必须大于0');
        }
        if (!in_array($genderRequirement, ['none', 'male', 'female'], true)) {
            throw new Exception('性别要求参数错误');
        }
        if (empty($accompanyUserIds)) {
            throw new Exception('参与陪玩列表不能为空');
        }

        // 获取玩法专区信息
        /** @var GameZoneModel|null $gameZone */
        $gameZone = GameZoneModel::where('id', $zoneId)
            ->where('status', 'enable')
            ->where('audit_status', 'pass')
            ->where('merchant_status', 'online')
            ->with(['merchant', 'game'])
            ->find();

        if (!$gameZone) {
            throw new Exception('玩法专区不存在或已下架');
        }

        if (!$gameZone->game || $gameZone->game->status !== 'enable') {
            throw new Exception('关联游戏不存在或已下架');
        }

        // 校验参与陪玩数量 >= 玩法配置的 N(可多选,不可少选)
        $accompanyCount = max(1, (int)($gameZone->accompany_count ?? 1));
        $actualCount = count($accompanyUserIds);
        if ($actualCount < $accompanyCount) {
            throw new Exception('本玩法至少需选 ' . $accompanyCount . ' 名陪玩，当前 ' . $actualCount . ' 名(可多选,不可少选)');
        }
        if (in_array($userId, $accompanyUserIds, true)) {
            throw new Exception('不能选择自己作为参与陪玩');
        }

        // 检查俱乐部保证金是否充足
        $merchant = $gameZone->merchant;
        if (!$merchant) {
            throw new Exception('俱乐部信息不存在');
        }

        $requiredAmount = (float)get_sys_config('deposit_club_amount', 'deposit', false, 0);
        if ($requiredAmount > 0) {
            $deposit = (float)($merchant->deposit ?? 0);
            if ($deposit < $requiredAmount) {
                throw new Exception('俱乐部保证金不足，无法接单');
            }
            if ($merchant->deposit_status !== 'paid') {
                throw new Exception('俱乐部保证金未缴纳或状态异常，无法接单');
            }
        }

        $merchantId = (int)$gameZone->merchant_id;
        $gameId = (int)$gameZone->game_id;
        $unitPrice = (float)$gameZone->price;
        $priceUnit = $gameZone->game->price_unit ?? 'hour';

        // 计算金额:玩法专区固定价 × 时长(不×人数,所有陪玩共享同一份固定总价)
        $totalAmount = (float)bcmul((string)$unitPrice, (string)$duration, 2);

        Db::startTrans();
        try {
            // 锁定用户
            $user = User::lock(true)->find($userId);
            if (!$user) {
                throw new Exception('用户不存在');
            }

            // 优惠券处理
            $couponAmount = 0;
            $userCoupon = null;
            if ($couponId > 0) {
                $userCoupon = UserCoupon::where('id', $couponId)
                    ->where('user_id', $userId)
                    ->where('use_status', 'unused')
                    ->lock(true)
                    ->find();

                if (!$userCoupon) {
                    throw new Exception('优惠券不存在或已使用');
                }

                $time = time();
                $validStartTime = (int)($userCoupon->valid_start_time ?? 0);
                if ($validStartTime <= 0) {
                    $validStartTime = (int)($userCoupon->obtain_time ?? 0);
                }
                if ($validStartTime > $time) {
                    throw new Exception('优惠券未到生效时间');
                }

                if ($userCoupon->expire_time > 0 && $userCoupon->expire_time < $time) {
                    throw new Exception('优惠券已过期');
                }

                if ($userCoupon->condition_amount > 0 && $totalAmount < $userCoupon->condition_amount) {
                    throw new Exception('未满足使用条件：满 ' . $userCoupon->condition_amount . ' 可用');
                }

                $couponAmount = (float)$userCoupon->deduct_amount;
            }

            $payAmount = (float)bcsub((string)$totalAmount, (string)$couponAmount, 2);
            if ($payAmount < 0) {
                $payAmount = 0;
            }

            // 创建订单(玩法订单一律走多陪玩 participant 路线,is_multi_accompany=1 包含 N=1)
            $order = AccompanyOrder::create([
                'order_no' => date('YmdHis') . rand(10000, 99999),
                'order_type' => 'game_zone',
                'zone_id' => $zoneId,
                'withhold_id' => $withholdId,
                'gender_requirement' => $genderRequirement,
                'user_id' => $userId,
                'accompany_id' => 0,
                'accompany_user_id' => 0,
                'merchant_id' => $merchantId,
                'game_id' => $gameId,
                'game_card_id' => 0,
                'unit_price' => $unitPrice,
                'price_unit' => $priceUnit,
                'duration' => $duration,
                'total_amount' => $totalAmount,
                'coupon_id' => $couponId,
                'coupon_amount' => $couponAmount,
                'pay_amount' => $payAmount,
                'pay_type' => '',
                'pay_status' => 'unpaid',
                'pay_time' => 0,
                'customer_requirement' => $remark,
                'order_status' => 'pending',
                'remark' => '',
                'is_multi_accompany' => 1,
            ]);

            // 写入 M 行 accompany_order_participant(玩法订单合并到统一 participant 表)
            // 玩法订单语义:总价 = gameZone.price × duration(固定,不×人数);
            // 多选(M >= N)时分账按「实际人数 M」均摊,不影响订单总价。
            //   total_amount=订单总价/M(均分,尾差由最后一人吃)
            //   coupon_share=优惠券/M(均分,尾差由最后一人吃)
            //   pay_amount=total_amount-coupon_share
            //   ratio=0(分账由 finish 弹窗手动写入)
            $now = time();
            $actualCount = count($accompanyUserIds);
            $couponShare = $actualCount > 0
                ? (float)bcdiv((string)$couponAmount, (string)$actualCount, 2)
                : 0.0;
            $perAccompanyTotal = $actualCount > 0
                ? (float)bcdiv((string)$totalAmount, (string)$actualCount, 2)
                : 0.0;

            $participantRows = [];
            $couponDistributed = 0.0;
            $totalDistributed = 0.0;
            foreach ($accompanyUserIds as $idx => $uid) {
                $isLast = ($idx === $actualCount - 1);
                // 最后一人吸收均摊尾差,确保 sum(coupon_share)==coupon_amount 与 sum(total_amount)==order.total_amount
                $shareThis = $isLast
                    ? (float)bcsub((string)$couponAmount, (string)$couponDistributed, 2)
                    : $couponShare;
                if ($shareThis < 0) {
                    $shareThis = 0.0;
                }
                $couponDistributed = (float)bcadd((string)$couponDistributed, (string)$shareThis, 2);

                $totalThis = $isLast
                    ? (float)bcsub((string)$totalAmount, (string)$totalDistributed, 2)
                    : $perAccompanyTotal;
                if ($totalThis < 0) {
                    $totalThis = 0.0;
                }
                $totalDistributed = (float)bcadd((string)$totalDistributed, (string)$totalThis, 2);

                $payAmountPerAccompany = max(0.0, (float)bcsub((string)$totalThis, (string)$shareThis, 2));

                $participantRows[] = [
                    'order_id' => (int)$order->id,
                    'accompany_id' => 0,
                    'accompany_user_id' => $uid,
                    'merchant_id' => $merchantId,
                    'game_card_id' => 0,
                    'unit_price' => $unitPrice,
                    'duration' => $duration,
                    'total_amount' => $totalThis,
                    'coupon_share' => $shareThis,
                    'pay_amount' => $payAmountPerAccompany,
                    'platform_commission' => 0,
                    'club_commission' => 0,
                    'accompany_income' => 0,
                    'status' => 'pending',
                    'decline_reason' => '',
                    'accept_time' => 0,
                    'decline_time' => 0,
                    'finish_time' => 0,
                    'refund_time' => 0,
                    'refund_amount' => 0,
                    'ratio' => 0,
                    'from_withhold_response_id' => (int)($participantResponseMap[$uid] ?? 0),
                    'create_time' => $now,
                    'update_time' => $now,
                ];
            }
            if (!empty($participantRows)) {
                (new AccompanyOrderParticipant())->saveAll($participantRows);
            }

            // 更新优惠券状态
            if ($userCoupon) {
                $userCoupon->order_id = $order->id;
                $userCoupon->save();
            }

            // 下单计数
            $gameZone->order_count = ($gameZone->order_count ?? 0) + 1;
            $gameZone->save();

            Db::commit();

            return [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'unit_price' => $unitPrice,
                'total_amount' => $totalAmount,
                'coupon_amount' => $couponAmount,
                'pay_amount' => $payAmount,
                'pay_status' => 'unpaid',
                'withhold_id' => $withholdId,
                'accompany_user_ids' => $accompanyUserIds,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 由扣单服务调用：玩法扣单转正式订单的入口
     *
     * @param int    $userId            买家用户 ID
     * @param int    $withholdId        扣单 ID
     * @param int    $zoneId            玩法专区 ID
     * @param int[]  $accompanyUserIds  被选中的陪玩 user_id 列表(长度 = 玩法 accompany_count)
     * @param array  $params            额外下单参数(coupon_id/remark/duration/gender_requirement)
     * @param array  $responses         选中的扣单响应记录数组，用于回填 from_withhold_response_id
     * @return array
     * @throws Exception
     */
    public function placeOrderFromWithhold(
        int $userId,
        int $withholdId,
        int $zoneId,
        array $accompanyUserIds,
        array $params = [],
        array $responses = []
    ): array {
        $participantResponseMap = [];
        foreach ($responses as $resp) {
            $uid = (int)($resp['accompany_user_id'] ?? 0);
            $rid = (int)($resp['id'] ?? 0);
            if ($uid > 0 && $rid > 0) {
                $participantResponseMap[$uid] = $rid;
            }
        }
        $payload = array_merge($params, [
            'withhold_id' => $withholdId,
            'zone_id' => $zoneId,
            'accompany_user_ids' => $accompanyUserIds,
            'participant_response_map' => $participantResponseMap,
        ]);
        return $this->placeOrder($userId, $payload);
    }

    /**
     * 玩法专区订单支付
     * @param int $userId 用户ID
     * @param int $orderId 订单ID
     * @param string $payType 支付方式:wechat=微信,alipay=支付宝,balance=钻石
     * @return array
     * @throws Exception
     */
    public function payOrder(int $userId, int $orderId, string $payType, string $payClient = 'app'): array
    {
        // 参数验证
        if (!in_array($payType, ['wechat', 'alipay', 'balance'])) {
            throw new Exception('支付方式错误');
        }
        if (!in_array($payClient, PayLib::PAY_CLIENTS, true)) {
            throw new Exception('支付客户端类型错误');
        }
        if ($payClient !== 'app' && $payType === 'balance') {
            throw new Exception('钻石支付不支持指定支付客户端');
        }

        // 开启事务
        Db::startTrans();
        try {
            // 锁定订单
            $order = AccompanyOrder::lock(true)->find($orderId);
            if (!$order) {
                throw new Exception('订单不存在');
            }

            // 验证订单类型
            if ($order->order_type !== 'game_zone') {
                throw new Exception('订单类型错误');
            }

            // 验证订单归属
            if ($order->user_id !== $userId) {
                throw new Exception('无权操作此订单');
            }

            // 验证订单状态
            if ($order->pay_status !== 'unpaid') {
                throw new Exception('订单已支付或已取消');
            }

            if ($order->pay_amount <= 0) {
                // 金额为0，直接标记为已支付
                $order->pay_type = $payType;
                $order->pay_status = 'paid';
                $order->pay_time = time();
                $order->save();

                // 标记优惠券为已使用（如果使用了优惠券）
                if ($order->coupon_id > 0) {
                    $userCoupon = UserCoupon::where('id', $order->coupon_id)
                        ->where('user_id', $userId)
                        ->where('order_id', $order->id)
                        ->lock(true)
                        ->find();
                    if ($userCoupon && $userCoupon->use_status === 'unused') {
                        $userCoupon->use_status = 'used';
                        $userCoupon->use_time = time();
                        $userCoupon->save();
                    }
                }

                Db::commit();

                GoEasyMessageService::notifyGameZoneMerchantOrderPaid($order);
                // 玩法订单恒为多陪玩:先建群聊,再 fan-out N 个接单通知
                try {
                    (new AccompanyOrderGroupService())->createForOrder($order);
                } catch (Throwable $e) {
                    Log::error('玩法订单 0 元支付建群失败：' . $e->getMessage(), [
                        'order_id' => $order->id,
                        'order_type' => (string)$order->order_type,
                    ]);
                }
                try {
                    (new TeamService())->dispatchMultiAccompanyAcceptNotifications($order);
                } catch (Throwable $e) {
                    Log::error('玩法订单 0 元支付 fan-out 通知失败：' . $e->getMessage(), ['order_id' => $order->id]);
                }

                return [
                    'order_id' => $order->id,
                    'order_no' => $order->order_no,
                    'pay_status' => 'paid',
                    'pay_type' => $payType,
                ];
            }

            // 钻石支付
            if ($payType === 'balance') {
                // 锁定用户
                $user = User::lock(true)->find($userId);
                if (!$user) {
                    throw new Exception('用户不存在');
                }

                if ($user->money < $order->pay_amount) {
                    throw new Exception('钻石不足');
                }

                // 记录资金流水（通过 UserMoneyLog 钩子自动扣除钻石）
                UserMoneyLog::create([
                    'user_id' => $userId,
                    'money' => -$order->pay_amount,
                    'memo' => '玩法专区订单支付',
                ]);

                // 更新订单状态
                $order->pay_type = $payType;
                $order->pay_status = 'paid';
                $order->pay_time = time();
                $order->save();

                // 标记优惠券为已使用（如果使用了优惠券）
                if ($order->coupon_id > 0) {
                    $userCoupon = UserCoupon::where('id', $order->coupon_id)
                        ->where('user_id', $userId)
                        ->where('order_id', $order->id)
                        ->lock(true)
                        ->find();
                    if ($userCoupon && $userCoupon->use_status === 'unused') {
                        $userCoupon->use_status = 'used';
                        $userCoupon->use_time = time();
                        $userCoupon->save();
                    }
                }

                // 发放下单金额奖励
                try {
                    (new CouponService())->checkAndGrantOrder($userId, $order->pay_amount);
                } catch (Throwable $e) {
                    Log::error('发放优惠券失败：' . $e->getMessage());
                }

                Db::commit();

                GoEasyMessageService::notifyGameZoneMerchantOrderPaid($order);
                // 玩法订单恒为多陪玩:先建群聊,再 fan-out N 个接单通知
                try {
                    (new AccompanyOrderGroupService())->createForOrder($order);
                } catch (Throwable $e) {
                    Log::error('玩法订单钻石支付建群失败：' . $e->getMessage(), [
                        'order_id' => $order->id,
                        'order_type' => (string)$order->order_type,
                    ]);
                }
                try {
                    (new TeamService())->dispatchMultiAccompanyAcceptNotifications($order);
                } catch (Throwable $e) {
                    Log::error('玩法订单钻石支付 fan-out 通知失败：' . $e->getMessage(), ['order_id' => $order->id]);
                }

                return [
                    'order_id' => $order->id,
                    'order_no' => $order->order_no,
                    'pay_status' => 'paid',
                    'pay_type' => $payType,
                ];
            }

            $notifyUrl = request()->domain() . '/index.php/api/payNotify/gameZone' . ucfirst($payType);

            // 获取玩法专区信息
            $gameZone = GameZoneModel::find($order->zone_id);
            $gameZoneName = $gameZone ? $gameZone->title : '玩法专区';

            // 订单金额按“钻石”计价，第三方支付需要换算为现金金额
            $diamondCashRatio = (int)(get_sys_config('diamond_cash_ratio') ?: 10);
            if ($diamondCashRatio <= 0) {
                $diamondCashRatio = 10;
            }
            $totalAmount = (float)bcdiv((string)$order->pay_amount, (string)$diamondCashRatio, 2);
            if ($totalAmount <= 0) {
                throw new Exception('支付金额必须大于0');
            }

            $paySubject = '玩法专区订单：' . $gameZoneName;
            $payParams = PayLib::buildThirdPartyPayParams($payType, $payClient, [
                'out_trade_no' => $order->order_no,
                'notify_url' => $notifyUrl,
                'subject' => $paySubject,
                'description' => wechat_description_limit($paySubject),
                'total_amount' => $totalAmount,
            ]);

            // 更新订单支付方式（支付状态仍为未支付，等待支付回调）
            $order->pay_type = $payType;
            $order->save();

            Db::commit();

            return [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'pay_status' => 'unpaid',
                'pay_type' => $payType,
                'pay_client' => $payClient,
                'pay_params' => $payParams,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 提交玩法专区订单评价
     * @param int $userId 用户ID
     * @param array $params 评价参数
     * @return array
     * @throws Exception
     */
    public function submitReview(int $userId, array $params): array
    {
        $orderId = $params['order_id'] ?? 0;
        $rating = $params['rating'] ?? 0;
        $content = $params['content'] ?? '';
        $images = $params['images'] ?? [];
        $tagIds = $params['tag_ids'] ?? [];

        if ($orderId <= 0) {
            throw new Exception('订单ID不能为空');
        }
        if ($rating < 1 || $rating > 5) {
            throw new Exception('评分必须在1-5分之间');
        }
        if (empty(trim($content))) {
            throw new Exception('评价内容不能为空');
        }
        if (count($images) > 3) {
            throw new Exception('评价图片最多只能上传3张');
        }

        // 验证订单
        $order = AccompanyOrder::where('id', $orderId)
            ->where('user_id', $userId)
            ->where('order_type', 'game_zone')
            ->find();

        if (!$order) {
            throw new Exception('订单不存在或无权限');
        }

        if ($order->order_status !== 'completed') {
            throw new Exception('订单未完成，无法评价');
        }

        // 检查是否已评价
        $existingReview = AccompanyReview::where('order_id', $orderId)
            ->where('review_type', 'game_zone')
            ->find();

        if ($existingReview) {
            throw new Exception('该订单已评价');
        }

        $isAnonymous = intval($params['is_anonymous'] ?? 0) === 1 ? 1 : 0;

        // 机审判定（开关开启时）：违规抛异常拦截，疑似转人工
        $moderation = new \app\common\service\ContentModerationService();
        $auditStatus = 'pending';
        if ($moderation->isEnabled()) {
            $auditStatus = $moderation->auditStatusOrThrow([trim($content)], is_array($images) ? $images : []);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 创建评价
            $review = AccompanyReview::create([
                'review_type' => 'game_zone',
                'zone_id' => $order->zone_id,
                'user_id' => $userId,
                'accompany_id' => 0, // 玩法专区评价没有陪玩ID
                'accompany_user_id' => 0,
                'order_id' => $orderId,
                'rating' => $rating,
                'content' => trim($content),
                'images' => $images,
                'is_anonymous' => $isAnonymous,
                'audit_status' => $auditStatus,
                'audit_remark' => '',
                'audit_time' => 0,
                'status' => 'enable',
            ]);

            // 保存评价标签关联
            if (!empty($tagIds) && is_array($tagIds)) {
                $tagIds = array_filter(array_map('intval', $tagIds), fn($v) => $v > 0);
                if (!empty($tagIds)) {
                    $reviewTagRelations = [];
                    foreach ($tagIds as $tagId) {
                        $reviewTagRelations[] = [
                            'review_id' => $review->id,
                            'tag_id' => $tagId,
                        ];
                    }
                    if (!empty($reviewTagRelations)) {
                        (new ReviewTagRelation())->saveAll($reviewTagRelations);
                    }
                }
            }

            // 同步更新商家好评率（仅统计审核通过的评价）
            try {
                $merchantId = (int)($order->merchant_id ?? 0);
                if ($merchantId > 0) {
                    $merchantService = new \app\common\service\MerchantClubService();
                    $merchantService->recalcPraiseRate($merchantId);
                }
            } catch (\Throwable $e) {
            }

            Db::commit();

            return [
                'id' => $review->id,
                'order_id' => $orderId,
                'audit_status' => $auditStatus,
                'tip' => $auditStatus === 'pass' ? '评价成功' : '评价成功，等待审核',
            ];
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 获取玩法专区评价信息（用户端）
     * @param int $zoneId 玩法专区ID
     * @param array $params 查询参数
     * @return array
     * @throws Exception
     */
    public function getGameZoneReviews(int $zoneId, array $params = []): array
    {
        if ($zoneId <= 0) {
            throw new Exception('玩法专区ID不能为空');
        }

        // 验证玩法专区是否存在
        $gameZone = GameZoneModel::where('id', $zoneId)
            ->where('status', 'enable')
            ->where('audit_status', 'pass')
            ->where('merchant_status', 'online')
            ->find();

        if (!$gameZone) {
            throw new Exception('玩法专区不存在或已下架');
        }

        $tagId = $params['tag_id'] ?? 0;
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;

        // 基础查询条件：审核通过且启用的玩法专区评价
        $baseWhere = [
            ['review_type', '=', 'game_zone'],
            ['zone_id', '=', $zoneId],
            ['audit_status', '=', 'pass'],
            ['status', '=', 'enable'],
        ];

        // 如果指定了标签ID，需要先获取包含该标签的评价ID列表
        $reviewIds = [];
        if ($tagId > 0) {
            $reviewIds = ReviewTagRelation::where('tag_id', $tagId)
                ->column('review_id');
            if (empty($reviewIds)) {
                // 如果没有找到匹配的评价，返回空结果
                return [
                    'rating' => 0.0,
                    'total' => 0,
                    'tags' => [],
                    'list' => [],
                    'page' => $page,
                    'limit' => $limit,
                ];
            }
        }

        // 构建查询
        $query = AccompanyReview::with(['user', 'reviewTags.tag'])
            ->where($baseWhere);

        // 如果指定了标签ID，添加评价ID筛选
        if (!empty($reviewIds)) {
            $query->where('id', 'in', $reviewIds);
        }

        // 计算平均评分和总数量
        $total = $query->count();
        $avgRating = 0.0;
        if ($total > 0) {
            $avgRating = $query->avg('rating') ?? 0.0;
            $avgRating = round(floatval($avgRating), 1);
        }

        // 获取评价列表
        $list = $query->order('create_time', 'desc')
            ->order('id', 'desc')
            ->paginate([
                'list_rows' => (int)$limit,
                'page' => (int)$page,
            ]);

        // 格式化评价列表
        $reviewList = [];
        foreach ($list->items() as $review) {
            // 获取评价标签
            $tags = [];
            if ($review->reviewTags) {
                foreach ($review->reviewTags as $relation) {
                    if ($relation->tag) {
                        $tags[] = [
                            'id' => $relation->tag->id,
                            'name' => $relation->tag->name,
                        ];
                    }
                }
            }

            $nickname = $review->user->nickname ?? '';
            $avatar = $review->user->avatar ?? '';
            if (intval($review->is_anonymous ?? 0) === 1) {
                $nickname = '匿名用户';
                $avatar = '/static/images/avatar1.png';
            }
            $reviewList[] = [
                'id' => $review->id,
                'user_id' => $review->user_id,
                'user_nickname' => $nickname,
                'user_avatar' => $avatar,
                'rating' => floatval($review->rating ?? 0),
                'content' => $review->content ?? '',
                'images' => $review->images ?? [],
                'tags' => $tags,
                'create_time' => $review->create_time ? date('Y-m-d H:i:s', $review->create_time) : '',
            ];
        }

        // 获取所有标签及其评价数量（针对该玩法专区）
        $allTags = ReviewTag::where('status', 'enable')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->select();

        $tagList = [];
        foreach ($allTags as $tag) {
            // 统计该标签在该玩法专区下的评价数量
            $tagReviewIds = ReviewTagRelation::where('tag_id', $tag->id)
                ->column('review_id');
            
            $tagCount = 0;
            if (!empty($tagReviewIds)) {
                $tagCount = AccompanyReview::where($baseWhere)
                    ->where('id', 'in', $tagReviewIds)
                    ->count();
            }

            // 只返回有评价的标签
            if ($tagCount > 0) {
                $tagList[] = [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'count' => $tagCount,
                ];
            }
        }

        return [
            'rating' => $avgRating,
            'total' => $total,
            'tags' => $tagList,
            'list' => $reviewList,
            'page' => $page,
            'limit' => $limit,
        ];
    }
}
