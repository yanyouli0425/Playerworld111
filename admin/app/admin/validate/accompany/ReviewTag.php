<?php

namespace app\admin\validate\accompany;

use think\Validate;

class ReviewTag extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name'      => 'require|max:50',
        'status'    => 'require|in:enable,disable',
        'weigh'     => 'integer|egt:0',
        'use_count' => 'integer|egt:0',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['name', 'status', 'weigh'],
        'edit' => ['name', 'status', 'weigh', 'use_count'],
    ];

    public function __construct()
    {
        $this->field = [
            'name'      => __('标签名称'),
            'status'    => __('状态'),
            'weigh'     => __('权重'),
            'use_count' => __('使用次数'),
        ];
        parent::__construct();
    }
}
