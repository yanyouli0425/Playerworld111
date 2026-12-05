<?php

namespace app\admin\model\post;

use think\Model;
use think\model\relation\BelongsTo;
use think\model\relation\HasMany;

/**
 * 帖子模型
 * @property int    $id           ID
 * @property int    $user_id      用户ID
 * @property string $title        标题
 * @property string $content      内容
 * @property string $images       图片(JSON数组)
 * @property string $audit_status 审核状态:pending=待审核,pass=审核通过,reject=审核拒绝
 * @property string $status       状态:enable=启用,disable=禁用
 * @property int    $view_count   浏览量
 * @property int    $like_count   点赞数
 * @property int    $comment_count 评论数
 * @property int    $collect_count 收藏数
 */
class Post extends Model
{
    protected $name = 'site_post';
    protected $autoWriteTimestamp = true;

    protected $json = ['images'];
    protected $jsonAssoc = true;

    /**
     * 关联用户
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'user_id', 'id');
    }

    /**
     * 关联标签（帖子-标签关联表）
     * @return HasMany
     */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class, 'post_id', 'id');
    }
}
