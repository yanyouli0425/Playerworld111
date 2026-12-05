<?php

namespace app\admin\model\accompany;

use think\Model;
use think\model\relation\BelongsTo;
use think\model\relation\HasMany;

/**
 * 售后订单模型（后台管理）
 */
class AfterSale extends Model
{
    protected $name = 'site_accompany_order_after_sale';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    protected array $withJoinTable = ['order', 'order.user', 'order.accompanyUser', 'order.game', 'order.merchant'];

    protected array $relationVisibleFieldList = [
        'order' => ['id', 'order_no', 'order_status', 'pay_amount', 'order_type', 'merchant_id'],
        'order.user' => ['id', 'nickname', 'mobile'],
        'order.accompanyUser' => ['id', 'nickname', 'mobile'],
        'order.game' => ['id', 'name', 'icon'],
        'order.merchant' => ['id', 'club_name'],
    ];

    /**
     * 关联订单
     * @return BelongsTo
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'id')->with(['user', 'accompanyUser', 'game', 'merchant']);
    }

    /**
     * 关联申请人（用户）
     * @return BelongsTo
     */
    public function applicantUser(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'applicant_id', 'id');
    }

    /**
     * 关联售后订单图片
     * @return HasMany
     */
    public function images(): HasMany
    {
        return $this->hasMany(\app\common\model\OrderAfterSaleImage::class, 'after_sale_id', 'id');
    }
}
