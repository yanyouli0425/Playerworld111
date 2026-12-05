<?php

namespace app\admin\validate;

use think\Validate;

class UserTagWeightRule extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name'       => 'require|max:50',
        'rule_type'  => 'require|in:time_decay,frequency_decay,max_limit',
        'status'     => 'require|in:enable,disable',
        'sort'       => 'integer|egt:0',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['name', 'rule_type', 'status', 'sort'],
        'edit' => ['name', 'rule_type', 'status', 'sort'],
    ];

    public function __construct()
    {
        $this->field = [
            'name'      => __('规则名称'),
            'rule_type' => __('规则类型'),
            'status'    => __('状态'),
            'sort'      => __('排序'),
        ];
        parent::__construct();
    }
}
