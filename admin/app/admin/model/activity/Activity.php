<?php

namespace app\admin\model\activity;

use think\Model;
use think\model\relation\HasMany;
use think\model\relation\BelongsTo;

/**
 * 活动模型
 * @property int    $id                   活动ID
 * @property string $type                 活动类型:normal=普通活动,lottery=抽奖活动,guaranteed=百分百中奖
 * @property string $scope                活动范围:platform=平台活动,club=俱乐部活动
 * @property int    $merchant_id          俱乐部ID
 * @property string $cover                封面图片
 * @property string $title                活动标题
 * @property string $description          活动描述
 * @property string $detail               活动详情(富文本)
 * @property int    $start_time           活动开始时间
 * @property int    $end_time             活动结束时间
 * @property int    $is_drawn             是否已开奖
 * @property int    $draw_time            开奖时间
 * @property string $participation_type   参与条件类型
 * @property int    $participation_tag_id 参与条件-标签ID
 * @property int    $participation_view_count 参与条件-浏览量要求
 * @property string $status               状态:enable=启用,disable=禁用
 * @property int    $weigh                权重(排序)
 */
class Activity extends Model
{
    protected $name = 'site_activity';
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
     * 关联活动奖励
     * @return HasMany
     */
    public function rewards(): HasMany
    {
        return $this->hasMany(ActivityReward::class, 'activity_id', 'id');
    }

    /**
     * 关联活动报名
     * @return HasMany
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(ActivityRegistration::class, 'activity_id', 'id');
    }

    /**
     * 关联俱乐部
     * @return BelongsTo
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\merchant\Club::class, 'merchant_id', 'id');
    }
}
