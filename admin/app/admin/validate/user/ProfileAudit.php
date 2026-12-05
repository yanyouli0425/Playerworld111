<?php

namespace app\admin\validate\user;

use think\Validate;

class ProfileAudit extends Validate
{
    protected $failException = true;

    protected $rule = [
        'user_id'      => 'require|integer|gt:0',
        'type'         => 'require|in:avatar,background,accompany_background',
        'file_url'     => 'require|max:255',
        'audit_status' => 'in:pending,pass,reject',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['user_id', 'type', 'file_url'],
        'edit' => ['user_id', 'type', 'file_url', 'audit_status'],
    ];

    public function __construct()
    {
        $this->field = [
            'user_id'      => __('用户ID'),
            'type'         => __('审核类型'),
            'file_url'     => __('文件URL'),
            'audit_status' => __('审核状态'),
        ];
        parent::__construct();
    }
}
