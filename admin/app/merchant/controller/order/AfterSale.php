<?php

namespace app\merchant\controller\order;

use Throwable;
use app\merchant\controller\Backend;
use app\common\model\OrderAfterSale as AfterSaleModel;
use app\common\service\OrderService;

/**
 * 售后订单管理（商家端）
 */
class AfterSale extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var AfterSaleModel
     */
    protected object $model;

    protected OrderService $orderService;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['order.order_no'];

    protected array|string $defaultSortField = 'create_time,desc';

    protected array $withJoinTable = ['order'];

    protected array $relationVisibleFieldList = [
        'order' => ['id', 'order_no', 'order_status', 'pay_amount', 'merchant_id', 'order_type'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new AfterSaleModel();
        $this->orderService = new OrderService();
    }

    /**
     * 列表（只显示当前俱乐部的售后订单）
     * @throws Throwable
     */
    public function index(): void
    {
        if ($this->request->param('select')) {
            $this->select();
        }

        list($where, $alias, $limit, $orderSort) = $this->queryBuilder();

        // 获取当前商家ID（俱乐部ID）
        $merchantId = $this->auth->id;

        // 使用手动 join，与平台端结构一致，便于前端复用列配置
        $mainTableAlias = $alias[strtolower($this->model->getTable())];
        $where[] = ['accompany_order.merchant_id', '=', $merchantId];
        $where[] = [$mainTableAlias . '.is_deleted', '=', 0];

        $res = $this->model
            ->alias($mainTableAlias)
            ->join('site_accompany_order accompany_order', $mainTableAlias . '.order_id = accompany_order.id', 'LEFT')
            ->join('ba_user user', 'accompany_order.user_id = user.id', 'LEFT')
            ->join('ba_user accompany_user', 'accompany_order.accompany_user_id = accompany_user.id', 'LEFT')
            ->join('ba_site_game game', 'accompany_order.game_id = game.id', 'LEFT')
            ->field($mainTableAlias . '.*,accompany_order.order_no,accompany_order.order_status,accompany_order.order_type,accompany_order.pay_amount,accompany_order.merchant_id,user.nickname as user_nickname,user.mobile as user_mobile,accompany_user.nickname as accompany_nickname,accompany_user.mobile as accompany_mobile,game.name as game_name,game.icon as game_icon')
            ->where($where)
            ->order($orderSort)
            ->paginate($limit);

        $this->success('', [
            'list'   => $res->items(),
            'total'  => $res->total(),
            'remark' => get_route_remark(),
        ]);
    }

    /**
     * 处理售后申请（支持自定义退款金额；未退部分正常结算）
     * @throws Throwable
     */
    public function process(): void
    {
        $ids = $this->request->param('ids', '');
        if (empty($ids)) {
            $this->error(__('Parameter error'));
        }

        $data = $this->request->post();
        if (empty($data['process_remark'])) {
            $this->error('请填写处理备注');
        }

        $idsArray = array_filter(array_map('intval', explode(',', $ids)), fn($v) => $v > 0);
        if (empty($idsArray)) {
            $this->error(__('Parameter error'));
        }

        $merchantId = (int)$this->auth->id;
        $processRemark = $data['process_remark'];
        $refundAmount = isset($data['refund_amount']) ? (float)$data['refund_amount'] : null;
        $serviceDeductAmount = isset($data['service_deduct_amount']) ? (float)$data['service_deduct_amount'] : null;
        $participants = $data['participants'] ?? null;

        try {
            foreach ($idsArray as $id) {
                $row = $this->model->find($id);
                if (!$row || $row->status !== 'processing') {
                    continue;
                }
                $order = \app\admin\model\accompany\Order::find($row->order_id);
                if (!$order || (int)$order->merchant_id !== $merchantId) {
                    continue;
                }
                if (($row->handler_type ?? 'platform') !== 'club') {
                    continue;
                }
                $payload = ['process_remark' => $processRemark];
                if ($refundAmount !== null) {
                    $payload['refund_amount'] = $refundAmount;
                }
                if ($serviceDeductAmount !== null) {
                    $payload['service_deduct_amount'] = $serviceDeductAmount;
                }
                if (is_array($participants)) {
                    $payload['participants'] = $participants;
                }
                $this->orderService->processAfterSale($id, $payload, 'club', $merchantId);
            }
        } catch (Throwable $e) {
            $this->error('处理失败：' . $e->getMessage());
        }
        $this->success('处理成功');
    }

    /**
     * 上诉平台客服（仅填写处理备注，将售后转交平台处理）
     * @throws Throwable
     */
    public function appealToPlatform(): void
    {
        $ids = $this->request->param('ids', '');
        if (empty($ids)) {
            $this->error(__('Parameter error'));
        }

        $processRemark = $this->request->post('process_remark', '');
        if (trim($processRemark) === '') {
            $this->error('请填写上诉说明');
        }

        $idsArray = array_filter(array_map('intval', explode(',', $ids)), fn($v) => $v > 0);
        if (empty($idsArray)) {
            $this->error(__('Parameter error'));
        }

        $merchantId = (int)$this->auth->id;

        try {
            foreach ($idsArray as $id) {
                $this->orderService->appealAfterSaleToPlatform($id, 'merchant', $merchantId, $processRemark);
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('已提交平台客服处理');
    }

    /**
     * 售后详情（仅可查看当前商家的订单售后）
     */
    public function detail(): void
    {
        $id = (int)$this->request->param('id', $this->request->param('ids', 0));
        if ($id <= 0) {
            $this->error(__('Parameter error'));
        }

        $merchantId = (int)$this->auth->id;

        $row = $this->model
            ->with([
                'order' => function ($query) {
                    $query->field('id,order_no,order_type,order_status,pay_amount,merchant_id,user_id,accompany_user_id,game_id');
                },
                'order.user',
                'order.accompanyUser',
                'order.game',
                'order.screenshots',
                'images',
            ])
            ->where('id', $id)
            ->where('is_deleted', 0)
            ->find();

        if (!$row || empty($row->order)) {
            $this->error('售后记录不存在');
        }

        if ((int)$row->order->merchant_id !== $merchantId) {
            $this->error('无权查看该售后记录');
        }

        $images = [];
        if (!empty($row->images)) {
            foreach ($row->images as $image) {
                $images[] = $image->image_url;
            }
        }

        $order = $row->order;
        $orderData = [
            'id' => (int)$order->id,
            'order_no' => $order->order_no ?? '',
            'order_type' => $order->order_type ?? '',
            'order_status' => $order->order_status ?? '',
            'pay_amount' => (float)($order->pay_amount ?? 0),
            'merchant_id' => (int)($order->merchant_id ?? 0),
            'user_nickname' => $order->user->nickname ?? '',
            'accompany_nickname' => $order->accompanyUser->nickname ?? '',
            'game_name' => $order->game->name ?? '',
            'screenshots' => [],
        ];

        if (!empty($order->screenshots)) {
            foreach ($order->screenshots as $screenshot) {
                $orderData['screenshots'][] = $screenshot->screenshot_url;
            }
        }

        $this->success('', [
            'id' => (int)$row->id,
            'order_id' => (int)$row->order_id,
            'reason' => $row->reason ?? '',
            'description' => $row->description ?? '',
            'status' => $row->status ?? '',
            'refund_amount' => (float)($row->refund_amount ?? 0),
            'service_deduct_amount' => (float)($row->service_deduct_amount ?? 0),
            'process_remark' => $row->process_remark ?? '',
            'images' => $images,
            'order' => $orderData,
        ]);
    }
}
