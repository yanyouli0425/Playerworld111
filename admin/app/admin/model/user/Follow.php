<?php

namespace app\admin\model\user;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 用户关注模型
 * @property int    $id            ID
 * @property int    $user_id       用户ID(关注者)
 * @property int    $follow_user_id 被关注用户ID
 */
class Follow extends Model
{
    protected $name = 'site_user_follow';
    protected $autoWriteTimestamp = 'create_time';

    /**
     * 关联关注者用户
     * @return BelongsTo
     */
    public function followerUser(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'user_id', 'id');
    }

    /**
     * 关联被关注者用户
     * @return BelongsTo
     */
    public function followedUser(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'follow_user_id', 'id');
    }
}
