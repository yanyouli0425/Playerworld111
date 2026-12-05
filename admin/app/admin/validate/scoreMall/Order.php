<?php

namespace app\admin\validate\scoreMall;

use think\Validate;

class Order extends Validate
{
    protected $failException = true;

    protected $rule = [
        'order_status'        => 'require|in:pending,shipped,completed,cancelled',
        'express_company_id'  => 'require|integer|gt:0',
        'express_no'          => 'require|max:50',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'ship'    => ['express_company_id', 'express_no'],
        'cancel'  => [],
        'complete' => [],
    ];

    public function __construct()
    {
        $this->field = [
            'order_status'       => __('订单状态'),
            'express_company_id'  => __('快递公司ID'),
            'express_no'          => __('快递单号'),
        ];
        parent::__construct();
    }
}
