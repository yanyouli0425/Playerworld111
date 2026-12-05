<?php

namespace app\admin\validate\vip;

use think\Validate;

class Benefit extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name'        => 'require|max:50',
        'image'       => 'require',
        'description' => 'max:255',
        'status'      => 'require|in:enable,disable',
        'weigh'       => 'integer',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['name', 'image', 'description', 'status', 'weigh'],
        'edit' => ['name', 'image', 'description', 'status', 'weigh'],
    ];

    public function __construct()
    {
        $this->field = [
            'name'        => __('权益名称'),
            'image'       => __('图片'),
            'description' => __('描述'),
            'status'      => __('状态'),
            'weigh'       => __('权重(排序)'),
        ];
        parent::__construct();
    }
}
