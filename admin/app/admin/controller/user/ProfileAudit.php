<?php

namespace app\admin\controller\user;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\user\ProfileAudit as ProfileAuditModel;
use app\common\model\User;
use app\common\service\UserProfileService;

/**
 * 用户资料审核管理
 */
class ProfileAudit extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var ProfileAuditModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = [];

    protected array|string $defaultSortField = 'id,desc';

    protected array $withJoinTable = ['user'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'mobile'],
    ];

    protected UserProfileService $userProfileService;

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new ProfileAuditModel();
        $this->userProfileService = new UserProfileService();
    }

    /**
     * 审核通过
     * @throws Throwable
     */
    public function auditPass(): void
    {
        $ids = $this->request->post('ids', '');
        if (!$ids) {
            $this->error(__('Parameter %s can not be empty', ['ids']));
        }

        $ids = explode(',', $ids);
        $this->model->startTrans();
        try {
            foreach ($ids as $id) {
                $row = $this->model->find($id);
                if (!$row) {
                    continue;
                }

                if ($row->audit_status !== 'pending') {
                    continue;
                }

                $this->userProfileService->auditPass($row);
            }
            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            $this->error($e->getMessage());
        }

        $this->success(__('Update successful'));
    }

    /**
     * 审核拒绝
     * @throws Throwable
     */
    public function auditReject(): void
    {
        $ids = $this->request->post('ids', '');
        $remark = $this->request->post('remark', '');
        
        if (!$ids) {
            $this->error(__('Parameter %s can not be empty', ['ids']));
        }

        $ids = explode(',', $ids);
        $this->model->startTrans();
        try {
            foreach ($ids as $id) {
                $row = $this->model->find($id);
                if (!$row) {
                    continue;
                }

                if ($row->audit_status !== 'pending') {
                    continue;
                }

                $row->audit_status = 'reject';
                $row->audit_remark = $remark;
                $row->audit_time = time();
                $row->save();
            }
            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            $this->error($e->getMessage());
        }

        $this->success(__('Update successful'));
    }
}
