<?php

namespace app\admin\controller\accompany;

use app\common\controller\Backend;
use app\admin\model\accompany\Review as ReviewModel;
use Throwable;

/**
 * 评价管理
 */
class Review extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var ReviewModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['content'];

    protected array $withJoinTable = ['user', 'accompanyUser', 'gameZone'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'mobile'],
        'accompanyUser' => ['id', 'nickname', 'mobile'],
        'gameZone' => ['id', 'title'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new ReviewModel();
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
            $now = time();

            try {
                $this->model->startTrans();
                foreach ($ids as $id) {
                    $review = $this->model->find($id);
                    if (!$review) {
                        continue;
                    }
                    $review->audit_status = 'pass';
                    $review->audit_time = $now;
                    $review->save();
                }
                $this->model->commit();
            } catch (Throwable $e) {
                $this->model->rollback();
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
            $now = time();

            try {
                $this->model->startTrans();
                foreach ($ids as $id) {
                    $review = $this->model->find($id);
                    if (!$review) {
                        continue;
                    }
                    $review->audit_status = 'reject';
                    $review->audit_remark = $auditRemark;
                    $review->audit_time = $now;
                    $review->save();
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
