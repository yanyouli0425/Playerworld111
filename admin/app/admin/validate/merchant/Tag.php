<?php

namespace app\admin\validate\merchant;

use think\Validate;

class Tag extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name'   => 'require|max:50|unique:site_merchant_tag',
        'status' => 'require|in:enable,disable',
        'weigh'  => 'integer|>=:0',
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
            'name'   => __('Name'),
            'status' => __('Status'),
            'weigh'  => __('Weigh'),
        ];
        parent::__construct();
    }
}

