<?php

namespace app\admin\validate\customerService;

use think\Validate;

class ChatAssistant extends Validate
{
    protected $failException = true;

    protected $rule = [
        'owner_type'   => 'require|in:platform,merchant',
        'owner_id'     => 'integer|egt:0',
        'question'     => 'require|max:200',
        'answer'       => 'require',
        'weigh'        => 'integer',
        'status'       => 'in:enable,disable',
        'audit_status' => 'in:pending,pass,reject',
        'audit_remark' => 'max:255',
    ];

    protected $message = [];

    protected $scene = [
        'add'  => ['owner_type', 'owner_id', 'question', 'answer', 'weigh', 'status'],
        'edit' => ['owner_type', 'owner_id', 'question', 'answer', 'weigh', 'status', 'audit_status', 'audit_remark'],
        'audit' => ['audit_status', 'audit_remark'],
    ];

    public function __construct()
    {
        $this->field = [
            'owner_type'   => '所属类型',
            'owner_id'     => '所属ID',
            'question'     => '问题',
            'answer'       => '答案',
            'weigh'        => '权重',
            'status'       => '启用状态',
            'audit_status' => '审核状态',
            'audit_remark' => '审核备注',
        ];
        parent::__construct();
    }
}
