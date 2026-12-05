<?php

namespace app\admin\controller\user\tag;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\user\tag\TagWeight as UserTagWeightModel;
use app\admin\service\UserTagWeightService;

/**
 * 用户标签权重查看
 */
class TagWeight extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var UserTagWeightModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = [];

    protected UserTagWeightService $weightService;

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new UserTagWeightModel();
        $this->weightService = new UserTagWeightService();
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
            ->with(['user', 'tag'])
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
     * 获取用户标签列表
     */
    public function getUserTags(): void
    {
        $userId = $this->request->param('user_id/d', 0);
        if (!$userId) {
            $this->error(__('Parameter error'));
        }

        $tags = $this->weightService->getUserTags($userId);
        $this->success('', $tags);
    }

    /**
     * 手动调整权重
     */
    public function adjustWeight(): void
    {
        $userId = $this->request->post('user_id/d', 0);
        $tagId  = $this->request->post('tag_id/d', 0);
        $weight = $this->request->post('weight/f', 0);

        if (!$userId || !$tagId) {
            $this->error(__('Parameter error'));
        }

        $result = false;
        $this->model->startTrans();
        try {
            $result = $this->weightService->adjustWeight($userId, $tagId, $weight);
            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            $this->error($e->getMessage());
        }
        if ($result !== false) {
            $this->success(__('Update successful'));
        } else {
            $this->error(__('No rows updated'));
        }
    }

    /**
     * 重置标签
     */
    public function resetTag(): void
    {
        $userId = $this->request->post('user_id/d', 0);
        $tagId  = $this->request->post('tag_id/d', 0);

        if (!$userId || !$tagId) {
            $this->error(__('Parameter error'));
        }

        $result = false;
        $this->model->startTrans();
        try {
            $result = $this->weightService->resetTag($userId, $tagId);
            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            $this->error($e->getMessage());
        }
        if ($result !== false) {
            $this->success(__('Reset successful'));
        } else {
            $this->error(__('Reset failed'));
        }
    }
}
