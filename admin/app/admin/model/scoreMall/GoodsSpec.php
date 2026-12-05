<?php

namespace app\admin\model\scoreMall;

use think\Model;
use think\model\relation\BelongsTo;
use think\model\relation\HasMany;

/**
 * 商品规格属性模型
 * @property int    $id         ID
 * @property int    $goods_id   商品ID
 * @property string $name       规格名称(如:颜色、尺寸)
 * @property string $label      规格标签(前端显示用,如:颜色、尺寸)
 * @property int    $weigh      权重
 */
class GoodsSpec extends Model
{
    protected $name = 'site_score_goods_spec';
    protected $autoWriteTimestamp = true;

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
     * 关联商品
     * @return BelongsTo
     */
    public function goods(): BelongsTo
    {
        return $this->belongsTo(Goods::class, 'goods_id', 'id');
    }

    /**
     * 关联规格值
     * @return HasMany
     */
    public function values(): HasMany
    {
        return $this->hasMany(GoodsSpecValue::class, 'spec_id', 'id');
    }
}
