<?php

namespace app\admin\validate\user;

use think\Validate;

class Address extends Validate
{
    protected $failException = true;

    protected $rule = [
        'user_id'         => 'require|integer|gt:0',
        'receiver_name'   => 'require|max:50',
        'receiver_mobile' => 'require|mobile',
        'city'            => 'require|max:100',
        'address'         => 'require|max:255',
        'postal_code'     => 'max:10',
        'is_default'      => 'in:0,1',
        'status'          => 'require|in:enable,disable',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['user_id', 'receiver_name', 'receiver_mobile', 'city', 'address', 'postal_code', 'is_default', 'status'],
        'edit' => ['user_id', 'receiver_name', 'receiver_mobile', 'city', 'address', 'postal_code', 'is_default', 'status'],
    ];

    public function __construct()
    {
        $this->field = [
            'user_id'         => __('用户ID'),
            'receiver_name'   => __('收货人姓名'),
            'receiver_mobile' => __('收货人手机号'),
            'city'            => __('城市选择'),
            'address'         => __('详细地址'),
            'postal_code'     => __('邮政编码'),
            'is_default'      => __('是否默认地址'),
            'status'          => __('状态'),
        ];
        parent::__construct();
    }
}
