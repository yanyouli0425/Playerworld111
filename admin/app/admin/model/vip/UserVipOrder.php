<?php

namespace app\admin\model\vip;

use app\admin\model\User;
use think\Model;
use think\model\relation\BelongsTo;

/**
 * 用户VIP订单模型
 * @property int    $id            ID
 * @property string $order_no      订单号
 * @property int    $user_id       用户ID
 * @property int    $vip_id        VIP ID
 * @property float  $original_price 原价
 * @property float  $price         实付价格
 * @property float  $discount      折扣
 * @property string $pay_type       支付方式
 * @property string $pay_status    支付状态
 * @property int    $pay_time      支付时间
 * @property int    $start_time    开通时间
 * @property int    $expire_time   到期时间
 * @property string $remark        备注
 */
class UserVipOrder extends Model
{
    protected $name = 'site_user_vip_order';
    protected $autoWriteTimestamp = true;

    /**
     * 关联VIP会员
     * @return BelongsTo
     */
    public function vip(): BelongsTo
    {
        return $this->belongsTo(Vip::class, 'vip_id', 'id');
    }

    /**
     * 关联用户
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
