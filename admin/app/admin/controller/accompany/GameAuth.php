<?php

namespace app\admin\controller\accompany;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\accompany\GameAuth as GameAuthModel;
use app\common\service\AccompanyService;

/**
 * 游戏认证管理
 */
class GameAuth extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var GameAuthModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['skill_intro'];

    protected array|string $defaultSortField = 'id,desc';

    protected array $withJoinTable = ['accompany', 'user', 'game', 'type'];

    protected array $relationVisibleFieldList = [
        'accompany' => ['id', 'user_id', 'mobile', 'email'],
        'user' => ['id', 'nickname', 'mobile'],
        'game' => ['id', 'name', 'icon'],
        'type' => ['id', 'name'],
    ];

    protected AccompanyService $accompanyService;

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new GameAuthModel();
        $this->accompanyService = new AccompanyService();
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

                $row->audit_status = 'pass';
                $row->audit_time = time();
                $row->save();

                // 审核通过后，自动生成游戏名片（未完善状态）
                try {
                    $this->accompanyService->createGameCardAfterGameAuthPassByGameAuth($row);
                } catch (\Exception $e) {
                    // 如果创建游戏名片失败，记录日志但不影响审核通过
                    \think\facade\Log::error('游戏认证审核通过后创建游戏名片失败：' . $e->getMessage());
                }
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
