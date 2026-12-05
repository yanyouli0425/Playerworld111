<?php

namespace app\merchant\controller\auth;

use Throwable;
use app\merchant\controller\Backend;
use app\merchant\model\MerchantLog as MerchantLogModel;

class MerchantLog extends Backend
{
    /**
     * @var object
     * @phpstan-var MerchantLogModel
     */
    protected object $model;

    protected string|array $preExcludeFields = ['create_time', 'merchant_id', 'username'];

    protected string|array $quickSearchField = ['title'];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new MerchantLogModel();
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
