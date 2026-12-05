<?php

namespace app\admin\model\user;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 用户充值订单模型（支持钻石充值和保证金充值）
 * @property int    $id             ID
 * @property string $recharge_type  充值类型:diamond=钻石充值,deposit_accompany=陪玩保证金充值,deposit_club=俱乐部保证金充值
 * @property int    $package_id     充值套餐ID(钻石充值时关联)
 * @property int    $target_id      目标ID(保证金充值时关联陪玩ID或俱乐部ID)
 * @property string $order_no       订单号
 * @property int    $user_id        用户ID
 * @property float  $amount         支付金额(元)
 * @property int    $diamond_amount 钻石数量(钻石充值时有效)
 * @property int    $bonus_diamond  赠送钻石数量(钻石充值时有效)
 * @property int    $total_diamond  总钻石数量(钻石数量+赠送钻石)
 * @property string $pay_type       支付方式:wechat=微信,alipay=支付宝,apple=苹果IAP
 * @property string $pay_client     支付客户端:app=APP,h5=H5外链,pc=PC网页
 * @property string $pay_status     支付状态:unpaid=未支付,paid=已支付,cancelled=已取消
 * @property int    $pay_time       支付时间
 * @property string|null $apple_transaction_id 苹果IAP交易ID(transactionId)，用于幂等
 */
class RechargeOrder extends Model
{
    protected $name = 'site_user_recharge_order';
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
     * 关联钻石充值套餐（当recharge_type=diamond时）
     * @return BelongsTo
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\diamond\Package::class, 'package_id', 'id');
    }

    /**
     * 关联陪玩（当recharge_type=deposit_accompany时）
     * @return BelongsTo
     */
    public function accompany(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\accompany\Accompany::class, 'target_id', 'id');
    }

    /**
     * 关联俱乐部（当recharge_type=deposit_club时）
     * @return BelongsTo
     */
    public function club(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\merchant\Club::class, 'target_id', 'id');
    }
}
