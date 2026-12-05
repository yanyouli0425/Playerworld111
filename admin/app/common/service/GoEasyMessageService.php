<?php

namespace app\common\service;

use app\admin\model\accompany\Order as AccompanyOrder;
use app\admin\model\game\Game;
use app\admin\model\gameZone\GameZone;
use app\admin\model\merchant\Club;
use app\common\model\OrderAfterSale;
use app\common\model\User;
use Throwable;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use think\facade\Log;

/**
 * GoEasy消息发送服务类
 */
class GoEasyMessageService
{
    /** 小米通知分类ID：聊天消息 */
    private const XIAOMI_CHANNEL_CHAT = '150487';
    /** 小米通知分类ID：接单私聊消息 */
    private const XIAOMI_CHANNEL_ACCEPT = '150488';
    /** 小米通知分类ID：订单通知 */
    private const XIAOMI_CHANNEL_ORDER = '150489';
    /** 小米通知分类ID：活动通知 */
    private const XIAOMI_CHANNEL_ACTIVITY = '150490';
    /** 小米通知分类ID：资金通知 */
    private const XIAOMI_CHANNEL_FUND = '150491';
    /** 小米通知分类ID：互动通知 */
    private const XIAOMI_CHANNEL_INTERACTION = '150492';
    /** 小米通知分类ID：消息通知 */
    private const XIAOMI_CHANNEL_MESSAGE = '150493';
    /**
     * GoEasy REST API地址（杭州）
     */
    private const REST_HOST = 'http://rest-hz.goeasy.io';

    /**
     * GoEasy AppKey
     */
    private const APP_KEY = 'PR-fefa92617ff74d2a9424bda90bed82d7';

    /**
     * 消息类型常量
     */
    public const TYPE_ACCEPT                    = 'accept';           // 接单通知
    public const TYPE_WITHHOLD                  = 'withhold';      // 扣单推送
    public const TYPE_WITHHOLD_RESPONSE         = 'withhold_response'; // 扣单响应回推
    public const TYPE_WITHHOLD_STATUS_UPDATE    = 'withhold_status_update'; // 扣单状态更新推送
    /** 订单业务通知用户：与扣单 withhold 相同传参方式（固定 IM type，payload 为完整 JSON 对象，勿用 type=text） */
    public const TYPE_ORDER_NOTIFY              = 'order_notify';
    /** 多陪玩订单群聊等业务通知：客户端归入「消息通知」Tab，勿与 order_notify（系统/订单通知）混用 */
    public const TYPE_MESSAGE_NOTIFY            = 'message_notify';
    /** 俱乐部业务私聊通知：payload 结构与订单通道一致，IM type 与 order_notify 区分便于客户端路由 */
    public const TYPE_CLUB_NOTIFY               = 'club_notify';
    /** 售后相关私聊通知（scene：after_sale_*） */
    public const TYPE_AFTER_SALE_NOTIFY         = 'after_sale_notify';
    /** 商家入驻/审核类私聊通知（scene：merchant_settle_*） */
    public const TYPE_MERCHANT_NOTIFY           = 'merchant_notify';
    /** 保证金变动私聊通知（scene：deposit_status_changed） */
    public const TYPE_DEPOSIT_NOTIFY             = 'deposit_notify';
    /** 陪玩资格/平台对陪玩私聊通知（scene：accompany_disabled_by_admin 等） */
    public const TYPE_ACCOMPANY_NOTIFY           = 'accompany_notify';
    public const TYPE_ACTIVITY                  = 'activity';      // 活动公告通知
    public const TYPE_INTERACTION               = 'interaction'; // 互动通知（旧：与 senderId 混用；含 text 的业务消息请用 TYPE_TEXT）
    /** 普通文本：REST 文档要求 type=text 时 payload 为字符串，非 JSON 对象 */
    public const TYPE_TEXT                      = 'text';

    /** GoEasy REST：notification.title / body 长度上限（超出返回 400） */
    private const NOTIFICATION_TITLE_MAX_LEN = 50;
    private const NOTIFICATION_BODY_MAX_LEN = 50;

    /** REST `to.type`：私聊（GoEasy REST v2 仅支持 private、group，不再使用 cs） */
    private const TO_TYPE_PRIVATE = 'private';

    /** 俱乐部表字段：玩法订单支付成功通知商家 */
    public const CLUB_FIELD_ORDER_PAY_MERCHANT = 'goeasy_tpl_order_pay_merchant';
    /** 俱乐部表字段：商家接单通知用户 */
    public const CLUB_FIELD_ORDER_ACCEPTED_USER = 'goeasy_tpl_order_accepted_user';
    /** 俱乐部表字段：用户确认完成通知 */
    public const CLUB_FIELD_ORDER_CONFIRMED_USER = 'goeasy_tpl_order_confirmed_user';
    /** 俱乐部表字段：售后处理完成通知用户与商家 */
    public const CLUB_FIELD_AFTER_SALE = 'goeasy_tpl_after_sale';

    /** 平台侧：GoEasy 团队ID，与客户端用户联系平台客服使用的 team 一致（如 platform） */
    public const CONFIG_PLATFORM_GOEASY_TEAM_ID = 'platform_goeasy_platform_team_id';

    /**
     * 平台在 GoEasy 私聊中的发送方 ID（与客户端约定 `{管理员ID}-admin`，缺省使用 1-admin）
     */
    public const PLATFORM_GOEASY_PRIVATE_SENDER_ID = '1-admin';
    /** 平台侧：用户申请平台售后或上诉至平台时，发给管理员账号的模板（ba_config） */
    public const CONFIG_PLATFORM_AFTER_SALE_APPLY_NOTIFY = 'platform_after_sale_apply_notify';
    /** 平台侧：平台处理完成售后后，发给「售后申请人」的模板（ba_config） */
    public const CONFIG_PLATFORM_AFTER_SALE_PROCESSED_NOTIFY_USER = 'platform_after_sale_processed_notify_user';

    /** 多陪玩订单群聊：群聊创建 */
    public const SCENE_ACCOMPANY_GROUP_CREATED = 'accompany_group_created';
    /** 多陪玩订单群聊：陪玩接单 */
    public const SCENE_ACCOMPANY_GROUP_ACCEPTED = 'accompany_group_accepted';
    /** 多陪玩订单群聊：陪玩拒单 */
    public const SCENE_ACCOMPANY_GROUP_DECLINED = 'accompany_group_declined';
    /** 多陪玩订单群聊：成员移除 */
    public const SCENE_ACCOMPANY_GROUP_MEMBER_REMOVED = 'accompany_group_member_removed';
    /** 多陪玩订单群聊：群聊关闭 */
    public const SCENE_ACCOMPANY_GROUP_CLOSED = 'accompany_group_closed';
    /** 多陪玩订单群聊：群聊状态提示（如全员接单完成） */
    public const SCENE_ACCOMPANY_GROUP_SYSTEM = 'accompany_group_system';

    /**
     * 多陪玩订单群聊相关 scene 列表（IM type=message_notify，厂商通道=消息通知）
     * @return string[]
     */
    public static function accompanyGroupScenes(): array
    {
        return [
            self::SCENE_ACCOMPANY_GROUP_CREATED,
            self::SCENE_ACCOMPANY_GROUP_ACCEPTED,
            self::SCENE_ACCOMPANY_GROUP_DECLINED,
            self::SCENE_ACCOMPANY_GROUP_MEMBER_REMOVED,
            self::SCENE_ACCOMPANY_GROUP_CLOSED,
            self::SCENE_ACCOMPANY_GROUP_SYSTEM,
        ];
    }

    /**
     * 渲染站点消息模板（仅平台配置项，优先读 ba_config，空则用默认文案）
     * @param string $configKey 配置键
     * @param string $defaultTpl 默认模板
     * @param array<string, string|float|int> $vars 占位符
     */
    public static function renderSiteMessageTemplate(string $configKey, string $defaultTpl, array $vars): string
    {
        $tpl = (string)get_sys_config($configKey, '', true);
        if ($tpl === '') {
            $tpl = $defaultTpl;
        }
        foreach ($vars as $k => $v) {
            $tpl = str_replace('{' . $k . '}', (string)$v, $tpl);
        }
        return $tpl;
    }

