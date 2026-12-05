<?php

namespace app\admin\controller\withhold;

use app\common\controller\Backend;
use app\common\model\WithholdOrder as WithholdOrderModel;

/**
 * 扣单管理
 */
class WithholdOrder extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var WithholdOrderModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['id'];

    protected array|string $defaultSortField = 'create_time,desc';

    protected array $withJoinTable = ['user', 'game', 'type', 'gameZone', 'merchant'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'mobile'],
        'game' => ['id', 'name', 'icon'],
        'type' => ['id', 'name'],
        'gameZone' => ['id', 'title', 'image', 'accompany_count'],
        'merchant' => ['id', 'club_name'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new WithholdOrderModel();
    }

    /**
     * 按订单ID拉取扣单选中陪玩（管理后台售后处理弹窗回填用）
     * @throws \Throwable
     */
    public function getSelectedAccompaniesForOrder(): void
    {
        $orderId = (int)$this->request->param('order_id', 0);
        if ($orderId <= 0) {
            $this->error(__('Parameter error'));
        }
        /** @var \app\admin\model\accompany\Order|null $order */
        $order = \app\admin\model\accompany\Order::find($orderId);
        if (!$order) {
            $this->error('订单不存在(order_id=' . $orderId . ')');
        }
        if ($order->order_type !== 'game_zone') {
            $this->error('订单类型不是玩法订单(order_type=' . $order->order_type . ')');
        }
        $list = [];
        try {
            $list = (new \app\common\service\WithholdService())->getSelectedAccompaniesForOrder($orderId);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('', ['list' => $list]);
    }
}
