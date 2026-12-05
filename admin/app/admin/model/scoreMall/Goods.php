<?php

namespace app\admin\model\scoreMall;

use think\Model;
use think\model\relation\BelongsTo;
use think\model\relation\HasMany;

/**
 * 积分商城商品模型
 * @property int    $id           ID
 * @property int    $category_id  分类ID
 * @property string $name          商品名称
 * @property string $image         商品主图
 * @property string $images        商品图片(JSON数组)
 * @property string $description   商品描述
 * @property float  $price         基础价格(积分)
 * @property float  $freight       运费(元,实际金额,0元表示免运费)
 * @property int    $stock         总库存(所有SKU库存之和)
 * @property int    $sales         销量
 * @property string $status        状态:enable=启用,disable=禁用
 * @property int    $weigh         权重
 */
class Goods extends Model
{
    protected $name = 'site_score_goods';
    protected $autoWriteTimestamp = true;
    
    // JSON字段自动转换
    protected $json = ['images'];
    protected $jsonAssoc = true;

    /**
     * 插入后自动设置权重
     * @param $model
     * @return void
     */
    protected static function onAfterInsert($model): void
    {
        $pk = $model->getPk();
        $model->where($pk, $model[$pk])->update(['weigh' => $model[$pk]]);
    }

    /**
     * 关联商品分类
     * @return BelongsTo
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    /**
     * 关联商品规格属性
     * @return HasMany
     */
    public function specs(): HasMany
    {
        return $this->hasMany(GoodsSpec::class, 'goods_id', 'id');
    }

    /**
     * 关联商品SKU
     * @return HasMany
     */
    public function skus(): HasMany
    {
        return $this->hasMany(GoodsSku::class, 'goods_id', 'id');
    }
}
