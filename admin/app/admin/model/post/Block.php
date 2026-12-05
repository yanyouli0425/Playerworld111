<?php

namespace app\admin\model\post;

use think\Model;

/**
 * 帖子屏蔽模型
 * @property int $id ID
 * @property int $user_id 用户ID(执行屏蔽者)
 * @property int $post_id 帖子ID(被屏蔽帖子)
 */
class Block extends Model
{
    protected $name = 'site_post_block';
    protected $autoWriteTimestamp = 'create_time';
    protected $updateTime = false;
}

