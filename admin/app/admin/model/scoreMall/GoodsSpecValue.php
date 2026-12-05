<?php

namespace app\admin\model\scoreMall;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 商品规格值模型
 * @property int    $id         ID
 * @property int    $spec_id    规格属性ID
 * @property string $name       规格值名称(如:红色、S)
 * @property int    $weigh      权重
 */
class GoodsSpecValue extends Model
{
    protected $name = 'site_score_goods_spec_value';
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
     * 关联规格属性
     * @return BelongsTo
     */
    public function spec(): BelongsTo
    {
        return $this->belongsTo(GoodsSpec::class, 'spec_id', 'id');
    }
}
