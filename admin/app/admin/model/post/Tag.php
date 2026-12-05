<?php

namespace app\admin\model\post;

use think\Model;

/**
 * 帖子标签关联模型
 * @property int $id       ID
 * @property int $post_id  帖子ID
 * @property int $tag_id   标签ID(用户自定义标签)
 */
class Tag extends Model
{
    protected $name = 'site_post_tag';
    protected $autoWriteTimestamp = 'create_time';
}
