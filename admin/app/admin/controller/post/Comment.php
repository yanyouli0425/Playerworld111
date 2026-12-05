<?php

namespace app\admin\controller\post;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\post\Comment as PostCommentModel;

/**
 * 评论管理
 */
class Comment extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var PostCommentModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['content'];

    protected array $withJoinTable = ['user', 'post'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'avatar', 'username', 'mobile'],
        'post' => ['id', 'title', 'content'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new PostCommentModel();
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

            if (!$ids || !$auditStatus) {
                $this->error('参数错误');
                return;
            }

            if (!in_array($auditStatus, ['pass', 'reject'])) {
                $this->error('审核状态错误');
                return;
            }

            $ids = explode(',', $ids);
            $ids = array_filter($ids);

            if (empty($ids)) {
                $this->error('请选择要审核的评论');
                return;
            }

            $this->model->startTrans();
            try {
                $this->model->whereIn('id', $ids)->update([
                    'audit_status' => $auditStatus,
                ]);
                $this->model->commit();
            } catch (Throwable $e) {
                $this->model->rollback();
                $this->error($e->getMessage());
                return;
            }

            $this->success('审核成功');
        }
    }
}
