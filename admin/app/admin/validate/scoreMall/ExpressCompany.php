<?php

namespace app\admin\validate\scoreMall;

use think\Validate;

class ExpressCompany extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name'   => 'require|max:50',
        'code'   => 'require|max:50|unique:site_express_company,code',
        'status' => 'require|in:enable,disable',
        'weigh'  => 'integer',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['name', 'code', 'status', 'weigh'],
        'edit' => ['name', 'code', 'status', 'weigh'],
    ];

    public function __construct()
    {
        $this->field = [
            'name'   => __('快递公司名称'),
            'code'   => __('快递公司代码'),
            'status' => __('状态'),
            'weigh'  => __('权重'),
        ];
        parent::__construct();
    }
}