    /**
     * 渲染店铺模板：读俱乐部表字段，空则用默认文案（不用全站 ba_config）
     * @param array<string, string|float|int> $vars 占位符
     */
    public static function renderClubOrDefault(?Club $club, string $clubField, string $defaultTpl, array $vars): string
    {
        $tpl = '';
        if ($club !== null) {
            $tpl = trim((string)($club->$clubField ?? ''));
        }
        if ($tpl === '') {
            $tpl = $defaultTpl;
        }
        foreach ($vars as $k => $v) {
            $tpl = str_replace('{' . $k . '}', (string)$v, $tpl);
        }
        return $tpl;
    }

    /**
     * 含 payload.text 时用 IM 文本类型,否则保持 interaction 供仅解析结构的客户端使用
     */
    private static function imMessageTypeForPayload(array $payload): string
    {
        return (isset($payload['text']) && (string)$payload['text'] !== '')
            ? self::TYPE_TEXT
            : self::TYPE_INTERACTION;
    }

    /**
     * GoEasy REST：type=text 时 payload 必须为字符串；自定义类型须为对象
     * @param string|array $payload
     * @return array|string
     */
    private static function normalizePayloadForImType(string $type, $payload)
    {
        if ($type !== self::TYPE_TEXT) {
            return is_array($payload) ? $payload : (string)$payload;
        }
        if (is_array($payload)) {
            return (string)($payload['text'] ?? '');
        }

        return (string)$payload;
    }

    /**
     * 截断通知栏文案，避免 GoEasy 返回 notification.body/title 超长 400
     * @param array<string, string> $notification
     * @return array<string, string>
     */
    private static function capNotificationForGoEasy(array $notification): array
    {
        if (isset($notification['title'])) {
            $notification['title'] = mb_substr(
                (string)$notification['title'],
                0,
                self::NOTIFICATION_TITLE_MAX_LEN
            );
        }
        if (isset($notification['body'])) {
            $notification['body'] = mb_substr(
                (string)$notification['body'],
                0,
                self::NOTIFICATION_BODY_MAX_LEN
            );
        }

        return $notification;
    }

    /**
     * 服务通讯类厂商通道配置
     * @return array<string, mixed>
     */
    private static function vendorServiceOptions(): array
    {
        $options = [
            'huawei' => ['category' => 'WORK'],
            'oppo' => ['category' => 'TODO'],
            'vivo' => [
                'classification' => 1,
                'category' => 'TODO',
            ],
            'honor' => ['importance' => 'NORMAL'],
        ];
        return self::appendXiaomiChannel($options, self::XIAOMI_CHANNEL_MESSAGE);
    }

    /**
     * 订单类厂商通道配置
     * @return array<string, mixed>
     */
    private static function vendorOrderOptions(): array
    {
        $options = [
            'huawei' => ['category' => 'EXPRESS'],
            'oppo' => ['category' => 'ORDER'],
            'vivo' => [
                'classification' => 1,
                'category' => 'ORDER',
            ],
            'honor' => ['importance' => 'NORMAL'],
        ];
        return self::appendXiaomiChannel($options, self::XIAOMI_CHANNEL_ORDER);
    }

    /**
     * 接单类厂商通道配置
     * @return array<string, mixed>
     */
    private static function vendorAcceptOptions(): array
    {
        $options = [
            'huawei' => ['category' => 'EXPRESS'],
            'oppo' => ['category' => 'ORDER'],
            'vivo' => [
                'classification' => 1,
                'category' => 'ORDER',
            ],
            'honor' => ['importance' => 'NORMAL'],
        ];
        return self::appendXiaomiChannel($options, self::XIAOMI_CHANNEL_ACCEPT);
    }

    /**
     * 营销类厂商通道配置
     * @return array<string, mixed>
     */
    private static function vendorMarketingOptions(): array
    {
        $options = [
            'huawei' => ['category' => 'MARKETING'],
            'oppo' => ['category' => 'MARKETING'],
            'vivo' => [
                'classification' => 1,
                'category' => 'MARKETING',
            ],
            'honor' => ['importance' => 'LOW'],
        ];
        return self::appendXiaomiChannel($options, self::XIAOMI_CHANNEL_ACTIVITY);
    }

    /**
     * 即时互动类厂商通道配置
     * @return array<string, mixed>
     */
    private static function vendorInteractiveOptions(): array
    {
        $options = [
            'huawei' => ['category' => 'IM'],
            'oppo' => ['category' => 'IM'],
            'vivo' => [
                'classification' => 1,
                'category' => 'IM',
            ],
            'honor' => ['importance' => 'NORMAL'],
        ];
        return self::appendXiaomiChannel($options, self::XIAOMI_CHANNEL_INTERACTION);
    }

    /**
     * 聊天类厂商通道配置
     * @return array<string, mixed>
     */
    private static function vendorChatOptions(): array
    {
        $options = [
            'huawei' => ['category' => 'IM'],
            'oppo' => ['category' => 'IM'],
            'vivo' => [
                'classification' => 1,
                'category' => 'IM',
            ],
            'honor' => ['importance' => 'NORMAL'],
        ];
        return self::appendXiaomiChannel($options, self::XIAOMI_CHANNEL_CHAT);
    }

    /**
     * 资金类厂商通道配置
     * @return array<string, mixed>
     */
    private static function vendorFundOptions(): array
    {
        $options = [
            'huawei' => ['category' => 'WORK'],
            'oppo' => ['category' => 'TODO'],
            'vivo' => [
                'classification' => 1,
                'category' => 'TODO',
            ],
            'honor' => ['importance' => 'NORMAL'],
        ];
        return self::appendXiaomiChannel($options, self::XIAOMI_CHANNEL_FUND);
    }

    /**
     * 注入小米 channel_id
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    private static function appendXiaomiChannel(array $options, string $channelId): array
    {
        $options['xiaomi'] = [
            'channel_id' => $channelId,
        ];
        return $options;
    }

    /**
     * 根据 scene 映射厂商通道配置
     * @return array<string, mixed>
     */
    private static function resolveVendorCategoryByScene(string $scene): array
    {
        if ($scene === '') {
            return [];
        }

        $interactiveScenes = [
            'interaction',
        ];

        $orderScenes = [
            'order_confirmed',
            'after_sale_processed',
            'after_sale_new_to_counterparty',
            'withhold_status_update',
        ];

        $acceptScenes = [
            'game_zone_order_accepted',
            'accompany_order_player_accepted',
        ];

        $marketingScenes = [
            'coupon_activity_join_success',
            'coupon_activity_reward_success',
            'coupon_arrived',
            'activity_announcement',
        ];

        if (in_array($scene, $interactiveScenes, true)) {
            return self::vendorInteractiveOptions();
        }

        if (in_array($scene, $orderScenes, true)) {
            return self::vendorOrderOptions();
        }

        if (in_array($scene, $acceptScenes, true)) {
            return self::vendorAcceptOptions();
        }

        if (in_array($scene, $marketingScenes, true)) {
            return self::vendorMarketingOptions();
        }

        if ($scene === 'deposit_status_changed') {
            return self::vendorFundOptions();
        }

        if (in_array($scene, self::accompanyGroupScenes(), true)) {
            return self::vendorServiceOptions();
        }

        return self::vendorServiceOptions();
    }

    /**
     * 无 scene 时按消息类型回退映射
     * @return array<string, mixed>
     */
    private static function resolveVendorCategoryByType(string $type): array
    {
        $orderLikeTypes = [
            self::TYPE_WITHHOLD,
            self::TYPE_WITHHOLD_RESPONSE,
            self::TYPE_WITHHOLD_STATUS_UPDATE,
            self::TYPE_ORDER_NOTIFY,
            self::TYPE_CLUB_NOTIFY,
            self::TYPE_AFTER_SALE_NOTIFY,
            self::TYPE_MERCHANT_NOTIFY,
            self::TYPE_ACCOMPANY_NOTIFY,
        ];
        if (in_array($type, $orderLikeTypes, true)) {
            return self::vendorOrderOptions();
        }

        if ($type === self::TYPE_ACCEPT) {
            return self::vendorAcceptOptions();
        }

        if ($type === self::TYPE_DEPOSIT_NOTIFY) {
            return self::vendorFundOptions();
        }

        if ($type === self::TYPE_ACTIVITY) {
            return self::vendorMarketingOptions();
        }

        if ($type === self::TYPE_INTERACTION) {
            return self::vendorInteractiveOptions();
        }

        if ($type === self::TYPE_TEXT) {
            return self::vendorChatOptions();
        }

        if ($type === self::TYPE_MESSAGE_NOTIFY) {
            return self::vendorServiceOptions();
        }

        return self::vendorServiceOptions();
    }

