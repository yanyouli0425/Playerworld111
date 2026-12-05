<?php

namespace app\admin\validate\accompany;

use think\Validate;

class GameAuth extends Validate
{
    protected $failException = true;

    protected $rule = [
        'accompany_id' => 'require|integer|gt:0',
        'game_id'      => 'require|integer|gt:0',
        'type_id'      => 'require|integer|gt:0',
        'skill_intro'  => 'max:65535',
        'form_data'    => 'array',
        'audit_status' => 'in:pending,pass,reject',
        'audit_remark' => 'max:255',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['accompany_id', 'game_id', 'type_id', 'skill_intro', 'form_data'],
        'edit' => ['accompany_id', 'game_id', 'type_id', 'skill_intro', 'form_data'],
    ];

    public function __construct()
    {
        $this->field = [
            'accompany_id' => __('陪玩ID'),
            'game_id'      => __('游戏ID'),
            'type_id'      => __('陪玩类型ID'),
            'skill_intro'  => __('技能介绍'),
            'form_data'    => __('表单数据'),
            'audit_status' => __('审核状态'),
            'audit_remark' => __('审核备注'),
        ];
        parent::__construct();
    }
}
