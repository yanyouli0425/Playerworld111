<?php

namespace app\admin\validate\user\tag;

use think\Validate;

class Tag extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name'     => 'require|max:50',
        'status'   => 'require|in:enable,disable',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['name', 'status'],
        'edit' => ['name', 'status'],
    ];

    public function __construct()
    {
        $this->field = [
            'name'     => __('标签名称'),
            'status'   => __('状态'),
        ];
        parent::__construct();
    }

    /**
     * 验证场景-编辑
     */
    public function sceneEdit(): Tag
    {
        return $this->only(['name', 'status'])
            ->remove('name', 'require');
    }
}