    /**
     * 补充厂商通道 vendorOptions
     * @param string|array $payload
     * @return array<string, mixed>
     */
    private static function appendVendorOptions(array $notification, string $type, $payload): array
    {
        $scene = '';
        if (is_array($payload)) {
            $scene = (string)($payload['scene'] ?? '');
        }

        $vendorOptions = $scene !== ''
            ? self::resolveVendorCategoryByScene($scene)
            : self::resolveVendorCategoryByType($type);

        $notification['vendorOptions'] = $vendorOptions;
        return $notification;
    }

    /**
     * 私聊 REST 的 to.type：GoEasy REST v2 要求为 private 或 group，统一使用 private
     * @param string|int $receiverId 接收方 id（保留参数供调用方一致）
     * @param string $effectiveSenderId 实际发送方 senderId（保留参数供调用方一致）
     */
    private static function inferToTypeForPrivate($receiverId, string $effectiveSenderId): string
    {
        return self::TO_TYPE_PRIVATE;
    }

    /**
     * 商家主账号在 GoEasy 中的用户 ID：`{商家ID}-merchant`（与客户端约定一致）
     */
    public static function merchantMainGoEasyId(int $merchantId): string
    {
        return (string)$merchantId . '-merchant';
    }

    /**
     * C 端用户 GoEasy 用户 ID：与 ba_user.id 一致，仅转字符串，无后缀（例：id=1 则 GoEasy 为 "1"）
     */
    public static function endUserGoEasyId(int $userId): string
    {
        return (string)$userId;
    }

    /**
     * 平台管理员在 GoEasy 中的用户 ID：`{管理员ID}-admin`
     */
    public static function platformAdminGoEasyId(int $adminId): string
    {
        return (string)$adminId . '-admin';
    }

    /**
     * 订单类通知：GoEasy 发送方 ID，与客户端约定固定为 `message`（不再使用 *-merchant / *-admin）
     */
    public static function orderNotifySenderGoEasyId(): string
    {
        return 'message';
    }

    /**
     * 订单类通知 payload 中供前端渲染的展示字段（俱乐部、玩法、游戏、价格、订单号、时间等）
     *
     * @param int $notifyTime 本条通知对应的时间戳（支付/接单/完成等）
     * @return array<string, mixed>
     */
    private static function orderNotifyDisplayPayload(AccompanyOrder $order, ?Club $club, int $notifyTime): array
    {
        if ($club === null && (int)($order->merchant_id ?? 0) > 0) {
            $club = Club::find((int)$order->merchant_id);
        }
        $clubName = $club ? (string)($club->club_name ?? '') : '';

        $zoneTitle = '';
        $zoneCover = '';
        if (($order->order_type ?? '') === 'game_zone' && (int)($order->zone_id ?? 0) > 0) {
            $zone = GameZone::find((int)$order->zone_id);
            if ($zone) {
                $zoneTitle = (string)($zone->title ?? '');
                if ($zone->image !== '' && $zone->image !== null) {
                    $zoneCover = full_url((string)$zone->image);
                }
            }
        }

        $gameName = '';
        $gameImage = '';
        if ((int)($order->game_id ?? 0) > 0) {
            $game = Game::find((int)$order->game_id);
            if ($game) {
                $gameName = (string)($game->name ?? '');
                if ($game->icon !== '' && $game->icon !== null) {
                    $gameImage = full_url((string)$game->icon);
                }
            }
        }
        if ($gameImage === '' && $zoneCover !== '') {
            $gameImage = $zoneCover;
        }

        return [
            'club_name' => $clubName,
            'zone_title' => $zoneTitle,
            'game_name' => $gameName,
            'game_image' => $gameImage,
            'pay_amount' => (float)($order->pay_amount ?? 0),
            'price_unit' => (string)($order->price_unit ?? ''),
            'order_no' => (string)($order->order_no ?? ''),
            'notify_time' => $notifyTime,
            'order_type' => (string)($order->order_type ?? ''),
        ];
    }

    /**
     * 玩法专区订单支付成功：持久化 + GatewayWorker 推送给商家后台（原 GoEasy 私聊已停用）
     */
    public static function notifyGameZoneMerchantOrderPaid(AccompanyOrder $order): void
    {
        if (($order->order_type ?? '') !== 'game_zone' || (int)$order->merchant_id <= 0) {
            return;
        }
        try {
            $buyer = (int)$order->user_id > 0 ? User::find((int)$order->user_id) : null;
            if (!$buyer) {
                return;
            }
            $club = Club::find((int)$order->merchant_id);
            if (!$club) {
                return;
            }
            $text = self::renderClubOrDefault(
                $club,
                self::CLUB_FIELD_ORDER_PAY_MERCHANT,
                '【玩法订单】已支付，订单号：{order_no}，实付：{pay_amount}元',
                [
                    'order_no' => (string)$order->order_no,
                    'pay_amount' => (string)(float)$order->pay_amount,
                ]
            );
            $payload = [
                'scene' => 'game_zone_order_paid',
                'order_id' => (int)$order->id,
                'order_no' => $order->order_no,
                'text' => $text,
            ];
            BackendNotifyPushService::pushMerchant(
                (int)$order->merchant_id,
                'game_zone_order_paid',
                '玩法订单支付',
                $text,
                $payload
            );
        } catch (Throwable $e) {
            Log::error('玩法订单支付后台通知失败：' . $e->getMessage(), [
                'order_no' => $order->order_no ?? '',
            ]);
        }
    }

    /**
     * 玩法专区订单商家接单后：通知下单用户（receiverId=userId，与扣单响应一致）
     */
    public static function notifyGameZoneUserMerchantAccepted(AccompanyOrder $order): void
    {
        Log::write(
            '玩法订单接单GoEasy:进入 notifyGameZoneUserMerchantAccepted order_id=' . ($order->id ?? 0)
            . ' user_id=' . ($order->user_id ?? 0) . ' order_type=' . ($order->order_type ?? ''),
            'info'
        );
        if (($order->order_type ?? '') !== 'game_zone') {
            Log::warning('玩法订单接单GoEasy跳过:订单类型非玩法专区', [
                'order_id' => $order->id ?? 0,
                'order_type' => $order->order_type ?? '',
            ]);

            return;
        }
        if ((int)$order->user_id <= 0) {
            Log::warning('玩法订单接单GoEasy跳过:下单用户ID无效', [
                'order_id' => $order->id ?? 0,
                'user_id' => $order->user_id ?? 0,
            ]);

            return;
        }
        try {
            $u = User::find((int)$order->user_id);
            if (!$u) {
                Log::warning('玩法订单接单GoEasy跳过:下单用户不存在', [
                    'order_id' => $order->id,
                    'user_id' => $order->user_id,
                ]);

                return;
            }
            $club = (int)$order->merchant_id > 0 ? Club::find((int)$order->merchant_id) : null;
            $text = self::renderClubOrDefault(
                $club,
                self::CLUB_FIELD_ORDER_ACCEPTED_USER,
                '商家已确认您的玩法订单，订单号：{order_no}',
                ['order_no' => (string)$order->order_no]
            );
            $notifyTime = (int)($order->accept_time ?? 0) > 0 ? (int)$order->accept_time : time();
            (new self())->sendOrderNotifyPrivateMessage(
                self::endUserGoEasyId((int)$order->user_id),
                ['avatar' => $u->avatar ?? '', 'name' => $u->nickname ?? ''],
                array_merge(
                    [
                        'scene' => 'game_zone_order_accepted',
                        'order_id' => $order->id,
                        'order_no' => $order->order_no,
                        'text' => $text,
                    ],
                    self::orderNotifyDisplayPayload($order, $club, $notifyTime)
                ),
                $club ? [
                    'id' => self::orderNotifySenderGoEasyId(),
                    'avatar' => $club->logo ?? '',
                    'name' => $club->club_name ?: '商家',
                ] : null,
                [
                    'title' => '订单已确认',
                    'body' => mb_substr($text, 0, self::NOTIFICATION_BODY_MAX_LEN),
                ]
            );
            Log::write(
                '玩法订单接单GoEasy:REST发送成功 order_id=' . $order->id . ' to=' . self::endUserGoEasyId((int)$order->user_id),
                'info'
            );
        } catch (Throwable $e) {
            Log::error('玩法订单接单GoEasy通知用户失败：' . $e->getMessage(), [
                'order_id' => $order->id ?? 0,
                'order_no' => $order->order_no ?? '',
            ]);
        }
    }

