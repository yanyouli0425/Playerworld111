<?php

namespace app\admin\validate\consume;

use think\Validate;

class Level extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name'                  => 'require|max:50',
        'min_consumed_diamonds' => 'require|integer|egt:0',
        'status'                => 'require|in:enable,disable',
        'weigh'                 => 'integer',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['name', 'min_consumed_diamonds', 'status', 'weigh'],
        'edit' => ['name', 'min_consumed_diamonds', 'status', 'weigh'],
    ];

    public function __construct()
    {
        $this->field = [
            'name'                  => __('等级名称'),
            'min_consumed_diamonds' => __('累计消费钻石门槛'),
            'status'                => __('状态'),
            'weigh'                 => __('权重(排序)'),
        ];
        parent::__construct();
    }
}
