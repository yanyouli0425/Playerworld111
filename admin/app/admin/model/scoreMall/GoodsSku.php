<?php

namespace app\admin\model\scoreMall;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 商品SKU模型
 * @property int    $id           ID
 * @property int    $goods_id     商品ID
 * @property string $sku_code     SKU唯一编码
 * @property string $spec_values  规格值组合(JSON格式)
 * @property float  $price        SKU价格(积分)
 * @property int    $stock        SKU库存
 */
class GoodsSku extends Model
{
    protected $name = 'site_score_goods_sku';
    protected $autoWriteTimestamp = true;

    /**
     * 关联商品
     * @return BelongsTo
     */
    public function goods(): BelongsTo
    {
        return $this->belongsTo(Goods::class, 'goods_id', 'id');
    }
}