    /**
     * 用户确认完成订单后：向下单用户发 GoEasy（scene=order_confirmed，模板 goeasy_tpl_order_confirmed_user）
     */
    public static function notifyUserOrderConfirmedComplete(AccompanyOrder $order): void
    {
        if ((int)$order->user_id <= 0) {
            return;
        }
        $user = User::find((int)$order->user_id);
        if (!$user) {
            return;
        }
        $club = (int)$order->merchant_id > 0 ? Club::find((int)$order->merchant_id) : null;
        $text = self::renderClubOrDefault(
            $club,
            self::CLUB_FIELD_ORDER_CONFIRMED_USER,
            '您的订单已确认完成，订单号：{order_no}',
            ['order_no' => (string)$order->order_no]
        );
        $merchantSender = $club && (int)$order->merchant_id > 0 ? [
            'id' => self::orderNotifySenderGoEasyId(),
            'avatar' => (string)($club->logo ?? ''),
            'name' => (string)($club->club_name ?: '商家'),
        ] : null;
        $notification = [
            'title' => '订单已确认',
            'body' => mb_substr($text, 0, self::NOTIFICATION_BODY_MAX_LEN),
        ];
        $notifyTime = (int)($order->complete_time ?? 0) > 0 ? (int)$order->complete_time : time();
        try {
            (new self())->sendOrderNotifyPrivateMessage(
                self::endUserGoEasyId((int)$order->user_id),
                [
                    'avatar' => (string)($user->avatar ?? ''),
                    'name' => (string)($user->nickname ?? ''),
                ],
                array_merge(
                    [
                        'scene' => 'order_confirmed',
                        'order_id' => (int)$order->id,
                        'order_no' => (string)$order->order_no,
                        'text' => $text,
                    ],
                    self::orderNotifyDisplayPayload($order, $club, $notifyTime)
                ),
                $merchantSender,
                $notification
            );
        } catch (Throwable $e) {
            Log::error('确认完成GoEasy通知用户失败：' . $e->getMessage(), [
                'order_id' => $order->id ?? 0,
                'user_id' => $order->user_id ?? 0,
            ]);
        }
    }

    /**
     * 陪玩订单：陪玩接单后通知下单用户（receiverId=userId）
     * 发送方：有俱乐部时用店铺主账号；否则用陪玩用户身份
     */
    public static function notifyAccompanyOrderBuyerPlayerAccepted(AccompanyOrder $order): void
    {
        if (!in_array((string)($order->order_type ?? ''), ['accompany', 'game_zone'], true)) {
            return;
        }
        if ((int)$order->user_id <= 0) {
            return;
        }
        $buyer = User::find((int)$order->user_id);
        if (!$buyer) {
            return;
        }
        $club = (int)$order->merchant_id > 0 ? Club::find((int)$order->merchant_id) : null;
        $text = self::renderClubOrDefault(
            $club,
            self::CLUB_FIELD_ORDER_ACCEPTED_USER,
            '您的订单已被接单，订单号：{order_no}',
            ['order_no' => (string)$order->order_no]
        );
        $senderOverride = null;
        if ($club && (int)$order->merchant_id > 0) {
            $senderOverride = [
                'id' => self::orderNotifySenderGoEasyId(),
                'avatar' => (string)($club->logo ?? ''),
                'name' => (string)($club->club_name ?: '商家'),
            ];
        } elseif ((int)$order->accompany_user_id > 0) {
            $player = User::find((int)$order->accompany_user_id);
            if ($player) {
                $senderOverride = [
                    'id' => self::endUserGoEasyId((int)$order->accompany_user_id),
                    'avatar' => (string)($player->avatar ?? ''),
                    'name' => (string)($player->nickname ?? '陪玩'),
                ];
            }
        }
        $notification = [
            'title' => '接单通知',
            'body' => mb_substr($text, 0, self::NOTIFICATION_BODY_MAX_LEN),
        ];
        $notifyTime = (int)($order->accept_time ?? 0) > 0 ? (int)$order->accept_time : time();
        try {
            (new self())->sendOrderNotifyPrivateMessage(
                self::endUserGoEasyId((int)$order->user_id),
                [
                    'avatar' => (string)($buyer->avatar ?? ''),
                    'name' => (string)($buyer->nickname ?? ''),
                ],
                array_merge(
                    [
                        'scene' => 'accompany_order_player_accepted',
                        'order_id' => (int)$order->id,
                        'order_no' => (string)$order->order_no,
                        'text' => $text,
                    ],
                    self::orderNotifyDisplayPayload($order, $club, $notifyTime)
                ),
                $senderOverride,
                $notification
            );
        } catch (Throwable $e) {
            Log::error('陪玩接单GoEasy通知用户失败：' . $e->getMessage(), [
                'order_id' => $order->id ?? 0,
                'user_id' => $order->user_id ?? 0,
            ]);
        }
    }

    /**
     * 售后处理完成后向下单用户发 GoEasy 私聊（receiverId=userId，与扣单响应一致）
     * @param string $handlerType club=商家处理,platform=平台处理
     * @param array<string, string|float|int> $vars order_no,pay_amount,refund_amount,service_deduct,remark
     */
    public static function notifyUserAfterSaleProcessed(
        AccompanyOrder $order,
        string $handlerType,
        array $vars,
        ?Club $club
    ): void {
        if ((int)$order->user_id <= 0) {
            return;
        }
        $user = User::find((int)$order->user_id);
        if (!$user) {
            return;
        }
        $defaultAfterSale = '售后已处理。订单号：{order_no}，实付：{pay_amount}，退款：{refund_amount}，服务扣除：{service_deduct}。说明：{remark}';
        if ($handlerType === 'platform') {
            $text = self::renderSiteMessageTemplate(
                self::CONFIG_PLATFORM_AFTER_SALE_PROCESSED_NOTIFY_USER,
                $defaultAfterSale,
                $vars
            );
        } else {
            $text = self::renderClubOrDefault(
                $club,
                self::CLUB_FIELD_AFTER_SALE,
                $defaultAfterSale,
                $vars
            );
        }
        $senderOverride = null;
        if ($handlerType === 'club' && $club && (int)$order->merchant_id > 0) {
            $senderOverride = [
                'id' => self::orderNotifySenderGoEasyId(),
                'avatar' => (string)($club->logo ?? ''),
                'name' => (string)($club->club_name ?: '商家'),
            ];
        } elseif ($handlerType === 'platform') {
            $senderOverride = [
                'id' => self::orderNotifySenderGoEasyId(),
                'avatar' => '',
                'name' => (string)(get_sys_config('site_name', '', true) ?: '平台'),
            ];
        }
        $notifyTime = time();
        $payload = array_merge(
            [
                'scene' => 'after_sale_processed',
                'order_id' => (int)$order->id,
                'order_no' => (string)$order->order_no,
                'handler_type' => $handlerType,
                'text' => $text,
            ],
            self::orderNotifyDisplayPayload($order, $club, $notifyTime)
        );
        $notification = [
            'title' => '售后通知',
            'body' => mb_substr($text, 0, self::NOTIFICATION_BODY_MAX_LEN),
        ];
        try {
            (new self())->sendOrderNotifyPrivateMessage(
                self::endUserGoEasyId((int)$order->user_id),
                [
                    'avatar' => (string)($user->avatar ?? ''),
                    'name' => (string)($user->nickname ?? ''),
                ],
                $payload,
                $senderOverride,
                $notification
            );
        } catch (Throwable $e) {
            Log::error('售后处理GoEasy通知用户失败：' . $e->getMessage(), [
                'order_id' => $order->id ?? 0,
                'user_id' => $order->user_id ?? 0,
            ]);
        }
    }

