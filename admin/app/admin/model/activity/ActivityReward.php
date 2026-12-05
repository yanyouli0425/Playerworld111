<?php

namespace app\admin\model\activity;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 活动奖励模型
 * @property int    $id             奖励ID
 * @property int    $activity_id    活动ID
 * @property string $reward_type    奖励类型:score=积分,gift=线下礼物,diamond=钻石,coupon=优惠券(reward_value为优惠券模板ID)
 * @property string $reward_name    奖励名称
 * @property int    $reward_value   奖励数值
 * @property int    $reward_quantity 奖励数量
 * @property int    $granted_count  已发放数量
 * @property int    $weigh          权重(排序)
 */
class ActivityReward extends Model
{
    protected $name = 'site_activity_reward';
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
     * 关联活动
     * @return BelongsTo
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'activity_id', 'id');
    }
}
