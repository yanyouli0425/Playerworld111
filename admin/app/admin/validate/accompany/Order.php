<?php

namespace app\admin\validate\accompany;

use think\Validate;

class Order extends Validate
{
    protected $failException = true;

    protected $rule = [
        'order_no'            => 'max:50',
        'order_type'          => 'in:accompany,game_zone',
        'zone_id'             => 'integer|>=:0',
        'gender_requirement'  => 'in:none,male,female',
        'user_id'             => 'require|integer|>=:1',
        'accompany_id'        => 'integer|>=:0',
        'accompany_user_id'   => 'integer|>=:0',
        'withhold_id'         => 'integer|>=:0',
        'game_id'             => 'require|integer|>=:1',
        'game_card_id'        => 'integer|>=:0',
        'unit_price'          => 'require|float|>=:0',
        'price_unit'          => 'require|in:hour,round',
        'duration'            => 'require|float|>=:0',
        'total_amount'        => 'require|float|>=:0',
        'coupon_id'           => 'integer|>=:0',
        'coupon_amount'       => 'float|>=:0',
        'pay_amount'          => 'require|float|>=:0',
        'pay_type'            => 'in:wechat,alipay,balance',
        'pay_status'          => 'require|in:unpaid,paid,cancelled,refunded',
        'pay_time'            => 'integer|>=:0',
        'customer_requirement' => '',
        'order_status'        => 'require|in:pending,accepted,playing,completed,cancelled',
        'accept_time'         => 'integer|>=:0',
        'start_time'          => 'integer|>=:0',
        'end_time'            => 'integer|>=:0',
        'complete_time'      => 'integer|>=:0',
        'cancel_time'         => 'integer|>=:0',
        'cancel_reason'       => 'max:255',
        'refund_time'         => 'integer|>=:0',
        'refund_reason'       => 'max:255',
        'remark'              => 'max:255',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['order_no', 'order_type', 'zone_id', 'gender_requirement', 'user_id', 'accompany_id', 'accompany_user_id', 'withhold_id', 'game_id', 'game_card_id', 'unit_price', 'price_unit', 'duration', 'total_amount', 'coupon_id', 'coupon_amount', 'pay_amount', 'pay_type', 'pay_status', 'pay_time', 'customer_requirement', 'order_status', 'accept_time', 'start_time', 'end_time', 'complete_time', 'cancel_time', 'cancel_reason', 'refund_time', 'refund_reason', 'remark'],
        'edit' => ['order_no', 'order_type', 'zone_id', 'gender_requirement', 'user_id', 'accompany_id', 'accompany_user_id', 'withhold_id', 'game_id', 'game_card_id', 'unit_price', 'price_unit', 'duration', 'total_amount', 'coupon_id', 'coupon_amount', 'pay_amount', 'pay_type', 'pay_status', 'pay_time', 'customer_requirement', 'order_status', 'accept_time', 'start_time', 'end_time', 'complete_time', 'cancel_time', 'cancel_reason', 'refund_time', 'refund_reason', 'remark'],
    ];

    public function __construct()
    {
        $this->field = [
            'order_no'            => __('订单号'),
            'order_type'          => __('订单类型'),
            'zone_id'             => __('玩法专区ID'),
            'gender_requirement'  => __('性别要求'),
            'user_id'             => __('用户ID'),
            'accompany_id'        => __('陪玩ID'),
            'accompany_user_id'   => __('陪玩用户ID'),
            'withhold_id'         => __('扣单ID'),
            'game_id'             => __('游戏ID'),
            'game_card_id'        => __('游戏名片ID'),
            'unit_price'          => __('单价'),
            'price_unit'          => __('价格单位'),
            'duration'            => __('时长'),
            'total_amount'        => __('订单总金额'),
            'coupon_id'           => __('使用的优惠券ID'),
            'coupon_amount'       => __('优惠券减免金额'),
            'pay_amount'          => __('实付金额'),
            'pay_type'            => __('支付方式'),
            'pay_status'          => __('支付状态'),
            'pay_time'            => __('支付时间'),
            'customer_requirement' => __('客户其它要求'),
            'order_status'        => __('订单状态'),
            'accept_time'         => __('接单时间'),
            'start_time'          => __('开始时间'),
            'end_time'            => __('结束时间'),
            'complete_time'       => __('完成时间'),
            'cancel_time'         => __('取消时间'),
            'cancel_reason'       => __('取消原因'),
            'refund_time'         => __('退款时间'),
            'refund_reason'       => __('退款原因'),
            'remark'              => __('备注'),
        ];
        parent::__construct();
    }
}
