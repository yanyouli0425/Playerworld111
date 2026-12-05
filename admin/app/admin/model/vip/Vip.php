<?php

namespace app\admin\model\vip;

use app\admin\model\consume\Level as ConsumeLevel;
use think\Model;
use think\model\relation\BelongsTo;
use think\model\relation\BelongsToMany;

/**
 * VIP会员模型
 * @property int    $id             ID
 * @property string $name           VIP名称
 * @property float  $original_price 原价
 * @property float  $price          价格
 * @property float  $discount       折扣
 * @property int    $duration       时长(天数)
 * @property int    $consume_level_id 成为该VIP所需消费等级ID
 * @property string $status         状态:enable=启用,disable=禁用
 * @property int    $weigh          权重(排序)
 */
class Vip extends Model
{
    protected $name = 'site_vip';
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
     * 关联会员权益（多对多）
     * @return BelongsToMany
     */
    public function benefits(): BelongsToMany
    {
        return $this->belongsToMany(Benefit::class, 'site_vip_benefit_relation', 'vip_id', 'benefit_id');
    }

    /**
     * 关联消费等级
     * @return BelongsTo
     */
    public function consumeLevel(): BelongsTo
    {
        return $this->belongsTo(ConsumeLevel::class, 'consume_level_id', 'id');
    }
}
