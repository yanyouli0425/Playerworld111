<?php

namespace app\admin\controller\post;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\post\UserTag as PostUserTagModel;

/**
 * 用户标签管理
 */
class UserTag extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var PostUserTagModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time', 'use_count'];

    protected array|string $quickSearchField = ['name'];

    protected array|string $defaultSortField = 'id,desc';

    protected array $withJoinTable = ['user'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'avatar', 'username', 'mobile'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new PostUserTagModel();
    }

    /**
     * 审核
     * @throws Throwable
     */
    public function audit(): void
    {
        $ids = $this->request->param('ids');
        $auditStatus = $this->request->param('audit_status');

        if (!$ids) {
            $this->error('请选择要审核的标签');
        }
        if (!in_array($auditStatus, ['pass', 'reject'])) {
            $this->error('非法的审核状态');
        }

        $count = $this->model
            ->whereIn('id', $ids)
            ->update([
                'audit_status' => $auditStatus,
                'update_time' => time(),
            ]);

        if ($count) {
            $this->success('审核成功');
        } else {
            $this->error('审核失败');
        }
    }
}
