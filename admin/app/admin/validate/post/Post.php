<?php

namespace app\admin\validate\post;

use think\Validate;

class Post extends Validate
{
    protected $failException = true;

    protected $rule = [
        'user_id'      => 'require|integer',
        'title'         => 'require|max:100',
        'content'       => 'max:65535',
        'media_type'    => 'require|in:image,video',
        'images'        => 'requireIf:media_type,image|array|max:3',
        'video'         => 'requireIf:media_type,video|max:255',
        'video_cover'   => 'requireIf:media_type,video|max:255',
        'audit_status'  => 'require|in:pending,pass,reject',
        'status'        => 'require|in:enable,disable',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['user_id', 'title', 'content', 'media_type', 'images', 'video', 'video_cover', 'audit_status', 'status'],
        'edit' => ['user_id', 'title', 'content', 'media_type', 'images', 'video', 'video_cover', 'audit_status', 'status'],
    ];

    public function __construct()
    {
        $this->field = [
            'user_id'      => __('用户ID'),
            'title'        => __('标题'),
            'content'     => __('内容'),
            'media_type'  => __('媒体类型'),
            'images'      => __('图片'),
            'video'       => __('视频'),
            'video_cover' => __('视频封面'),
            'audit_status' => __('审核状态'),
            'status'      => __('状态'),
        ];
        parent::__construct();
    }
}
