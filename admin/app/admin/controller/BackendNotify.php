<?php

declare(strict_types=1);

namespace app\admin\controller;

use Throwable;
use app\common\controller\Backend;
use app\common\model\BackendNotify as BackendNotifyModel;
use app\common\service\BackendNotifyPushService;

/**
 * 平台后台:订单/业务通知列表与已读
 */
class BackendNotify extends Backend
{
    protected array $noNeedPermission = ['index', 'history', 'unreadCount', 'read', 'readAll'];

    /**
     * 分页列表（顶部铃铛等无权限校验）
     */
    public function index(): void
    {
        $this->success('', $this->fetchPlatformNotifyList());
    }

    /**
     * 消息历史列表（与 index 数据一致,鉴权与 index 相同）
     */
    public function history(): void
    {
        $this->success('', $this->fetchPlatformNotifyList());
    }

    /**
     * @return array{list:mixed,total:int}
     */
    private function fetchPlatformNotifyList(): array
    {
        $page       = max(1, (int)$this->request->param('page', 1));
        $limit      = min(50, max(1, (int)$this->request->param('limit', 15)));
        $onlyUnread = (int)$this->request->param('only_unread', 0);

        $q = BackendNotifyModel::where('receiver_type', BackendNotifyPushService::RECEIVER_PLATFORM)
            ->where('receiver_id', $this->auth->id);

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
        $rid = $this->auth->id;
        $unread = BackendNotifyModel::where('receiver_type', BackendNotifyPushService::RECEIVER_PLATFORM)
            ->where('receiver_id', $rid)
            ->where('is_read', 0)
            ->count();
        $this->success('', ['count' => $unread]);
    }

    /**
     * 标记单条已读
     */
    public function read(): void
    {
        $id = (int)$this->request->param('id', 0);
        if ($id <= 0) {
            $this->error(__('Parameter error'));
        }
        $row = BackendNotifyModel::where('id', $id)
            ->where('receiver_type', BackendNotifyPushService::RECEIVER_PLATFORM)
            ->where('receiver_id', $this->auth->id)
            ->find();
        if (!$row) {
            $this->error(__('No results were found'));
        }
        $row->is_read   = 1;
        $row->read_time = time();
        $row->save();
        $this->success(__('Update successful'));
    }

    /**
     * 全部已读
     */
    public function readAll(): void
    {
        $now = time();
        BackendNotifyModel::where('receiver_type', BackendNotifyPushService::RECEIVER_PLATFORM)
            ->where('receiver_id', $this->auth->id)
            ->where('is_read', 0)
            ->update(['is_read' => 1, 'read_time' => $now]);
        $this->success(__('Update successful'));
    }
}
