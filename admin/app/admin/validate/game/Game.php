<?php

namespace app\admin\validate\game;

use think\Validate;

class Game extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name'        => 'require|max:50',
        'category_id' => 'integer|>=:0',
        'icon'        => 'require|max:255',
        'price_unit'  => 'require|in:hour,round',
        'is_hot'      => 'in:0,1',
        'status'      => 'require|in:enable,disable',
        'weigh'       => 'integer',
    ];

    protected $message = [];

    protected $field = [];

    // form_config、min_price、max_price 已移至娱乐陪/技术陪配置，由后端同步到 game 表，不再参与校验
    protected $scene = [
        'add'  => ['name', 'category_id', 'icon', 'price_unit', 'is_hot', 'status', 'weigh'],
        'edit' => ['name', 'category_id', 'icon', 'price_unit', 'is_hot', 'status', 'weigh'],
    ];

    public function __construct()
    {
        $this->field = [
            'name'        => __('游戏名称'),
            'category_id' => __('游戏分类'),
            'icon'        => __('游戏图标'),
            'price_unit'  => __('价格单位'),
            'is_hot'      => __('是否热门'),
            'status'      => __('状态'),
            'weigh'       => __('权重(排序)'),
        ];
        parent::__construct();
    }
}
