<?php

namespace app\admin\model\accompany;

use think\Model;
use think\model\relation\BelongsTo;
use think\model\relation\HasMany;

/**
 * 陪玩订单模型
 * @property int    $id                  ID
 * @property string $order_no            订单号
 * @property string $order_type          订单类型:accompany=陪玩订单,game_zone=玩法专区订单
 * @property int    $zone_id             玩法专区ID(order_type=game_zone时有效)
 * @property string $gender_requirement  性别要求:none=不限,male=男,female=女(order_type=game_zone时有效)
 * @property int    $withhold_id         扣单ID(如果订单来自扣单)
 * @property int    $user_id             用户ID(下单用户)
 * @property int    $accompany_id        陪玩ID
 * @property int    $accompany_user_id   陪玩用户ID
 * @property int    $merchant_id         商家ID(俱乐部ID)
 * @property int    $game_id             游戏ID
 * @property int    $game_card_id        游戏名片ID
 * @property float  $unit_price          单价
 * @property string $price_unit          价格单位:hour=小时,round=局数
 * @property float  $duration            时长
 * @property float  $total_amount       订单总金额
 * @property int    $coupon_id           使用的优惠券ID
 * @property float  $coupon_amount      优惠券减免金额
 * @property float  $pay_amount         实付金额
 * @property float  $platform_commission 平台抽成金额
 * @property float  $merchant_income    商家/陪玩收益金额
 * @property int    $is_multi_accompany  是否多陪玩订单:0=否,1=是
 * @property string $chat_group_id       订单群聊ID(多陪玩订单专用)
 * @property float  $refund_total        累计拒单/超时已退金额(钻石)
 * @property int    $consume_exp_recorded 已计入消费经验的钻石数
 * @property string $pay_type            支付方式:wechat=微信,alipay=支付宝,balance=钻石
 * @property string $pay_status          支付状态:unpaid=未支付,paid=已支付,cancelled=已取消,refunded=已退款
 * @property int    $pay_time            支付时间
 * @property string $customer_requirement 客户其它要求
 * @property int    $appointment_time    预约时间(时间戳,格式为30分钟间隔,0表示非预约订单)
 * @property string $order_status        订单状态:pending=待接单,accepted=待服务,playing=服务中,waiting_confirmation=待确认,completed=已完成,cancelled=已取消
 * @property int    $accept_time         接单时间
 * @property int    $start_time          开始时间
 * @property int    $end_time            结束时间
 * @property int    $complete_time       完成时间
 * @property int    $cancel_time         取消时间
 * @property string $cancel_reason       取消原因
 * @property int    $is_deleted_by_user  用户端是否删除:0=否,1=是
 * @property int    $is_deleted_by_accompany 陪玩端是否删除:0=否,1=是
 * @property int    $refund_time         退款时间
 * @property string $refund_reason       退款原因
 */
class Order extends Model
{
    protected $name = 'site_accompany_order';
    protected $autoWriteTimestamp = true;

    /**
     * 关联用户
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'user_id', 'id');
    }

    /**
     * 关联陪玩
     * @return BelongsTo
     */
    public function accompany(): BelongsTo
    {
        return $this->belongsTo(Accompany::class, 'accompany_id', 'id');
    }

