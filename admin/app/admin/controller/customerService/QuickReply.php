<?php

namespace app\admin\controller\customerService;

use Throwable;
use app\common\controller\Backend;
use app\common\model\QuickReply as QuickReplyModel;

/**
 * 平台客服快捷回复管理
 */
class QuickReply extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var QuickReplyModel
     */
    protected object $model;

    /**
     * 排除字段
     * @var array|string
     */
    protected array|string $preExcludeFields = ['create_time', 'update_time', 'owner_type', 'owner_id', 'scene'];

    /**
     * 快速搜索字段
     * @var string|array
     */
    protected string|array $quickSearchField = 'content';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new QuickReplyModel();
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

        // 仅显示平台快捷回复
        $mainAlias = $alias[strtolower($this->model->getTable())] . '.';
        $where[] = [$mainAlias . 'owner_type', '=', 'platform'];
        $where[] = [$mainAlias . 'owner_id', '=', 0];
        $where[] = [$mainAlias . 'scene', '=', 'customer_service'];

        $res = $this->model
            ->field($this->indexField)
            ->alias($alias)
            ->where($where)
            ->order($order ?: [$mainAlias . 'weigh' => 'desc', $mainAlias . 'id' => 'desc'])
            ->paginate($limit);

        $this->success('', [
            'list'   => $res->items(),
            'total'  => $res->total(),
            'remark' => get_route_remark(),
        ]);
    }

    /**
     * 添加
     * @throws Throwable
     */
    public function add(): void
    {
        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            if ($this->modelValidate) {
                try {
                    $validate = str_replace('\\model\\', '\\validate\\', QuickReplyModel::class);
                    if (class_exists($validate)) {
                        $validate = new $validate();
                        $validate->scene('add')->check($data);
                    }
                } catch (Throwable $e) {
                    $this->error($e->getMessage());
                }
            }

            $data = $this->excludeFields($data);
            // 固定为平台客服场景
            $data['owner_type'] = 'platform';
            $data['owner_id'] = 0;
            $data['scene'] = 'customer_service';

            $result = $this->model->save($data);
            if ($result !== false) {
                $this->success(__('Added successfully'));
            } else {
                $this->error(__('No rows were added'));
            }
        }

        $this->error(__('Invalid parameters'));
    }

    /**
     * 编辑
     * @throws Throwable
     */
    public function edit(): void
    {
        $id = (int)$this->request->param('id', 0);
        $row = $this->model->where([
            ['id', '=', $id],
            ['owner_type', '=', 'platform'],
            ['owner_id', '=', 0],
            ['scene', '=', 'customer_service'],
        ])->find();

        if (!$row) {
            $this->error(__('Record not found'));
        }

        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            if ($this->modelValidate) {
                try {
                    $validate = str_replace('\\model\\', '\\validate\\', QuickReplyModel::class);
                    if (class_exists($validate)) {
                        $validate = new $validate();
                        $validate->scene('edit')->check($data);
                    }
                } catch (Throwable $e) {
                    $this->error($e->getMessage());
                }
            }

            $data = $this->excludeFields($data);
            $result = $row->save($data);
            if ($result !== false) {
                $this->success(__('Updated successfully'));
            } else {
                $this->error(__('No rows were updated'));
            }
        }

        $this->success('', ['row' => $row]);
    }

    /**
     * 删除
     * @throws Throwable
     */
    public function del(): void
    {
        if (!$this->request->isPost()) {
            $this->error(__('Invalid parameters'));
        }

        $ids = $this->request->param('ids/a', []);
        if (empty($ids)) {
            $this->error(__('Parameter %s can not be empty', ['ids']));
        }

        $count = $this->model
            ->whereIn('id', $ids)
            ->where('owner_type', 'platform')
            ->where('owner_id', 0)
            ->where('scene', 'customer_service')
            ->delete();

        if ($count) {
            $this->success(__('Deleted successfully'));
        } else {
            $this->error(__('No rows were deleted'));
        }
    }
}

