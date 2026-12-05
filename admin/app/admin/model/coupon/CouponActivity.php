<?php

namespace app\admin\model\coupon;

use think\Model;
use think\model\relation\HasMany;

/**
 * 优惠券活动模型
 * @property int    $id          活动ID
 * @property string $title       活动标题
 * @property string $type        活动类型:order_amount=下单金额,invite_count=带新数量,new_user=新用户注册奖励,register_time=老用户注册时间满,time_limit=限时领取,cdk=CDK兑换,vip_monthly=固定VIP按月发券,vip_buy_today=当天购买VIP发券,all_user_once=全员发放一次,fixed_vip_once=固定VIP直发一次
 * @property float  $limit_number 数值条件
 * @property string $limit_str   字符串条件
 * @property string $target_vip_ids 目标VIP卡ID列表
 * @property int    $monthly_issue_enabled 是否开启按购买日期每月发券
 * @property int    $once_dispatched 一次性活动是否已发放
 * @property int    $last_dispatch_time 最近发放时间
 * @property int    $start_time  活动开始时间
 * @property int    $end_time    活动结束时间
 * @property int    $is_show     用户是否可见:0=不可见,1=可见
 * @property string $status      状态:enable=启用,disable=禁用
 * @property int    $weigh       权重
 */
class CouponActivity extends Model
{
    protected $name = 'site_coupon_activity';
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
     * 关联活动详情
     * @return HasMany
     */
    public function details(): HasMany
    {
        return $this->hasMany(CouponActivityDetail::class, 'activity_id', 'id');
    }
}
