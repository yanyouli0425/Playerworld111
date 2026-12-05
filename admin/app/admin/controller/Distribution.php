<?php

namespace app\admin\controller;

use app\common\controller\Backend;
use app\admin\model\user\IncomeLog;

/**
 * 分销管理
 */
class Distribution extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var IncomeLog
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['memo'];

    protected array|string $defaultSortField = 'create_time,desc';

    protected array $withJoinTable = ['user'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'mobile'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new IncomeLog();
    }

    /**
     * 查看（只显示分销收益记录）
     * @throws \Throwable
     */
    public function index(): void
    {
        if ($this->request->param('select')) {
            $this->select();
        }

        list($where, $alias, $limit, $order) = $this->queryBuilder();
        
        // 只查询分销收益记录
        $where[] = ['source_type', '=', 'distribution'];
        
        $res = $this->model
            ->withJoin($this->withJoinTable, $this->withJoinType)
            ->alias($alias)
            ->where($where)
            ->order($order)
            ->paginate($limit);

        $this->success('', [
            'list'   => $res->items(),
            'total'  => $res->total(),
            'remark' => get_route_remark(),
        ]);
    }
}
