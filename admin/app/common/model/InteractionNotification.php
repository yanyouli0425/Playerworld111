<?php

namespace app\common\model;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 互动通知模型
 * @property int $id ID
 * @property int $actor_id 操作人ID
 * @property int $notify_user_id 被通知人ID
 * @property string $action_type 操作类型:like=点赞,collect=收藏,follow=关注
 * @property string $relation_type 关联类型:post=帖子
 * @property int $relation_id 关联ID(如帖子ID等)
 * @property string $description 描述
 * @property int $is_read 是否已读:0=未读,1=已读
 * @property int $read_time 阅读时间
 */
class InteractionNotification extends Model
{
    protected $name = 'site_interaction_notification';
    
    protected $autoWriteTimestamp = true;
    
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    /**
     * 操作类型常量
     */
    public const ACTION_LIKE = 'like';      // 点赞
    public const ACTION_COLLECT = 'collect'; // 收藏
    public const ACTION_FOLLOW = 'follow';   // 关注

    /**
     * 关联类型常量
     */
    public const RELATION_POST = 'post';    // 帖子
    public const RELATION_USER = 'user';    // 用户

    /**
     * 关联操作人
     * @return BelongsTo
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id', 'id');
    }

    /**
     * 关联被通知人
     * @return BelongsTo
     */
    public function notifyUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'notify_user_id', 'id');
    }
}
