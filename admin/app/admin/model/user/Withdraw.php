<?php

namespace app\admin\model\user;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 用户提现模型（支持收益提现和保证金提现）
 * @property int    $id                ID
 * @property string $withdraw_type     提现类型:income=收益提现,deposit=保证金提现
 * @property string $target_type       目标类型:accompany=陪玩,club=俱乐部,user=普通用户(收益提现)
 * @property int    $target_id         目标ID(陪玩ID或俱乐部ID,普通用户收益提现时为0)
 * @property int    $user_id           用户ID
 * @property int    $payment_account_id 收款账户ID
 * @property float  $amount            提现金额(元)
 * @property float  $fee               手续费(元)
 * @property float  $actual_amount     实际到账金额(元)
 * @property string $status            状态:pending=待审核,pass=审核通过,reject=审核拒绝,paid=已打款
 * @property string $audit_remark      审核备注
 * @property int    $audit_time        审核时间
 * @property int    $pay_time          打款时间
 */
class Withdraw extends Model
{
    protected $name = 'site_user_withdraw';
    protected $autoWriteTimestamp = true;

    /**
     * 关联用户
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'user_id', 'id');
    }

    /**
     * 关联收款账户
     * @return BelongsTo
     */
    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentAccount::class, 'payment_account_id', 'id');
    }

    /**
     * 关联陪玩（当target_type=accompany时）
     * @return BelongsTo
     */
    public function accompany(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\accompany\Accompany::class, 'target_id', 'id');
    }

    /**
     * 关联俱乐部（当target_type=club时）
     * @return BelongsTo
     */
    public function club(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\merchant\Club::class, 'target_id', 'id');
    }
}
