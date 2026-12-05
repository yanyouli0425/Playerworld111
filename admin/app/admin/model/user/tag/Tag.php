<?php

namespace app\admin\model\user\tag;

use think\Model;

/**
 * 用户隐藏标签定义模型（全程对前端不可见）
 * @property int    $id          标签ID
 * @property string $name        标签名称
 * @property int    $weight_base 标签基础权重(1-20,统一计算用)
 * @property string $status      状态:enable=启用,disable=禁用
 * @property int    $weigh       权重
 */
class Tag extends Model
{
    protected $name = 'site_user_tag';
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
     * 关联：用户标签权重
     */
    public function tagWeights()
    {
        return $this->hasMany(TagWeight::class, 'tag_id');
    }
}
