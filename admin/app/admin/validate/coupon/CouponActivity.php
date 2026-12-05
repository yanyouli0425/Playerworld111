<?php

namespace app\admin\validate\coupon;

use think\Validate;

class CouponActivity extends Validate
{
    protected $failException = true;

    protected $rule = [
        'title'       => 'require|max:100',
        'type'        => 'require|in:order_amount,invite_count,new_user,register_time,time_limit,cdk,vip_monthly,vip_buy_today,all_user_once,fixed_vip_once',
        'limit_number' => 'float|>=:0',
        'limit_str'   => 'max:255',
        'target_vip_ids' => 'max:500',
        'monthly_issue_enabled' => 'in:0,1',
        'once_dispatched' => 'in:0,1',
        'last_dispatch_time' => 'integer|>=:0',
        'start_time'  => 'integer|>=:0',
        'end_time'    => 'integer|>=:0',
        'is_show'     => 'in:0,1',
        'status'      => 'require|in:enable,disable',
        'weigh'       => 'integer',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['title', 'type', 'limit_number', 'limit_str', 'target_vip_ids', 'monthly_issue_enabled', 'once_dispatched', 'last_dispatch_time', 'start_time', 'end_time', 'is_show', 'status', 'weigh'],
        'edit' => ['title', 'type', 'limit_number', 'limit_str', 'target_vip_ids', 'monthly_issue_enabled', 'once_dispatched', 'last_dispatch_time', 'start_time', 'end_time', 'is_show', 'status', 'weigh'],
    ];

    public function __construct()
    {
        $this->field = [
            'title'       => __('活动标题'),
            'type'        => __('活动类型'),
            'limit_number' => __('数值条件'),
            'limit_str'   => __('字符串条件'),
            'target_vip_ids' => __('目标VIP卡'),
            'monthly_issue_enabled' => __('按月发放开关'),
            'once_dispatched' => __('是否已发放'),
            'last_dispatch_time' => __('最近发放时间'),
            'start_time'  => __('活动开始时间'),
            'end_time'    => __('活动结束时间'),
            'is_show'     => __('用户是否可见'),
            'status'      => __('状态'),
            'weigh'       => __('权重'),
        ];
        parent::__construct();
    }
}
