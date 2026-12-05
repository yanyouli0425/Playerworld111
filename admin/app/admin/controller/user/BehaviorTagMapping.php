<?php

namespace app\admin\controller\user;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\UserBehaviorTagMapping as UserBehaviorTagMappingModel;
use app\admin\service\BehaviorTagMappingService;

/**
 * 行为-标签映射配置管理
 */
class BehaviorTagMapping extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var UserBehaviorTagMappingModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = [];

    protected array $withJoinTable = ['behaviorType', 'tag'];

    protected BehaviorTagMappingService $mappingService;

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new UserBehaviorTagMappingModel();
        $this->mappingService = new BehaviorTagMappingService();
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
     * 若需重写查看、编辑、删除等方法，请复制 @see \app\admin\library\traits\Backend 中对应的方法至此进行重写
     */
}
