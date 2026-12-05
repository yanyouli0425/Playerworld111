<?php

namespace app\admin\validate;

use think\Validate;

class UserBehaviorTagMapping extends Validate
{
    protected $failException = true;

    protected $rule = [
        'behavior_type_id' => 'require|integer|gt:0',
        'tag_id'           => 'require|integer|gt:0',
        'condition_type'   => 'require|in:0,1,2',
        'base_weight'      => 'require|integer|egt:0',
        'base_count'       => 'require|integer|egt:1',
        'max_count'        => 'integer|egt:0',
        'status'           => 'require|in:enable,disable',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['behavior_type_id', 'tag_id', 'condition_type', 'base_count', 'base_weight', 'max_count', 'status'],
        'edit' => ['behavior_type_id', 'tag_id', 'condition_type', 'base_count', 'base_weight', 'max_count', 'status'],
    ];

    public function __construct()
    {
        $this->field = [
            'behavior_type_id' => __('行为类型'),
            'tag_id'           => __('标签'),
            'condition_type'   => __('条件类型'),
            'base_weight'      => __('基础权重'),
            'base_count'       => __('基础次数'),
            'max_count'        => __('累计次数上限'),
            'status'           => __('状态'),
        ];
        parent::__construct();
    }

    /**
     * 编辑场景
     */
    public function sceneEdit(): UserBehaviorTagMapping
    {
        return $this->only(['behavior_type_id', 'tag_id', 'condition_type', 'base_count', 'base_weight', 'max_count', 'status']);
    }
}
