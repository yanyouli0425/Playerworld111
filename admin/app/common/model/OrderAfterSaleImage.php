<?php

namespace app\common\model;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 售后订单图片模型
 * @property int    $id             ID
 * @property int    $after_sale_id  售后订单ID
 * @property string $image_url      图片URL
 * @property int    $sort           排序(0-2)
 */
class OrderAfterSaleImage extends Model
{
    protected $name = 'site_accompany_order_after_sale_image';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    /**
     * 关联售后订单
     * @return BelongsTo
     */
    public function afterSale(): BelongsTo
    {
        return $this->belongsTo(OrderAfterSale::class, 'after_sale_id', 'id');
    }
}
