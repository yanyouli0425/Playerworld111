<?php

namespace app\admin\validate\vip;

use think\Validate;

class Vip extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name'          => 'require|max:50',
        // 'original_price' => 'require|float|>=:0',
        // 'price'         => 'require|float|>=:0',
        // 'discount'      => 'float|>=:0|<=:1',
        // 'duration'      => 'require|integer|>=:1',
        'consume_level_id' => 'require|integer|gt:0',
        'status'        => 'require|in:enable,disable',
        'weigh'         => 'integer',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['name', 'consume_level_id', 'status', 'weigh'],
        'edit' => ['name', 'consume_level_id', 'status', 'weigh'],
    ];

    public function __construct()
    {
        $this->field = [
            'name'          => __('VIP名称'),
            'original_price' => __('原价'),
            'price'         => __('价格'),
            'discount'      => __('折扣'),
            'duration'      => __('时长(天数)'),
            'consume_level_id' => __('消费等级'),
            'status'        => __('状态'),
            'weigh'         => __('权重(排序)'),
        ];
        parent::__construct();
    }
}
