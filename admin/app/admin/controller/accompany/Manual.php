<?php

namespace app\admin\controller\accompany;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\accompany\Manual as ManualModel;

/**
 * 陪玩手册管理
 */
class Manual extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var ManualModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['title'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new ManualModel();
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

            $data = $this->excludeFields($data);

            // 富文本字段不过滤HTML
            $data['content'] = $this->request->post('content', '', null);

            try {
                $result = $this->model->save($data);
            } catch (Throwable $e) {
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
        $row = $this->model->find($id);
        if (!$row) {
            $this->error(__('Record not found'));
        }

        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            $data = $this->excludeFields($data);

            // 富文本字段不过滤HTML
            $data['content'] = $this->request->post('content', '', null);

            try {
                $result = $row->save($data);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
            }

            if ($result !== false) {
                $this->success(__('Update successful'));
            } else {
                $this->error(__('No rows were updated'));
            }
        }

        $this->success('', ['row' => $row]);
    }
}
