<?php

namespace app\admin\validate\accompany;

use think\Validate;

class Accompany extends Validate
{
    protected $failException = true;

    protected $rule = [
        'user_id'     => 'require|integer|gt:0',
        'type_id'     => 'require|integer|gt:0',
        'mobile'      => 'require|mobile',
        'email'       => 'require|email|max:100',
        'birthday'    => 'integer|egt:0',
        'voice_auth'  => 'max:255',
        'voice_auth_duration' => 'integer|egt:0',
        'real_photo'  => 'max:255',
        'audit_status' => 'in:pending,pass,reject',
        'audit_remark' => 'max:255',
        'rating'      => 'float|between:0,5',
        'order_count' => 'integer|egt:0',
        'online_status' => 'in:online,offline',
        'status'      => 'require|in:enable,disable',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['user_id', 'type_id', 'mobile', 'email', 'birthday', 'voice_auth', 'voice_auth_duration', 'real_photo', 'status'],
        'edit' => ['user_id', 'type_id', 'mobile', 'email', 'birthday', 'voice_auth', 'voice_auth_duration', 'real_photo', 'status'],
    ];

    public function __construct()
    {
        $this->field = [
            'user_id'     => __('用户ID'),
            'type_id'     => __('陪玩类型ID'),
            'mobile'      => __('手机号'),
            'email'       => __('邮箱'),
            'birthday'    => __('生日'),
            'voice_auth'  => __('语音认证'),
            'voice_auth_duration' => __('语音认证时长'),
            'real_photo'  => __('真人照片'),
            'audit_status' => __('审核状态'),
            'audit_remark' => __('审核备注'),
            'rating'      => __('评分'),
            'order_count' => __('接单量'),
            'online_status' => __('上线状态'),
            'status'      => __('状态'),
        ];
        parent::__construct();
    }
}
