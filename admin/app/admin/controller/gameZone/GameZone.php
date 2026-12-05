<?php

namespace app\admin\controller\gameZone;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\gameZone\GameZone as GameZoneModel;
use app\common\service\GameZoneService;

/**
 * 玩法专区管理
 */
class GameZone extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var GameZoneModel
     */
    protected object $model;

    protected GameZoneService $gameZoneService;

    protected array|string $preExcludeFields = ['create_time', 'update_time', 'view_count', 'order_count'];

    protected array|string $quickSearchField = ['title', 'description'];

    protected array|string $defaultSortField = 'create_time,desc';

    protected array $withJoinTable = ['category', 'merchant', 'gameCategory', 'game'];

    protected array $relationVisibleFieldList = [
        'category' => ['id', 'name'],
        'merchant' => ['id', 'club_name', 'nickname'],
        'gameCategory' => ['id', 'name'],
        'game' => ['id', 'name'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new GameZoneModel();
        $this->gameZoneService = new GameZoneService();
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

            // 处理images（JSON数组）
            if (isset($data['images']) && is_array($data['images'])) {
                $data['images'] = json_encode($data['images'], JSON_UNESCAPED_UNICODE);
            }

            $data = $this->excludeFields($data);

            // 富文本字段不过滤HTML
            $data['detail'] = $this->request->post('detail', '', null);

            $data['audit_status'] = $data['audit_status'] ?? 'pending';
            $data['merchant_status'] = $data['merchant_status'] ?? 'draft';
            $data['status'] = $data['status'] ?? 'enable';
            $data['view_count'] = 0;
            $data['order_count'] = 0;

            $result = false;
            $this->model->startTrans();
            try {
                // 模型验证
                if ($this->modelValidate) {
                    $validate = str_replace("\\model\\", "\\validate\\", get_class($this->model));
                    if (class_exists($validate)) {
                        $validate = new $validate();
                        if ($this->modelSceneValidate) $validate->scene('add');
                        $validate->check($data);
                    }
                }
                $result = $this->model->save($data);
                $this->model->commit();
            } catch (Throwable $e) {
                $this->model->rollback();
                $this->error($e->getMessage());
            }
            if ($result !== false) {
                $this->success(__('Added successfully'));
            } else {
                $this->error(__('No rows were added'));
            }
        }

        $this->error(__('Parameter error'));
    }

    /**
     * 编辑
     * @throws Throwable
     */
    public function edit(): void
    {
        $pk  = $this->model->getPk();
        $id  = $this->request->param($pk);
        $row = $this->model->where($pk, $id)->find();
        if (!$row) {
            $this->error(__('Record not found'));
        }

        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            // 处理images（JSON数组）
            if (isset($data['images']) && is_array($data['images'])) {
                $data['images'] = json_encode($data['images'], JSON_UNESCAPED_UNICODE);
            }

            $data = $this->excludeFields($data);

            // 富文本字段不过滤HTML
            $data['detail'] = $this->request->post('detail', '', null);

            $result = false;
            $this->model->startTrans();
            try {
                // 模型验证
                if ($this->modelValidate) {
                    $validate = str_replace("\\model\\", "\\validate\\", get_class($this->model));
                    if (class_exists($validate)) {
                        $validate = new $validate();
                        if ($this->modelSceneValidate) $validate->scene('edit');
                        $data[$pk] = $row[$pk];
                        $validate->check($data);
                    }
                }
                $result = $row->save($data);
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

        $this->success('', [
            'row' => $row
        ]);
    }

    /**
     * 审核通过
     * @throws Throwable
     */
    public function auditPass(): void
    {
        if ($this->request->isPost()) {
            $ids = $this->request->post('ids', '');
            if (empty($ids)) {
                $this->error('请选择要审核的记录');
            }
            $ids = explode(',', $ids);

            try {
                $this->gameZoneService->auditPass($ids);
            } catch (Throwable $e) {
                $this->error('审核失败：' . $e->getMessage());
            }

            $this->success('审核成功');
        }
    }

    /**
     * 审核拒绝
     * @throws Throwable
     */
    public function auditReject(): void
    {
        if ($this->request->isPost()) {
            $ids = $this->request->post('ids', '');
            $auditRemark = $this->request->post('audit_remark', '');

            if (empty($ids)) {
                $this->error('请选择要审核的记录');
            }
            if (empty($auditRemark)) {
                $this->error('请填写审核备注');
            }

            $ids = explode(',', $ids);

            try {
                $this->gameZoneService->auditReject($ids, (string)$auditRemark);
            } catch (Throwable $e) {
                $this->error('审核失败：' . $e->getMessage());
            }

            $this->success('审核成功');
        }
    }
}
