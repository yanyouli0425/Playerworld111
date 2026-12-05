<?php

namespace app\common\model;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 用户邀请码模型
 * @property int    $id                ID
 * @property int    $user_id           用户ID
 * @property string $invite_code       邀请码
 * @property int    $invite_count      邀请人数
 * @property float  $total_commission  累计佣金(元)
 */
class UserInvite extends Model
{
    protected $name = 'site_user_invite';
    protected $autoWriteTimestamp = true;

    /**
     * 关联用户
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
