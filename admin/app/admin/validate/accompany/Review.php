<?php

namespace app\admin\validate\accompany;

use think\Validate;

class Review extends Validate
{
    protected $failException = true;

    protected $rule = [
        'user_id'            => 'require|integer|gt:0',
        'accompany_id'       => 'require|integer|gt:0',
        'accompany_user_id'  => 'require|integer|gt:0',
        'order_id'           => 'integer|egt:0',
        'rating'             => 'require|float|between:1,5',
        'content'            => 'max:1000',
        'images'             => 'array',
        'audit_status'       => 'in:pending,pass,reject',
        'audit_remark'       => 'max:255',
        'status'             => 'require|in:enable,disable',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['user_id', 'accompany_id', 'accompany_user_id', 'order_id', 'rating', 'content', 'images', 'status'],
        'edit' => ['user_id', 'accompany_id', 'accompany_user_id', 'order_id', 'rating', 'content', 'images', 'audit_status', 'audit_remark', 'status'],
    ];

    public function __construct()
    {
        $this->field = [
            'user_id'           => __('用户ID'),
            'accompany_id'      => __('陪玩ID'),
            'accompany_user_id' => __('陪玩用户ID'),
            'order_id'          => __('订单ID'),
            'rating'            => __('评分'),
            'content'           => __('评价内容'),
            'images'            => __('图片'),
            'audit_status'      => __('审核状态'),
            'audit_remark'     => __('审核备注'),
            'status'            => __('状态'),
        ];
        parent::__construct();
    }
}
