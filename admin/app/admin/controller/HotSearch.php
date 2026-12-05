<?php

namespace app\admin\controller;

use app\common\controller\Backend;
use app\admin\model\HotSearch as HotSearchModel;
use Throwable;

/**
 * 热门搜索管理
 */
class HotSearch extends Backend
{
    /**
     * HotSearch模型对象
     * @var HotSearchModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['keyword'];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new HotSearchModel();
    }

    /**
     * 审核
     * @throws Throwable
     */
    public function audit(): void
    {
        if ($this->request->isPost()) {
            $ids = $this->request->post('ids', '');
            $auditStatus = $this->request->post('audit_status', '');
            $auditRemark = $this->request->post('audit_remark', '');

            if (empty($ids)) {
                $this->error('请选择要审核的记录');
            }

            if (!in_array($auditStatus, ['pass', 'reject'])) {
                $this->error('审核状态错误');
            }

            $ids = explode(',', $ids);
            $now = time();

            try {
                $this->model->startTrans();
                foreach ($ids as $id) {
                    $hotSearch = $this->model->find($id);
                    if (!$hotSearch) {
                        continue;
                    }
                    $hotSearch->audit_status = $auditStatus;
                    $hotSearch->audit_remark = $auditRemark;
                    $hotSearch->audit_time = $now;
                    $hotSearch->save();
                }
                $this->model->commit();
            } catch (Throwable $e) {
                $this->model->rollback();
                $this->error('审核失败：' . $e->getMessage());
            }

            $this->success('审核成功');
        }
    }
}
