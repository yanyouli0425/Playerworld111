<?php

namespace app\admin\model\activity;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 活动报名模型
 * @property int    $id             报名ID
 * @property int    $activity_id    活动ID
 * @property int    $user_id        用户ID
 * @property string $name           姓名
 * @property string $mobile         手机号
 * @property int    $is_winner      是否中奖:0=未中奖,1=已中奖
 * @property int    $reward_id      中奖奖励ID
 * @property string $reward_type    中奖奖励类型
 * @property string $reward_name    中奖奖励名称
 * @property int    $reward_value   中奖奖励数值
 * @property string $grant_status   发放状态:pending=待发放,success=已发放,failed=发放失败
 * @property int    $grant_time     发放时间
 * @property string $grant_remark   发放备注
 */
class ActivityRegistration extends Model
{
    protected $name = 'site_activity_registration';
    protected $autoWriteTimestamp = true;

    /**
     * 关联活动
     * @return BelongsTo
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'activity_id', 'id');
    }

    /**
     * 关联用户
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'user_id', 'id');
    }

    /**
     * 关联奖励
     * @return BelongsTo
     */
    public function reward(): BelongsTo
    {
        return $this->belongsTo(ActivityReward::class, 'reward_id', 'id');
    }
}
