<?php

namespace app\admin\model\accompany;

use think\Model;

/**
 * 评价标签模型
 * @property int    $id         ID
 * @property string $name       标签名称
 * @property string $status     状态:enable=启用,disable=禁用
 * @property int    $weigh      权重
 * @property int    $use_count  使用次数
 */
class ReviewTag extends Model
{
    protected $name = 'site_review_tag';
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
