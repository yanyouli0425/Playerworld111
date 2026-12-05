<?php

namespace app\admin\model\consume;

use think\Model;

/**
 * 用户消费等级模型
 * @property int    $id                     ID
 * @property string $name                   等级名称
 * @property int    $min_consumed_diamonds  累计消费钻石门槛（实际钻石数，不乘100）
 * @property string $status                 状态:enable=启用,disable=禁用
 * @property int    $weigh                  权重(排序)
 */
class Level extends Model
{
    protected $name = 'site_consume_level';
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
}
