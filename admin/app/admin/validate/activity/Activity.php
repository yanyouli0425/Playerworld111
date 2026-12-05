<?php

namespace app\admin\validate\activity;

use think\Validate;

class Activity extends Validate
{
    protected $failException = true;

    protected $rule = [
        'type'                    => 'require|in:normal,lottery,guaranteed',
        'scope'                   => 'require|in:platform,club',
        'title'                   => 'require|max:100',
        'description'             => 'max:500',
        'cover'                   => 'require',
        'start_time'              => 'require',
        'end_time'                => 'require',
        'participation_type'      => 'require|in:direct,post_tag,post_view',
        'participation_tag_id'    => 'integer',
        'participation_view_count'=> 'integer',
        'status'                  => 'require|in:enable,disable',
        'weigh'                   => 'integer',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['type', 'scope', 'title', 'cover', 'start_time', 'end_time', 'participation_type', 'status'],
        'edit' => ['type', 'title', 'cover', 'start_time', 'end_time', 'participation_type', 'status'],
    ];

    public function __construct()
    {
        $this->field = [
            'type'                     => __('活动类型'),
            'scope'                    => __('活动范围'),
            'title'                    => __('活动标题'),
            'description'              => __('活动描述'),
            'cover'                    => __('封面图片'),
            'start_time'               => __('开始时间'),
            'end_time'                 => __('结束时间'),
            'participation_type'       => __('参与条件'),
            'participation_tag_id'     => __('标签ID'),
            'participation_view_count' => __('浏览量要求'),
            'status'                   => __('状态'),
            'weigh'                    => __('权重'),
        ];
        parent::__construct();
    }
}
