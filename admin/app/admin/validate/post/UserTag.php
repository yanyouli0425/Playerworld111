<?php

namespace app\admin\validate\post;

use think\Validate;

class UserTag extends Validate
{
    protected $failException = true;

    protected $rule = [
        'user_id'      => 'integer',
        'name'         => 'require|max:50',
        'audit_status' => 'require|in:pending,pass,reject',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['name', 'audit_status'],
        'edit' => ['name', 'audit_status'],
    ];

    public function __construct()
    {
        $this->field = [
            'user_id'      => __('用户ID'),
            'name'         => __('标签名称'),
            'audit_status' => __('审核状态'),
        ];
        parent::__construct();
    }
}
