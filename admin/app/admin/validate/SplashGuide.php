<?php

namespace app\admin\validate;

use think\Validate;

class SplashGuide extends Validate
{
    protected $failException = true;

    protected $rule = [
        'type'     => 'require|in:splash,guide',
        'title'    => 'require|max:100',
        'image'    => 'require|max:255',
        'weigh'    => 'integer',
        'duration' => 'integer|between:1,60',
        'platform' => 'require|in:all,ios,android',
        'status'   => 'require|in:enable,disable',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['type', 'title', 'image', 'weigh', 'duration', 'platform', 'status'],
        'edit' => ['type', 'title', 'image', 'weigh', 'duration', 'platform', 'status'],
    ];

    public function __construct()
    {
        $this->field = [
            'type'     => __('类型'),
            'title'    => __('标题'),
            'image'    => __('图片'),
            'weigh'    => __('排序'),
            'duration' => __('显示时长'),
            'platform' => __('平台'),
            'status'   => __('状态'),
        ];
        parent::__construct();
    }
}
