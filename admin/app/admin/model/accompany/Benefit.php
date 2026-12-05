<?php

namespace app\admin\model\accompany;

use think\Model;

/**
 * 用户陪玩权益模型
 * @property int    $id      ID
 * @property string $title   权益
 * @property string $image   权益图片
 * @property string $status  状态:enable=启用,disable=禁用
 * @property int    $weigh   权重
 */
class Benefit extends Model
{
    protected $name = 'site_accompany_benefit';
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
