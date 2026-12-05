<?php

namespace app\admin\controller\announcement;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\announcement\Announcement as AnnouncementModel;

/**
 * 平台公告管理
 */
class Announcement extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var AnnouncementModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['title'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new AnnouncementModel();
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

            // 处理时间字段
            if (!empty($data['publish_time']) && !is_numeric($data['publish_time'])) {
                $data['publish_time'] = strtotime($data['publish_time']);
            }

            // 富文本字段不过滤HTML
            $data['detail'] = $this->request->post('detail', '', null);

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

            // 处理时间字段
            if (!empty($data['publish_time']) && !is_numeric($data['publish_time'])) {
                $data['publish_time'] = strtotime($data['publish_time']);
            }

            // 富文本字段不过滤HTML
            $data['detail'] = $this->request->post('detail', '', null);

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

        // 转换时间戳为日期字符串，供前端datetime组件使用
        $rowData = $row->toArray();
        if (!empty($rowData['publish_time'])) {
            $rowData['publish_time'] = date('Y-m-d H:i:s', $rowData['publish_time']);
        }

        $this->success('', ['row' => $rowData]);
    }
}
