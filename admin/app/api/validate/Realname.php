<?php

namespace app\api\validate;

use think\Validate;

class Realname extends Validate
{
    protected $failException = true;

    protected $rule = [
        'cert_name' => 'require|max:50',
        'cert_no' => 'require|max:30',
        // 'meta_info' => 'max:5000',
        'certify_id' => 'require|max:64',
    ];

    protected $message = [
        'cert_name.require' => '姓名不能为空',
        'cert_name.max' => '姓名长度不能超过50个字符',
        'cert_no.require' => '证件号不能为空',
        'cert_no.max' => '证件号长度不能超过30个字符',
        // 'meta_info.max' => 'MetaInfo长度不能超过5000个字符',
        'certify_id.require' => 'CertifyId不能为空',
        'certify_id.max' => 'CertifyId长度不能超过64个字符',
    ];

    protected $scene = [
        'init' => ['cert_name', 'cert_no'],
        'query' => ['certify_id'],
    ];
}

