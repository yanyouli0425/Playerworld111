<?php

namespace app\admin\model\accompany;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 陪玩订单参与陪玩模型(多陪玩拆账)
 * @property int    $id                  主键ID
 * @property int    $order_id            主订单ID
 * @property int    $accompany_id        陪玩ID
 * @property int    $accompany_user_id   陪玩用户ID
 * @property int    $merchant_id         商家(俱乐部)ID,0表示个人陪玩
 * @property int    $game_card_id        游戏名片ID
 * @property float  $unit_price          该陪玩单价(钻石)
 * @property float  $duration            服务时长/局数
 * @property float  $total_amount        该陪玩名下原价(钻石)
 * @property float  $coupon_share        分摊到该陪玩的优惠券抵扣(钻石)
 * @property float  $pay_amount          该陪玩实付(钻石)
 * @property float  $platform_commission 平台抽成(钻石)
 * @property float  $club_commission     俱乐部抽成(钻石)
 * @property float  $accompany_income    该陪玩到手收益(钻石)
 * @property string $status              参与状态:pending=待接单,accepted=已接单,playing=服务中,finished=已完成,declined=已拒单,refunded=已退款
 * @property string $decline_reason      拒单原因
 * @property int    $accept_time         接单时间
 * @property int    $decline_time        拒单时间
 * @property int    $finish_time         完成时间
 * @property int    $refund_time         退款时间
 * @property float  $refund_amount       已退金额(钻石)
 * @property float  $ratio               分成比例(game_zone 用,百分比,总和=100;accompany 多陪玩订单恒 0)
 * @property int    $from_withhold_response_id 来源扣单响应ID(game_zone 扣单转单回填,0=非扣单或商家手动添加)
 * @property int    $create_time         创建时间
 * @property int    $update_time         更新时间
 */
class OrderParticipant extends Model
{
    protected $name = 'accompany_order_participant';
    protected $autoWriteTimestamp = true;

    /**
     * 关联主订单
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    /**
     * 关联陪玩
     */
    public function accompany(): BelongsTo
    {
        return $this->belongsTo(Accompany::class, 'accompany_id', 'id');
    }

    /**
     * 关联陪玩用户
     */
    public function accompanyUser(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'accompany_user_id', 'id');
    }

    /**
     * 关联游戏名片
     */
    public function gameCard(): BelongsTo
    {
        return $this->belongsTo(GameCard::class, 'game_card_id', 'id');
    }
}