    /**
     * 通用：业务通道样式通知 C 端用户（无订单展示字段，仅 scene + text + notify_time）
     * GoEasy IM type 由 scene 决定，见 {@see imTypeForOrderNotifyByScene}
     *
     * @param array<string, mixed> $extraPayload 合并进 payload，如 merchant_id、club_id 等
     */
    public static function notifyUserOrderChannelSimple(
        int $userId,
        string $scene,
        string $title,
        string $text,
        array $extraPayload = []
    ): void {
        if ($userId <= 0) {
            return;
        }
        $user = User::find($userId);
        if (!$user) {
            return;
        }
        $notifyTime = time();
        $senderOverride = [
            'id' => self::orderNotifySenderGoEasyId(),
            'avatar' => '',
            'name' => (string)(get_sys_config('site_name', '', true) ?: '平台'),
        ];
        $payload = array_merge(
            [
                'scene' => $scene,
                'text' => $text,
                'notify_time' => $notifyTime,
            ],
            $extraPayload
        );
        $notification = [
            'title' => mb_substr($title, 0, self::NOTIFICATION_TITLE_MAX_LEN),
            'body' => mb_substr($text, 0, self::NOTIFICATION_BODY_MAX_LEN),
        ];
        try {
            (new self())->sendOrderNotifyPrivateMessage(
                self::endUserGoEasyId($userId),
                [
                    'avatar' => (string)($user->avatar ?? ''),
                    'name' => (string)($user->nickname ?? ''),
                ],
                $payload,
                $senderOverride,
                self::capNotificationForGoEasy($notification)
            );
        } catch (Throwable $e) {
            Log::error('GoEasy通用用户通知失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'scene' => $scene,
            ]);
        }
    }

    /**
     * 订单对方发起售后申请后：通知另一方用户（买家申请则通知陪玩，陪玩申请则通知买家）
     */
    public static function notifyUserAfterSaleAppliedToCounterparty(
        AccompanyOrder $order,
        OrderAfterSale $afterSale,
        string $applyRemark
    ): void {
        $applicantType = (string)($afterSale->applicant_type ?? '');
        $targetUserId = 0;
        if ($applicantType === 'user') {
            $targetUserId = (int)($order->accompany_user_id ?? 0);
        } elseif ($applicantType === 'accompany') {
            $targetUserId = (int)($order->user_id ?? 0);
        }
        if ($targetUserId <= 0) {
            return;
        }
        if ($targetUserId === (int)$afterSale->applicant_id) {
            return;
        }

        $receiver = User::find($targetUserId);
        if (!$receiver) {
            return;
        }

        $club = (int)($order->merchant_id ?? 0) > 0 ? Club::find((int)$order->merchant_id) : null;
        $remarkShort = mb_substr(trim($applyRemark), 0, 300);
        if ($applicantType === 'user') {
            $text = '买家已对本订单发起售后申请，订单号：' . ($order->order_no ?? '') . '。说明：' . $remarkShort;
        } else {
            $text = '陪玩已对本订单发起售后申请，订单号：' . ($order->order_no ?? '') . '。说明：' . $remarkShort;
        }
        $notifyTime = time();
        $senderOverride = [
            'id' => self::orderNotifySenderGoEasyId(),
            'avatar' => '',
            'name' => (string)(get_sys_config('site_name', '', true) ?: '平台'),
        ];
        $payload = array_merge(
            [
                'scene' => 'after_sale_new_to_counterparty',
                'order_id' => (int)$order->id,
                'order_no' => (string)($order->order_no ?? ''),
                'after_sale_id' => (int)$afterSale->id,
                'applicant_type' => $applicantType,
                'text' => $text,
            ],
            self::orderNotifyDisplayPayload($order, $club, $notifyTime)
        );
        $notification = [
            'title' => '售后通知',
            'body' => mb_substr($text, 0, self::NOTIFICATION_BODY_MAX_LEN),
        ];
        try {
            (new self())->sendOrderNotifyPrivateMessage(
                self::endUserGoEasyId($targetUserId),
                [
                    'avatar' => (string)($receiver->avatar ?? ''),
                    'name' => (string)($receiver->nickname ?? ''),
                ],
                $payload,
                $senderOverride,
                self::capNotificationForGoEasy($notification)
            );
        } catch (Throwable $e) {
            Log::error('售后申请通知对方用户失败：' . $e->getMessage(), [
                'order_id' => $order->id ?? 0,
                'target_user_id' => $targetUserId,
            ]);
        }
    }

    /**
     * 售后需平台处理时：按权限节点向平台管理员推送（原 GoEasy team 已停用）
     * @param string $scene payload.scene: after_sale_new_apply | after_sale_appeal
     */
    public static function notifyPlatformAdminsAfterSalePending(string $orderNo, int $orderId, string $remark, string $scene): void
    {
        try {
            $text = self::renderSiteMessageTemplate(
                self::CONFIG_PLATFORM_AFTER_SALE_APPLY_NOTIFY,
                '【平台售后待处理】订单号：{order_no}。说明：{remark}',
                [
                    'order_no' => $orderNo,
                    'remark' => mb_substr($remark, 0, 500),
                    'scene' => $scene,
                ]
            );
            $payload = [
                'scene' => $scene,
                'order_id' => $orderId,
                'order_no' => $orderNo,
                'text' => $text,
            ];
            BackendNotifyPushService::pushPlatformByReceiveRule(
                $scene,
                '平台售后待处理',
                $text,
                $payload
            );
        } catch (Throwable $e) {
            Log::error('平台售后待处理后台通知失败：' . $e->getMessage(), [
                'order_no' => $orderNo,
            ]);
        }
    }

    /**
     * 获取HTTP客户端
     * @return Client
     */
    private function getHttpClient(): Client
    {
        return new Client([
            'timeout' => 10,
        ]);
    }

    /**
     * 发送私聊消息
     * @param string $type 消息类型（accept/withhold/activity/interaction）
     * @param string|int $receiverId 接收方用户ID
     * @param array $receiverData 接收方数据（avatar, name等）
     * @param string|array $payload 消息内容（文本或自定义对象）
     * @param array $senderData 发送方数据（avatar, name等），默认使用系统数据
     * @param array|null $notification 通知栏提醒（title, body），可选
     * @param string|null $senderIdOverride 非空时作为 GoEasy senderId（与客户端用户/商家/平台账号 ID 一致），否则为 type（如 interaction 仅作通道类型）
     * @param string|null $toType REST `to.type`：null 时自动推断为 private（GoEasy v2 仅 private|group）
     * @return array
     * @throws Throwable
     */
    public function sendPrivateMessage(
        string $type,
        $receiverId,
        array $receiverData,
        $payload,
        array $senderData = [],
        ?array $notification = null,
        ?string $senderIdOverride = null,
        ?string $toType = null
    ): array {
        // IM 的 type=text 时不能把 senderId 默认成字符串「text」,系统侧仍用 interaction 作为发送方 ID
        $senderId = ($senderIdOverride !== null && $senderIdOverride !== '')
            ? $senderIdOverride
            : (($type === self::TYPE_TEXT) ? self::TYPE_INTERACTION : $type);

        if (empty($senderData)) {
            $senderData = [
                'avatar' => '',
                'name' => '系统通知',
            ];
        }

        $normalizedPayload = self::normalizePayloadForImType($type, $payload);

        $effectiveToType = $toType ?? self::inferToTypeForPrivate($receiverId, $senderId);

        // 构建请求参数
        $params = [
            'appkey' => self::APP_KEY,
            'senderId' => $senderId,
            'senderData' => $senderData,
            'to' => [
                'type' => $effectiveToType,
                'id' => (string)$receiverId,
                'data' => $receiverData,
            ],
            'type' => $type,
            'payload' => $normalizedPayload,
        ];

        // 添加通知栏提醒（如果提供）
        if ($notification !== null && isset($notification['title']) && isset($notification['body'])) {
            $params['notification'] = $notification;
        }

        return $this->sendMessage($params);
    }

    /**
     * 发送群聊消息
     * @param string $type 消息类型（accept/withhold/activity/interaction）
     * @param string|int $groupId 群组ID
     * @param array $groupData 群组数据（avatar, name等）
     * @param string|array $payload 消息内容（文本或自定义对象）
     * @param array $senderData 发送方数据（avatar, name等），默认使用系统数据
     * @param array|null $notification 通知栏提醒（title, body），可选
     * @return array
     * @throws Throwable
     */
    public function sendGroupMessage(
        string $type,
        $groupId,
        array $groupData,
        $payload,
        array $senderData = [],
        ?array $notification = null
    ): array {
        // senderId 和 type 相同且固定
        $senderId = $type;

        // 默认发送方数据
        if (empty($senderData)) {
            $senderData = [
                'avatar' => '',
                'name' => '系统通知',
            ];
        }

        $normalizedPayload = self::normalizePayloadForImType($type, $payload);

        // 构建请求参数
        $params = [
            'appkey' => self::APP_KEY,
            'senderId' => $senderId,
            'senderData' => $senderData,
            'to' => [
                'type' => 'group',
                'id' => (string)$groupId,
                'data' => $groupData,
            ],
            'type' => $type,
            'payload' => $normalizedPayload,
        ];

        // 添加通知栏提醒（如果提供）
        if ($notification !== null && isset($notification['title']) && isset($notification['body'])) {
            $params['notification'] = $notification;
        }

        return $this->sendMessage($params);
    }

    /**
     * 发送团队消息（GoEasy to.type=team，与客户端 team 会话一致）
     * @param string $type 消息类型（accept/withhold/activity/interaction）
     * @param string $teamId 团队ID，如 platform
     * @param array $teamData 团队展示数据（avatar, name等）
     */
    public function sendTeamMessage(
        string $type,
        string $teamId,
        array $teamData,
        $payload,
        array $senderData = [],
        ?array $notification = null,
        ?string $senderIdOverride = null
    ): array {
        $senderId = ($senderIdOverride !== null && $senderIdOverride !== '')
            ? $senderIdOverride
            : (($type === self::TYPE_TEXT) ? self::TYPE_INTERACTION : $type);

        if (empty($senderData)) {
            $senderData = [
                'avatar' => '',
                'name' => '系统通知',
            ];
        }

        $normalizedPayload = self::normalizePayloadForImType($type, $payload);

        $params = [
            'appkey' => self::APP_KEY,
            'senderId' => $senderId,
            'senderData' => $senderData,
            'to' => [
                'type' => 'team',
                'id' => (string)$teamId,
                'data' => $teamData,
            ],
            'type' => $type,
            'payload' => $normalizedPayload,
        ];

        if ($notification !== null && isset($notification['title']) && isset($notification['body'])) {
            $params['notification'] = $notification;
        }

        return $this->sendMessage($params);
    }

    /**
     * 向平台客服团队发送互动通知（team 消息）
     * @param array|null $senderOverride 发送方：['id','avatar','name']，通常传下单用户，与私聊身份一致
     */
    public function sendInteractionNotificationToTeam(
        string $teamId,
        array $teamData,
        array $interactionData,
        ?array $notification = null,
        ?array $senderOverride = null
    ): array {
        if ($notification === null) {
            $notification = [
                'title' => '互动通知',
                'body' => '您有新的互动消息',
            ];
        }

        $senderData = [];
        $senderIdOverride = null;
        if ($senderOverride !== null && !empty($senderOverride['id'])) {
            $senderIdOverride = (string)$senderOverride['id'];
            $senderData = [
                'avatar' => (string)($senderOverride['avatar'] ?? ''),
                'name' => (string)($senderOverride['name'] ?? ''),
            ];
        }

        return $this->sendTeamMessage(
            self::imMessageTypeForPayload($interactionData),
            $teamId,
            $teamData,
            $interactionData,
            $senderData,
            $notification,
            $senderIdOverride
        );
    }

    /**
     * 群发私聊消息（批量发送给多个用户）
     * @param string $type 消息类型（accept/withhold/activity/interaction）
     * @param array $receivers 接收方列表，格式：[['id' => 'userId', 'data' => ['avatar' => '', 'name' => '']], ...]
     * @param string|array $payload 消息内容（文本或自定义对象）
     * @param array $senderData 发送方数据（avatar, name等），默认使用系统数据
     * @param array|null $notification 通知栏提醒（title, body），可选
     * @return array
     * @throws Throwable
     */
    public function sendBatchPrivateMessage(
        string $type,
        array $receivers,
        $payload,
        array $senderData = [],
        ?array $notification = null
    ): array {
        // senderId 和 type 相同且固定
        $senderId = $type;

        // 默认发送方数据
        if (empty($senderData)) {
            $senderData = [
                'avatar' => '',
                'name' => '系统通知',
            ];
        }

        // 验证接收方数量（私聊最多500个）
        if (count($receivers) > 500) {
            throw new \Exception('私聊群发消息接收方不能超过500个');
        }

        $normalizedPayload = self::normalizePayloadForImType($type, $payload);

        // 构建请求参数
        $params = [
            'appkey' => self::APP_KEY,
            'senderId' => $senderId,
            'senderData' => $senderData,
            'to' => [
                'type' => 'private',
                'receivers' => $receivers,
            ],
            'type' => $type,
            'payload' => $normalizedPayload,
        ];

        // 添加通知栏提醒（如果提供）
        if ($notification !== null && isset($notification['title']) && isset($notification['body'])) {
            $params['notification'] = $notification;
        }

        return $this->sendMessage($params);
    }

    /**
     * 发送消息到GoEasy REST API
     * @param array $params 请求参数
     * @return array
     * @throws Throwable
     */
    private function sendMessage(array $params): array
    {
        if (!empty($params['notification']) && is_array($params['notification'])) {
            $params['notification'] = self::capNotificationForGoEasy($params['notification']);
            $params['notification'] = self::appendVendorOptions(
                $params['notification'],
                (string)($params['type'] ?? ''),
                $params['payload'] ?? []
            );
        }

        $url = self::REST_HOST . '/v2/im/message';
        $client = $this->getHttpClient();

        try {
            $response = $client->post($url, [
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'json' => $params,
            ]);

            $result = json_decode($response->getBody()->getContents(), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('GoEasy接口返回数据格式错误');
            }

            // 检查返回状态码
            $code = $result['code'] ?? 0;
            if ($code !== 200) {
                $content = $result['content'] ?? '未知错误';
                throw new \Exception('GoEasy消息发送失败：' . $content . ' (code: ' . $code . ')');
            }
            return $result;
        } catch (GuzzleException $e) {
            // 获取详细错误信息
            $errorMsg = $e->getMessage();
            if ($e instanceof RequestException && $e->hasResponse()) {
                $response = $e->getResponse();
                $statusCode = $response->getStatusCode();
                $body = $response->getBody()->getContents();
                $errorMsg .= " (状态码: {$statusCode}, 响应: {$body})";
            }

            throw new \Exception('GoEasy消息发送失败：' . $errorMsg);
        }
    }

    /**
     * 发送接单通知
     * @param string|int $receiverId 接收方用户ID
     * @param array $receiverData 接收方数据
     * @param array $orderData 订单数据
     * @param array|null $notification 通知栏提醒，可选
     * @return array
     * @throws Throwable
     */
    public function sendAcceptNotification(
        $receiverId,
        array $receiverData,
        array $orderData,
        ?array $notification = null
    ): array {
        // 默认通知内容
        if ($notification === null) {
            $notification = [
                'title' => '接单通知',
                'body' => '您的订单已被接单',
            ];
        }

        return $this->sendPrivateMessage(
            self::TYPE_ACCEPT,
            $receiverId,
            $receiverData,
            $orderData,
            [],
            $notification
        );
    }

    /**
     * 发送扣单通知
     * @param string|int $receiverId 接收方用户ID
     * @param array $receiverData 接收方数据
     * @param array $orderData 订单数据
     * @param array|null $notification 通知栏提醒，可选
     * @return array
     * @throws Throwable
     */
    public function sendWithholdNotification(
        $receiverId,
        array $receiverData,
        array $orderData,
        ?array $notification = null
    ): array {
        // 默认通知内容
        if ($notification === null) {
            $notification = [
                'title' => '扣单通知',
                'body' => '您的订单已被扣单',
            ];
        }

        return $this->sendPrivateMessage(
            self::TYPE_WITHHOLD,
            $receiverId,
            $receiverData,
            $orderData,
            [],
            $notification
        );
    }

    /**
     * 发送活动公告通知
     * @param string|int $receiverId 接收方用户ID
     * @param array $receiverData 接收方数据
     * @param array $activityData 活动数据
     * @param array|null $notification 通知栏提醒，可选
     * @return array
     * @throws Throwable
     */
    public function sendActivityNotification(
        $receiverId,
        array $receiverData,
        array $activityData,
        ?array $notification = null
    ): array {
        // 默认通知内容
        if ($notification === null) {
            $notification = [
                'title' => '活动公告',
                'body' => '您有新的活动公告',
            ];
        }

        return $this->sendPrivateMessage(
            self::TYPE_ACTIVITY,
            $receiverId,
            $receiverData,
            $activityData,
            [],
            $notification
        );
    }

    /**
     * 订单通道默认通知栏文案（保证 REST 始终可带 notification）
     *
     * @param array<string, mixed> $orderPayload 须含 scene，建议含 text
     * @return array{title: string, body: string}
     */
    private static function orderNotifyDefaultNotification(array $orderPayload): array
    {
        $text = (string)($orderPayload['text'] ?? '');
        if ($text === '') {
            $text = '您有一条新消息';
        }
        $scene = (string)($orderPayload['scene'] ?? '');
        $titleMap = [
            'game_zone_order_accepted' => '订单已确认',
            'order_confirmed' => '订单已确认',
            'accompany_order_player_accepted' => '接单通知',
            'after_sale_processed' => '售后通知',
            'after_sale_new_to_counterparty' => '售后通知',
            'merchant_settle_pass' => '入驻审核',
            'merchant_settle_reject' => '入驻审核',
            'deposit_status_changed' => '保证金通知',
            'club_apply_pass' => '俱乐部通知',
            'club_member_joined' => '俱乐部通知',
            'club_apply_reject' => '俱乐部通知',
            'club_member_kicked' => '俱乐部通知',
            'accompany_disabled_by_admin' => '陪玩资格通知',
            'accompany_enabled_by_admin' => '陪玩资格通知',
            'coupon_activity_join_success' => '活动通知',
            'coupon_activity_reward_success' => '活动奖励通知',
            'coupon_arrived' => '优惠券到账',
            self::SCENE_ACCOMPANY_GROUP_CREATED => '订单群聊',
            self::SCENE_ACCOMPANY_GROUP_ACCEPTED => '订单群聊',
            self::SCENE_ACCOMPANY_GROUP_DECLINED => '订单群聊',
            self::SCENE_ACCOMPANY_GROUP_MEMBER_REMOVED => '订单群聊',
            self::SCENE_ACCOMPANY_GROUP_CLOSED => '订单群聊',
            self::SCENE_ACCOMPANY_GROUP_SYSTEM => '订单群聊',
        ];
        $title = $titleMap[$scene] ?? '消息通知';

        return [
            'title' => mb_substr($title, 0, self::NOTIFICATION_TITLE_MAX_LEN),
            'body' => mb_substr($text, 0, self::NOTIFICATION_BODY_MAX_LEN),
        ];
    }

    /**
     * 按 payload.scene 选择 IM type，不同业务模块使用不同 type 便于客户端路由
     */
    public static function imTypeForOrderNotifyByScene(string $scene): string
    {
        if (in_array($scene, self::accompanyGroupScenes(), true)) {
            return self::TYPE_MESSAGE_NOTIFY;
        }

        return match (true) {
            in_array($scene, [
                'club_apply_pass',
                'club_member_joined',
                'club_apply_reject',
                'club_member_kicked',
            ], true) => self::TYPE_CLUB_NOTIFY,
            in_array($scene, [
                'deposit_status_changed',
            ], true) => self::TYPE_DEPOSIT_NOTIFY,
            in_array($scene, [
                'merchant_settle_pass',
                'merchant_settle_reject',
            ], true) => self::TYPE_MERCHANT_NOTIFY,
            in_array($scene, [
                'after_sale_processed',
                'after_sale_new_to_counterparty',
            ], true) => self::TYPE_AFTER_SALE_NOTIFY,
            in_array($scene, [
                'accompany_disabled_by_admin',
                'accompany_enabled_by_admin',
            ], true) => self::TYPE_ACCOMPANY_NOTIFY,
            in_array($scene, [
                'game_zone_order_accepted',
                'order_confirmed',
                'accompany_order_player_accepted',
                'coupon_activity_join_success',
                'coupon_activity_reward_success',
                'coupon_arrived',
            ], true) => self::TYPE_ORDER_NOTIFY,
            default => self::TYPE_ORDER_NOTIFY,
        };
    }

    /**
     * 活动参与成功通知
     */
    public static function notifyCouponActivityJoinSuccess(int $userId, string $activityTitle): void
    {
        $text = '您已成功参与活动《' . $activityTitle . '》';
        self::notifyUserOrderChannelSimple(
            $userId,
            'coupon_activity_join_success',
            '活动参与成功',
            $text,
            ['activity_title' => $activityTitle]
        );
    }

    /**
     * 活动奖励领取成功通知
     */
    public static function notifyCouponActivityRewardSuccess(int $userId, string $rewardName): void
    {
        $text = '活动奖励领取成功：' . $rewardName;
        self::notifyUserOrderChannelSimple(
            $userId,
            'coupon_activity_reward_success',
            '活动奖励领取成功',
            $text,
            ['reward_name' => $rewardName]
        );
    }

    /**
     * 优惠券到账通知
     */
    public static function notifyCouponArrived(int $userId, string $couponName, int $couponCount = 1): void
    {
        $text = $couponCount > 1
            ? '您有 ' . $couponCount . ' 张优惠券到账，示例：' . $couponName
            : '优惠券到账：' . $couponName;
        self::notifyUserOrderChannelSimple(
            $userId,
            'coupon_arrived',
            '优惠券到账',
            $text,
            [
                'coupon_name' => $couponName,
                'coupon_count' => $couponCount,
            ]
        );
    }

    /**
     * 订单/业务类通知用户（与扣单 sendWithholdNotification 一致：payload 整包发送）
     * IM type 由 {@see imTypeForOrderNotifyByScene} 根据 scene 决定（订单/俱乐部/售后/商家/保证金/陪玩等；多陪玩群聊 scene 为 {@see TYPE_MESSAGE_NOTIFY}）。
     * 未传或缺少 title/body 时，根据 payload.scene、payload.text 自动补全 notification，确保 GoEasy 请求携带通知栏字段。
     *
     * @param array|null $senderOverride 发送方：['id','avatar','name']；null 时 senderId 与 IM type 字符串一致
     */
    public function sendOrderNotifyPrivateMessage(
        $receiverId,
        array $receiverData,
        array $orderPayload,
        ?array $senderOverride,
        ?array $notification = null
    ): array {
        $senderData = [];
        $senderIdOverride = null;
        if ($senderOverride !== null && !empty($senderOverride['id'])) {
            $senderIdOverride = (string)$senderOverride['id'];
            $senderData = [
                'avatar' => (string)($senderOverride['avatar'] ?? ''),
                'name' => (string)($senderOverride['name'] ?? ''),
            ];
        }

        if ($notification === null
            || !isset($notification['title'], $notification['body'])
            || (string)$notification['title'] === ''
            || (string)$notification['body'] === ''
        ) {
            $notification = self::orderNotifyDefaultNotification($orderPayload);
        } else {
            $notification = self::capNotificationForGoEasy($notification);
        }

        $imType = self::imTypeForOrderNotifyByScene((string)($orderPayload['scene'] ?? ''));

        return $this->sendPrivateMessage(
            $imType,
            $receiverId,
            $receiverData,
            $orderPayload,
            $senderData,
            $notification,
            $senderIdOverride
        );
    }

    /**
     * 多陪玩订单群聊：fan-out 向群成员逐一发送私聊（无 GoEasy 原生群聊依赖，由前端按 group_id 聚合到同一会话窗口）
     *
     * IM type 为 {@see TYPE_MESSAGE_NOTIFY}（消息通知 Tab）；payload 含 notify_category=message、channel=message_notify。
     * 客户端：type=message_notify 或 notify_category=message 时归入「消息通知」，勿按 order_notify 进系统通知。
     *
     * 自动注入 payload 字段:
     *   - group_id (string)
     *   - notify_category (message)
     *   - channel (message_notify)
     *   - member_avatars (array<{user_id:int, role:string, avatar:string, nickname:string}>)
     *     当前活跃成员快照,fan-out 循环前一次性计算;若调用方已设置则不覆盖。
     *     数据源为 $members 入参中的扁平字段(由 AccompanyOrderGroupService::collectActiveMembers 提供),无额外 SQL。
     *
     * @param string                                                                              $groupId           群聊ID(必填，写入 payload.group_id)
     * @param array<int, array{id:string,data?:array,user_id?:int,role?:string,avatar?:string,nickname?:string}> $members           成员列表，每项包含 GoEasy 用户ID 与展示数据(可附 user_id/role 用于 member_avatars)
     * @param array<string, mixed>                                                                $payload           消息体，建议含 scene/order_id/text 等
     * @param array<string, string>|null                                                          $senderOverride    发送方:['id','avatar','name']；null 时使用消息通知默认发送方
     * @param array<string, string>|null                                                          $notification      通知栏 title/body；null 时按 scene/text 自动生成
     * @return array<int, array{goeasy_id:string,ok:bool,error?:string}>                          每个成员的下发结果
     */
    public function sendAccompanyGroupMessage(
        string $groupId,
        array $members,
        array $payload,
        ?array $senderOverride = null,
        ?array $notification = null
    ): array {
        $payload['group_id'] = $groupId;
        // 一次性注入群聊全员头像数组(基于入参 $members,零额外 SQL;外部已显式设置则不覆盖)
        if (!isset($payload['member_avatars'])) {
            $memberAvatars = [];
            foreach ($members as $m) {
                $uid = (int)($m['user_id'] ?? 0);
                if ($uid <= 0) {
                    continue;
                }
                $memberAvatars[] = [
                    'user_id'  => $uid,
                    'role'     => (string)($m['role'] ?? ''),
                    'avatar'   => (string)($m['avatar'] ?? ($m['data']['avatar'] ?? '')),
                    'nickname' => (string)($m['nickname'] ?? ($m['data']['name'] ?? '')),
                ];
            }
            $payload['member_avatars'] = $memberAvatars;
        }
        if (!isset($payload['scene'])) {
            $payload['scene'] = self::SCENE_ACCOMPANY_GROUP_SYSTEM;
        }
        $payload['notify_category'] = 'message';
        $payload['channel'] = self::TYPE_MESSAGE_NOTIFY;
        if ($senderOverride === null) {
            $senderOverride = [
                'id' => self::orderNotifySenderGoEasyId(),
                'avatar' => '',
                'name' => '订单群聊',
            ];
        }
        if ($notification === null
            || !isset($notification['title'], $notification['body'])
            || (string)$notification['title'] === ''
            || (string)$notification['body'] === ''
        ) {
            $text = (string)($payload['text'] ?? '订单群聊新消息');
            $notification = [
                'title' => mb_substr('订单群聊', 0, self::NOTIFICATION_TITLE_MAX_LEN),
                'body' => mb_substr($text, 0, self::NOTIFICATION_BODY_MAX_LEN),
            ];
        } else {
            $notification = self::capNotificationForGoEasy($notification);
        }

        $results = [];
        foreach ($members as $member) {
            $receiverId = (string)($member['id'] ?? '');
            if ($receiverId === '') {
                continue;
            }
            $receiverData = is_array($member['data'] ?? null) ? $member['data'] : [];
            if (empty($receiverData)) {
                $receiverData = ['avatar' => '', 'name' => ''];
            }
            try {
                $this->sendOrderNotifyPrivateMessage(
                    $receiverId,
                    $receiverData,
                    $payload,
                    $senderOverride,
                    $notification
                );
                $results[] = ['goeasy_id' => $receiverId, 'ok' => true];
            } catch (Throwable $e) {
                Log::error('多陪玩群聊消息下发失败：' . $e->getMessage(), [
                    'group_id' => $groupId,
                    'receiver' => $receiverId,
                    'scene' => $payload['scene'] ?? '',
                ]);
                $results[] = ['goeasy_id' => $receiverId, 'ok' => false, 'error' => $e->getMessage()];
            }
        }
        return $results;
    }

    /**
     * 发送互动通知
     * @param array|null $senderOverride 发送方：['id','avatar','name']；不传则仍为系统通知（senderId=interaction）
     * @param string|null $toType REST `to.type`，默认 null 由 sendPrivateMessage 推断为 private
     */
    public function sendInteractionNotification(
        $receiverId,
        array $receiverData,
        array $interactionData,
        ?array $notification = null,
        ?array $senderOverride = null,
        ?string $toType = null
    ): array {
        if ($notification === null) {
            $notification = [
                'title' => '互动通知',
                'body' => '您有新的互动消息',
            ];
        }

        $senderData = [];
        $senderIdOverride = null;
        if ($senderOverride !== null && !empty($senderOverride['id'])) {
            $senderIdOverride = (string)$senderOverride['id'];
            $senderData = [
                'avatar' => (string)($senderOverride['avatar'] ?? ''),
                'name' => (string)($senderOverride['name'] ?? ''),
            ];
        }

        return $this->sendPrivateMessage(
            self::imMessageTypeForPayload($interactionData),
            $receiverId,
            $receiverData,
            $interactionData,
            $senderData,
            $notification,
            $senderIdOverride,
            $toType
        );
    }

    /**
     * 发送扣单响应回推（陪玩->用户）
     * @param string|int $receiverId 接收方用户ID（下单用户）
     * @param array $receiverData 接收方数据
     * @param array $responseData 响应数据（包含陪玩信息、游戏名片信息等）
     * @param array|null $notification 通知栏提醒，可选
     * @return array
     * @throws Throwable
     */
    public function sendWithholdResponseNotification(
        $receiverId,
        array $receiverData,
        array $responseData,
        ?array $notification = null
    ): array {
        // 默认通知内容
        if ($notification === null) {
            $notification = [
                'title' => '扣单响应',
                'body' => '有陪玩响应了您的扣单',
            ];
        }

        return $this->sendPrivateMessage(
            self::TYPE_WITHHOLD_RESPONSE,
            $receiverId,
            $receiverData,
            $responseData,
            [],
            $notification
        );
    }

    /**
     * 发送扣单状态更新通知
     * @param string|int $receiverId 接收方用户ID
     * @param array $receiverData 接收方数据
     * @param array $statusData 状态数据（包含扣单ID、状态等）
     * @param array|null $notification 通知栏提醒，可选
     * @return array
     * @throws Throwable
     */
    public function sendWithholdStatusUpdateNotification(
        $receiverId,
        array $receiverData,
        array $statusData,
        ?array $notification = null
    ): array {
        // 默认通知内容
        if ($notification === null) {
            $statusText = $statusData['status'] === 'closed' ? '已关闭' : '已下单';
            $notification = [
                'title' => '扣单状态更新',
                'body' => '扣单' . $statusText,
            ];
        }

        return $this->sendPrivateMessage(
            self::TYPE_WITHHOLD_STATUS_UPDATE,
            $receiverId,
            $receiverData,
            $statusData,
            [],
            $notification
        );
    }
}
