<?php

namespace app\common\service;

use app\admin\model\accompany\GameCard;
use app\admin\model\accompany\Accompany;
use app\admin\model\merchant\Club;
use app\admin\model\accompany\Type;
use app\admin\model\accompany\GameAuth;
use app\admin\model\accompany\Benefit;
use app\admin\model\game\Game;
use app\admin\model\user\Follow;
use app\common\model\User;
use app\admin\model\accompany\Order;
use app\admin\model\accompany\OrderParticipant;
use app\admin\model\accompany\ReviewTagRelation;
use app\common\model\UserMoneyLog;
use app\common\service\CouponService;
use app\common\service\HotSearchService;
use app\common\service\GoEasyQueueService;
use app\common\service\GoEasyMessageService;
use app\common\service\AccompanyService;
use app\common\service\AccompanyOrderGroupService;
use ba\PayLib;
use think\facade\Db;
use think\facade\Log;
use Throwable;
use Exception;

/**
 * 组队服务类
 */
class TeamService
{
    private const RAND_SCENE_RECOMMEND_MASTERS = 'team_recommend_masters';

    /**
     * 统一把“钻石金额”规范到保留2位小数的字符串，避免 float 精度丢失。
     */
    private function normalizeMoneyToScale2(string|int|float $value): string
    {
        // bc* 只能处理数字字符串；float 可能出现科学计数法，因此这里尽量用字符串路径
        $str = is_string($value) ? trim($value) : (string)$value;
        if ($str === '') {
            return '0.00';
        }
        // 兜底：按2位小数进行截断/归一
        return bcadd($str, '0', 2);
    }

    /**
     * 将“钻石金额(2位小数)”换算为“cents整数”(scale=0)，用于和 int(10) 范围对齐校验。
     */
    private function moneyToCentsInt(string $diamondAmountScale2): string
    {
        return bcmul($diamondAmountScale2, '100', 0);
    }

    /**
     * 校验数据库 bigint 存储范围（单位：cents整数）。
     *
     * @throws Exception
     */
    private function assertCentsInInt10Range(string $cents, bool $signed, string $context): void
    {
        // MySQL bigint 范围（按 bigint(20) 映射到 64-bit）：
        // 有符号 [-9223372036854775808, 9223372036854775807]
        // 无符号 [0, 18446744073709551615]
        $min = $signed ? '-9223372036854775808' : '0';
        $max = $signed ? '9223372036854775807' : '18446744073709551615';

        if (bccomp($cents, $max, 0) === 1 || bccomp($cents, $min, 0) === -1) {
            Log::error('钻石金额 cents 超出数据库范围，已拦截写库', [
                'cents' => $cents,
                'signed' => $signed,
                'min' => $min,
                'max' => $max,
                'context' => $context,
            ]);
            throw new Exception('钻石流水金额超出数据库可存范围');
        }
    }

