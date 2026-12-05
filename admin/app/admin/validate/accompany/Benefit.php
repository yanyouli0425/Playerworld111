<?php

namespace app\admin\validate\accompany;

use think\Validate;

/**
 * 用户陪玩权益验证器
 */
class Benefit extends Validate
{
    /**
     * 定义验证规则
     * @var array
     */
    protected $rule = [
        'title' => 'require|length:1,100',
        'image' => 'require',
        'status' => 'require|in:enable,disable',
    ];

    /**
     * 定义字段信息
     * @var array
     */
    protected $field = [
        'title' => '权益',
        'image' => '权益图片',
        'status' => '状态',
    ];

    /**
     * 定义场景
     * @var array
     */
    protected $scene = [
        'add' => ['title', 'image', 'status'],
        'edit' => ['title', 'image', 'status'],
    ];
}
