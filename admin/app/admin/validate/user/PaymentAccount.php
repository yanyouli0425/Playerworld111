<?php

namespace app\admin\validate\user;

use think\Validate;

class PaymentAccount extends Validate
{
    protected $failException = true;

    protected $rule = [
        'user_id'     => 'require|integer|gt:0',
        'type'        => 'require|in:wechat,alipay',
        'account'     => 'require|max:100',
        'real_name'   => 'require|max:50',
        'mobile'      => 'max:20',
        'qr_code'     => 'max:255',
        'status'      => 'require|in:enable,disable',
        'is_default' => 'in:0,1',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['user_id', 'type', 'account', 'real_name', 'mobile', 'qr_code', 'status', 'is_default'],
        'edit' => ['user_id', 'type', 'account', 'real_name', 'mobile', 'qr_code', 'status', 'is_default'],
    ];

    public function __construct()
    {
        $this->field = [
            'user_id'    => __('用户ID'),
            'type'       => __('类型'),
            'account'    => __('账号'),
            'real_name'  => __('真实姓名'),
            'mobile'     => __('手机号'),
            'qr_code'    => __('收款码'),
            'status'     => __('状态'),
            'is_default' => __('是否默认'),
        ];
        parent::__construct();
    }
}
