<?php

namespace app\admin\model\post;

use think\Model;

/**
 * 用户点赞模型
 * @property int    $id          ID
 * @property string $type        类型:post=帖子
 * @property int    $relation_id 关联ID(如帖子ID等)
 * @property int    $user_id     用户ID
 */
class Like extends Model
{
    protected $name = 'site_user_like';
    protected $autoWriteTimestamp = 'create_time';
}
