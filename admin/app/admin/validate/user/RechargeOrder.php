<?php

namespace app\admin\validate\user;

use think\Validate;

class RechargeOrder extends Validate
{
    protected $failException = true;

    protected $rule = [
        'user_id'    => 'require|integer|gt:0',
        'amount'     => 'require|float|gt:0',
        'pay_type'   => 'require|in:wechat,alipay,apple',
        'pay_status' => 'require|in:unpaid,paid,cancelled',
        'pay_time'   => 'integer|egt:0',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['user_id', 'amount', 'pay_type', 'pay_status'],
        'edit' => ['user_id', 'amount', 'pay_type', 'pay_status', 'pay_time'],
    ];

    public function __construct()
    {
        $this->field = [
            'user_id'    => __('用户ID'),
            'amount'     => __('充值金额'),
            'pay_type'   => __('支付方式'),
            'pay_status' => __('支付状态'),
            'pay_time'   => __('支付时间'),
        ];
        parent::__construct();
    }
}
