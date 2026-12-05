<?php

namespace app\admin\controller\customerService;

use Throwable;
use app\common\controller\Backend;
use app\common\model\ClubChatAssistant as ChatAssistantModel;
use app\admin\validate\customerService\ChatAssistant as ChatAssistantValidate;

/**
 * 俱乐部聊天 QA 助手（平台 + 商家）
 */
class ChatAssistant extends Backend
{
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['question'];

    protected array|string $defaultSortField = 'weigh,desc';

    protected bool $modelValidate = false;

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new ChatAssistantModel();
    }

    /**
     * 列表（商家类展示俱乐部名称）
     * @throws Throwable
     */
    public function index(): void
    {
        if ($this->request->param('select')) {
            $this->select();
        }

        list($where, $alias, $limit, $order) = $this->queryBuilder();
        $modelTable = strtolower($this->model->getTable());
        $a = $alias[$modelTable];

        $res = $this->model
            ->alias($alias)
            ->leftJoin('site_merchant m', "{$a}.owner_type = 'merchant' AND {$a}.owner_id = m.id AND m.account_type = 'main'")
            ->field("{$a}.*, IFNULL(m.club_name,'') AS club_name")
            ->where($where)
            ->order($order ?: [$a . '.weigh' => 'desc', $a . '.id' => 'asc'])
            ->paginate($limit);

        $this->success('', [
            'list'   => $res->items(),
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
        if (!$this->request->isPost()) {
            $this->error(__('Parameter error'));
        }
        $data = $this->request->post();
        if (!$data) {
            $this->error(__('Parameter %s can not be empty', ['']));
        }
        $data = $this->excludeFields($data);

        try {
            (new ChatAssistantValidate())->scene('add')->check($data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $now = time();
        if (($data['owner_type'] ?? '') === 'platform') {
            $data['owner_id'] = 0;
            $data['audit_status'] = 'pass';
            $data['audit_time'] = $now;
        } else {
            $data['owner_id'] = (int)($data['owner_id'] ?? 0);
            if ($data['owner_id'] <= 0) {
                $this->error('商家类型须选择俱乐部主账号');
            }
            $data['audit_status'] = $data['audit_status'] ?? 'pending';
            if (($data['audit_status'] ?? '') === 'pass') {
                $data['audit_time'] = $now;
            } else {
                $data['audit_time'] = 0;
            }
        }

        $data['weigh'] = (int)($data['weigh'] ?? 0);
        $data['status'] = $data['status'] ?? 'enable';
        $data['audit_remark'] = (string)($data['audit_remark'] ?? '');

        try {
            ChatAssistantModel::create($data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Added successfully'));
    }

    /**
     * 编辑
     * @throws Throwable
     */
    public function edit(): void
    {
        $pk = $this->model->getPk();
        $id = (int)$this->request->param($pk, 0);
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
            $data[$pk] = $id;

            try {
                (new ChatAssistantValidate())->scene('edit')->check($data);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
            }

            $now = time();
            if (($data['owner_type'] ?? $row->owner_type) === 'platform') {
                $data['owner_id'] = 0;
                $data['audit_status'] = 'pass';
                $data['audit_time'] = $now;
            } else {
                $data['owner_id'] = (int)($data['owner_id'] ?? $row->owner_id);
                if ($data['owner_id'] <= 0) {
                    $this->error('商家类型须选择俱乐部主账号');
                }
                $as = $data['audit_status'] ?? $row->audit_status;
                $data['audit_status'] = $as;
                $data['audit_time'] = ($as === 'pass') ? $now : 0;
            }

            $data['weigh'] = (int)($data['weigh'] ?? $row->weigh);
            $data['audit_remark'] = (string)($data['audit_remark'] ?? $row->audit_remark);

            try {
                $row->save($data);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
            }
            $this->success(__('Update successful'));
        }

        $this->success('', ['row' => $row]);
    }

    /**
     * 审核（仅商家条目）
     * @throws Throwable
     */
    public function audit(): void
    {
        if (!$this->request->isPost()) {
            $this->error(__('Invalid parameters'));
        }
        $id = (int)$this->request->post('id', 0);
        $row = $this->model->find($id);
        if (!$row || $row->owner_type !== 'merchant') {
            $this->error(__('Record not found'));
        }
        $data = $this->request->only(['audit_status', 'audit_remark'], 'post');
        try {
            (new ChatAssistantValidate())->scene('audit')->check($data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $as = (string)$data['audit_status'];
        if (!in_array($as, ['pass', 'reject', 'pending'], true)) {
            $this->error('审核状态无效');
        }
        $row->audit_status = $as;
        $row->audit_remark = (string)($data['audit_remark'] ?? '');
        $row->audit_time = ($as === 'pass') ? time() : 0;
        try {
            $row->save();
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Update successful'));
    }
}
