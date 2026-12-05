<?php

namespace app\merchant\controller;

use Throwable;
use app\merchant\controller\Backend;
use app\merchant\model\MoneyLog as MoneyLogModel;

/**
 * 资金明细
 */
class MoneyLog extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var MoneyLogModel
     */
    protected object $model;

    protected array|string $preExcludeFields = [];

    protected array|string $quickSearchField = ['id', 'memo'];

    protected array|string $defaultSortField = 'createtime,desc';

    /**
     * 开启数据限制
     * @var bool|string|int
     */
    protected bool|string|int $dataLimit = true;

    /**
     * 数据限制字段
     * @var string
     */
    protected string $dataLimitField = 'merchant_id';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new MoneyLogModel();
    }

    /**
     * 查看
     * @throws Throwable
     */
    public function index(): void
    {
        if ($this->request->param('select')) {
            $this->select();
        }

        list($where, $alias, $limit, $order) = $this->queryBuilder();
        $where[] = ['merchant_id', '=', $this->getEffectiveMerchantId()];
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
