<?php

namespace app\admin\controller\post;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\post\Post as PostModel;

/**
 * 帖子管理
 */
class Post extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var PostModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time', 'view_count', 'like_count', 'comment_count', 'collect_count'];

    protected array|string $quickSearchField = ['title', 'content'];

    protected array $withJoinTable = ['user'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'avatar', 'username', 'mobile'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new PostModel();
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
                $this->error('请选择要审核的帖子');
                return;
            }

            $this->model->startTrans();
            try {
                $this->model->whereIn('id', $ids)->update([
                    'audit_status' => $auditStatus,
                ]);
                $this->model->commit();

                // 审核通过时，触发活动自动报名
                if ($auditStatus === 'pass') {
                    $activityService = new \app\common\service\ActivityService();
                    foreach ($ids as $postId) {
                        $post = $this->model->with(['tags'])->find($postId);
                        if ($post && !empty($post->tags)) {
                            foreach ($post->tags as $tag) {
                                // Tag模型是关联表，使用tag_id字段
                                $activityService->autoRegisterByPostTag($post->user_id, $tag->tag_id);
                            }
                        }
                    }
                }
            } catch (Throwable $e) {
                $this->model->rollback();
                $this->error($e->getMessage());
                return;
            }

            $this->success('审核成功');
        }
    }
}
