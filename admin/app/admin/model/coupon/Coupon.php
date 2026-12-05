<?php

namespace app\admin\model\coupon;

use think\Model;

/**
 * 优惠券模型
 * @property int    $id                ID
 * @property string $name              优惠券名称
 * @property string $type              参与条件类型:full_reduce=满减,no_threshold=无门槛
 * @property float  $condition_amount  满减金额(满多少元可用)
 * @property float  $deduct_amount     面值
 * @property int    $valid_start_time  有效期开始时间
 * @property int    $valid_end_time    有效期结束时间
 * @property string $validity_mode     有效期模式:fixed_range=固定时间,natural_day=自然日
 * @property int    $valid_natural_days 自然日有效天数
 * @property string $remark            使用说明
 * @property int    $weigh             权重
 */
class Coupon extends Model
{
    protected $name = 'site_coupon';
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
