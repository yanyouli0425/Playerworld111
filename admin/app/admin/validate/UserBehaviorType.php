<?php

namespace app\admin\validate;

use think\Validate;

class UserBehaviorType extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name'     => 'require|max:50',
        'module'   => 'require|max:30',
        'status'   => 'require|in:enable,disable',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['name', 'module', 'status'],
        'edit' => ['name', 'module', 'status'],
    ];

    public function __construct()
    {
        $this->field = [
            'name'   => __('行为名称'),
            'module' => __('所属模块'),
            'status' => __('状态'),
        ];
        parent::__construct();
    }

    /**
     * 验证场景-编辑
     */
    public function sceneEdit(): UserBehaviorType
    {
        return $this->only(['name', 'module', 'status'])
            ->remove('name', 'require');
    }
}
