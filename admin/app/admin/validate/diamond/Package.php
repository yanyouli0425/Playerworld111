<?php

namespace app\admin\validate\diamond;

use think\Validate;

class Package extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name'          => 'require|max:100',
        'apple_product_id' => 'max:128',
        'pay_amount'    => 'require|float|>=:0',
        'diamond_amount' => 'require|integer|>=:0',
        'bonus_diamond' => 'integer|>=:0',
        'status'        => 'require|in:enable,disable',
        'weigh'         => 'integer',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['name', 'apple_product_id', 'pay_amount', 'diamond_amount', 'bonus_diamond', 'status', 'weigh'],
        'edit' => ['name', 'apple_product_id', 'pay_amount', 'diamond_amount', 'bonus_diamond', 'status', 'weigh'],
    ];

    public function __construct()
    {
        $this->field = [
            'name'          => __('套餐名称'),
            'apple_product_id' => __('苹果商品ID'),
            'pay_amount'    => __('支付金额'),
            'diamond_amount' => __('钻石数量'),
            'bonus_diamond' => __('赠送钻石数量'),
            'status'        => __('状态'),
            'weigh'         => __('权重'),
        ];
        parent::__construct();
    }
}
