<?php

namespace app\api\validate;

use think\Validate;

class Post extends Validate
{
    protected $failException = true;

    protected $rule = [
        'title'       => 'require|max:100',
        'content'     => 'max:65535',
        'media_type'  => 'require|in:image,video',
        'images'      => 'requireIf:media_type,image|array|max:3',
        'video'       => 'requireIf:media_type,video|max:255',
        'video_cover' => 'requireIf:media_type,video|max:255',
        'tag_ids'     => 'array',
        'post_id'     => 'require|integer|gt:0',
        'pid'         => 'integer|egt:0',
        'name'        => 'require|max:50',
    ];

    protected $message = [
        'title.require' => '标题不能为空',
        'title.max'     => '标题长度不能超过100个字符',
        'content.max'   => '内容长度不能超过65535个字符',
        'media_type.require' => '媒体类型不能为空',
        'media_type.in'      => '媒体类型错误',
        'images.requireIf' => '图片不能为空',
        'images.array'  => '图片必须是数组',
        'images.max'    => '最多只能上传3张图片',
        'video.requireIf'       => '视频不能为空',
        'video.max'             => '视频地址长度不能超过255个字符',
        'video_cover.requireIf' => '视频封面不能为空',
        'video_cover.max'       => '视频封面地址长度不能超过255个字符',
        'tag_ids.array' => '标签ID必须是数组',
        'post_id.require' => '帖子ID不能为空',
        'post_id.integer' => '帖子ID必须是整数',
        'post_id.gt'      => '帖子ID必须大于0',
        'pid.integer'     => '父评论ID必须是整数',
        'pid.egt'          => '父评论ID必须大于等于0',
        'name.require'    => '标签名称不能为空',
        'name.max'        => '标签名称长度不能超过50个字符',
    ];

    protected $scene = [
        'publish'  => ['title', 'content', 'media_type', 'images', 'video', 'video_cover', 'tag_ids'],
        'comment'  => ['post_id', 'content', 'pid'],
        'addTag'   => ['name'],
        'block'    => ['post_id'],
    ];

    // 评论场景需要content必填
    protected function sceneComment()
    {
        return $this->only(['post_id', 'content', 'pid'])
            ->append('content', 'require');
    }
}
