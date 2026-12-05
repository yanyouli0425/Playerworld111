<?php

namespace app\admin\model\scoreMall;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 积分商城订单模型
 * @property int    $id                ID
 * @property string $order_no          订单号
 * @property int    $user_id           用户ID
 * @property int    $address_id        收货地址ID
 * @property int    $goods_id          商品ID
 * @property string $sku_code          SKU唯一编码
 * @property string $goods_name        商品名称
 * @property string $spec_info         规格信息(如:红色/S)
 * @property float  $price             单价(积分)
 * @property int    $quantity          购买数量
 * @property float  $freight           运费(元,实际金额)
 * @property int    $total_score       总积分(仅商品价格,不含运费)
 * @property string $receiver_name     收货人姓名
 * @property string $receiver_mobile   收货人手机号
 * @property string $receiver_address  收货地址
 * @property string $order_status      订单状态:unpaid=待支付运费,pending=待发货,shipped=已发货,completed=已完成,cancelled=已取消
 * @property string $refund_status     退款状态:none=无退款,applying=申请中,approved=已同意,rejected=已拒绝,refunded=已退款
 * @property string $refund_reason     退款原因
 * @property int    $refund_score     退款积分
 * @property float  $refund_freight   退款运费(元)
 * @property int    $refund_time      退款时间
 * @property int    $express_company_id 快递公司ID
 * @property string $express_no        快递单号
 * @property int    $ship_time         发货时间
 * @property int    $complete_time     完成时间
 */
class Order extends Model
{
    protected $name = 'site_score_order';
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
     * 关联商品
     * @return BelongsTo
     */
    public function goods(): BelongsTo
    {
        return $this->belongsTo(Goods::class, 'goods_id', 'id');
    }

    /**
     * 关联SKU（通过sku_code）
     * @return BelongsTo
     */
    public function sku(): BelongsTo
    {
        return $this->belongsTo(GoodsSku::class, 'sku_code', 'sku_code');
    }

    /**
     * 关联快递公司
     * @return BelongsTo
     */
    public function expressCompany(): BelongsTo
    {
        return $this->belongsTo(ExpressCompany::class, 'express_company_id', 'id');
    }

    /**
     * 关联用户地址
     * @return BelongsTo
     */
    public function address(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\user\Address::class, 'address_id', 'id');
    }
}