    /**
     * 立即组队（下单）
     * @param int $userId 用户ID
     * @param array $params 下单参数
     * @return array
     * @throws Exception
     */
    public function placeOrder(int $userId, array $params): array
    {
        $gameCardId = (int)($params['game_card_id'] ?? 0);
        $gameCardIdsRaw = $params['game_card_ids'] ?? null;
        $duration = $params['duration'] ?? 0; // 时长或局数
        $couponId = (int)($params['coupon_id'] ?? 0);
        $customerRequirement = $params['customer_requirement'] ?? '';
        $appointmentTime = (int)($params['appointment_time'] ?? 0); // 预约时间（时间戳）

        if ($duration <= 0) {
            throw new Exception('服务时长/局数必须大于0');
        }

        // 验证预约时间格式（必须是30分钟的倍数）
        if ($appointmentTime > 0) {
            $minute = (int)date('i', $appointmentTime);
            $second = (int)date('s', $appointmentTime);
            if ($minute % 30 !== 0 || $second !== 0) {
                throw new Exception('预约时间格式错误，必须是30分钟的整数倍，且秒数为0');
            }
            if ($appointmentTime < time()) {
                throw new Exception('预约时间不能是过去时间');
            }
        }

        // 归一化为 game_card_ids 数组：单卡走兼容路径
        $gameCardIds = $this->normalizeGameCardIds($gameCardIdsRaw, $gameCardId);
        if (empty($gameCardIds)) {
            throw new Exception('游戏名片ID不能为空');
        }
        $isMulti = count($gameCardIds) > 1;
        if ($isMulti) {
            $maxAccompany = (int)get_sys_config('team_multi_max_accompany', '', false, 5);
            if ($maxAccompany <= 0) {
                $maxAccompany = 5;
            }
            if (count($gameCardIds) > $maxAccompany) {
                throw new Exception('单次最多只能选择 ' . $maxAccompany . ' 名陪玩');
            }
        }

        // 批量加载并校验所有 game_card
        $accompanyService = new AccompanyService();
        $requiredDeposit = (float)get_sys_config('deposit_accompany_amount', 'deposit', false, 0);
        $cards = GameCard::with(['accompany', 'game'])
            ->whereIn('id', $gameCardIds)
            ->select();
        $cardMap = [];
        foreach ($cards as $card) {
            $cardMap[(int)$card->id] = $card;
        }
        $orderedCards = [];
        $seenAccompanyUserIds = [];
        $primaryGameId = 0;
        foreach ($gameCardIds as $cid) {
            if (!isset($cardMap[$cid])) {
                throw new Exception('游戏名片不存在：' . $cid);
            }
            $card = $cardMap[$cid];
            if ($card->status !== 'enable') {
                throw new Exception('游戏名片不存在或已下架');
            }
            if (!$card->game || $card->game->status !== 'enable') {
                throw new Exception('关联游戏不存在或已下架');
            }
            if (!$accompanyService->checkGameCardComplete($card)) {
                throw new Exception('游戏名片信息未完善，暂无法下单');
            }

            $accompany = $card->accompany;
            if (!$accompany || $accompany->status !== 'enable' || $accompany->audit_status !== 'pass') {
                throw new Exception('陪玩信息不存在或未审核通过');
            }
            if ($requiredDeposit > 0) {
                $deposit = (float)($accompany->deposit ?? 0);
                if ($deposit < $requiredDeposit || $accompany->deposit_status !== 'paid') {
                    throw new Exception('陪玩保证金未达标，无法接单');
                }
            }

            $accompanyUid = (int)($accompany->user_id ?? 0);
            if ($accompanyUid <= 0) {
                throw new Exception('陪玩用户信息缺失');
            }
            if ($accompanyUid === $userId) {
                throw new Exception('无法给自己下单');
            }
            if (isset($seenAccompanyUserIds[$accompanyUid])) {
                throw new Exception('同一陪玩不能重复选择');
            }
            $seenAccompanyUserIds[$accompanyUid] = true;

            // 多陪玩必须同游戏（同 duration 才有共同含义）
            if ($primaryGameId === 0) {
                $primaryGameId = (int)$card->game_id;
            } elseif ((int)$card->game_id !== $primaryGameId) {
                throw new Exception('多陪玩下单必须选择同一款游戏');
            }

            $orderedCards[] = $card;
        }

        // 计算各 participant 金额 + 主订单总金额
        $primaryCard = $orderedCards[0];
        $primaryGame = $primaryCard->game;
        $priceUnit = $primaryGame ? ($primaryGame->price_unit ?? 'hour') : 'hour';
        $totalAmount = '0.00';
        $participantAmounts = [];
        foreach ($orderedCards as $card) {
            $unit = (string)($card->price ?? 0);
            $amt = bcmul($unit, (string)$duration, 2);
            $participantAmounts[(int)$card->id] = $amt;
            $totalAmount = bcadd($totalAmount, $amt, 2);
        }

        // 开启事务
        Db::startTrans();
        try {
            $user = User::lock(true)->find($userId);
            if (!$user) {
                throw new Exception('用户不存在');
            }

            // 优惠券处理
            $couponAmount = '0.00';
            $userCoupon = null;
            if ($couponId > 0) {
                $userCoupon = \app\admin\model\coupon\UserCoupon::where('id', $couponId)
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
                if ($userCoupon->condition_amount > 0
                    && bccomp($totalAmount, (string)$userCoupon->condition_amount, 2) < 0
                ) {
                    throw new Exception('未满足使用条件：满 ' . $userCoupon->condition_amount . ' 可用');
                }
                $couponAmount = bcadd((string)$userCoupon->deduct_amount, '0', 2);
            }

            $payAmount = bcsub($totalAmount, $couponAmount, 2);
            if ($couponId > 0 && bccomp($payAmount, '0.00', 2) <= 0) {
                throw new Exception('订单金额过低，所选优惠券不可用（支付金额不能小于等于0）');
            }

            // 按各 participant.total_amount 比例摊到 coupon_share
            $couponShares = [];
            if (bccomp($couponAmount, '0.00', 2) > 0 && bccomp($totalAmount, '0.00', 2) > 0) {
                $remaining = $couponAmount;
                $lastCid = array_key_last($participantAmounts);
                foreach ($participantAmounts as $cid => $amt) {
                    if ($cid === $lastCid) {
                        $couponShares[$cid] = $remaining;
                    } else {
                        $ratio = bcdiv($amt, $totalAmount, 6);
                        $share = bcmul($couponAmount, $ratio, 2);
                        // 避免溢出本人原价
                        if (bccomp($share, $amt, 2) > 0) {
                            $share = $amt;
                        }
                        $couponShares[$cid] = $share;
                        $remaining = bcsub($remaining, $share, 2);
                    }
                }
            } else {
                foreach ($participantAmounts as $cid => $amt) {
                    $couponShares[$cid] = '0.00';
                }
            }

            // 主订单字段：兼容旧后台展示，accompany_id / accompany_user_id / merchant_id / unit_price / price_unit 取第一名
            $primaryAccompany = $primaryCard->accompany;
            $primaryAccompanyId = (int)($primaryAccompany->id ?? 0);
            $primaryAccompanyUserId = (int)($primaryAccompany->user_id ?? 0);
            $primaryMerchantId = 0;
            if ($primaryAccompanyUserId > 0) {
                $primaryAccompanyUser = User::find($primaryAccompanyUserId);
                if ($primaryAccompanyUser && (int)$primaryAccompanyUser->club_id > 0) {
                    $primaryMerchantId = (int)$primaryAccompanyUser->club_id;
                }
            }
            $primaryUnitPrice = (string)($primaryCard->price ?? 0);

            $order = Order::create([
                'order_no' => date('YmdHis') . rand(10000, 99999),
                'user_id' => $userId,
                'accompany_id' => $primaryAccompanyId,
                'accompany_user_id' => $primaryAccompanyUserId,
                'merchant_id' => $primaryMerchantId,
                'game_id' => $primaryGameId,
                'game_card_id' => (int)$primaryCard->id,
                'unit_price' => $primaryUnitPrice,
                'price_unit' => $priceUnit,
                'duration' => $duration,
                'total_amount' => $totalAmount,
                'coupon_id' => $couponId,
                'coupon_amount' => $couponAmount,
                'pay_amount' => $payAmount,
                'pay_type' => '',
                'pay_status' => 'unpaid',
                'pay_time' => 0,
                'customer_requirement' => $customerRequirement,
                'appointment_time' => $appointmentTime > 0 ? $appointmentTime : null,
                'order_status' => 'pending',
                'remark' => '',
                'is_multi_accompany' => $isMulti ? 1 : 0,
                'chat_group_id' => '',
                'refund_total' => '0.00',
            ]);

            // 多陪玩：写 participants
            $participantsReturn = [];
            if ($isMulti) {
                $now = time();
                foreach ($orderedCards as $card) {
                    $accompany = $card->accompany;
                    $aUid = (int)$accompany->user_id;
                    $aId = (int)$accompany->id;
                    $cId = (int)$card->id;
                    $mId = 0;
                    $aUser = User::find($aUid);
                    if ($aUser && (int)$aUser->club_id > 0) {
                        $mId = (int)$aUser->club_id;
                    }
                    $cardTotal = $participantAmounts[$cId];
                    $cardCoupon = $couponShares[$cId] ?? '0.00';
                    $cardPay = bcsub($cardTotal, $cardCoupon, 2);
                    OrderParticipant::create([
                        'order_id' => $order->id,
                        'accompany_id' => $aId,
                        'accompany_user_id' => $aUid,
                        'merchant_id' => $mId,
                        'game_card_id' => $cId,
                        'unit_price' => (string)($card->price ?? 0),
                        'duration' => $duration,
                        'total_amount' => $cardTotal,
                        'coupon_share' => $cardCoupon,
                        'pay_amount' => $cardPay,
                        'platform_commission' => '0.00',
                        'club_commission' => '0.00',
                        'accompany_income' => '0.00',
                        'status' => 'pending',
                        'create_time' => $now,
                        'update_time' => $now,
                    ]);
                    $accompanyNick = $aUser ? (string)($aUser->nickname ?? '') : '';
                    $accompanyAvatar = $aUser ? (string)($aUser->avatar ?? '') : '';
                    $participantsReturn[] = [
                        'accompany_user_id' => $aUid,
                        'accompany_id' => $aId,
                        'accompany_nickname' => $accompanyNick,
                        'accompany_avatar' => $accompanyAvatar,
                        'game_card_id' => $cId,
                        'unit_price' => (float)$card->price,
                        'total_amount' => (float)$cardTotal,
                        'coupon_share' => (float)$cardCoupon,
                        'pay_amount' => (float)$cardPay,
                        'status' => 'pending',
                    ];
                }
            }

            if ($userCoupon) {
                $userCoupon->order_id = $order->id;
                $userCoupon->save();
            }

            Db::commit();

            $result = [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'unit_price' => (float)$primaryUnitPrice,
                'total_amount' => (float)$totalAmount,
                'coupon_amount' => (float)$couponAmount,
                'pay_amount' => (float)$payAmount,
                'pay_status' => 'unpaid',
                'is_multi_accompany' => $isMulti ? 1 : 0,
            ];
            if ($isMulti) {
                $result['participants'] = $participantsReturn;
            }
            return $result;
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 归一化 game_card_ids 参数：单卡或多卡统一为 int 数组（保留先后顺序，去重）
     *
     * @param mixed $rawIds 入参 game_card_ids（数组、JSON 字符串、逗号串均可）
     * @param int   $singleId 入参 game_card_id（单卡场景）
     * @return int[]
     */
    private function normalizeGameCardIds($rawIds, int $singleId): array
    {
        $list = [];
        if (is_array($rawIds)) {
            $list = $rawIds;
        } elseif (is_string($rawIds) && $rawIds !== '') {
            $trimmed = trim($rawIds);
            if ($trimmed !== '' && ($trimmed[0] === '[' || $trimmed[0] === '{')) {
                $decoded = json_decode($trimmed, true);
                if (is_array($decoded)) {
                    $list = $decoded;
                }
            }
            if (empty($list)) {
                $list = preg_split('/\s*,\s*/', $trimmed) ?: [];
            }
        }
        $result = [];
        $seen = [];
        foreach ($list as $v) {
            $id = (int)$v;
            if ($id <= 0 || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $result[] = $id;
        }
        if (empty($result) && $singleId > 0) {
            $result = [$singleId];
        }
        return $result;
    }

    /**
     * 订单支付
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
            $order = Order::lock(true)->find($orderId);
            if (!$order) {
                throw new Exception('订单不存在');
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
                    $userCoupon = \app\admin\model\coupon\UserCoupon::where('id', $order->coupon_id)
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

                // 事务提交后:多陪玩订单先建群再 fan-out N 条通知;单陪玩走原单条通知
                $isMultiAccompany = in_array($order->order_type, ['accompany', 'game_zone'], true)
                    && (int)($order->is_multi_accompany ?? 0) === 1;
                if ($isMultiAccompany) {
                    try {
                        (new AccompanyOrderGroupService())->createForOrder($order);
                    } catch (Throwable $e) {
                        Log::error('多陪玩订单 0 元支付建群失败：' . $e->getMessage(), [
                            'order_id'   => $order->id,
                            'order_type' => (string)$order->order_type,
                        ]);
                    }
                    try {
                        $this->sendMultiAccompanyAcceptOrderNotifications($order);
                    } catch (Throwable $e) {
                        Log::error('多陪玩订单 0 元支付 fan-out 通知失败：' . $e->getMessage(), [
                            'order_id' => $order->id,
                        ]);
                    }
                } else {
                    $this->sendAcceptOrderNotification($order);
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
                    'memo' => '组队订单支付',
                ]);

                // 更新订单状态
                $order->pay_type = $payType;
                $order->pay_status = 'paid';
                $order->pay_time = time();
                $order->save();

                // 标记优惠券为已使用（如果使用了优惠券）
                if ($order->coupon_id > 0) {
                    $userCoupon = \app\admin\model\coupon\UserCoupon::where('id', $order->coupon_id)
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

                // 事务提交后:多陪玩订单先建群再 fan-out N 条通知;单陪玩走原单条通知
                $isMultiAccompany = in_array($order->order_type, ['accompany', 'game_zone'], true)
                    && (int)($order->is_multi_accompany ?? 0) === 1;
                if ($isMultiAccompany) {
                    try {
                        (new AccompanyOrderGroupService())->createForOrder($order);
                    } catch (Throwable $e) {
                        Log::error('多陪玩订单钻石支付建群失败：' . $e->getMessage(), [
                            'order_id'   => $order->id,
                            'order_type' => (string)$order->order_type,
                        ]);
                    }
                    try {
                        $this->sendMultiAccompanyAcceptOrderNotifications($order);
                    } catch (Throwable $e) {
                        Log::error('多陪玩订单钻石支付 fan-out 通知失败：' . $e->getMessage(), [
                            'order_id' => $order->id,
                        ]);
                    }
                } else {
                    $this->sendAcceptOrderNotification($order);
                }

                return [
                    'order_id' => $order->id,
                    'order_no' => $order->order_no,
                    'pay_status' => 'paid',
                    'pay_type' => $payType,
                ];
            }

            $notifyUrl = request()->domain() . '/index.php/api/payNotify/accompany' . ucfirst($payType);

            // 获取游戏信息
            $game = $order->game;
            $gameName = $game ? $game->name : '游戏陪玩';

            // 订单金额按“钻石”计价，第三方支付需要换算为现金金额
            // diamond_cash_ratio 配置：每 1 元可购买多少钻石，默认 10
            $diamondCashRatio = (int)(get_sys_config('diamond_cash_ratio') ?: 10);
            if ($diamondCashRatio <= 0) {
                $diamondCashRatio = 10;
            }
            // 现金金额 = 钻石数量 / 比例，保留两位小数
            $totalAmount = (float)bcdiv((string)$order->pay_amount, (string)$diamondCashRatio, 2);
            if ($totalAmount <= 0) {
                throw new Exception('支付金额必须大于0');
            }

            $paySubject = '组队订单：' . $gameName;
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
     * 推荐大神（搜索陪玩/游戏卡片）
     * @param array $params 搜索参数
     * @return array
     */
    public function recommendMasters(array $params = []): array
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $gender = $params['gender'] ?? 0; // 0=全部,1=男,2=女
        $gameId = $params['game_id'] ?? 0;
        $typeId = $params['type_id'] ?? 0;
        $minPrice = $params['min_price'] ?? 0;
        $maxPrice = $params['max_price'] ?? 0;
        $keyword = $params['keyword'] ?? ''; // 关键词（昵称模糊搜索）
        $randToken = trim((string)($params['rand_token'] ?? ''));

        // 如果有关键词搜索，记录到热门搜索
        if (!empty($keyword)) {
            try {
                $hotSearchService = new HotSearchService();
                $hotSearchService->recordSearch('accompany', $keyword);
            } catch (\Exception $e) {
                // 记录失败不影响搜索功能，只记录日志
                \think\facade\Log::error('记录陪玩搜索关键词失败：' . $e->getMessage());
            }
        }

        $where = [
            ['status', '=', 'enable'],
            ['is_complete', '=', 1], // 只显示信息完善的
            ['price_audit_status', 'in', ['none', 'pass']], // 价格已审核通过或无需审核
        ];

        // 构建查询：直接以游戏名片为主（仅关联获取陪玩、用户、游戏信息）
        $query = GameCard::with(['accompany', 'user', 'game', 'level'])
            ->where($where);

        // 陪玩类型筛选：直接使用游戏名片上的 type_id（原陪玩类型表ID）
        if ($typeId > 0) {
            $query->where('type_id', '=', $typeId);
        }

        // 性别筛选（通过关联查询）
        if ($gender > 0) {
            $userIds = User::where('gender', '=', $gender)->column('id');
            if (empty($userIds)) {
                // 如果没有匹配的用户，返回空结果
                return ['list' => [], 'total' => 0];
            }
            $query->where('user_id', 'in', $userIds);
        }

        // 游戏筛选
        if ($gameId > 0) {
            $query->where('game_id', '=', $gameId);
        }

        // 价格范围筛选
        if ($minPrice > 0) {
            $query->where('price', '>=', $minPrice);
        }
        if ($maxPrice > 0) {
            $query->where('price', '<=', $maxPrice);
        }

        // 昵称模糊搜索
        if (!empty($keyword)) {
            $userIds = User::where('nickname', 'like', '%' . $keyword . '%')->column('id');
            if (empty($userIds)) {
                // 如果没有匹配的用户，返回空结果
                return ['list' => [], 'total' => 0];
            }
            $query->where('user_id', 'in', $userIds);
        }

        // 优先显示 is_priority=1 的游戏卡片，然后按创建时间和ID排序
        // 随机分页（预生成随机队列）
        $randQueue = new RandomQueueService();
        $filters = [
            'gender' => (int)$gender,
            'game_id' => (int)$gameId,
            'type_id' => (int)$typeId,
            'min_price' => (string)$minPrice,
            'max_price' => (string)$maxPrice,
            'keyword' => trim((string)$keyword),
        ];
        $filtersHash = $randQueue->buildFiltersHash($filters);
        $meta = $randQueue->getMeta(self::RAND_SCENE_RECOMMEND_MASTERS, $randToken);
        if (!$meta || ($meta['filters_hash'] ?? '') !== $filtersHash) {
            $total = (int)$query->count();
            $maxIds = (int)(config('random_queue.max_ids') ?? 8000);
            $ids = $query->order('is_priority', 'desc')
                ->order('create_time', 'desc')
                ->order('id', 'desc')
                ->limit($maxIds > 0 ? $maxIds : 8000)
                ->column('id');
            $randToken = $randQueue->initQueue(self::RAND_SCENE_RECOMMEND_MASTERS, $filtersHash, $ids, $total);
        }

        $ids = $randQueue->sliceIds(self::RAND_SCENE_RECOMMEND_MASTERS, $randToken, (int)$page, (int)$limit);
        $meta2 = $randQueue->getMeta(self::RAND_SCENE_RECOMMEND_MASTERS, $randToken);
        $total = (int)($meta2['total'] ?? 0);

        $items = [];
        if (!empty($ids)) {
            $rows = GameCard::with(['accompany', 'user', 'game', 'level'])
                ->where($where)
                ->whereIn('id', $ids)
                ->select();
            $map = [];
            foreach ($rows as $r) {
                $map[(int)$r->id] = $r;
            }
            foreach ($ids as $id) {
                if (isset($map[$id])) {
                    $items[] = $map[$id];
                }
            }
        }

        $userIdsForPresence = [];
        foreach ($items as $item) {
            if (!empty($item->user_id)) {
                $userIdsForPresence[] = (int)$item->user_id;
            }
        }
        $presenceBatch = (new \app\common\service\PresenceService())->batchGetOnlineState($userIdsForPresence);

        $result = [];
        foreach ($items as $item) {
            // 计算年龄（优先使用陪玩表的生日，如果没有则使用用户表的生日）
            $age = 0;
            $birthday = null;
            if ($item->accompany && $item->accompany->birthday) {
                // 陪玩表的生日是时间戳
                $birthday = $item->accompany->birthday;
            } elseif ($item->user && $item->user->birthday) {
                // 用户表的生日是date格式
                $birthday = $item->user->birthday;
            }

            if ($birthday) {
                $birthdayTimestamp = null;
                // 如果是时间戳，转换为日期
                if (is_numeric($birthday)) {
                    // 秒级时间戳（10位）
                    $birthdayTimestamp = intval($birthday);
                    // 如果时间戳有效，直接使用时间戳计算年龄
                    if ($birthdayTimestamp) {
                        try {
                            $birthDateTime = new \DateTime('@' . $birthdayTimestamp);
                            $currentDateTime = new \DateTime();
                            $age = $currentDateTime->diff($birthDateTime)->y;
                        } catch (\Exception $e) {
                            // 如果 DateTime 创建失败，使用简单的年份差计算
                            $birthYear = (int)date('Y', $birthdayTimestamp);
                            $currentYear = (int)date('Y');
                            if ($birthYear > 1900 && $birthYear <= $currentYear) {
                                $age = $currentYear - $birthYear;
                            } else {
                                $age = 0;
                            }
                        }
                    }
                } else {
                    // 字符串格式的日期（用户表的生日）
                    try {
                        $birthDateTime = new \DateTime($birthday);
                        $currentDateTime = new \DateTime();
                        $age = $currentDateTime->diff($birthDateTime)->y;
                    } catch (\Exception $e) {
                        // 如果日期解析失败，使用简单的年份差计算
                        $birthTimestamp = strtotime($birthday);
                        if ($birthTimestamp !== false) {
                            $birthYear = (int)date('Y', $birthTimestamp);
                            $currentYear = (int)date('Y');
                            if ($birthYear > 1900 && $birthYear <= $currentYear) {
                                $age = $currentYear - $birthYear;
                            } else {
                                $age = 0;
                            }
                        } else {
                            $age = 0;
                        }
                    }
                }
            }

            // 获取陪玩类型名称（从游戏认证中获取）
            $typeId = 0;
            $typeName = '';
            // 通过游戏认证获取陪玩类型
            $gameAuth = GameAuth::where('accompany_id', $item->accompany_id)
                ->where('game_id', $item->game_id)
                ->where('audit_status', 'pass')
                ->find();
            if ($gameAuth && $gameAuth->type_id > 0) {
                $typeId = $gameAuth->type_id;
                $type = Type::find($typeId);
                $typeName = $type ? $type->name : '';
            }

            // 获取游戏信息
            $game = $item->game;
            $gameName = $game ? $game->name : '';
            $gameIcon = $game ? $game->icon : '';
            $priceUnit = $game ? ($game->price_unit ?? 'hour') : 'hour';

            // 获取用户信息
            $user = $item->user;
            $gender = $user ? ($user->gender ?? 0) : 0;
            $nickname = $user ? ($user->nickname ?? '') : '';

            // 获取陪玩信息
            $accompany = $item->accompany;
            $rating = $accompany ? floatval($accompany->rating ?? 0) : 0;

            // 获取陪玩等级
            $level = $item->level;

            $uidRow = (int)($item->user_id ?? 0);
            $pst = $presenceBatch[$uidRow] ?? [
                'presence_status' => 'offline',
                'work_status' => 'idle',
                'online_state' => 'offline',
                'last_seen' => 0,
            ];

            $result[] = [
                'id' => $item->id,
                'accompany_id' => $item->accompany_id,
                'user_id' => $item->user_id,
                'game_id' => $item->game_id,
                'game_name' => $gameName,
                'game_icon' => $gameIcon,
                'price_unit' => $priceUnit,
                'type_id' => $typeId,
                'type_name' => $typeName,
                'intro' => $item->intro ?? '',
                'price' => floatval($item->price ?? 0),
                'level_id' => $level->id ?? 0,
                'level_code' => $level->level_code ?? '',
                'level_name' => $level->level_name ?? '',
                'age' => $age,
                'gender' => intval($gender),
                'gender_text' => $this->getGenderText($gender),
                'nickname' => $nickname,
                'avatar' => $user ? (string)($user->avatar ?? '') : '',
                'accompany_home_background' => $user ? (string)($user->accompany_home_background ?? '') : '',
                'rating' => $rating,
                'rank_tag' => $item->rank_tag ?? '',
                'voice_intro' => $item->voice_intro ?? '',
                'voice_intro_duration' => intval($item->voice_intro_duration ?? 0),
                'home_image' => $item->home_image ?? '',
                'is_priority' => intval($item->is_priority ?? 0),
                'presence_status' => $pst['presence_status'],
                'work_status' => $pst['work_status'],
                'online_state' => $pst['online_state'],
                'last_seen' => $pst['last_seen'],
                'online_status' => ($pst['online_state'] === 'offline') ? 'offline' : 'online',
            ];
        }

        // 根据当前用户的标签进行个性化排序（不改变总数和返回字段）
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
                        mb_strtolower((string)($row['intro'] ?? '')),
                        mb_strtolower((string)($row['rank_tag'] ?? '')),
                        mb_strtolower((string)($row['nickname'] ?? '')),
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
            'total' => $total,
            'page' => (int)$page,
            'limit' => (int)$limit,
            'rand_token' => $randToken,
        ];
    }

    /**
     * 推荐游戏
     * @param array $params 查询参数
     * @return array
     */
    public function recommendGames(array $params = []): array
    {
        $limit = $params['limit'] ?? 10;

        $list = Game::where('status', 'enable')
            ->with(['category', 'gameAccompanyTypes' => fn($q) => $q->with('levels')])
            ->order('is_hot', 'desc')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->limit($limit)
            ->select();

        $result = [];
        foreach ($list as $game) {
            $minPrice = 0.0;
            $maxPrice = 0.0;
            foreach ($game->gameAccompanyTypes ?? [] as $type) {
                foreach ($type->levels ?? [] as $l) {
                    $minPrice = $minPrice === 0.0 ? (float)$l->min_price : min($minPrice, (float)$l->min_price);
                    $maxPrice = max($maxPrice, (float)$l->max_price);
                }
            }
            $result[] = [
                'id' => $game->id,
                'category_id' => $game->category_id,
                'category_name' => $game->category->name ?? '',
                'name' => $game->name,
                'icon' => $game->icon,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'is_hot' => intval($game->is_hot ?? 0),
                'weigh' => intval($game->weigh ?? 0),
            ];
        }

        return $result;
    }

    /**
     * 提交陪玩订单评价（关联到订单）
     * @param int $userId 用户ID
     * @param array $params 参数：order_id,rating,content,images,tag_ids
     * @return array
     * @throws \Throwable
     */
    public function submitReview(int $userId, array $params): array
    {
        $orderId = (int)($params['order_id'] ?? 0);
        $rating = (int)($params['rating'] ?? 0);
        $content = (string)($params['content'] ?? '');
        $images = (array)($params['images'] ?? []);
        $tagIds = (array)($params['tag_ids'] ?? []);
        $isAnonymous = intval($params['is_anonymous'] ?? 0) === 1 ? 1 : 0;

        if ($orderId <= 0) {
            throw new \Exception('订单ID不能为空');
        }
        if ($rating < 1 || $rating > 5) {
            throw new \Exception('评分范围为1-5分');
        }
        if (trim($content) === '') {
            throw new \Exception('请填写评价内容');
        }
        if (!is_array($images)) {
            $images = [];
        }
        if (!is_array($tagIds)) {
            $tagIds = [];
        }

        // 验证订单
        $order = \app\admin\model\accompany\Order::where('id', $orderId)
            ->where('user_id', $userId)
            ->where('order_type', 'accompany')
            ->find();
        if (!$order) {
            throw new \Exception('订单不存在或无权限');
        }
        if ($order->order_status !== 'completed') {
            throw new \Exception('订单未完成，无法评价');
        }

        // 检查是否已评价
        $existingReview = \app\admin\model\accompany\Review::where('order_id', $orderId)
            ->where('review_type', 'accompany')
            ->find();
        if ($existingReview) {
            throw new \Exception('该订单已评价');
        }

        // 机审判定（开关开启时）：违规抛异常拦截，疑似转人工
        $moderation = new \app\common\service\ContentModerationService();
        $auditStatus = 'pending';
        if ($moderation->isEnabled()) {
            $auditStatus = $moderation->auditStatusOrThrow([trim($content)], $images);
        }

        Db::startTrans();
        try {
            // 创建评价
            $review = \app\admin\model\accompany\Review::create([
                'review_type' => 'accompany',
                'zone_id' => 0,
                'user_id' => $userId,
                'accompany_id' => (int)($order->accompany_id ?? 0),
                'accompany_user_id' => (int)($order->accompany_user_id ?? 0),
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
            $tagIds = array_filter(array_map('intval', $tagIds), fn($v) => $v > 0);
            if (!empty($tagIds)) {
                $relations = [];
                foreach ($tagIds as $tid) {
                    $relations[] = ['review_id' => $review->id, 'tag_id' => $tid];
                }
                if (!empty($relations)) {
                    (new ReviewTagRelation())->saveAll($relations);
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
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 获取游戏名片详情（根据用户ID）
     * @param int $userId 用户ID
     * @param int|null $currentUserId 当前用户ID（用于判断是否关注）
     * @return array|null
     */
    public function getGameCardDetailByUserId(int $userId, ?int $currentUserId = null): ?array
    {
        // 根据user_id获取陪玩信息
        $accompany = Accompany::where('user_id', $userId)
            ->where('status', 'enable')
            ->where('audit_status', 'pass')
            ->find();

        if (!$accompany) {
            return null;
        }

        // 获取用户信息
        $user = $accompany->user;
        if (!$user) {
            return null;
        }

        // 获取该用户的所有游戏名片（启用状态），关联游戏与等级
        $gameCards = GameCard::where('user_id', $userId)
            ->where('accompany_id', $accompany->id)
            ->where('status', 'enable')
            ->with(['game', 'level'])
            ->order('is_priority', 'desc')
            ->order('id', 'asc')
            ->select();

        // 计算年龄
        $age = 0;
        $birthday = $accompany->birthday;
        if ($birthday) {
            try {
                $birthDateTime = new \DateTime('@' . $birthday);
                $currentDateTime = new \DateTime();
                $age = $currentDateTime->diff($birthDateTime)->y;
            } catch (\Exception $e) {
                // 如果日期解析失败，使用简单的年份差计算
                $birthYear = (int)date('Y', $birthday);
                $currentYear = (int)date('Y');
                if ($birthYear > 1900 && $birthYear <= $currentYear) {
                    $age = $currentYear - $birthYear;
                }
            }
        }

        // 判断是否关注
        $isFollowed = false;
        if ($currentUserId && $currentUserId > 0) {
            $follow = Follow::where('user_id', $currentUserId)
                ->where('follow_user_id', $user->id)
                ->find();
            $isFollowed = $follow ? true : false;
        }

        // 获取游戏技能（树结构）
        $gameSkills = $this->getGameSkillsTree($accompany->id);

        // 获取用户陪玩权益列表
        $benefits = $this->getBenefitList();

        // 获取陪玩类型（直接使用陪玩表的type_id，对应原陪玩类型表）
        $typeId = (int)($accompany->type_id ?? 0);
        $typeName = '';
        if ($typeId > 0) {
            $type = Type::find($typeId);
            $typeName = $type ? $type->name : '';
        }

        // 构建游戏名片列表（仅返回已完善的游戏名片）
        $accompanyService = new AccompanyService();
        $gameCardList = [];
        foreach ($gameCards as $gameCard) {
            // 游戏名片未完善时，不对外展示
            if (!$accompanyService->checkGameCardComplete($gameCard)) {
                continue;
            }
            $game = $gameCard->game;
            if (!$game) {
                continue;
            }
            $level = $gameCard->level;

            $gameCardList[] = [
                'id' => $gameCard->id,
                'game_id' => $gameCard->game_id,
                'game_name' => $game->name ?? '',
                'game_icon' => $game->icon ?? '',
                'price' => floatval($gameCard->price ?? 0),
                'price_unit' => $game->price_unit ?? 'hour',
                'rank_tag' => $gameCard->rank_tag ?? '',
                'intro' => $gameCard->intro ?? '',
                'home_image' => $gameCard->home_image ?? '',
                'voice_intro' => $gameCard->voice_intro ?? '',
                'voice_intro_duration' => intval($gameCard->voice_intro_duration ?? 0),
                'home_photos' => $gameCard->home_photos ?? [],
                'is_priority' => intval($gameCard->is_priority ?? 0),
                // 陪玩类型（来自游戏名片上的 type_id）
                'type_id' => (int)($gameCard->type_id ?? 0),
                'type_name' => $type->name ?? '',
                // 陪玩等级信息
                'level_id' => $level->id ?? 0,
                'level_code' => $level->level_code ?? '',
                'level_name' => $level->level_name ?? '',
                'level_min_price' => $level ? (float)$level->min_price : 0.0,
                'level_max_price' => $level ? (float)$level->max_price : 0.0,
            ];
        }

        $accompanyUid = (int)($accompany->user_id ?? 0);
        $pstAcc = (new PresenceService())->getOnlineState($accompanyUid);

        // 陪玩信息
        $accompanyInfo = $this->appendClubFieldsToAccompanyInfo([
            'id' => $accompany->id,
            'user_id' => $accompany->user_id,
            'invite_code' => $user->invite_code ?? '',
            'is_followed' => $isFollowed,
            'avatar' => $user->avatar ?? '',
            'nickname' => $user->nickname ?? '',
            'gender' => intval($user->gender ?? 0),
            'gender_text' => $this->getGenderText($user->gender ?? 0),
            'age' => $age,
            'type_id' => $typeId,
            'type_name' => $typeName,
            'rating' => floatval($accompany->rating ?? 0),
            'order_count' => intval($accompany->order_count ?? 0),
            'presence_status' => $pstAcc['presence_status'],
            'work_status' => $pstAcc['work_status'],
            'online_state' => $pstAcc['online_state'],
            'last_seen' => $pstAcc['last_seen'],
            'online_status' => ($pstAcc['online_state'] === 'offline') ? 'offline' : 'online',
            'accompany_home_background' => $user->accompany_home_background ?? '',
        ], $user);

        return [
            'game_cards' => $gameCardList,
            'accompany' => $accompanyInfo,
            'game_skills' => $gameSkills,
            'benefits' => $benefits,
        ];
    }

    /**
     * 获取游戏名片详情（包含陪玩信息）
     * @param int $gameCardId 游戏名片ID
     * @param int|null $currentUserId 当前登录用户ID（用于判断是否关注）
     * @return array|null
     */
    public function getGameCardDetail(int $gameCardId, ?int $currentUserId = null): ?array
    {
        // 获取游戏名片信息
        $gameCard = GameCard::where('id', $gameCardId)
            ->where('status', 'enable')
            ->with(['game', 'accompany'])
            ->find();

        if (!$gameCard) {
            return null;
        }

        // 获取游戏信息
        $game = $gameCard->game;
        if (!$game) {
            return null;
        }

        // 获取陪玩信息
        $accompany = $gameCard->accompany;
        if (!$accompany || $accompany->status !== 'enable' || $accompany->audit_status !== 'pass') {
            return null;
        }

        // 获取用户信息
        $user = $accompany->user;
        if (!$user) {
            return null;
        }

        // 计算年龄
        $age = 0;
        $birthday = $accompany->birthday;
        if ($birthday) {
            try {
                $birthDateTime = new \DateTime('@' . $birthday);
                $currentDateTime = new \DateTime();
                $age = $currentDateTime->diff($birthDateTime)->y;
            } catch (\Exception $e) {
                // 如果日期解析失败，使用简单的年份差计算
                $birthYear = (int)date('Y', $birthday);
                $currentYear = (int)date('Y');
                if ($birthYear > 1900 && $birthYear <= $currentYear) {
                    $age = $currentYear - $birthYear;
                }
            }
        }

        // 判断是否关注
        $isFollowed = false;
        if ($currentUserId && $currentUserId > 0) {
            $follow = Follow::where('user_id', $currentUserId)
                ->where('follow_user_id', $user->id)
                ->find();
            $isFollowed = $follow ? true : false;
        }

        // 获取游戏技能（树结构）
        $gameSkills = $this->getGameSkillsTree($accompany->id);

        // 获取用户陪玩权益列表
        $benefits = $this->getBenefitList();

        // 获取陪玩类型（直接使用陪玩表的type_id，对应原陪玩类型表）
        $typeId = (int)($accompany->type_id ?? 0);
        $typeName = '';
        if ($typeId > 0) {
            $type = Type::find($typeId);
            $typeName = $type ? $type->name : '';
        }

        // 游戏名片信息
        $gameCardInfo = [
            'id' => $gameCard->id,
            'game_id' => $gameCard->game_id,
            'game_name' => $game->name ?? '',
            'game_icon' => $game->icon ?? '',
            'price' => floatval($gameCard->price ?? 0),
            'price_unit' => $game->price_unit ?? 'hour',
            'rank_tag' => $gameCard->rank_tag ?? '',
            'intro' => $gameCard->intro ?? '',
            'home_image' => $gameCard->home_image ?? '',
            'voice_intro' => $gameCard->voice_intro ?? '',
            'voice_intro_duration' => intval($gameCard->voice_intro_duration ?? 0),
            'home_photos' => $gameCard->home_photos ?? [],
            'is_priority' => intval($gameCard->is_priority ?? 0),
        ];

        $accompanyUid2 = (int)($accompany->user_id ?? 0);
        $pstAcc2 = (new PresenceService())->getOnlineState($accompanyUid2);

        // 陪玩信息
        $accompanyInfo = $this->appendClubFieldsToAccompanyInfo([
            'id' => $accompany->id,
            'user_id' => $accompany->user_id,
            'is_followed' => $isFollowed,
            'avatar' => $user->avatar ?? '',
            'nickname' => $user->nickname ?? '',
            'gender' => intval($user->gender ?? 0),
            'gender_text' => $this->getGenderText($user->gender ?? 0),
            'age' => $age,
            'type_id' => $typeId,
            'type_name' => $typeName,
            'rating' => floatval($accompany->rating ?? 0),
            'order_count' => intval($accompany->order_count ?? 0),
            'presence_status' => $pstAcc2['presence_status'],
            'work_status' => $pstAcc2['work_status'],
            'online_state' => $pstAcc2['online_state'],
            'last_seen' => $pstAcc2['last_seen'],
            'online_status' => ($pstAcc2['online_state'] === 'offline') ? 'offline' : 'online',
            'accompany_home_background' => $user->accompany_home_background ?? '',
        ], $user);

        return [
            'game_card' => $gameCardInfo,
            'accompany' => $accompanyInfo,
            'game_skills' => $gameSkills,
            'benefits' => $benefits,
        ];
    }

    /**
     * 获取用户陪玩权益列表
     * @return array
     */
    private function getBenefitList(): array
    {
        // 获取所有启用的权益，按权重排序
        $list = Benefit::where('status', 'enable')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->select();

        $result = [];
        foreach ($list as $benefit) {
            $result[] = [
                'id' => $benefit->id,
                'title' => $benefit->title ?? '',
                'image' => $benefit->image ?? '',
            ];
        }

        return $result;
    }

    /**
     * 获取游戏技能列表
     * @param int $accompanyId 陪玩ID
     * @return array
     */
    private function getGameSkillsTree(int $accompanyId): array
    {
        // 获取该陪玩的所有游戏认证（审核通过的，按时间倒序，保证最新的在前）
        $gameAuths = GameAuth::where('accompany_id', $accompanyId)
            ->where('audit_status', 'pass')
            ->with(['game'])
            ->order('create_time', 'desc')
            ->order('id', 'desc')
            ->select();

        if ($gameAuths->isEmpty()) {
            return [];
        }

        // 按游戏去重：同一游戏只保留最新的一条认证
        $result = [];
        $seenGameIds = [];
        foreach ($gameAuths as $auth) {
            $game = $auth->game;
            if (!$game) {
                continue;
            }
            $gameId = (int)$game->id;
            if ($gameId <= 0 || isset($seenGameIds[$gameId])) {
                // 已经有这个游戏的记录，则跳过（因为当前记录比之前的旧）
                continue;
            }
            $seenGameIds[$gameId] = true;

            $result[] = [
                'game_id' => $gameId,
                'game_name' => $game->name,
                'game_icon' => $game->icon ?? '',
                'skill_intro' => $auth->skill_intro ?? '',
                'form_data' => $auth->form_data ?? [],
            ];
        }

        return $result;
    }

    /**
     * 获取相关推荐（推荐其他陪玩）
     * @param int $accompanyId 当前陪玩ID
     * @param int $limit 数量限制
     * @return array
     */
    public function getRelatedAccompany(int $accompanyId, int $limit = 10): array
    {
        // 获取当前陪玩信息
        $currentAccompany = Accompany::find($accompanyId);
        if (!$currentAccompany) {
            return [];
        }

        // 先获取符合条件的陪玩ID列表（排除当前陪玩）
        $accompanyIds = Accompany::where('status', 'enable')
            ->where('audit_status', 'pass')
            ->where('id', '<>', $accompanyId)
            ->column('id');

        if (empty($accompanyIds)) {
            return [];
        }

        // 优先推荐相同类型的陪玩
        $where = [
            ['status', '=', 'enable'],
            ['is_complete', '=', 1],
            ['price_audit_status', 'in', ['none', 'pass']],
            ['accompany_id', 'in', $accompanyIds],
        ];

        // 相关推荐统一以游戏名片为主，关联陪玩、用户、游戏和等级
        $query = GameCard::with(['accompany', 'user', 'game', 'level'])
            ->where($where);

        // 优先推荐相同类型的陪玩：使用陪玩表的 type_id，并通过游戏名片的 type_id 进行匹配
        if ($currentAccompany->type_id > 0) {
            $typeId = (int)$currentAccompany->type_id;
            $query->where(function ($q) use ($typeId, $accompanyIds) {
                $q->where('type_id', '=', $typeId)
                  ->whereOr('accompany_id', 'in', $accompanyIds);
            });
        }

        $list = $query->order('is_priority', 'desc')
            ->order('create_time', 'desc')
            ->order('id', 'desc')
            ->limit($limit)
            ->select();

        $uidsRel = [];
        foreach ($list as $item) {
            if (!empty($item->user_id)) {
                $uidsRel[] = (int)$item->user_id;
            }
        }
        $presenceRel = (new PresenceService())->batchGetOnlineState($uidsRel);

        $result = [];
        foreach ($list as $item) {
            // 计算年龄
            $age = 0;
            $birthday = null;
            if ($item->accompany && $item->accompany->birthday) {
                $birthday = $item->accompany->birthday;
            } elseif ($item->user && $item->user->birthday) {
                $birthday = $item->user->birthday;
            }

            if ($birthday) {
                if (is_numeric($birthday) && $birthday > 1000000000) {
                    try {
                        $birthDateTime = new \DateTime('@' . $birthday);
                        $currentDateTime = new \DateTime();
                        $age = $currentDateTime->diff($birthDateTime)->y;
                    } catch (\Exception $e) {
                        $birthYear = (int)date('Y', $birthday);
                        $currentYear = (int)date('Y');
                        if ($birthYear > 1900 && $birthYear <= $currentYear) {
                            $age = $currentYear - $birthYear;
                        }
                    }
                } else {
                    try {
                        $birthDateTime = new \DateTime($birthday);
                        $currentDateTime = new \DateTime();
                        $age = $currentDateTime->diff($birthDateTime)->y;
                    } catch (\Exception $e) {
                        // 忽略错误
                    }
                }
            }

            // 获取陪玩类型（直接使用游戏名片上的 type_id，对应原陪玩类型表）
            $typeId = (int)($item->type_id ?? 0);
            $typeName = '';
            if ($typeId > 0) {
                $type = Type::find($typeId);
                $typeName = $type ? $type->name : '';
            }

            // 获取游戏信息
            $game = $item->game;
            $gameName = $game ? $game->name : '';
            $gameIcon = $game ? $game->icon : '';
            $priceUnit = $game ? ($game->price_unit ?? 'hour') : 'hour';

            // 获取用户信息
            $user = $item->user;
            $gender = $user ? ($user->gender ?? 0) : 0;
            $nickname = $user ? ($user->nickname ?? '') : '';

            // 获取陪玩信息
            $accompany = $item->accompany;
            $rating = $accompany ? floatval($accompany->rating ?? 0) : 0;

            // 获取等级信息（来自游戏名片上的 level_id）
            $level = $item->level;

            $uidRel = (int)($item->user_id ?? 0);
            $pstRel = $presenceRel[$uidRel] ?? [
                'presence_status' => 'offline',
                'work_status' => 'idle',
                'online_state' => 'offline',
                'last_seen' => 0,
            ];

            $result[] = [
                'id' => $item->id,
                'accompany_id' => $item->accompany_id,
                'user_id' => $item->user_id,
                'game_id' => $item->game_id,
                'game_name' => $gameName,
                'game_icon' => $gameIcon,
                'price_unit' => $priceUnit,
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
                'gender' => intval($gender),
                'gender_text' => $this->getGenderText($gender),
                'nickname' => $nickname,
                'avatar' => $user ? (string)($user->avatar ?? '') : '',
                'accompany_home_background' => $user ? (string)($user->accompany_home_background ?? '') : '',
                'rating' => $rating,
                'rank_tag' => $item->rank_tag ?? '',
                'voice_intro' => $item->voice_intro ?? '',
                'voice_intro_duration' => intval($item->voice_intro_duration ?? 0),
                'home_image' => $item->home_image ?? '',
                'is_priority' => intval($item->is_priority ?? 0),
                'presence_status' => $pstRel['presence_status'],
                'work_status' => $pstRel['work_status'],
                'online_state' => $pstRel['online_state'],
                'last_seen' => $pstRel['last_seen'],
                'online_status' => ($pstRel['online_state'] === 'offline') ? 'offline' : 'online',
            ];
        }

        return $result;
    }

    /**
     * 获取可用优惠券列表
     * @param int $userId 用户ID
     * @param float $orderAmount 订单金额（用于筛选满减优惠券，0表示不筛选）
     * @return array
     */
    public function getAvailableCoupons(int $userId, float $orderAmount = 0): array
    {
        $time = time();
        $hasValidStartTimeColumn = CouponService::userCouponHasColumn('valid_start_time');
        $couponQuery = \app\admin\model\coupon\UserCoupon::where('user_id', $userId)
            ->where('use_status', 'unused');
        if ($hasValidStartTimeColumn) {
            $couponQuery->where(function ($query) use ($time) {
                $query->where('valid_start_time', 0)->whereOr('valid_start_time', '<=', $time);
            });
        }
        $coupons = $couponQuery
            ->where(function ($query) use ($time) {
                $query->where('expire_time', 0)->whereOr('expire_time', '>', $time);
            })
            ->order('obtain_time', 'desc')
            ->select();

        $list = [];
        foreach ($coupons as $coupon) {
            // 如果是满减类型优惠券，需要检查订单金额是否满足条件
            if ($coupon->type === 'full_reduce') {
                // 如果传入了订单金额，需要满足满减条件
                if ($orderAmount > 0 && $coupon->condition_amount > 0) {
                    if ($orderAmount < $coupon->condition_amount) {
                        // 订单金额不满足满减条件，跳过
                        continue;
                    }
                }
            }
            // 金额校验：任意类型优惠券都不能使支付金额<=0
            if ($orderAmount > 0) {
                $afterAmount = (float)bcsub((string)$orderAmount, (string)$coupon->deduct_amount, 2);
                if ($afterAmount <= 0) {
                    continue;
                }
            }

            $list[] = [
                'id' => $coupon->id,
                'coupon_id' => $coupon->coupon_id,
                'coupon_name' => $coupon->coupon_name,
                'type' => $coupon->type,
                'condition_amount' => (float)$coupon->condition_amount,
                'deduct_amount' => (float)$coupon->deduct_amount,
                'obtain_time' => $coupon->obtain_time,
                'valid_start_time' => $hasValidStartTimeColumn
                    ? (int)($coupon->valid_start_time ?? 0)
                    : (int)($coupon->obtain_time ?? 0),
                'expire_time' => $coupon->expire_time,
                'is_not_started' => false,
                'valid_status' => 'unused',
            ];
        }

        return $list;
    }

    /**
     * 获取预约时间列表（根据日期查询当天所有预约时间，返回是否可预约）
     * @param int $accompanyId 陪玩ID
     * @param string $date 日期（格式：Y-m-d）
     * @return array
     */
    public function getAppointmentTimeList(int $accompanyId, string $date): array
    {
        // 验证日期格式
        $timestamp = strtotime($date);
        if ($timestamp === false) {
            throw new Exception('日期格式错误，请使用 Y-m-d 格式');
        }

        // 获取当天的开始和结束时间戳
        $startTimestamp = strtotime($date . ' 00:00:00');
        $endTimestamp = strtotime($date . ' 23:59:59');

        // 查询该陪玩在该日期已确认的预约订单（order_status != 'pending'）
        $confirmedOrders = Order::where('accompany_id', $accompanyId)
            ->where('appointment_time', '>=', $startTimestamp)
            ->where('appointment_time', '<=', $endTimestamp)
            ->where('appointment_time', '>', 0)
            ->where('order_status', '<>', 'pending')
            ->where('order_status', '<>', 'cancelled')
            ->column('appointment_time');

        // 将已确认的预约时间转换为数组，便于快速查找
        $confirmedTimes = array_flip($confirmedOrders);

        // 生成当天所有30分钟间隔的时间段
        $timeList = [];
        $currentTime = $startTimestamp;
        $now = time();
        // 预约时间限制：至少晚于“自动取消分钟数 + 15分钟”
        $autoCloseMinutes = (int)get_sys_config('player_order_auto_close_time', 'order', true);
        if ($autoCloseMinutes < 0) {
            $autoCloseMinutes = 0;
        }
        $minAdvanceMinutes = $autoCloseMinutes + 15;
        $minBookTimestamp = $now + ($minAdvanceMinutes * 60);

        while ($currentTime <= $endTimestamp) {
            // 只显示满足最小预约提前量的时间
            if ($currentTime >= $minBookTimestamp) {
                $isAvailable = !isset($confirmedTimes[$currentTime]);
                
                $timeList[] = [
                    'time' => $currentTime,
                    'time_text' => date('H:i', $currentTime),
                    'is_available' => $isAvailable,
                ];
            }

            // 增加30分钟
            $currentTime += 1800; // 30分钟 = 1800秒
        }

        return $timeList;
    }

    /**
     * 获取陪玩接单列表（所有状态，分页）
     * @param int $accompanyUserId 陪玩用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @param string $orderStatus 订单状态筛选（可选）
     * @return array
     */
    public function getAcceptableOrderList(int $accompanyUserId, int $page = 1, int $limit = 10, string $orderStatus = ''): array
    {
        // 既要本人作为单陪玩订单的 accompany_user_id,也要本人作为多陪玩订单的 participant
        // (玩法订单主单 accompany_user_id=0,只靠 participant 反查)
        $participantOrderIds = OrderParticipant::where('accompany_user_id', $accompanyUserId)
            ->column('order_id');

        $query = Order::with(['user', 'game', 'gameCard', 'gameZone'])
            ->where(function ($q) use ($accompanyUserId, $participantOrderIds) {
                $q->where('accompany_user_id', $accompanyUserId);
                if (!empty($participantOrderIds)) {
                    $q->whereOr('id', 'in', $participantOrderIds);
                }
            });

        // 订单状态筛选（可选）
        if (!empty($orderStatus)) {
            $query->where('order_status', $orderStatus);
        }

        // 分页查询
        $paginate = $query->order('create_time', 'desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ]);

        $list = [];
        foreach ($paginate->items() as $order) {
            $user = $order->user;
            $game = $order->game;
            $gameCard = $order->gameCard;

            // 当前陪玩本人订单锁价（多陪玩订单从 participant 取）
            $isMulti = (int)($order->is_multi_accompany ?? 0) === 1;
            $accompanyUnitPrice = (float)$order->unit_price;
            $accompanyGameCard = $gameCard;
            $participant = null;
            if ($isMulti) {
                $participant = OrderParticipant::where('order_id', $order->id)
                    ->where('accompany_user_id', $accompanyUserId)
                    ->find();
                if ($participant) {
                    $accompanyUnitPrice = (float)$participant->unit_price;
                    if ((int)($participant->game_card_id ?? 0) > 0) {
                        $accompanyGameCard = GameCard::find((int)$participant->game_card_id) ?: $gameCard;
                    }
                }
            }
            $gameCardPrice = (float)($accompanyGameCard->price ?? 0);

            // 本人对该订单的接单状态(供前端切换按钮态)
            //   - 多陪玩:取自 participant 行
            //   - 单陪玩:我是唯一参与者,等价于 order.order_status
            if ($isMulti) {
                $myParticipantStatus = $participant ? (string)$participant->status : '';
            } else {
                $myParticipantStatus = (string)($order->order_status ?? '');
            }

            // 计算订单过期时间
            $expireTime = 0;
            $isAppointment = ($order->appointment_time ?? 0) > 0;
            
            if ($isAppointment) {
                // 预约单：过期时间 = 预约时间 - 配置的分钟数
                $autoCloseTime = (int)get_sys_config('player_subscribe_auto_close_time', 'order', true);
                if ($autoCloseTime > 0) {
                    $expireTime = $order->appointment_time - ($autoCloseTime * 60);
                }
            } else {
                // 组队单：过期时间 = 订单创建时间 + 配置的分钟数
                $autoCloseTime = (int)get_sys_config('player_order_auto_close_time', 'order', true);
                if ($autoCloseTime > 0) {
                    $expireTime = $order->create_time + ($autoCloseTime * 60);
                }
            }
            
            $zoneTitle = ($order->order_type === 'game_zone' && $order->gameZone)
                ? (string)($order->gameZone->title ?? '')
                : '';

            $participantsPayload = [];
            if ($isMulti) {
                $participantsPayload = $this->buildOrderParticipantsList((int)$order->id);
            }

            $list[] = [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'order_type' => (string)$order->order_type,
                'zone_id' => (int)($order->zone_id ?? 0),
                'zone_title' => $zoneTitle,
                'is_multi_accompany' => $isMulti ? 1 : 0,
                'chat_group_id' => (string)($order->chat_group_id ?? ''),
                'my_participant_status' => $myParticipantStatus,
                'user_id' => $order->user_id,
                'user_nickname' => $user ? $user->nickname : '',
                'user_avatar' => $user ? $user->avatar : '',
                'game_id' => $order->game_id,
                'game_name' => $game ? $game->name : '',
                'game_icon' => $game ? $game->icon : '',
                'game_card_id' => $order->game_card_id,
                'unit_price' => (float)$order->unit_price,
                'accompany_unit_price' => $accompanyUnitPrice,
                'game_card_price' => $gameCardPrice,
                'price_unit' => $order->price_unit,
                'duration' => (float)$order->duration,
                'total_amount' => (float)$order->total_amount,
                'coupon_amount' => (float)$order->coupon_amount,
                'pay_amount' => (float)$order->pay_amount,
                'pay_status' => $order->pay_status,
                'pay_type' => $order->pay_type,
                'pay_time' => $order->pay_time ?? 0,
                'pay_time_text' => $order->pay_time > 0 ? date('Y-m-d H:i:s', $order->pay_time) : '',
                'order_status' => $order->order_status,
                'accept_time' => $order->accept_time ?? 0,
                'accept_time_text' => $order->accept_time > 0 ? date('Y-m-d H:i:s', $order->accept_time) : '',
                'start_time' => $order->start_time ?? 0,
                'start_time_text' => $order->start_time > 0 ? date('Y-m-d H:i:s', $order->start_time) : '',
                'end_time' => $order->end_time ?? 0,
                'end_time_text' => $order->end_time > 0 ? date('Y-m-d H:i:s', $order->end_time) : '',
                'complete_time' => $order->complete_time ?? 0,
                'complete_time_text' => $order->complete_time > 0 ? date('Y-m-d H:i:s', $order->complete_time) : '',
                'cancel_time' => $order->cancel_time ?? 0,
                'cancel_time_text' => $order->cancel_time > 0 ? date('Y-m-d H:i:s', $order->cancel_time) : '',
                'cancel_reason' => $order->cancel_reason ?? '',
                'customer_requirement' => $order->customer_requirement ?? '',
                'appointment_time' => $order->appointment_time ?? 0,
                'appointment_time_text' => $order->appointment_time > 0 ? date('Y-m-d H:i', $order->appointment_time) : '',
                'create_time' => $order->create_time,
                'create_time_text' => date('Y-m-d H:i:s', $order->create_time),
                'expire_time' => $expireTime,
                'expire_time_text' => $expireTime > 0 ? date('Y-m-d H:i:s', $expireTime) : '',
                'is_appointment' => $isAppointment,
                'order_sub_type' => $isAppointment ? 'appointment' : 'team',
                'order_sub_type_text' => $isAppointment ? '预约单' : '组队单',
                'participants' => $participantsPayload,
            ];
        }

        return [
            'list' => $list,
            'total' => $paginate->total(),
            'page' => $paginate->currentPage(),
            'limit' => $paginate->listRows(),
        ];
    }

    /**
     * 构建订单 participants 简表(accompany 多陪玩订单与 game_zone 玩法订单共用)
     *
     * @param int $orderId 订单ID
     * @return array<int, array<string, mixed>>
     */
    private function buildOrderParticipantsList(int $orderId): array
    {
        $rows = OrderParticipant::where('order_id', $orderId)->select();
        if ($rows->isEmpty()) {
            return [];
        }
        $userIds = [];
        foreach ($rows as $p) {
            $userIds[] = (int)$p->accompany_user_id;
        }
        $userMap = [];
        if (!empty($userIds)) {
            $users = User::whereIn('id', array_values(array_unique($userIds)))->select();
            foreach ($users as $u) {
                $userMap[(int)$u->id] = $u;
            }
        }
        $list = [];
        foreach ($rows as $p) {
            $accUser = $userMap[(int)$p->accompany_user_id] ?? null;
            $list[] = [
                'id' => (int)$p->id,
                'accompany_user_id' => (int)$p->accompany_user_id,
                'accompany_id' => (int)$p->accompany_id,
                'accompany_nickname' => $accUser ? (string)($accUser->nickname ?? '') : '',
                'accompany_avatar' => $accUser ? (string)($accUser->avatar ?? '') : '',
                'game_card_id' => (int)$p->game_card_id,
                'unit_price' => (float)$p->unit_price,
                'duration' => (float)$p->duration,
                'total_amount' => (float)$p->total_amount,
                'coupon_share' => (float)$p->coupon_share,
                'pay_amount' => (float)$p->pay_amount,
                'status' => (string)$p->status,
                'accept_time' => (int)$p->accept_time,
                'decline_time' => (int)$p->decline_time,
                'finish_time' => (int)$p->finish_time,
                'ratio' => (float)($p->ratio ?? 0),
                'from_withhold_response_id' => (int)($p->from_withhold_response_id ?? 0),
            ];
        }
        return $list;
    }

    /**
     * 陪玩接单操作
     * @param int $accompanyUserId 陪玩用户ID
     * @param int $orderId 订单ID
     * @return array
     * @throws Exception
     */
    public function acceptOrder(int $accompanyUserId, int $orderId): array
    {
        Db::startTrans();
        try {
            $order = Order::lock(true)->find($orderId);
            if (!$order) {
                throw new Exception('订单不存在');
            }

            if ($order->order_status === 'cancelled') {
                throw new Exception('订单已取消，无法接单');
            }
            if ($order->pay_status !== 'paid') {
                throw new Exception('订单未支付，无法接单');
            }

            $isMulti = (int)($order->is_multi_accompany ?? 0) === 1;
            if (!$isMulti) {
                if ((int)$order->accompany_user_id !== $accompanyUserId) {
                    throw new Exception('无权操作此订单');
                }
                if ($order->order_status !== 'pending') {
                    throw new Exception('订单状态错误，无法接单');
                }
                $order->order_status = 'accepted';
                $order->accept_time = time();
                $order->save();
                Db::commit();

                try {
                    GoEasyMessageService::notifyAccompanyOrderBuyerPlayerAccepted($order);
                } catch (Throwable $e) {
                    Log::error('陪玩接单GoEasy通知用户失败：' . $e->getMessage(), ['order_id' => $orderId]);
                }

                return [
                    'order_id' => $order->id,
                    'order_no' => $order->order_no,
                    'order_status' => 'accepted',
                    'accept_time' => $order->accept_time,
                ];
            }

            // 多陪玩订单：锁定本人 participant 行
            $participant = OrderParticipant::where('order_id', $order->id)
                ->where('accompany_user_id', $accompanyUserId)
                ->lock(true)
                ->find();
            if (!$participant) {
                throw new Exception('无权操作此订单');
            }
            if (in_array($participant->status, ['declined', 'refunded'], true)) {
                throw new Exception('该陪玩已退出本订单');
            }
            if ($participant->status !== 'pending') {
                throw new Exception('当前接单状态不允许重复操作');
            }
            $now = time();
            $participant->status = 'accepted';
            $participant->accept_time = $now;
            $participant->save();

            $remainPending = OrderParticipant::where('order_id', $order->id)
                ->whereNotIn('status', ['declined', 'refunded'])
                ->where('status', 'pending')
                ->count();
            $hasAccepted = OrderParticipant::where('order_id', $order->id)
                ->whereNotIn('status', ['declined', 'refunded'])
                ->count() > 0;

            $allAccepted = ($remainPending === 0) && $hasAccepted;
            if ($allAccepted && $order->order_status === 'pending') {
                $order->order_status = 'accepted';
                $order->accept_time = $now;
                $order->save();
            }
            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }

        // 提交后发送群聊消息
        try {
            $accompanyUser = User::find($accompanyUserId);
            $nickname = $accompanyUser ? (string)($accompanyUser->nickname ?? '') : '';
            $groupService = new AccompanyOrderGroupService();
            $groupService->broadcast($order, [
                'scene' => GoEasyMessageService::SCENE_ACCOMPANY_GROUP_ACCEPTED,
                'accompany_user_id' => $accompanyUserId,
                'text' => ($nickname !== '' ? $nickname : '陪玩') . ' 已接单',
            ]);
            if ($allAccepted) {
                $groupService->broadcast($order, [
                    'scene' => GoEasyMessageService::SCENE_ACCOMPANY_GROUP_SYSTEM,
                    'text' => '全员接单完成，开始服务',
                ]);
            }
        } catch (Throwable $e) {
            Log::error('多陪玩订单接单群聊消息失败：' . $e->getMessage(), [
                'order_id' => $orderId,
                'accompany_user_id' => $accompanyUserId,
            ]);
        }

        return [
            'order_id' => $order->id,
            'order_no' => $order->order_no,
            'order_status' => $order->order_status,
            'accept_time' => (int)$participant->accept_time,
            'is_multi_accompany' => 1,
            'all_accepted' => $allAccepted,
            'participant_status' => 'accepted',
        ];
    }

    /**
     * 陪玩拒单
     * 单陪玩：等价取消订单，退还钻石、还原优惠券
     * 多陪玩：仅拒自身参与项，退还该陪玩名下钻石；若所有 participants 全部拒单则整单取消
     *
     * @param int    $accompanyUserId 当前操作陪玩用户ID
     * @param int    $orderId         订单ID
     * @param string $reason          拒单原因
     * @return array{order_id:int,order_no:string,order_status:string,is_multi_accompany:int,participant_status?:string,refund_amount:float}
     * @throws Exception
     */
    public function declineOrder(int $accompanyUserId, int $orderId, string $reason = ''): array
    {
        Db::startTrans();
        try {
            $order = Order::lock(true)->find($orderId);
            if (!$order) {
                throw new Exception('订单不存在');
            }
            if ($order->order_status === 'cancelled') {
                throw new Exception('订单已取消');
            }
            if ($order->pay_status !== 'paid') {
                throw new Exception('订单未支付');
            }

            $isMulti = (int)($order->is_multi_accompany ?? 0) === 1;
            $now = time();

            if (!$isMulti) {
                if ((int)$order->accompany_user_id !== $accompanyUserId) {
                    throw new Exception('无权操作此订单');
                }
                if (!in_array($order->order_status, ['pending', 'accepted'], true)) {
                    throw new Exception('当前状态不允许拒单');
                }

                $refundAmount = (float)$order->pay_amount;
                if ($refundAmount > 0) {
                    UserMoneyLog::create([
                        'user_id' => (int)$order->user_id,
                        'money' => $refundAmount,
                        'memo' => '陪玩拒单退款，订单号：' . $order->order_no,
                    ]);
                }
                if ((int)$order->coupon_id > 0) {
                    $uc = \app\admin\model\coupon\UserCoupon::where('id', $order->coupon_id)
                        ->where('order_id', $order->id)
                        ->lock(true)
                        ->find();
                    if ($uc && $uc->use_status === 'used') {
                        $uc->use_status = 'unused';
                        $uc->use_time = 0;
                        $uc->order_id = 0;
                        $uc->save();
                    }
                }
                $order->order_status = 'cancelled';
                $order->pay_status = 'refunded';
                $order->cancel_time = $now;
                $order->cancel_reason = '陪玩拒单：' . $reason;
                $order->refund_time = $now;
                $order->refund_reason = '陪玩拒单';
                $order->refund_total = $refundAmount;
                $order->save();

                Db::commit();
                return [
                    'order_id' => (int)$order->id,
                    'order_no' => (string)$order->order_no,
                    'order_status' => 'cancelled',
                    'is_multi_accompany' => 0,
                    'refund_amount' => $refundAmount,
                ];
            }

            // 多陪玩订单：锁定本人 participant
            $participant = OrderParticipant::where('order_id', $order->id)
                ->where('accompany_user_id', $accompanyUserId)
                ->lock(true)
                ->find();
            if (!$participant) {
                throw new Exception('无权操作此订单');
            }
            if (in_array($participant->status, ['declined', 'refunded'], true)) {
                throw new Exception('该陪玩已退出本订单');
            }
            if (!in_array($participant->status, ['pending', 'accepted'], true)) {
                throw new Exception('当前接单状态不允许拒单');
            }

            $refundAmount = (float)$participant->pay_amount;
            if ($refundAmount > 0) {
                UserMoneyLog::create([
                    'user_id' => (int)$order->user_id,
                    'money' => $refundAmount,
                    'memo' => '多陪玩订单陪玩拒单退款，订单号：' . $order->order_no,
                ]);
            }

            $participant->status = 'declined';
            $participant->decline_reason = $reason;
            $participant->decline_time = $now;
            $participant->refund_amount = $refundAmount;
            $participant->refund_time = $now;
            $participant->save();

            // 累加主订单退款金额
            $order->refund_total = (float)bcadd((string)($order->refund_total ?? 0), (string)$refundAmount, 2);

            // 若所有 participants 都已 declined → 主订单整单取消
            $effective = OrderParticipant::where('order_id', $order->id)
                ->whereNotIn('status', ['declined', 'refunded'])
                ->count();
            $allDeclined = ($effective === 0);
            if ($allDeclined) {
                // 还原优惠券
                if ((int)$order->coupon_id > 0) {
                    $uc = \app\admin\model\coupon\UserCoupon::where('id', $order->coupon_id)
                        ->where('order_id', $order->id)
                        ->lock(true)
                        ->find();
                    if ($uc && $uc->use_status === 'used') {
                        $uc->use_status = 'unused';
                        $uc->use_time = 0;
                        $uc->order_id = 0;
                        $uc->save();
                    }
                }
                $order->order_status = 'cancelled';
                $order->pay_status = 'refunded';
                $order->cancel_time = $now;
                $order->cancel_reason = ($order->cancel_reason ?: '') . '全员拒单';
                $order->refund_time = $now;
                $order->refund_reason = '多陪玩订单全员拒单';
            }
            $order->save();

            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }

        // 事务提交后：群聊消息 + 移除成员 / 关闭群
        try {
            $groupService = new AccompanyOrderGroupService();
            $accompanyUser = User::find($accompanyUserId);
            $nickname = $accompanyUser ? (string)($accompanyUser->nickname ?? '') : '';
            $groupService->broadcast($order, [
                'scene' => GoEasyMessageService::SCENE_ACCOMPANY_GROUP_DECLINED,
                'accompany_user_id' => $accompanyUserId,
                'refund_amount' => $refundAmount,
                'text' => ($nickname !== '' ? $nickname : '陪玩') . ' 已拒单',
            ]);
            $groupService->removeMember((int)$order->id, $accompanyUserId, $reason !== '' ? $reason : '陪玩拒单');
            if ($allDeclined) {
                $groupService->closeGroup((int)$order->id, '全员拒单');
            }
        } catch (Throwable $e) {
            Log::error('多陪玩订单拒单群聊消息失败：' . $e->getMessage(), [
                'order_id' => $orderId,
                'accompany_user_id' => $accompanyUserId,
            ]);
        }

        return [
            'order_id' => (int)$order->id,
            'order_no' => (string)$order->order_no,
            'order_status' => (string)$order->order_status,
            'is_multi_accompany' => 1,
            'participant_status' => 'declined',
            'refund_amount' => $refundAmount,
        ];
    }

    /**
     * 处理陪玩订单支付成功（由支付回调调用）
     * @param string $orderNo 订单号
     * @return bool
     * @throws Exception
     */
    public function handleAccompanyOrderPaySuccess(string $orderNo): bool
    {
        Db::startTrans();
        try {
            // 使用行锁获取订单
            $order = Order::where('order_no', $orderNo)
                ->lock(true)
                ->find();

            if (!$order) {
                throw new Exception('订单不存在');
            }

            // 检查订单状态，防止重复处理
            if ($order->pay_status === 'paid') {
                Db::commit();
                return true; // 已处理，直接返回成功
            }

            if ($order->pay_status !== 'unpaid') {
                throw new Exception('订单状态错误');
            }

            // 如果是第三方支付(微信/支付宝)，按“先自动充值对应钻石，再用钻石支付订单”的方式记录资金流水
            if (in_array($order->pay_type, ['wechat', 'alipay'])) {
                $diamondAmountStr = $this->normalizeMoneyToScale2((string)$order->pay_amount);
                if (bccomp($diamondAmountStr, '0.00', 2) > 0) {
                    // 1) 自动充值钻石（写一条正流水，UserMoneyLog 钩子会自动增加用户钻石并写入 before/after）
                    // 2) 使用钻石支付订单（写一条负流水，UserMoneyLog 钩子会自动扣减用户钻石并写入 before/after）
                    //
                    // 注意：不要在这里手动修改 $user->money，否则会与 UserMoneyLog::onBeforeInsert 的自动增减叠加，
                    // 出现“流水变动前/后不符合预期、余额少1”等问题。

                    // 范围校验：按 cents 整数校验 money 字段可存范围（bigint）
                    $diamondMoneyCents = $this->moneyToCentsInt($diamondAmountStr);
                    $this->assertCentsInInt10Range($diamondMoneyCents, true, 'UserMoneyLog.money(充值)；order_no=' . $orderNo);

                    UserMoneyLog::create([
                        'user_id' => $order->user_id,
                        'money' => $diamondAmountStr,
                        'memo' => '陪玩订单支付自动充值钻石：' . $orderNo,
                    ]);

                    // 支付扣减：负数范围校验
                    $this->assertCentsInInt10Range('-' . $diamondMoneyCents, true, 'UserMoneyLog.money(支付扣减)；order_no=' . $orderNo);

                    UserMoneyLog::create([
                        'user_id' => $order->user_id,
                        'money' => '-' . $diamondAmountStr, // 交给模型做缩放；保持语义清晰
                        'memo' => '陪玩订单支付',
                    ]);
                }
            }

            // 更新订单状态
            $order->pay_type = $order->pay_type ?: 'alipay'; // 如果未设置支付方式，默认支付宝
            $order->pay_status = 'paid';
            $order->pay_time = time();
            $order->save();

            // 标记优惠券为已使用（如果使用了优惠券）
            if ($order->coupon_id > 0) {
                $userCoupon = \app\admin\model\coupon\UserCoupon::where('id', $order->coupon_id)
                    ->where('user_id', $order->user_id)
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
                (new CouponService())->checkAndGrantOrder($order->user_id, $order->pay_amount);
            } catch (Throwable $e) {
                Log::error('发放优惠券失败：' . $e->getMessage());
            }

            // 订单分佣统一延后到订单完成时(confirmComplete/自动完成/提前结束/售后)结算:
            // 1) 支付时订单尚未服务,后续可能拒单/取消/退款/提前结束,提前分账会造成资金错误
            // 2) 单人订单若在此处分账,confirmComplete 时会再次分账,导致重复结算
            // 3) 与钻石余额支付的结算时机保持一致

            Db::commit();

            // 发送接单通知给陪玩（在事务提交后执行）
            // 单陪玩订单(仅 order_type='accompany' && is_multi_accompany=0)：发单条通知
            // 多陪玩订单(order_type IN [accompany,game_zone] && is_multi_accompany=1)：fan-out 给所有 participants
            $isMultiAccompany = in_array($order->order_type, ['accompany', 'game_zone'], true)
                && (int)($order->is_multi_accompany ?? 0) === 1;
            if ($order->order_type === 'accompany' && !$isMultiAccompany && $order->accompany_user_id > 0) {
                $this->sendAcceptOrderNotification($order);
            }

            // 多陪玩订单：accompany 与 game_zone 多陪玩订单统一建群聊
            if ($isMultiAccompany) {
                try {
                    (new AccompanyOrderGroupService())->createForOrder($order);
                } catch (Throwable $e) {
                    Log::error('多陪玩订单创建群聊失败：' . $e->getMessage(), [
                        'order_id' => $order->id,
                        'order_type' => (string)$order->order_type,
                    ]);
                }
                $this->sendMultiAccompanyAcceptOrderNotifications($order);
            }

            GoEasyMessageService::notifyGameZoneMerchantOrderPaid($order);

            return true;
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('处理陪玩订单支付成功失败：' . $e->getMessage(), [
                'order_no' => $orderNo,
                'error' => $e->getMessage(),
            ]);
            throw new Exception('处理陪玩订单失败：' . $e->getMessage());
        }
    }

    /**
     * 发送接单通知给陪玩（支付成功后调用）
     * @param Order $order 订单对象
     * @return void
     */
    public function sendAcceptOrderNotificationAfterPay(Order $order): void
    {
        $this->sendAcceptOrderNotification($order);
    }

    /**
     * 发送接单通知给陪玩
     * @param Order $order 订单对象
     * @return void
     */
    private function sendAcceptOrderNotification(Order $order): void
    {
        try {
            // 只有陪玩订单才发送通知
            if ($order->order_type !== 'accompany' || $order->accompany_user_id <= 0) {
                return;
            }

            // 重新查询并加载关联数据（确保关联数据已加载）
            $orderId = $order->id;
            $order = Order::with(['user', 'game', 'gameCard'])->find($orderId);
            if (!$order) {
                Log::warning('发送接单通知失败：订单不存在，订单ID：' . $orderId);
                return;
            }
            // 计算订单过期时间
            $expireTime = 0;
            $appointmentTime = $order->appointment_time ?? 0;
            $isAppointment = $appointmentTime > 0;
            
            if ($isAppointment) {
                // 预约订单：过期时间 = 预约时间 - 预约单自动取消时间
                $autoCloseTime = (int)get_sys_config('player_subscribe_auto_close_time', 'order', true);
                if ($autoCloseTime > 0) {
                    $expireTime = $appointmentTime - ($autoCloseTime * 60);
                }
            } else {
                // 组队订单：过期时间 = 创建时间 + 组队单自动取消时间
                $autoCloseTime = (int)get_sys_config('player_order_auto_close_time', 'order', true);
                if ($autoCloseTime > 0) {
                    $expireTime = $order->create_time + ($autoCloseTime * 60);
                }
            }

            $user = $order->user;
            $game = $order->game;
            $gameCard = $order->gameCard;

            $orderData = [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'user_id' => $order->user_id,
                'user_nickname' => $user ? $user->nickname : '',
                'user_avatar' => $user ? $user->avatar : '',
                'game_id' => $order->game_id,
                'game_name' => $game ? $game->name : '',
                'game_icon' => $game ? $game->icon : '',
                'game_card_id' => $order->game_card_id,
                'unit_price' => (float)$order->unit_price,
                'accompany_unit_price' => (float)$order->unit_price,
                'game_card_price' => (float)($gameCard->price ?? 0),
                'price_unit' => $order->price_unit,
                'duration' => (float)$order->duration,
                'total_amount' => (float)$order->total_amount,
                'coupon_amount' => (float)$order->coupon_amount,
                'pay_amount' => (float)$order->pay_amount,
                'pay_status' => $order->pay_status,
                'pay_type' => $order->pay_type,
                'pay_time' => $order->pay_time ?? 0,
                'pay_time_text' => $order->pay_time > 0 ? date('Y-m-d H:i:s', $order->pay_time) : '',
                'order_status' => $order->order_status,
                'accept_time' => $order->accept_time ?? 0,
                'accept_time_text' => $order->accept_time > 0 ? date('Y-m-d H:i:s', $order->accept_time) : '',
                'start_time' => $order->start_time ?? 0,
                'start_time_text' => $order->start_time > 0 ? date('Y-m-d H:i:s', $order->start_time) : '',
                'end_time' => $order->end_time ?? 0,
                'end_time_text' => $order->end_time > 0 ? date('Y-m-d H:i:s', $order->end_time) : '',
                'complete_time' => $order->complete_time ?? 0,
                'complete_time_text' => $order->complete_time > 0 ? date('Y-m-d H:i:s', $order->complete_time) : '',
                'cancel_time' => $order->cancel_time ?? 0,
                'cancel_time_text' => $order->cancel_time > 0 ? date('Y-m-d H:i:s', $order->cancel_time) : '',
                'cancel_reason' => $order->cancel_reason ?? '',
                'customer_requirement' => $order->customer_requirement ?? '',
                'appointment_time' => $order->appointment_time ?? 0,
                'appointment_time_text' => $order->appointment_time > 0 ? date('Y-m-d H:i', $order->appointment_time) : '',
                'create_time' => $order->create_time,
                'create_time_text' => date('Y-m-d H:i:s', $order->create_time),
                'expire_time' => $expireTime,
                'expire_time_text' => $expireTime > 0 ? date('Y-m-d H:i:s', $expireTime) : '',
                'is_appointment' => $isAppointment,
                'order_sub_type' => $isAppointment ? 'appointment' : 'team',
                'order_sub_type_text' => $isAppointment ? '预约单' : '组队单',
            ];

            // 获取陪玩用户信息
            $accompanyUser = User::find($order->accompany_user_id);
            if (!$accompanyUser) {
                Log::warning('发送接单通知失败：陪玩用户不存在，订单ID：' . $order->id);
                return;
            }

            $receiverData = [
                'avatar' => $accompanyUser->avatar ?? '',
                'name' => $accompanyUser->nickname ?? '',
            ];

            // 构建通知内容
            $notification = [
                'title' => '接单通知',
                'body' => '您有新的订单待接单',
            ];

            // 加入队列
            $queueService = new GoEasyQueueService();
            $queueService->push(GoEasyQueueService::TYPE_ACCEPT, [
                'receiver_id' => $order->accompany_user_id,
                'receiver_data' => $receiverData,
                'order_data' => $orderData,
                'notification' => $notification,
            ]);
        } catch (Throwable $e) {
            Log::error('发送接单通知失败：' . $e->getMessage());
        }
    }

    /**
     * 公开入口:玩法订单/多陪玩订单支付成功后,fan-out N 个接单通知。
     * GameZoneService::payOrder 内部钻石/零额分支会直接置 pay_status='paid' 后调用,
     * 避免再走 handleAccompanyOrderPaySuccess 的 pay_status=='paid' 短路返回。
     */
    public function dispatchMultiAccompanyAcceptNotifications(Order $order): void
    {
        $this->sendMultiAccompanyAcceptOrderNotifications($order);
    }

    /**
     * 多陪玩订单支付成功后：给每个 participant 发 fan-out 接单通知
     */
    private function sendMultiAccompanyAcceptOrderNotifications(Order $order): void
    {
        try {
            $participants = OrderParticipant::where('order_id', $order->id)
                ->whereNotIn('status', ['declined', 'refunded'])
                ->select();
            if ($participants->isEmpty()) {
                return;
            }
            $queueService = new GoEasyQueueService();
            foreach ($participants as $p) {
                $accompanyUser = User::find((int)$p->accompany_user_id);
                if (!$accompanyUser) {
                    continue;
                }
                $stubOrder = clone $order;
                $stubOrder->accompany_id = (int)$p->accompany_id;
                $stubOrder->accompany_user_id = (int)$p->accompany_user_id;
                $stubOrder->merchant_id = (int)$p->merchant_id;
                $stubOrder->game_card_id = (int)$p->game_card_id;
                $stubOrder->unit_price = (float)$p->unit_price;
                $stubOrder->total_amount = (float)$p->total_amount;
                $stubOrder->pay_amount = (float)$p->pay_amount;

                $stubOrder = Order::with(['user', 'game', 'gameCard', 'gameZone'])->find((int)$order->id) ?: $stubOrder;
                $gameCardPrice = 0.0;
                if ((int)$p->game_card_id > 0) {
                    $gameCardPrice = (float)(GameCard::where('id', (int)$p->game_card_id)->value('price') ?? 0);
                }
                $zoneId = (int)($stubOrder->zone_id ?? 0);
                $zoneTitle = ($stubOrder->order_type === 'game_zone' && $stubOrder->gameZone)
                    ? (string)($stubOrder->gameZone->title ?? '')
                    : '';
                $orderData = [
                    'order_id' => (int)$order->id,
                    'order_no' => (string)$order->order_no,
                    'order_type' => (string)$order->order_type,
                    'zone_id' => $zoneId,
                    'zone_title' => $zoneTitle,
                    'is_multi_accompany' => 1,
                    'accompany_user_id' => (int)$p->accompany_user_id,
                    'game_card_id' => (int)$p->game_card_id,
                    'unit_price' => (float)$p->unit_price,
                    'accompany_unit_price' => (float)$p->unit_price,
                    'game_card_price' => $gameCardPrice,
                    'total_amount' => (float)$p->total_amount,
                    'pay_amount' => (float)$p->pay_amount,
                    'duration' => (float)$p->duration,
                    'price_unit' => (string)($order->price_unit ?? ''),
                    'create_time' => (int)$order->create_time,
                    'create_time_text' => date('Y-m-d H:i:s', (int)$order->create_time),
                ];
                $queueService->push(GoEasyQueueService::TYPE_ACCEPT, [
                    'receiver_id' => (int)$p->accompany_user_id,
                    'receiver_data' => [
                        'avatar' => (string)($accompanyUser->avatar ?? ''),
                        'name' => (string)($accompanyUser->nickname ?? ''),
                    ],
                    'order_data' => $orderData,
                    'notification' => [
                        'title' => '接单通知',
                        'body' => '您有新的多陪玩订单待接单',
                    ],
                ]);
            }
        } catch (Throwable $e) {
            Log::error('多陪玩订单接单通知发送失败：' . $e->getMessage(), [
                'order_id' => $order->id,
            ]);
        }
    }

    /**
     * 多陪玩订单：扫描超时未接单的 participants，逐个自动拒单（含退钻、群移成员、整单聚合）
     * 复用 declineOrder 完成单条处理，保证退款/通知/状态聚合行为一致
     *
     * @return array{count:int, order_ids:int[], participant_ids:int[]}
     */
    public function autoDeclineExpiredMultiParticipants(): array
    {
        $autoCloseTime = (int)get_sys_config('player_order_auto_close_time', 'order', true);
        if ($autoCloseTime <= 0) {
            return ['count' => 0, 'order_ids' => [], 'participant_ids' => []];
        }
        $deadline = time() - ($autoCloseTime * 60);

        // 候选订单：已支付、整单仍在 pending、多陪玩(accompany/game_zone 共用同一份 participant 表)
        $orders = Order::where('order_type', 'in', ['accompany', 'game_zone'])
            ->where('is_multi_accompany', 1)
            ->where('pay_status', 'paid')
            ->where('order_status', 'pending')
            ->where('create_time', '<', $deadline)
            ->limit(200)
            ->select();

        $orderIds = [];
        $participantIds = [];
        $count = 0;

        foreach ($orders as $order) {
            $pendingList = OrderParticipant::where('order_id', $order->id)
                ->where('status', 'pending')
                ->select();
            foreach ($pendingList as $p) {
                try {
                    $this->declineOrder((int)$p->accompany_user_id, (int)$order->id, '系统自动拒单：陪玩未在规定时间内接单');
                    $orderIds[(int)$order->id] = true;
                    $participantIds[] = (int)$p->id;
                    $count++;
                } catch (Throwable $e) {
                    Log::warning('多陪玩订单自动拒单失败', [
                        'order_id' => $order->id,
                        'participant_id' => $p->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return [
            'count' => $count,
            'order_ids' => array_keys($orderIds),
            'participant_ids' => $participantIds,
        ];
    }

    /**
     * 自动取消超时的预约单
     * @return array
     */
    public function autoCancelExpiredAppointmentOrders(): array
    {
        // 获取配置的自动取消时间（分钟）
        $autoCloseTime = (int)get_sys_config('player_subscribe_auto_close_time', 'order', true);
        
        // 如果配置为0，表示不自动取消
        if ($autoCloseTime <= 0) {
            return [
                'count' => 0,
                'order_ids' => [],
            ];
        }

        $now = time();
        $canceledIds = [];
        $canceledCount = 0;

        // 查询所有待接单的预约订单
        $orders = Order::where('order_type', 'accompany')
            ->where('order_status', 'pending')
            ->where('pay_status', 'paid')
            ->where('appointment_time', '>', 0)
            ->select();

        foreach ($orders as $order) {
            // 计算预约时间前的时间点（预约时间 - 配置的分钟数）
            $deadlineTime = $order->appointment_time - ($autoCloseTime * 60);
            
            // 如果当前时间已经超过截止时间，且订单仍未接单，则自动取消
            if ($now >= $deadlineTime) {
                try {
                    Db::startTrans();
                    
                    // 重新锁定订单
                    $order = Order::lock(true)->find($order->id);
                    if (!$order || $order->order_status !== 'pending' || $order->pay_status !== 'paid') {
                        Db::rollback();
                        continue;
                    }

                    // 更新订单状态
                    $order->order_status = 'cancelled';
                    $order->pay_status = 'cancelled';
                    $order->cancel_time = $now;
                    $order->cancel_reason = '系统自动取消：陪玩未在预约时间前接单';
                    $order->save();

                    // 如果订单已支付，需要退款（微信/支付宝也是先购钻石再支付，故统一退钻石即可）
                    if ($order->pay_amount > 0) {
                        UserMoneyLog::create([
                            'user_id' => $order->user_id,
                            'money' => $order->pay_amount,
                            'memo' => '订单自动取消退款，订单号：' . $order->order_no,
                        ]);
                        $order->pay_status = 'refunded';
                        $order->refund_time = $now;
                        $order->refund_reason = '系统自动取消退款';
                        $order->save();
                    }

                    // 退还优惠券（如果使用了优惠券）
                    if ($order->coupon_id > 0) {
                        $userCoupon = \app\admin\model\coupon\UserCoupon::where('id', $order->coupon_id)
                            ->where('order_id', $order->id)
                            ->lock(true)
                            ->find();
                        if ($userCoupon && $userCoupon->use_status === 'used') {
                            $userCoupon->use_status = 'unused';
                            $userCoupon->use_time = 0;
                            $userCoupon->order_id = 0;
                            $userCoupon->save();
                        }
                    }

                    Db::commit();
                    $canceledIds[] = $order->id;
                    $canceledCount++;
                } catch (Throwable $e) {
                    Db::rollback();
                    Log::error('自动取消预约单失败', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return [
            'count' => $canceledCount,
            'order_ids' => $canceledIds,
        ];
    }

    /**
     * 自动取消超时的组队单
     * @return array
     */
    public function autoCancelExpiredTeamOrders(): array
    {
        // 获取配置的自动取消时间（分钟）
        $autoCloseTime = (int)get_sys_config('player_order_auto_close_time', 'order', true);
        
        // 如果配置为0，表示不自动取消
        if ($autoCloseTime <= 0) {
            return [
                'count' => 0,
                'order_ids' => [],
            ];
        }

        // 计算过期时间戳（当前时间 - 配置的分钟数 * 60秒）
        $expireTime = time() - ($autoCloseTime * 60);

        // 查询所有超时的待接单组队订单（非预约订单、非多陪玩订单——多陪玩走 autoDeclineExpiredMultiParticipants）
        $orders = Order::where('order_type', 'accompany')
            ->where('order_status', 'pending')
            ->where('pay_status', 'paid')
            ->where('appointment_time', 0) // 非预约订单
            ->where('is_multi_accompany', 0)
            ->where('create_time', '<', $expireTime)
            ->select();

        if ($orders->isEmpty()) {
            return [
                'count' => 0,
                'order_ids' => [],
            ];
        }

        $canceledIds = [];
        $canceledCount = 0;

        foreach ($orders as $order) {
            try {
                Db::startTrans();
                
                // 重新锁定订单
                $order = Order::lock(true)->find($order->id);
                if (!$order || $order->order_status !== 'pending' || $order->pay_status !== 'paid') {
                    Db::rollback();
                    continue;
                }

                // 更新订单状态
                $order->order_status = 'cancelled';
                $order->pay_status = 'cancelled';
                $order->cancel_time = time();
                $order->cancel_reason = '系统自动取消：陪玩未在规定时间内接单';
                $order->save();

                // 如果订单已支付，需要退款（微信/支付宝也是先购钻石再支付，故统一退钻石即可）
                if ($order->pay_amount > 0) {
                    UserMoneyLog::create([
                        'user_id' => $order->user_id,
                        'money' => $order->pay_amount,
                        'memo' => '订单自动取消退款，订单号：' . $order->order_no,
                    ]);
                    $order->pay_status = 'refunded';
                    $order->refund_time = time();
                    $order->refund_reason = '系统自动取消退款';
                    $order->save();
                }

                // 退还优惠券（如果使用了优惠券）
                if ($order->coupon_id > 0) {
                    $userCoupon = \app\admin\model\coupon\UserCoupon::where('id', $order->coupon_id)
                        ->where('order_id', $order->id)
                        ->lock(true)
                        ->find();
                    if ($userCoupon && $userCoupon->use_status === 'used') {
                        $userCoupon->use_status = 'unused';
                        $userCoupon->use_time = 0;
                        $userCoupon->order_id = 0;
                        $userCoupon->save();
                    }
                }

                Db::commit();
                $canceledIds[] = $order->id;
                $canceledCount++;
            } catch (Throwable $e) {
                Db::rollback();
                Log::error('自动取消组队单失败', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'count' => $canceledCount,
            'order_ids' => $canceledIds,
        ];
    }

    /**
     * 陪玩详情 accompany 节点：补充所属俱乐部（用户表 club_id）
     *
     * @param array<string, mixed> $accompanyInfo
     * @return array<string, mixed>
     */
    private function appendClubFieldsToAccompanyInfo(array $accompanyInfo, User $user): array
    {
        $clubId = (int)($user->club_id ?? 0);
        $clubName = '';
        $clubLogo = '';
        if ($clubId > 0) {
            $club = Club::find($clubId);
            if ($club) {
                $clubName = (string)($club->club_name ?? '');
                $rawLogo = (string)($club->logo ?? '');
                $clubLogo = $rawLogo !== '' ? $rawLogo : '';
            }
        }
        $accompanyInfo['club_id'] = $clubId;
        $accompanyInfo['club_name'] = $clubName;
        $accompanyInfo['club_logo'] = $clubLogo;

        return $accompanyInfo;
    }

    /**
     * 获取性别文本
     * @param int $gender 性别:0=未知,1=男,2=女
     * @return string
     */
    private function getGenderText(int $gender): string
    {
        return match ($gender) {
            1 => '男',
            2 => '女',
            default => '未知',
        };
    }
}
