<?php

declare(strict_types=1);

namespace app\merchant\controller;

use Throwable;
use app\common\model\BackendNotify as BackendNotifyModel;
use app\common\service\BackendNotifyPushService;

/**
 * 商家后台:订单/业务通知列表与已读
 */
class BackendNotify extends Backend
{
    protected array $noNeedPermission = ['index', 'history', 'unreadCount', 'read', 'readAll'];

    /**
     * 分页列表（铃铛等无权限校验）
     */
    public function index(): void
    {
        $this->success('', $this->fetchMerchantNotifyList());
    }

    /**
     * 消息历史列表（与 index 数据一致,鉴权与 index 相同）
     */
    public function history(): void
    {
        $this->success('', $this->fetchMerchantNotifyList());
    }

    /**
     * @return array{list:mixed,total:int}
     */
    private function fetchMerchantNotifyList(): array
    {
        $page       = max(1, (int)$this->request->param('page', 1));
        $limit      = min(50, max(1, (int)$this->request->param('limit', 15)));
        $onlyUnread = (int)$this->request->param('only_unread', 0);

        $merchantId = (int)$this->auth->id;

        $q = BackendNotifyModel::where('receiver_type', BackendNotifyPushService::RECEIVER_MERCHANT)
            ->where('receiver_id', $merchantId);

        if ($onlyUnread === 1) {
            $q->where('is_read', 0);
        }

        $total = $q->count();
        $list  = $q->order('id', 'desc')
            ->page($page, $limit)
            ->select();

        return [
            'list'  => $list,
            'total' => $total,
        ];
    }

    public function unreadCount(): void
    {
        $rid = (int)$this->auth->id;
        $unread = BackendNotifyModel::where('receiver_type', BackendNotifyPushService::RECEIVER_MERCHANT)
            ->where('receiver_id', $rid)
            ->where('is_read', 0)
            ->count();
        $this->success('', ['count' => $unread]);
    }

    public function read(): void
    {
        $id = (int)$this->request->param('id', 0);
        if ($id <= 0) {
            $this->error(__('Parameter error'));
        }
        $row = BackendNotifyModel::where('id', $id)
            ->where('receiver_type', BackendNotifyPushService::RECEIVER_MERCHANT)
            ->where('receiver_id', (int)$this->auth->id)
            ->find();
        if (!$row) {
            $this->error(__('No results were found'));
        }
        $row->is_read   = 1;
        $row->read_time = time();
        $row->save();
        $this->success(__('Update successful'));
    }

    public function readAll(): void
    {
        $now = time();
        BackendNotifyModel::where('receiver_type', BackendNotifyPushService::RECEIVER_MERCHANT)
            ->where('receiver_id', (int)$this->auth->id)
            ->where('is_read', 0)
            ->update(['is_read' => 1, 'read_time' => $now]);
        $this->success(__('Update successful'));
    }
}
