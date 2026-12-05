<?php

namespace app\admin\model\post;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 用户自定义标签模型
 * @property int    $id            ID
 * @property int    $user_id       用户ID
 * @property string $name          标签名称
 * @property string $audit_status  审核状态:pending=待审核,pass=审核通过,reject=审核拒绝
 * @property int    $use_count     使用次数
 */
class UserTag extends Model
{
    protected $name = 'site_post_user_tag';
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
