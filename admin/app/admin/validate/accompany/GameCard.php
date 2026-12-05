<?php

namespace app\admin\validate\accompany;

use think\Validate;

class GameCard extends Validate
{
    protected $failException = true;

    protected $rule = [
        'accompany_id'      => 'require|integer|gt:0',
        'game_id'           => 'require|integer|gt:0',
        'price'             => 'require|float|egt:0',
        'intro'             => 'max:65535',
        // 'home_image'        => 'max:255', // 已废弃，不再校验
        'voice_intro'       => 'max:255',
        'voice_intro_duration' => 'integer|egt:0',
        'home_photos'       => 'array',
        'price_audit_status' => 'in:none,pending,pass,reject',
        'price_audit_remark' => 'max:255',
        'is_priority'        => 'in:0,1',
        'status'            => 'require|in:enable,disable',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        // home_image 已废弃，add/edit 场景不再校验该字段
        'add'  => ['accompany_id', 'game_id', 'price', 'intro', 'voice_intro', 'voice_intro_duration', 'home_photos', 'status'],
        'edit' => ['accompany_id', 'game_id', 'price', 'intro', 'voice_intro', 'voice_intro_duration', 'home_photos', 'is_priority', 'status'],
    ];

    public function __construct()
    {
        $this->field = [
            'accompany_id'      => __('陪玩ID'),
            'game_id'           => __('游戏ID'),
            'price'             => __('接单价格'),
            'intro'             => __('名片介绍'),
            // 'home_image'        => __('主页照片'),
            'voice_intro'       => __('语音介绍'),
            'voice_intro_duration' => __('语音介绍时长'),
            'home_photos'       => __('游戏主页图片'),
            'price_audit_status' => __('价格审核状态'),
            'price_audit_remark' => __('价格审核备注'),
            'is_priority'        => __('是否优先展示'),
            'status'            => __('状态'),
        ];
        parent::__construct();
    }
}
