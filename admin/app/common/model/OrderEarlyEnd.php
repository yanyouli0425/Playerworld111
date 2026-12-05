<?php

namespace app\common\model;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 提前结束订单申请模型
 * @property int    $id               ID
 * @property int    $order_id         订单ID
 * @property string $applicant_type   申请人类型:user=用户,accompany=陪玩
 * @property int    $applicant_id     申请人ID(用户ID或陪玩ID)
 * @property string $reason           申请结束原因
 * @property float  $refund_amount    申退金额(元)
 * @property string $status           状态:pending=待同意,agreed=已同意,rejected=已拒绝,cancelled=已取消
 * @property int    $agree_user_id    同意人ID(对方用户ID)
 * @property int    $agree_time      同意时间
 * @property string $reject_reason    拒绝原因
 * @property int    $reject_time     拒绝时间
 * @property int    $cancel_time     取消时间
 */
class OrderEarlyEnd extends Model
{
    protected $name = 'site_accompany_order_early_end';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    /**
     * 关联订单
     * @return BelongsTo
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\accompany\Order::class, 'order_id', 'id');
    }

    /**
     * 关联申请人（用户）
     * @return BelongsTo
     */
    public function applicantUser(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'applicant_id', 'id');
    }

    /**
     * 关联同意人（用户）
     * @return BelongsTo
     */
    public function agreeUser(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'agree_user_id', 'id');
    }
}
