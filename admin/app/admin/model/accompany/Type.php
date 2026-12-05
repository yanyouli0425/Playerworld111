<?php

namespace app\admin\model\accompany;

use think\Model;

/**
 * 陪玩类型模型
 * @property int    $id         ID
 * @property string $name       类型名称
 * @property string $type_kind  类型标识:entertainment=娱乐陪,technical=技术陪
 * @property string $status     状态:enable=启用,disable=禁用
 * @property int    $weigh      权重
 */
class Type extends Model
{
    protected $name = 'site_accompany_type';
    protected $autoWriteTimestamp = true;

    public const KIND_ENTERTAINMENT = 'entertainment';
    public const KIND_TECHNICAL     = 'technical';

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
