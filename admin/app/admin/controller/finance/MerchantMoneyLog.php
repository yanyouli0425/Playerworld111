<?php

namespace app\admin\controller\finance;

use Throwable;
use app\admin\model\merchant\MoneyLog as MerchantMoneyLogModel;
use app\common\controller\Backend;

/**
 * 俱乐部资金明细（平台视角）
 */
class MerchantMoneyLog extends Backend
{
    /**
     * @var object
     * @phpstan-var MerchantMoneyLogModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['createtime'];

    protected array|string $quickSearchField = ['memo'];

    protected array|string $defaultSortField = 'id,desc';

    protected array $withJoinTable = ['merchant'];

    protected array $relationVisibleFieldList = [
        'merchant' => ['id', 'club_name', 'nickname'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new MerchantMoneyLogModel();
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
