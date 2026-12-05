<?php

namespace app\admin\controller\activity;

use Throwable;
use think\facade\Db;
use app\common\controller\Backend;
use app\admin\model\activity\Activity as ActivityModel;
use app\admin\model\activity\ActivityReward;
use app\common\service\ActivityService;
use app\common\service\GoEasyQueueService;

/**
 * 活动管理
 */
class Activity extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var ActivityModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time', 'is_drawn', 'draw_time'];

    protected array|string $quickSearchField = ['title'];

    protected array|string $defaultSortField = 'weigh,desc';

    protected ActivityService $activityService;

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new ActivityModel();
        $this->activityService = new ActivityService();
    }

    /**
     * 查看列表
     * @throws Throwable
     */
    public function index(): void
    {
        if ($this->request->param('select')) {
            $this->select();
        }

        list($where, $alias, $limit, $order) = $this->queryBuilder();

        // 后台只显示平台活动
        $where[] = ['scope', '=', 'platform'];

        $res = $this->model
            ->where($where)
            ->order($order)
            ->paginate($limit);

        // 获取每个活动的报名人数和待发放奖励数
        $list = [];
        foreach ($res->items() as $item) {
            $row = $item->toArray();
            $row['registration_count'] = \app\admin\model\activity\ActivityRegistration::where('activity_id', $row['id'])->count();
            // 待发放奖励数（已中奖但未发放）
            $row['pending_grant_count'] = \app\admin\model\activity\ActivityRegistration::where('activity_id', $row['id'])
                ->where('is_winner', 1)
                ->where('grant_status', 'pending')
                ->count();
            $list[] = $row;
        }

        $this->success('', [
            'list'   => $list,
            'total'  => $res->total(),
            'remark' => get_route_remark(),
        ]);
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

            // 富文本字段不过滤HTML
            $data['detail'] = $this->request->post('detail', '', null);

            // 平台活动
            $data['scope'] = 'platform';
            $data['merchant_id'] = 0;

            // 处理时间字段
            if (!empty($data['start_time']) && !is_numeric($data['start_time'])) {
                $data['start_time'] = strtotime($data['start_time']);
            }
            if (!empty($data['end_time']) && !is_numeric($data['end_time'])) {
                $data['end_time'] = strtotime($data['end_time']);
            }

            // 提取奖励数据
            $rewards = $data['rewards'] ?? [];
            unset($data['rewards']);

            Db::startTrans();
            try {
                $result = $this->model->save($data);
                if ($result && !empty($rewards)) {
                    foreach ($rewards as $reward) {
                        $reward['activity_id'] = $this->model->id;
                        ActivityReward::create($reward);
                    }
                }
                Db::commit();

                // 活动创建成功后，将通知任务加入队列
                try {
                    $queueService = new GoEasyQueueService();
                    $queueService->push(
                        GoEasyQueueService::TYPE_ACTIVITY,
                        [
                            'activity_id' => $this->model->id,
                            'activity_data' => $data,
                        ]
                    );
                } catch (Throwable $e) {
                    // 入队失败不影响活动创建，只记录日志
                    \think\facade\Log::error('活动通知入队失败：' . $e->getMessage());
                }
            } catch (Throwable $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }

            $this->success(__('Added successfully'));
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

            // 富文本字段不过滤HTML
            $data['detail'] = $this->request->post('detail', '', null);

            // 处理时间字段
            if (!empty($data['start_time']) && !is_numeric($data['start_time'])) {
                $data['start_time'] = strtotime($data['start_time']);
            }
            if (!empty($data['end_time']) && !is_numeric($data['end_time'])) {
                $data['end_time'] = strtotime($data['end_time']);
            }

            // 提取奖励数据
            $rewards = $data['rewards'] ?? [];
            unset($data['rewards']);

            Db::startTrans();
            try {
                $result = $row->save($data);
                if ($result !== false) {
                    // 删除旧奖励，重新添加
                    ActivityReward::where('activity_id', $id)->delete();
                    if (!empty($rewards)) {
                        foreach ($rewards as $reward) {
                            $reward['activity_id'] = $id;
                            unset($reward['id']);
                            ActivityReward::create($reward);
                        }
                    }
                }
                Db::commit();
            } catch (Throwable $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }

            $this->success(__('Update successful'));
        }

        // 获取奖励列表
        $row['rewards'] = ActivityReward::where('activity_id', $id)
            ->order('weigh', 'desc')
            ->select()
            ->toArray();

        $this->success('', ['row' => $row]);
    }

    /**
     * 手动开奖
     * @throws Throwable
     */
    public function draw(): void
    {
        $id = $this->request->param('id', 0);
        if (!$id) {
            $this->error(__('Parameter error'));
        }

        $activity = $this->model->find($id);
        if (!$activity) {
            $this->error(__('Record not found'));
        }

        if ($activity->is_drawn == 1) {
            $this->error('该活动已开奖');
        }

        if ($activity->type == 'normal') {
            $this->error('普通活动无需开奖');
        }

        try {
            $this->activityService->drawActivity($id);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('开奖成功');
    }

    /**
     * 发放单个奖励
     * @throws Throwable
     */
    public function grantReward(): void
    {
        $registrationId = $this->request->param('registration_id', 0);
        if (!$registrationId) {
            $this->error(__('Parameter error'));
        }

        try {
            $this->activityService->grantReward($registrationId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('发放成功');
    }

    /**
     * 批量发放活动所有奖励
     * @throws Throwable
     */
    public function grantAllRewards(): void
    {
        $id = $this->request->param('id', 0);
        if (!$id) {
            $this->error(__('Parameter error'));
        }

        $activity = $this->model->find($id);
        if (!$activity) {
            $this->error(__('Record not found'));
        }

        if ($activity->is_drawn != 1) {
            $this->error('该活动尚未开奖');
        }

        if ($activity->type == 'normal') {
            $this->error('普通活动无奖励可发放');
        }

        // 获取所有待发放的中奖记录
        $registrations = \app\admin\model\activity\ActivityRegistration::where('activity_id', $id)
            ->where('is_winner', 1)
            ->where('grant_status', 'pending')
            ->select();

        if ($registrations->isEmpty()) {
            $this->error('没有待发放的奖励');
        }

        $successCount = 0;
        $failCount = 0;
        foreach ($registrations as $registration) {
            try {
                $this->activityService->grantReward($registration->id);
                $successCount++;
            } catch (Throwable $e) {
                $failCount++;
            }
        }

        $this->success("发放完成，成功 {$successCount} 个，失败 {$failCount} 个");
    }

    /**
     * 获取活动报名列表
     * @throws Throwable
     */
    public function getRegistrationList(): void
    {
        $activityId = $this->request->param('activity_id', 0);
        $page = $this->request->param('page', 1);
        $limit = $this->request->param('limit', 10);

        if (!$activityId) {
            $this->error(__('Parameter error'));
        }

        $res = \app\admin\model\activity\ActivityRegistration::where('activity_id', $activityId)
            ->with(['user'])
            ->order('create_time', 'desc')
            ->paginate([
                'page' => $page,
                'list_rows' => $limit,
            ]);

        $list = [];
        foreach ($res->items() as $item) {
            $row = $item->toArray();
            $list[] = $row;
        }

        $this->success('', [
            'list' => $list,
            'total' => $res->total(),
        ]);
    }
}
