<?php

namespace app\admin\controller\finance;

use Throwable;
use app\admin\model\PlatformIncomeLog as PlatformIncomeLogModel;
use app\common\controller\Backend;

/**
 * 平台资金明细
 */
class PlatformIncomeLog extends Backend
{
    /**
     * @var object
     * @phpstan-var PlatformIncomeLogModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['createtime', 'updatetime'];

    protected array|string $quickSearchField = ['memo', 'source_no'];

    protected array|string $defaultSortField = 'id,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new PlatformIncomeLogModel();
    }

    /**
     * @throws Throwable
     */
    public function index(): void
    {
        if ($this->request->param('select')) {
            $this->select();
        }

        list($where, $alias, $limit, $order) = $this->queryBuilder();
        $res = $this->model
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
