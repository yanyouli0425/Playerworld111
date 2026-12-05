<?php

namespace app\admin\validate;

use think\Validate;

/**
 * 热门搜索验证器
 */
class HotSearch extends Validate
{
    protected $rule = [
        'type' => 'require|in:post,accompany',
        'keyword' => 'require|length:1,100',
        'audit_status' => 'in:pending,pass,reject',
        'status' => 'in:enable,disable',
    ];

    protected $message = [
        'type.require' => '搜索类型不能为空',
        'type.in' => '搜索类型错误',
        'keyword.require' => '搜索关键词不能为空',
        'keyword.length' => '搜索关键词长度必须在1-100个字符之间',
        'audit_status.in' => '审核状态错误',
        'status.in' => '状态错误',
    ];
}
