<?php

namespace app\admin\validate\official;

use think\Validate;

class Info extends Validate
{
    protected $failException = true;

    protected $rule = [
        'company_name'      => 'max:120',
        'company_address'     => 'max:255',
        'after_sale_email'    => 'max:120',
        'recruit_email'       => 'max:120',
        'cooperate_email'     => 'max:120',
        'record_number'       => 'max:80',
        'status'              => 'require|in:enable,disable',
    ];

    protected $message = [
        'company_name.max'       => '公司名称长度不能超过120个字符',
        'company_address.max'    => '公司地址长度不能超过255个字符',
        'after_sale_email.max'   => '售后邮箱长度不能超过120个字符',
        'recruit_email.max'      => '招聘邮箱长度不能超过120个字符',
        'cooperate_email.max'    => '合作邮箱长度不能超过120个字符',
        'record_number.max'      => '备案号长度不能超过80个字符',
        'status.require'         => '状态不能为空',
        'status.in'              => '状态值无效',
    ];

    protected $scene = [
        'edit' => ['company_name', 'company_address', 'after_sale_email', 'recruit_email', 'cooperate_email', 'record_number', 'status'],
    ];
}
