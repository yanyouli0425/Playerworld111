<?php

namespace app\admin\controller\accompany;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\accompany\AfterSale as AfterSaleModel;
use app\common\service\OrderService;

/**
 * 售后订单管理（平台端）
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

    protected array $withJoinTable = ['order', 'order.user', 'order.accompanyUser', 'order.game', 'order.merchant'];

    protected array $relationVisibleFieldList = [
        'order' => ['id', 'order_no', 'order_status', 'pay_amount', 'order_type', 'merchant_id'],
        'order.user' => ['id', 'nickname', 'mobile'],
        'order.accompanyUser' => ['id', 'nickname', 'mobile'],
        'order.game' => ['id', 'name', 'icon'],
        'order.merchant' => ['id', 'club_name'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new AfterSaleModel();
        $this->orderService = new OrderService();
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

        list($where, $alias, $limit, $orderSort) = $this->queryBuilder();


        // 直接使用表名而不是别名
        $where[] = ['is_deleted', '=', 0];
        $res = $this->model
            ->with(['order'])
            ->where($where)
            ->order($orderSort)
            ->paginate($limit);

        // 扁平化 order_type、merchant_id，避免嵌套 order 字段被裁剪或前端未读到（与商家端 join 列表字段对齐）
        $list = [];
        foreach ($res->items() as $row) {
            $item = $row->toArray();
            $order = $item['order'] ?? [];
            $item['order_type'] = $order['order_type'] ?? ($item['order_type'] ?? '');
            $item['merchant_id'] = isset($order['merchant_id']) ? (int) $order['merchant_id'] : (int) ($item['merchant_id'] ?? 0);
            $list[] = $item;
        }

        $this->success('', [
            'list'   => $list,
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
                $this->orderService->processAfterSale($id, $payload, 'platform', null);
            }
        } catch (Throwable $e) {
            $this->error('处理失败：' . $e->getMessage());
        }
        $this->success('处理成功');
    }

    /**
     * 售后详情
     */
    public function detail(): void
    {
        $id = (int)$this->request->param('id', $this->request->param('ids', 0));
        if ($id <= 0) {
            $this->error(__('Parameter error'));
        }

        $row = $this->model
            ->with([
                'order' => function ($query) {
                    $query->field('id,order_no,order_type,order_status,pay_amount,merchant_id,user_id,accompany_user_id,game_id');
                },
                'order.user',
                'order.accompanyUser',
                'order.game',
                'order.merchant',
                'order.screenshots',
                'images',
            ])
            ->where('id', $id)
            ->where('is_deleted', 0)
            ->find();

        if (!$row) {
            $this->error('售后记录不存在');
        }

        $images = [];
        if (!empty($row->images)) {
            foreach ($row->images as $image) {
                $images[] = $image->image_url;
            }
        }

        $orderData = [];
        if (!empty($row->order)) {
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
                'merchant_name' => $order->merchant->club_name ?? '',
                'screenshots' => [],
            ];

            if (!empty($order->screenshots)) {
                foreach ($order->screenshots as $screenshot) {
                    $orderData['screenshots'][] = $screenshot->screenshot_url;
                }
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
