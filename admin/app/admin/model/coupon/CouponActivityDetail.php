<?php

namespace app\admin\model\coupon;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 活动与优惠券关联模型
 * @property int $id          关联ID
 * @property int $activity_id 活动ID
 * @property int $coupon_id   优惠券ID
 * @property int $quantity    优惠券数量
 */
class CouponActivityDetail extends Model
{
    protected $name = 'site_coupon_activity_detail';
    protected $autoWriteTimestamp = true;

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
