<?php

namespace app\admin\validate\scoreMall;

use think\Validate;

class Goods extends Validate
{
    protected $failException = true;

    protected $rule = [
        'category_id' => 'require|integer|gt:0',
        'name'        => 'require|max:100',
        'image'       => 'require|max:255',
        'images'      => 'require|array',
        'description' => 'max:65535',
        'price'       => 'require|float|egt:0',
        'freight'     => 'float|egt:0',
        'stock'       => 'integer|egt:0',
        'sales'       => 'integer|egt:0',
        'weigh'       => 'integer',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['category_id', 'name', 'image', 'images', 'description', 'price', 'freight', 'stock', 'sales', 'weigh'],
        'edit' => ['category_id', 'name', 'image', 'images', 'description', 'price', 'freight', 'stock', 'sales', 'weigh'],
    ];

    public function __construct()
    {
        $this->field = [
            'category_id' => __('分类ID'),
            'name'        => __('商品名称'),
            'image'       => __('商品主图'),
            'images'      => __('商品图片'),
            'description' => __('商品描述'),
            'price'       => __('基础价格'),
            'freight'     => __('运费'),
            'stock'       => __('总库存'),
            'sales'       => __('销量'),
            'weigh'       => __('权重'),
        ];
        parent::__construct();
    }
}
