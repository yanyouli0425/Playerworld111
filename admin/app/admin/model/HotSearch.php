<?php

namespace app\admin\model;

use think\Model;

/**
 * 热门搜索模型
 * @property int    $id               ID
 * @property string $type             搜索类型:post=帖子,accompany=陪玩
 * @property string $keyword          搜索关键词
 * @property int    $search_count     搜索次数
 * @property int    $last_search_time 最后搜索时间
 * @property string $audit_status     审核状态:pending=待审核,pass=审核通过,reject=审核拒绝
 * @property string $audit_remark     审核备注
 * @property int    $audit_time       审核时间
 * @property string $status           状态:enable=启用,disable=禁用
 * @property int    $weigh            权重
 */
class HotSearch extends Model
{
    protected $name = 'site_hot_search';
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
