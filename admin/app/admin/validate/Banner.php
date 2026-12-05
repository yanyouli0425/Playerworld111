<?php

namespace app\admin\validate;

use think\Validate;

class Banner extends Validate
{
    protected $failException = true;

    protected $rule = [
        'position'   => 'require|in:home,product,game_zone,team',
        'title'      => 'require|max:100',
        'image'      => 'require|max:255',
        'link_type'  => 'require|in:none,product,post,merchant,game,game_zone,page',
        'link_value' => 'max:255',
        'status'     => 'require|in:enable,disable',
        'weigh'      => 'integer',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['position', 'title', 'image', 'link_type', 'link_value', 'status', 'weigh'],
        'edit' => ['position', 'title', 'image', 'link_type', 'link_value', 'status', 'weigh'],
    ];

    public function __construct()
    {
        $this->field = [
            'position'   => __('位置'),
            'title'      => __('标题'),
            'image'      => __('图片'),
            'link_type'  => __('链接类型'),
            'link_value' => __('链接值'),
            'status'     => __('状态'),
            'weigh'      => __('排序'),
        ];
        parent::__construct();
    }
}
