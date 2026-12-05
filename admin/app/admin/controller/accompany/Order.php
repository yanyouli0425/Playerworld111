<?php

namespace app\admin\controller\accompany;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\accompany\Order as OrderModel;

use app\common\model\ExportTask;
use app\common\service\GoEasyQueueService;

/**
 * 陪玩订单管理
 */
class Order extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var OrderModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['order_no'];

    protected array|string $defaultSortField = 'create_time,desc';

    protected array $withJoinTable = ['user', 'accompany', 'accompanyUser', 'game', 'gameZone'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'mobile'],
        'accompany' => ['id', 'user_id'],
        'accompanyUser' => ['id', 'nickname', 'mobile'],
        'game' => ['id', 'name', 'icon'],
        'gameZone' => ['id', 'title'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new OrderModel();
    }

    /**
     * 处理表单数据
     * @param array $data 表单数据
     * @return void
     */
    private function processFormData(array &$data): void
    {
        // 如果提供了陪玩用户ID，根据用户ID查找陪玩ID
        if (isset($data['accompany_user_id']) && $data['accompany_user_id'] > 0 && empty($data['accompany_id'])) {
            $accompany = \app\admin\model\accompany\Accompany::where('user_id', $data['accompany_user_id'])
                ->where('status', 'enable')
                ->find();
            if ($accompany) {
                $data['accompany_id'] = $accompany->id;
            }
        }

        // 如果订单类型是玩法专区，清空陪玩相关字段
        if (isset($data['order_type']) && $data['order_type'] === 'game_zone') {
            $data['accompany_id'] = 0;
            $data['accompany_user_id'] = 0;
            $data['game_card_id'] = 0;
            $data['withhold_id'] = 0;
        }

        // 如果订单类型是陪玩订单，清空玩法专区相关字段
        if (isset($data['order_type']) && $data['order_type'] === 'accompany') {
            $data['zone_id'] = 0;
            $data['gender_requirement'] = 'none';
        }
    }

    /**
     * 添加
     */
    public function add(): void
    {
        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            // 处理表单数据
            $this->processFormData($data);

            $data = $this->excludeFields($data);
            if ($this->dataLimit && $this->dataLimitFieldAutoFill) {
                $data[$this->dataLimitField] = $this->auth->id;
            }

            $result = false;
            $this->model->startTrans();
            try {
                // 模型验证
                if ($this->modelValidate) {
                    $validate = str_replace("\\model\\", "\\validate\\", get_class($this->model));
                    if (class_exists($validate)) {
                        $validate = new $validate();
                        if ($this->modelSceneValidate) $validate->scene('add');
                        $validate->check($data);
                    }
                }
                $result = $this->model->save($data);
                $this->model->commit();
            } catch (Throwable $e) {
                $this->model->rollback();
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
     */
    public function edit(): void
    {
        $pk  = $this->model->getPk();
        $id  = $this->request->param($pk);
        $row = $this->model->find($id);
        if (!$row) {
            $this->error(__('Record not found'));
        }

        $dataLimitAdminIds = $this->getDataLimitAdminIds();
        if ($dataLimitAdminIds && !in_array($row[$this->dataLimitField], $dataLimitAdminIds)) {
            $this->error(__('You have no permission'));
        }

        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            // 处理表单数据
            $this->processFormData($data);

            $data   = $this->excludeFields($data);
            $result = false;
            $this->model->startTrans();
            try {
                // 模型验证
                if ($this->modelValidate) {
                    $validate = str_replace("\\model\\", "\\validate\\", get_class($this->model));
                    if (class_exists($validate)) {
                        $validate = new $validate();
                        if ($this->modelSceneValidate) $validate->scene('edit');
                        $data[$pk] = $row[$pk];
                        $validate->check($data);
                    }
                }
                $result = $row->save($data);
                $this->model->commit();
            } catch (Throwable $e) {
                $this->model->rollback();
                $this->error($e->getMessage());
            }
            if ($result !== false) {
                $this->success(__('Update successful'));
            } else {
                $this->error(__('No rows updated'));
            }
        }

        // 多陪玩订单：把 participants 列表直接挂到 row 上，便于前端编辑页只读展示
        $participants = [];
        if ((int)($row->is_multi_accompany ?? 0) === 1) {
            $rows = \app\admin\model\accompany\OrderParticipant::with(['accompanyUser'])
                ->where('order_id', $row->id)
                ->select();
            foreach ($rows as $p) {
                $participants[] = [
                    'id' => (int)$p->id,
                    'accompany_user_id' => (int)$p->accompany_user_id,
                    'accompany_nickname' => $p->accompanyUser ? (string)($p->accompanyUser->nickname ?? '') : '',
                    'accompany_avatar' => $p->accompanyUser ? (string)($p->accompanyUser->avatar ?? '') : '',
                    'game_card_id' => (int)$p->game_card_id,
                    'unit_price' => (float)$p->unit_price,
                    'total_amount' => (float)$p->total_amount,
                    'coupon_share' => (float)$p->coupon_share,
                    'pay_amount' => (float)$p->pay_amount,
                    'status' => (string)$p->status,
                    'platform_commission' => (float)$p->platform_commission,
                    'club_commission' => (float)$p->club_commission,
                    'accompany_income' => (float)$p->accompany_income,
                    'accept_time' => (int)$p->accept_time,
                    'decline_time' => (int)$p->decline_time,
                    'finish_time' => (int)$p->finish_time,
                    'refund_time' => (int)$p->refund_time,
                    'refund_amount' => (float)$p->refund_amount,
                    'decline_reason' => (string)$p->decline_reason,
                ];
            }
        }
        $rowData = $row->toArray();
        $rowData['participants'] = $participants;

        $this->success('', [
            'row' => $rowData,
        ]);
    }

    /**
     * 导出
     */
    public function export(): void
    {
        // 收集所有请求参数
        $params = $this->request->param();
        
        // 移除不必要的参数
        unset($params['page'], $params['limit']);
        
        // 构造任务数据
        $taskData = [
            'user_id' => $this->auth->id,
            'type' => 'platform_order',
            'status' => ExportTask::STATUS_PENDING,
            'params' => json_encode([
                'quick_search' => $this->request->param('quickSearch', ''),
                'search' => $this->request->param('search/a', []),
                'filter' => $this->request->param('filter/a', []),
                'op' => $this->request->param('op/a', []),
                // 保存原始参数以便后续处理
                'raw' => $params
            ], JSON_UNESCAPED_UNICODE)
        ];
        
        // 创建任务
        $task = ExportTask::create($taskData);
        
        // 推送到队列
        $queueService = new GoEasyQueueService();
        $queueService->push(GoEasyQueueService::TYPE_EXPORT_ORDER, ['task_id' => $task->id]);
        
        $this->success('导出任务已创建', ['task_id' => $task->id]);
    }
}
