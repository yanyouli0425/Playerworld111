<?php

namespace app\admin\validate\scoreMall;

use think\Validate;

class Category extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name'   => 'require|max:50',
        'status' => 'require|in:enable,disable',
        'weigh'  => 'integer',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['name', 'status', 'weigh'],
        'edit' => ['name', 'status', 'weigh'],
    ];

    public function __construct()
    {
        $this->field = [
            'name'   => __('分类名称'),
            'status' => __('状态'),
            'weigh'  => __('权重'),
        ];
        parent::__construct();
    }
}
