<?php

namespace app\admin\validate\accompany;

use think\Validate;

class Manual extends Validate
{
    protected $failException = true;

    protected $rule = [
        'title'   => 'require|max:100',
        'content' => 'require',
        'status'  => 'require|in:enable,disable',
        'weigh'   => 'integer',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['title', 'content', 'status', 'weigh'],
        'edit' => ['title', 'content', 'status', 'weigh'],
    ];

    public function __construct()
    {
        $this->field = [
            'title'   => __('标题'),
            'content' => __('内容'),
            'status'  => __('状态'),
            'weigh'   => __('权重'),
        ];
        parent::__construct();
    }
}