    /**
     * 关联游戏
     * @return BelongsTo
     */
    public function game(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\game\Game::class, 'game_id', 'id');
    }

    /**
     * 关联游戏名片
     * @return BelongsTo
     */
    public function gameCard(): BelongsTo
    {
        return $this->belongsTo(GameCard::class, 'game_card_id', 'id');
    }

    /**
     * 关联陪玩用户（直接通过accompany_user_id关联）
     * @return BelongsTo
     */
    public function accompanyUser(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'accompany_user_id', 'id');
    }

    /**
     * 关联商家(俱乐部)
     * @return BelongsTo
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\merchant\Club::class, 'merchant_id', 'id');
    }

    /**
     * 关联玩法专区（order_type=game_zone时有效）
     * @return BelongsTo
     */
    public function gameZone(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\gameZone\GameZone::class, 'zone_id', 'id');
    }

    /**
     * 关联扣单（如果订单来自扣单）
     * @return BelongsTo
     */
    public function withhold(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\WithholdOrder::class, 'withhold_id', 'id');
    }

    /**
     * 关联完单截图
     * @return HasMany
     */
    public function screenshots(): HasMany
    {
        return $this->hasMany(\app\common\model\OrderScreenshot::class, 'order_id', 'id');
    }

    /**
     * 关联提前结束申请
     * @return HasMany
     */
    public function earlyEnds(): HasMany
    {
        return $this->hasMany(\app\common\model\OrderEarlyEnd::class, 'order_id', 'id');
    }

    /**
     * 关联售后订单
     * @return HasMany
     */
    public function afterSales(): HasMany
    {
        return $this->hasMany(\app\common\model\OrderAfterSale::class, 'order_id', 'id');
    }

    /**
     * 关联多陪玩参与项(陪玩订单拆账)
     * @return HasMany
     */
    public function accompanyParticipants(): HasMany
    {
        return $this->hasMany(OrderParticipant::class, 'order_id', 'id');
    }

    /**
     * 关联订单群聊成员
     * @return HasMany
     */
    public function chatMembers(): HasMany
    {
        return $this->hasMany(OrderChatMember::class, 'order_id', 'id');
    }

    /**
     * 收集订单变更影响到的所有陪玩 user_id（去重）
     *   - 单陪玩订单：主单 accompany_user_id
     *   - 多陪玩订单（accompany / game_zone）：主单 accompany_user_id（若有） + 所有 participants.accompany_user_id
     * 用于在主单状态变更后批量同步参与陪玩的 work_status（busy/idle）
     *
     * @return list<int>
     */
    private static function collectAffectedAccompanyUserIds($model): array
    {
        $ids = [];
        $mainUid = (int)($model->accompany_user_id ?? 0);
        if ($mainUid > 0) {
            $ids[] = $mainUid;
        }
        if ((int)($model->is_multi_accompany ?? 0) === 1 && (int)($model->id ?? 0) > 0) {
            $participantUids = OrderParticipant::where('order_id', (int)$model->id)
                ->column('accompany_user_id');
            foreach ($participantUids as $uid) {
                $uid = (int)$uid;
                if ($uid > 0) {
                    $ids[] = $uid;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * 派发 work_status 同步到所有受影响陪玩用户（订单覆盖 accompany / game_zone，单/多陪玩）
     */
    private static function dispatchWorkStatusSync($model, string $scene): void
    {
        if (!in_array((string)($model->order_type ?? ''), ['accompany', 'game_zone'], true)) {
            return;
        }
        try {
            $svc = new \app\common\service\PresenceService();
            foreach (self::collectAffectedAccompanyUserIds($model) as $uid) {
                $svc->syncWorkStatusByUserId($uid);
            }
        } catch (\Throwable $e) {
            \think\facade\Log::warning('订单' . $scene . '后同步 work_status 失败：' . $e->getMessage(), [
                'order_id' => $model->id ?? 0,
            ]);
        }
    }

    /**
     * 订单状态/支付状态变更后：同步参与陪玩「接单中」工作态（Redis）
     */
    protected static function onAfterUpdate($model): void
    {
        $changed = $model->getChangedData();
        if (!isset($changed['order_status']) && !isset($changed['pay_status'])) {
            return;
        }
        self::dispatchWorkStatusSync($model, '更新');
    }

    protected static function onAfterInsert($model): void
    {
        self::dispatchWorkStatusSync($model, '插入');
    }

    protected static function onAfterDelete($model): void
    {
        self::dispatchWorkStatusSync($model, '删除');
    }
}
