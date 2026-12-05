<?php

namespace app\admin\model\vip;

use app\admin\model\User;
use think\Model;
use think\model\relation\BelongsTo;

/**
 * 用户VIP记录模型
 * @property int    $id          ID
 * @property int    $user_id     用户ID
 * @property int    $vip_id      VIP ID
 * @property int    $start_time  开始时间
 * @property int    $expire_time 到期时间，0=永久VIP
 * @property string $status      状态:active=有效,expired=已过期,cancelled=已取消
 */
class UserVip extends Model
{
    protected $name = 'site_user_vip';
    protected $autoWriteTimestamp = true;

    /**
     * 关联用户
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * 关联VIP会员
     * @return BelongsTo
     */
    public function vip(): BelongsTo
    {
        return $this->belongsTo(Vip::class, 'vip_id', 'id');
    }
}
