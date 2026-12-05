<?php

namespace app\api\validate;

use think\Validate;

class Club extends Validate
{
    protected $failException = true;

    protected $rule = [
        'club_name' => 'require|max:100',
        'leader_name' => 'require|max:50',
        'leader_mobile' => 'require|mobile',
        'leader_email' => 'require|email|max:100',
        'business_license' => 'max:255',
    ];

    protected $message = [
        'club_name.require' => '俱乐部名称不能为空',
        'club_name.max' => '俱乐部名称长度不能超过100个字符',
        'leader_name.require' => '负责人不能为空',
        'leader_name.max' => '负责人长度不能超过50个字符',
        'leader_mobile.require' => '负责人手机号不能为空',
        'leader_mobile.mobile' => '负责人手机号格式错误',
        'leader_email.require' => '负责人邮箱不能为空',
        'leader_email.email' => '负责人邮箱格式错误',
        'leader_email.max' => '负责人邮箱长度不能超过100个字符',
        'business_license.max' => '营业执照长度不能超过255个字符',
    ];

    protected $scene = [
        'apply' => ['club_name', 'leader_name', 'leader_mobile', 'leader_email', 'business_license'],
        'reapply' => ['club_name', 'leader_name', 'leader_mobile', 'leader_email', 'business_license'],
    ];
}

