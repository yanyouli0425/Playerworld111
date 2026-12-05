<?php

namespace app\admin\model\user;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 用户资料审核模型
 * @property int    $id            ID
 * @property int    $user_id       用户ID
 * @property string $type          审核类型:avatar=头像,background=背景图,accompany_background=陪玩主页背景图
 * @property string $file_url      文件URL
 * @property string $old_file_url  原文件URL
 * @property string $audit_status  审核状态:pending=待审核,pass=审核通过,reject=审核拒绝
 * @property string $audit_remark  审核备注
 * @property int    $audit_time    审核时间
 */
class ProfileAudit extends Model
{
    protected $name = 'site_user_profile_audit';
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
