<?php

namespace app\admin\model\announcement;

use think\Model;

/**
 * 平台公告模型
 * @property int    $id           公告ID
 * @property string $cover        封面图片
 * @property string $title        公告标题
 * @property string $detail       公告详情
 * @property int    $publish_time 发布时间
 * @property string $status       状态:enable=启用,disable=禁用
 * @property int    $weigh        权重
 * @property int    $create_time  创建时间
 * @property int    $update_time  更新时间
 */
class Announcement extends Model
{
    protected $name = 'site_announcement';
    protected $autoWriteTimestamp = true;
}
