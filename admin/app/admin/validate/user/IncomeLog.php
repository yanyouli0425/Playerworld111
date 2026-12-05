<?php

namespace app\admin\validate\user;

use think\Validate;

class IncomeLog extends Validate
{
    protected $failException = true;

    protected $rule = [
        'user_id'     => 'require|integer|gt:0',
        'type'        => 'require|in:income,withdraw',
        'amount'      => 'require|float',
        'before'      => 'require|float|egt:0',
        'after'       => 'require|float|egt:0',
        'relation_id' => 'integer|egt:0',
        'memo'        => 'max:255',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['user_id', 'type', 'amount', 'before', 'after', 'relation_id', 'memo'],
        'edit' => ['user_id', 'type', 'amount', 'before', 'after', 'relation_id', 'memo'],
    ];

    public function __construct()
    {
        $this->field = [
            'user_id'     => __('用户ID'),
            'type'        => __('类型'),
            'amount'      => __('金额'),
            'before'      => __('变动前金额'),
            'after'       => __('变动后金额'),
            'relation_id' => __('关联ID'),
            'memo'        => __('备注'),
        ];
        parent::__construct();
    }
}
