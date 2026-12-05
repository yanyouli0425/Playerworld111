<?php

namespace app\admin\controller\official;

use app\common\controller\Backend;
use app\admin\model\official\Banner as BannerModel;

/**
 * 官网轮播图管理
 */
class Banner extends Backend
{
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];
    protected array|string $quickSearchField = ['title'];
    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new BannerModel();
    }

    public function index(): void
    {
        if ($this->request->param('select')) {
            $this->select();
        }

        list($where, $alias, $limit, $order) = $this->queryBuilder();
        $res = $this->model->where($where)->order($order)->paginate($limit);

        $this->success('', [
            'list' => $res->items(),
            'total' => $res->total(),
            'remark' => get_route_remark(),
        ]);
    }
}

