<?php

namespace app\admin\model\coupon;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 用户优惠券模型
 * @property int    $id                ID
 * @property int    $user_id           用户ID
 * @property int    $activity_id       活动ID
 * @property int    $coupon_id         优惠券ID
 * @property string $coupon_name       优惠券名称
 * @property string $coupon_code       优惠券唯一标识
 * @property string $type              优惠券类型:full_reduce=满减,no_threshold=无门槛
 * @property float  $condition_amount  最低消费金额
 * @property float  $deduct_amount     优惠券面值
 * @property int    $obtain_time       领取时间
 * @property int    $valid_start_time  生效开始时间
 * @property int    $expire_time       实际过期时间
 * @property string $issue_source      发放来源:activity,vip_pay,manual,cron
 * @property string $issue_key         发放幂等键
 * @property string $use_status        使用状态:unused=未使用,used=已使用,expired=已过期
 * @property int    $use_time          使用时间
 * @property int    $order_id          使用订单ID
 */
class UserCoupon extends Model
{
    protected $name = 'site_user_coupon';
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
     * 关联活动
     * @return BelongsTo
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(CouponActivity::class, 'activity_id', 'id');
    }

    /**
     * 关联优惠券
     * @return BelongsTo
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class, 'coupon_id', 'id');
    }
}
