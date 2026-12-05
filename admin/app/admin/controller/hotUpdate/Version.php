<?php

namespace app\admin\controller\hotUpdate;

use Throwable;
use think\facade\Db;
use app\common\controller\Backend;
use app\admin\model\HotUpdateVersion as HotUpdateVersionModel;

/**
 * 热更新版本管理
 */
class Version extends Backend
{
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];
    protected array|string $quickSearchField = ['version'];
    protected array|string $defaultSortField = 'id,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new HotUpdateVersionModel();
    }

    /**
     * 添加
     * @throws Throwable
     */
    public function add(): void
    {
        if (!$this->request->isPost()) {
            $this->error(__('Parameter error'));
        }

        $data = $this->request->post();
        if (!$data) {
            $this->error(__('Parameter %s can not be empty', ['']));
        }

        $data = $this->excludeFields($data);
        $data = $this->normalizeFormData($data);

        Db::startTrans();
        try {
            $result = $this->model->save($data);
            if ($result === false) {
                Db::rollback();
                $this->error(__('No rows were added'));
            }

            if ((int)$data['is_latest'] === 1) {
                $this->model
                    ->where('id', '<>', (int)$this->model->id)
                    ->update(['is_latest' => 0, 'update_time' => time()]);
            }

            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }

        $this->success(__('Added successfully'));
    }

    /**
     * 编辑
     * @throws Throwable
     */
    public function edit(): void
    {
        $pk = $this->model->getPk();
        $id = (int)$this->request->param($pk);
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
            $data = $this->normalizeFormData($data, $row);

            Db::startTrans();
            try {
                $result = $row->save($data);
                if ($result === false) {
                    Db::rollback();
                    $this->error(__('No rows were updated'));
                }

                if ((int)$data['is_latest'] === 1) {
                    $this->model
                        ->where('id', '<>', $id)
                        ->update(['is_latest' => 0, 'update_time' => time()]);
                }

                Db::commit();
            } catch (Throwable $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }

            $this->success(__('Update successful'));
        }

        $rowData = $row->toArray();
        if (!empty($rowData['publish_time'])) {
            $rowData['publish_time'] = date('Y-m-d H:i:s', (int)$rowData['publish_time']);
        }
        $this->success('', ['row' => $rowData]);
    }

    /**
     * 设为最新
     * @throws Throwable
     */
    public function setLatest(): void
    {
        if (!$this->request->isPost()) {
            $this->error(__('Parameter error'));
        }

        $id = (int)$this->request->post('id', 0);
        if ($id <= 0) {
            $this->error('参数错误');
        }

        $row = $this->model->find($id);
        if (!$row) {
            $this->error(__('Record not found'));
        }

        Db::startTrans();
        try {
            $now = time();
            $this->model->where('id', '<>', $id)->update(['is_latest' => 0, 'update_time' => $now]);
            $row->save([
                'is_latest' => 1,
                'status' => 'enable',
                'publish_time' => $row->publish_time ?: $now,
            ]);
            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }

        $this->success('已设为最新版本');
    }

    private function normalizeFormData(array $data, ?HotUpdateVersionModel $row = null): array
    {
        $data['version'] = trim((string)($data['version'] ?? ''));
        $data['is_force'] = (int)($data['is_force'] ?? 0);
        $data['is_latest'] = (int)($data['is_latest'] ?? 0);
        $data['status'] = (string)($data['status'] ?? 'enable');
        $data['wgt_file'] = trim((string)($data['wgt_file'] ?? ''));
        $data['update_desc'] = (string)($data['update_desc'] ?? '');

        if (!empty($data['publish_time']) && !is_numeric($data['publish_time'])) {
            $data['publish_time'] = strtotime((string)$data['publish_time']);
        }
        if (empty($data['publish_time'])) {
            $data['publish_time'] = $row?->publish_time ?: time();
        }
        if ($data['is_latest'] === 1) {
            $data['status'] = 'enable';
        }
        return $data;
    }
}

