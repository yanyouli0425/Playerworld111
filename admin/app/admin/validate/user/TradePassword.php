<?php

namespace app\admin\validate\user;

use think\Validate;

class TradePassword extends Validate
{
    protected $failException = true;

    protected $rule = [
        'user_id' => 'require|integer|gt:0',
        'password' => 'require|length:6,6|regex:/^\d{6}$/',
    ];

    protected $message = [
        'password.length' => __('交易密码必须为6位数字'),
        'password.regex'  => __('交易密码必须为6位数字'),
    ];

    protected $field = [];

    protected $scene = [
        'add'  => ['user_id', 'password'],
        'edit' => ['user_id', 'password'],
    ];

    public function __construct()
    {
        $this->field = [
            'user_id' => __('用户ID'),
            'password' => __('交易密码'),
        ];
        parent::__construct();
    }
}
