<?php

namespace app\admin\validate\coupon;

use think\Validate;

class Coupon extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name'             => 'require|max:100',
        'type'             => 'require|in:full_reduce,no_threshold',
        'condition_amount' => 'float|>=:0',
        'deduct_amount'    => 'require|float|>=:0',
        'valid_start_time' => 'integer|>=:0',
        'valid_end_time'   => 'integer|>=:0',
        'validity_mode'    => 'in:fixed_range,natural_day',
        'valid_natural_days' => 'integer|>=:0',
        'remark'           => 'max:255',
        'weigh'            => 'integer',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['name', 'type', 'condition_amount', 'deduct_amount', 'valid_start_time', 'valid_end_time', 'validity_mode', 'valid_natural_days', 'remark', 'weigh'],
        'edit' => ['name', 'type', 'condition_amount', 'deduct_amount', 'valid_start_time', 'valid_end_time', 'validity_mode', 'valid_natural_days', 'remark', 'weigh'],
    ];

    public function __construct()
    {
        $this->field = [
            'name'             => __('优惠券名称'),
            'type'             => __('参与条件类型'),
            'condition_amount' => __('满减金额'),
            'deduct_amount'    => __('面值'),
            'valid_start_time' => __('有效期开始时间'),
            'valid_end_time'   => __('有效期结束时间'),
            'validity_mode'    => __('有效期模式'),
            'valid_natural_days' => __('自然日有效天数'),
            'remark'           => __('使用说明'),
            'weigh'            => __('权重'),
        ];
        parent::__construct();
    }
}
