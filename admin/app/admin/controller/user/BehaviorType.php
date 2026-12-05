<?php

namespace app\admin\controller\user;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\UserBehaviorType as UserBehaviorTypeModel;

/**
 * 用户行为类型管理
 */
class BehaviorType extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var UserBehaviorTypeModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['name'];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new UserBehaviorTypeModel();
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

    /**
     * 添加（核心行为禁止新增）
     * @throws Throwable
     */
    public function add(): void
    {
        $this->error(__('Core behaviors cannot be added'));
    }

    /**
     * 删除（核心行为禁止删除）
     * @throws Throwable
     */
    public function del(): void
    {
        $this->error(__('Core behaviors cannot be deleted'));
    }

    /**
     * 若需重写查看、编辑、删除等方法，请复制 @see \app\admin\library\traits\Backend 中对应的方法至此进行重写
     */
}
