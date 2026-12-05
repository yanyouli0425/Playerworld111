<?php

namespace app\merchant\controller\customerService;

use Throwable;
use app\merchant\controller\Backend;
use app\common\model\ClubChatAssistant as ChatAssistantModel;

/**
 * 俱乐部聊天 QA 助手（商家，仅本俱乐部主账号）
 */
class ChatAssistant extends Backend
{
    protected object $model;

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new ChatAssistantModel();
    }

    private function ownerId(): int
    {
        $currentMerchant = $this->auth->getMerchant();
        $currentMerchantId = (int)$this->auth->id;

        return (int)($currentMerchant->account_type === 'main'
            ? $currentMerchantId
            : ($currentMerchant->club_id ?? $currentMerchantId));
    }

    /**
     * 列表（含 pending/reject）
     * @throws Throwable
     */
    public function index(): void
    {
        $ownerId = $this->ownerId();
        $kw = trim((string)$this->request->param('quickSearch', ''));
        try {
            $query = $this->model
                ->where('owner_type', 'merchant')
                ->where('owner_id', $ownerId);
            if ($kw !== '') {
                $query->whereLike('question', '%' . addcslashes($kw, '%_\\') . '%');
            }
            $list = $query->order(['weigh' => 'desc', 'id' => 'asc'])
                ->select()
                ->toArray();
        } catch (Throwable $e) {
            $this->error('获取列表失败');
            return;
        }
        $this->success('', ['list' => $list, 'total' => count($list)]);
    }

    /**
     * 新增（提交后待审核；status 默认可用 enable，C 端仍以审核通过为准）
     * @throws Throwable
     */
    public function add(): void
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }
        $ownerId = $this->ownerId();
        $data = $this->request->only(['question', 'answer', 'weigh', 'status'], 'post');
        $q = trim((string)($data['question'] ?? ''));
        $a = trim((string)($data['answer'] ?? ''));
        if ($q === '' || $a === '') {
            $this->error('问题与答案不能为空');
        }
        if (mb_strlen($q, 'UTF-8') > 200) {
            $this->error('问题不能超过200字');
        }

        $status = trim((string)($data['status'] ?? 'enable'));
        if (!in_array($status, ['enable', 'disable'], true)) {
            $status = 'enable';
        }

        // 机审（问题/答案文本）：违规拦截，疑似转后台人工
        $auditStatus = 'pending';
        $moderation = new \app\common\service\ContentModerationService();
        if ($moderation->isEnabled()) {
            try {
                $auditStatus = $moderation->auditStatusOrThrow([$q, $a]);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
            }
        }

        $row = [
            'owner_type'   => 'merchant',
            'owner_id'     => $ownerId,
            'question'     => $q,
            'answer'       => $a,
            'weigh'        => (int)($data['weigh'] ?? 0),
            'status'       => $status,
            'audit_status' => $auditStatus,
            'audit_remark' => '',
            'audit_time'   => 0,
        ];
        try {
            $m = $this->model->create($row);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }
        $this->success($auditStatus === 'pass' ? '提交成功' : '提交成功，等待平台审核', ['row' => $m]);
    }

    /**
     * 编辑：俱乐部可改启用/禁用；改问题或答案则重新待审核；不接受客户端篡改审核字段
     * @throws Throwable
     */
    public function edit(): void
    {
        $ownerId = $this->ownerId();
        $id = (int)$this->request->param('id', 0);
        if ($id <= 0) {
            $this->error('参数错误');
        }
        $row = $this->model
            ->where('id', $id)
            ->where('owner_type', 'merchant')
            ->where('owner_id', $ownerId)
            ->find();
        if (!$row) {
            $this->error('记录不存在');
        }

        if (!$this->request->isPost()) {
            $this->success('', ['row' => $row]);
            return;
        }

        $data = $this->request->only(['question', 'answer', 'weigh', 'status'], 'post');
        $oldQuestion = trim((string)$row->question);
        $oldAnswer = trim((string)$row->answer);
        $q = trim((string)($data['question'] ?? $row->question));
        $a = trim((string)($data['answer'] ?? $row->answer));
        if ($q === '' || $a === '') {
            $this->error('问题与答案不能为空');
        }
        if (mb_strlen($q, 'UTF-8') > 200) {
            $this->error('问题不能超过200字');
        }

        $status = trim((string)($data['status'] ?? $row->status));
        if (!in_array($status, ['enable', 'disable'], true)) {
            $status = (string)$row->status;
        }

        $contentChanged = ($q !== $oldQuestion || $a !== $oldAnswer);

        $row->question = $q;
        $row->answer = $a;
        $row->weigh = (int)($data['weigh'] ?? $row->weigh);
        $row->status = $status;
        $auditStatus = (string)$row->audit_status;
        if ($contentChanged) {
            $auditStatus = 'pending';
            // 机审（问题/答案文本）：违规拦截，疑似转后台人工
            $moderation = new \app\common\service\ContentModerationService();
            if ($moderation->isEnabled()) {
                try {
                    $auditStatus = $moderation->auditStatusOrThrow([$q, $a]);
                } catch (Throwable $e) {
                    $this->error($e->getMessage());
                }
            }
            $row->audit_status = $auditStatus;
            $row->audit_remark = '';
            $row->audit_time = 0;
        }
        try {
            $row->save();
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }
        $this->success($contentChanged ? ($auditStatus === 'pass' ? '已保存' : '已保存并重新提交审核') : '已保存', ['row' => $row]);
    }

    /**
     * 删除
     * @throws Throwable
     */
    public function del(): void
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }
        $ownerId = $this->ownerId();
        $ids = $this->request->param('ids/a', []);
        if (empty($ids)) {
            $this->error('请选择要删除的记录');
        }
        $count = $this->model
            ->whereIn('id', $ids)
            ->where('owner_type', 'merchant')
            ->where('owner_id', $ownerId)
            ->delete();
        if ($count) {
            $this->success('删除成功');
        }
        $this->error('未删除任何记录');
    }
}
