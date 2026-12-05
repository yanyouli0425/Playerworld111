<?php

namespace app\merchant\controller\order;

use Throwable;
use think\facade\Log;
use app\merchant\controller\Backend;
use app\admin\model\accompany\Order as OrderModel;
use app\admin\model\accompany\OrderParticipant as AccompanyOrderParticipantModel;

use app\common\model\ExportTask;
use app\common\service\GoEasyQueueService;
use app\common\service\GoEasyMessageService;

/**
 * 订单管理（商家端）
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

    protected array $withJoinTable = ['user', 'accompanyUser', 'game', 'gameZone'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'mobile'],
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
     * 查看
     * @throws Throwable
     */
    public function index(): void
    {
        if ($this->request->param('select')) {
            $this->select();
        }

        list($where, $alias, $limit, $order) = $this->queryBuilder();

        
        // 获取当前商家ID（俱乐部ID）
        $merchantId = $this->auth->id;

        // 获取主表别名
        $mainTableAlias = $alias[strtolower($this->model->getTable())] ?? 'site_accompany_order';

        // 只查询当前俱乐部的订单，使用表别名避免列名歧义
        $where[] = [$mainTableAlias . '.merchant_id', '=', $merchantId];

        $res = $this->model
            ->field($this->indexField)
            ->withJoin($this->withJoinTable, $this->withJoinType)
            ->alias($alias)
            ->where($where)
            ->order($order)
            ->paginate($limit);

        $this->success('', [
            'list'   => $res->items(),
            'total'  => $res->total(),
            'remark' => get_route_remark(),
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
            'type' => 'merchant_order', // 区分商家导出
            'status' => ExportTask::STATUS_PENDING,
            'params' => json_encode([
                'quick_search' => $this->request->param('quickSearch', ''),
                'search' => $this->request->param('search/a', []),
                'filter' => $this->request->param('filter/a', []),
                'op' => $this->request->param('op/a', []),
                'merchant_id' => $this->auth->id, // 记录商家ID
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

        // 验证订单是否属于当前俱乐部
        $merchantId = $this->auth->id;
        if ($row->merchant_id != $merchantId) {
            $this->error(__('You have no permission'));
        }

        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            $data = $this->excludeFields($data);
            // 确保不能修改商家ID
            unset($data['merchant_id']);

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

        // 多陪玩订单(accompany 多陪玩 + game_zone 玩法订单)：把 participants 挂到 row 上,供前端只读展示
        $participants = [];
        if ((int)($row->is_multi_accompany ?? 0) === 1) {
            $rows = AccompanyOrderParticipantModel::with(['accompanyUser'])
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
                    'duration' => (float)$p->duration,
                    'total_amount' => (float)$p->total_amount,
                    'coupon_share' => (float)$p->coupon_share,
                    'pay_amount' => (float)$p->pay_amount,
                    'platform_commission' => (float)$p->platform_commission,
                    'club_commission' => (float)$p->club_commission,
                    'accompany_income' => (float)$p->accompany_income,
                    'status' => (string)$p->status,
                    'accept_time' => (int)$p->accept_time,
                    'decline_time' => (int)$p->decline_time,
                    'finish_time' => (int)$p->finish_time,
                    'refund_time' => (int)$p->refund_time,
                    'refund_amount' => (float)$p->refund_amount,
                    'decline_reason' => (string)$p->decline_reason,
                    'ratio' => (float)($p->ratio ?? 0),
                    'from_withhold_response_id' => (int)($p->from_withhold_response_id ?? 0),
                ];
            }
        }
        $rowArr = $row->toArray();
        $rowArr['participants'] = $participants;

        $this->success('', [
            'row' => $rowArr
        ]);
    }

    /**
     * 删除
     * @throws Throwable
     */
    public function del(): void
    {
        $ids = $this->request->param('ids', '');
        if (empty($ids)) {
            $this->error(__('Parameter error'));
        }

        $idsArray = explode(',', $ids);
        if (empty($idsArray)) {
            $this->error(__('Parameter error'));
        }

        // 获取当前商家ID（俱乐部ID）
        $merchantId = $this->auth->id;

        $this->model->startTrans();
        try {
            foreach ($idsArray as $id) {
                $id = intval($id);
                if ($id <= 0) {
                    continue;
                }

                $row = $this->model->find($id);
                if (!$row) {
                    continue;
                }

                // 验证订单是否属于当前俱乐部
                if ($row->merchant_id != $merchantId) {
                    continue;
                }

                $row->delete();
            }

            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            $this->error($e->getMessage());
        }

        $this->success(__('Deleted successfully'));
    }

    /**
     * 接单（玩法专区订单）
     * @throws Throwable
     */
    public function acceptZone(): void
    {
        $merchantId = $this->auth->id;
        $orderId = (int)$this->request->param('order_id', 0);
        if ($orderId <= 0) {
            $this->error(__('Parameter error'));
        }
        /** @var OrderModel|null $order */
        $order = null;
        $this->model->startTrans();
        try {
            $order = $this->model->lock(true)->find($orderId);
            if (!$order || $order->order_type !== 'game_zone') {
                throw new \Exception('订单不存在或类型错误');
            }
            if ($order->merchant_id != $merchantId) {
                throw new \Exception('无权限操作此订单');
            }
            if ($order->order_status === 'cancelled') {
                throw new \Exception('订单已取消，无法接单');
            }
            if ($order->order_status !== 'pending' || $order->pay_status !== 'paid') {
                throw new \Exception('订单状态不允许接单');
            }
            $order->order_status = 'accepted';
            $order->accept_time = time();
            $order->save();
            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            $this->error($e->getMessage());
        }
        Log::write('商家玩法接单 acceptZone:事务已提交 order_id=' . $orderId . ' memory_order_id=' . ($order->id ?? 0), 'info');
        // 事务提交后优先再查库；若 find 异常为空则使用事务内已保存的模型，避免静默跳过 GoEasy
        $orderNotify = OrderModel::find($orderId) ?: $order;
        if (!$orderNotify) {
            Log::write('商家玩法接单 acceptZone:无法取得订单模型，跳过用户通知 order_id=' . $orderId, 'error');
        } else {
            GoEasyMessageService::notifyGameZoneUserMerchantAccepted($orderNotify);
        }
        $this->success(__('Update successful'));
    }

    /**
     * 开始服务（玩法专区订单）
     * @throws Throwable
     */
    public function startZoneService(): void
    {
        $merchantId = $this->auth->id;
        $orderId = (int)$this->request->param('order_id', 0);
        if ($orderId <= 0) {
            $this->error(__('Parameter error'));
        }
        $this->model->startTrans();
        try {
            /** @var OrderModel|null $order */
            $order = $this->model->lock(true)->find($orderId);
            if (!$order || $order->order_type !== 'game_zone') {
                throw new \Exception('订单不存在或类型错误');
            }
            if ($order->merchant_id != $merchantId) {
                throw new \Exception('无权限操作此订单');
            }
            if ($order->order_status === 'cancelled') {
                throw new \Exception('订单已取消，无法开始服务');
            }
            if ($order->order_status !== 'accepted') {
                throw new \Exception('订单状态不允许开始服务');
            }
            $order->order_status = 'playing';
            $order->start_time = time();
            $order->save();
            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            $this->error($e->getMessage());
        }
        $this->success(__('Update successful'));
    }

    /**
     * 发起结束订单并设置陪玩分成（玩法专区）
     * @throws Throwable
     */
    public function finishZoneWithParticipants(): void
    {
        $merchantId = $this->auth->id;
        $orderId = (int)$this->request->param('order_id', 0);
        $participants = $this->request->param('participants', []);
        if ($orderId <= 0 || !is_array($participants) || empty($participants)) {
            $this->error(__('Parameter error'));
        }
        // 校验比例:单个比例 0~100,总和 0~100(允许 +0.01 误差,如 33.33+33.33+33.34=100)
        // 总和可以小于100(含全部为0):未分配给陪玩的部分结算时自动进入俱乐部账户,支持俱乐部全拿、线下结算陪玩
        $sum = 0.0;
        foreach ($participants as $p) {
            $ratio = (float)($p['ratio'] ?? 0);
            if ($ratio < 0 || $ratio > 100) {
                $this->error('单个陪玩分成比例必须在0~100之间');
            }
            $sum += $ratio;
        }
        $sumRounded = round($sum, 2);
        if ($sumRounded > 100.01) {
            $this->error('分成比例总和不能超过100');
        }
        $this->model->startTrans();
        try {
            /** @var OrderModel|null $order */
            $order = $this->model->lock(true)->find($orderId);
            if (!$order || $order->order_type !== 'game_zone') {
                throw new \Exception('订单不存在或类型错误');
            }
            if ($order->merchant_id != $merchantId) {
                throw new \Exception('无权限操作此订单');
            }
            if ($order->order_status === 'cancelled') {
                throw new \Exception('订单已取消，无法结束订单');
            }
            if ($order->order_status !== 'playing') {
                throw new \Exception('订单状态不允许结束');
            }
            // 玩法订单合并到 accompany_order_participant 表后:
            //   - 保留已有 participant 的 unit_price/status/accept_time 等生命周期字段, 仅更新 ratio
            //   - 商家从分账名单移除的 participant 删除
            //   - 商家新增的 participant 以"已完成、按主单单价"姿态写入
            $existingRows = AccompanyOrderParticipantModel::where('order_id', $orderId)
                ->select()
                ->toArray();
            $existingByUid = [];
            foreach ($existingRows as $row) {
                $existingByUid[(int)$row['accompany_user_id']] = $row;
            }
            $now = time();
            $newUids = [];
            foreach ($participants as $p) {
                $uid = (int)($p['accompany_user_id'] ?? 0);
                if ($uid <= 0) {
                    throw new \Exception('请选择有效的陪玩成员');
                }
                $newUids[] = $uid;
            }
            $toDelete = array_diff(array_keys($existingByUid), $newUids);
            if (!empty($toDelete)) {
                AccompanyOrderParticipantModel::where('order_id', $orderId)
                    ->where('accompany_user_id', 'in', $toDelete)
                    ->delete();
            }
            foreach ($participants as $p) {
                $uid = (int)$p['accompany_user_id'];
                $ratio = round((float)$p['ratio'], 2);
                if (isset($existingByUid[$uid])) {
                    AccompanyOrderParticipantModel::where('order_id', $orderId)
                        ->where('accompany_user_id', $uid)
                        ->update([
                            'ratio' => $ratio,
                            'update_time' => $now,
                        ]);
                } else {
                    AccompanyOrderParticipantModel::create([
                        'order_id' => $orderId,
                        'accompany_id' => 0,
                        'accompany_user_id' => $uid,
                        'merchant_id' => (int)($order->merchant_id ?? 0),
                        'game_card_id' => 0,
                        'unit_price' => (float)$order->unit_price,
                        'duration' => (float)$order->duration,
                        'total_amount' => 0,
                        'coupon_share' => 0,
                        'pay_amount' => 0,
                        'platform_commission' => 0,
                        'club_commission' => 0,
                        'accompany_income' => 0,
                        'status' => 'finished',
                        'accept_time' => $now,
                        'finish_time' => $now,
                        'ratio' => $ratio,
                        'from_withhold_response_id' => 0,
                        'create_time' => $now,
                        'update_time' => $now,
                    ]);
                }
            }
            // 标记完成
            $order->order_status = 'waiting_confirmation';
            $order->end_time = $now;
            // 待用户确认后才算完成
            // $order->complete_time = $now;
            $order->save();
            $this->model->commit();

            // 事务提交后：对被移除分账的陪玩强制刷新 work_status
            // Order 钩子的 collectAffectedAccompanyUserIds 只能看到剩下的 participants，
            // 被本次操作删除的 participants 不会被钩子同步，故在此显式补一刀
            // （如他们无其他活跃订单，会自动落到 idle）
            try {
                if (!empty($toDelete)) {
                    $presenceSvc = new \app\common\service\PresenceService();
                    foreach ($toDelete as $uid) {
                        $presenceSvc->syncWorkStatusByUserId((int)$uid);
                    }
                }
            } catch (Throwable $e) {
                Log::error('结束玩法订单刷新被移除陪玩 work_status 失败：' . $e->getMessage(), [
                    'order_id' => $orderId,
                ]);
            }

            // 移除直接结算逻辑，等待用户确认后在 confirmComplete 接口中结算
        } catch (Throwable $e) {
            $this->model->rollback();
            $this->error($e->getMessage());
        }
        $this->success(__('Update successful'));
    }

    /**
     * 按订单ID拉取扣单选中陪玩（俱乐部端结束分账弹窗回填用）
     * @throws Throwable
     */
    public function getSelectedAccompaniesForOrder(): void
    {
        $merchantId = $this->auth->id;
        $orderId = (int)$this->request->param('order_id', 0);
        if ($orderId <= 0) {
            $this->error(__('Parameter error'));
        }
        /** @var OrderModel|null $order */
        $order = OrderModel::find($orderId);
        if (!$order) {
            $this->error('订单不存在(order_id=' . $orderId . ')');
        }
        if ($order->order_type !== 'game_zone') {
            $this->error('订单类型不是玩法订单(order_type=' . $order->order_type . ')');
        }
        if ((int)$order->merchant_id !== $merchantId) {
            $this->error('无权限操作此订单');
        }
        $list = [];
        try {
            $list = (new \app\common\service\WithholdService())->getSelectedAccompaniesForOrder($orderId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('', ['list' => $list]);
    }
}
