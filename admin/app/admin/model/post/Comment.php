<?php

namespace app\admin\model\post;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 帖子评论模型
 * @property int    $id           ID
 * @property int    $post_id      帖子ID
 * @property int    $user_id      用户ID
 * @property int    $pid          父评论ID(0=一级评论)
 * @property string $content      评论内容
 * @property string $audit_status 审核状态:pending=待审核,pass=审核通过,reject=审核拒绝
 * @property string $status       状态:enable=启用,disable=禁用
 */
class Comment extends Model
{
    protected $name = 'site_post_comment';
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
     * 关联帖子
     * @return BelongsTo
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'post_id', 'id');
    }
}
