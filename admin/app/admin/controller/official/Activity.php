<?php

namespace app\admin\controller\official;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\official\Activity as ActivityModel;

/**
 * 官网活动管理
 */
class Activity extends Backend
{
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];
    protected array|string $quickSearchField = ['title'];
    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new ActivityModel();
    }

    public function add(): void
    {
        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }
            $data = $this->excludeFields($data);
            $data['content'] = $this->request->post('content', '', null);
            if (!empty($data['start_time']) && !is_numeric($data['start_time'])) {
                $data['start_time'] = strtotime($data['start_time']);
            }
            if (!empty($data['end_time']) && !is_numeric($data['end_time'])) {
                $data['end_time'] = strtotime($data['end_time']);
            }
            try {
                $result = $this->model->save($data);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
            }
            $result !== false ? $this->success(__('Added successfully')) : $this->error(__('No rows were added'));
        }
        $this->error(__('Parameter error'));
    }

    public function edit(): void
    {
        $pk = $this->model->getPk();
        $id = $this->request->param($pk);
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
            $data['content'] = $this->request->post('content', '', null);
            if (!empty($data['start_time']) && !is_numeric($data['start_time'])) {
                $data['start_time'] = strtotime($data['start_time']);
            }
            if (!empty($data['end_time']) && !is_numeric($data['end_time'])) {
                $data['end_time'] = strtotime($data['end_time']);
            }
            try {
                $result = $row->save($data);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
            }
            $result !== false ? $this->success(__('Update successful')) : $this->error(__('No rows were updated'));
        }

        $this->success('', ['row' => $row]);
    }
}

