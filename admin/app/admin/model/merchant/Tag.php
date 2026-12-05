<?php

namespace app\admin\model\merchant;

use think\Model;

/**
 * 商家标签模型
 * @property int    $id          ID
 * @property string $name        标签名称
 * @property string $status      状态:enable=启用,disable=禁用
 * @property int    $weigh       权重
 * @property int    $create_time 创建时间
 * @property int    $update_time 更新时间
 */
class Tag extends Model
{
    protected $name = 'site_merchant_tag';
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

