<?php

namespace app\admin\model\deposit;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 保证金记录模型
 * @property int    $id            ID
 * @property int    $user_id       用户ID
 * @property string $target_type   目标类型:accompany=陪玩,club=俱乐部
 * @property int    $target_id     目标ID(陪玩ID或俱乐部ID)
 * @property string $type          操作类型:pay=缴纳,deduct=扣除,withdraw=提现,refund=退款
 * @property float  $amount        金额(正数为增加,负数为减少)
 * @property float  $before        操作前保证金
 * @property float  $after         操作后保证金
 * @property int    $relation_id    关联ID(充值订单ID、投诉ID、提现ID等)
 * @property string $memo          备注
 */
class DepositLog extends Model
{
    protected $name = 'site_deposit_log';
    protected $autoWriteTimestamp = true;

    /**
     * 关联用户
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'user_id', 'id');
    }
}
