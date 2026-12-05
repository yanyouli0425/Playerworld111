<?php

namespace app\api\validate;

use think\Validate;

class Vip extends Validate
{
    protected $failException = true;

    protected $rule = [
        'vip_id'   => 'require|integer|gt:0',
        'pay_type' => 'require|in:alipay,wechat,balance',
        'order_no' => 'require|max:50',
    ];

    protected $message = [
        'vip_id.require' => '请选择VIP套餐',
        'vip_id.integer' => 'VIP套餐ID必须是整数',
        'vip_id.gt'      => 'VIP套餐ID必须大于0',
        'pay_type.require' => '请选择支付方式',
        'pay_type.in'      => '支付方式只能是:alipay=支付宝,wechat=微信,balance=钻石',
        'order_no.require' => '订单号不能为空',
        'order_no.max'     => '订单号长度不能超过50个字符',
    ];

    protected $scene = [
        'purchase' => ['vip_id', 'pay_type'],
        'pay'      => ['order_no'],
    ];
}
