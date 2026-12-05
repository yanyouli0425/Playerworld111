<?php

namespace app\admin\validate\user;

use think\Validate;

class Withdraw extends Validate
{
    protected $failException = true;

    protected $rule = [
        'user_id'           => 'require|integer|gt:0',
        'payment_account_id' => 'require|integer|gt:0',
        'amount'            => 'require|float|gt:0',
        'fee'               => 'require|float|egt:0',
        'actual_amount'     => 'require|float|egt:0',
        'status'            => 'require|in:pending,pass,reject,paid',
        'audit_remark'      => 'max:255',
        'audit_time'        => 'integer|egt:0',
        'pay_time'          => 'integer|egt:0',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['user_id', 'payment_account_id', 'amount', 'fee', 'actual_amount', 'status'],
        'edit' => ['user_id', 'payment_account_id', 'amount', 'fee', 'actual_amount', 'status', 'audit_remark', 'audit_time', 'pay_time'],
    ];

    public function __construct()
    {
        $this->field = [
            'user_id'           => __('用户ID'),
            'payment_account_id' => __('收款账户ID'),
            'amount'            => __('提现金额'),
            'fee'               => __('手续费'),
            'actual_amount'     => __('实际到账金额'),
            'status'            => __('状态'),
            'audit_remark'      => __('审核备注'),
            'audit_time'        => __('审核时间'),
            'pay_time'          => __('打款时间'),
        ];
        parent::__construct();
    }
}
