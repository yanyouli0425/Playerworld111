<?php

namespace app\merchant\controller\customerService;

use Throwable;
use app\merchant\controller\Backend;
use app\common\model\QuickReply as QuickReplyModel;

/**
 * 商家客服快捷回复管理
 */
class QuickReply extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var QuickReplyModel
     */
    protected object $model;

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new QuickReplyModel();
    }

    /**
     * 获取当前商家的快捷回复列表
     * @return void
     * @throws Throwable
     */
    public function index(): void
    {
        $currentMerchant = $this->auth->getMerchant();
        $currentMerchantId = (int)$this->auth->id;
        // 主账号用自身ID，子账号用所属主账号ID（club_id）
        $ownerId = (int)($currentMerchant->account_type === 'main'
            ? $currentMerchantId
            : ($currentMerchant->club_id ?? $currentMerchantId));

        try {
            $list = $this->model
                ->where('owner_type', 'merchant')
                ->where('owner_id', $ownerId)
                ->where('scene', 'customer_service')
                ->where('status', 'enable')
                ->order(['weigh' => 'desc', 'id' => 'desc'])
                ->select()
                ->toArray();
        } catch (Throwable $e) {
            $this->error('获取快捷回复失败');
            return;
        }

        $this->success('', ['list' => $list]);
    }

    /**
     * 新增快捷回复
     * @return void
     * @throws Throwable
     */
    public function add(): void
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }

        $currentMerchant = $this->auth->getMerchant();
        $currentMerchantId = (int)$this->auth->id;
        $ownerId = (int)($currentMerchant->account_type === 'main'
            ? $currentMerchantId
            : ($currentMerchant->club_id ?? $currentMerchantId));
        $data = $this->request->only(['content', 'status', 'weigh'], 'post');

        if (empty($data['content'])) {
            $this->error('快捷回复内容不能为空');
        }

        $data['owner_type'] = 'merchant';
        $data['owner_id'] = $ownerId;
        $data['scene'] = 'customer_service';
        $data['status'] = $data['status'] ?? 'enable';
        $data['weigh'] = (int)($data['weigh'] ?? 0);

        // 机审（快捷回复文本）：命中风险拦截
        $moderation = new \app\common\service\ContentModerationService();
        if ($moderation->isEnabled()) {
            try {
                $moderation->assertPassOrThrow([(string)$data['content']]);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
            }
        }

        try {
            $row = $this->model->create($data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }

        $this->success('添加成功', ['row' => $row]);
    }

    /**
     * 编辑快捷回复
     * @return void
     * @throws Throwable
     */
    public function edit(): void
    {
        $currentMerchant = $this->auth->getMerchant();
        $currentMerchantId = (int)$this->auth->id;
        $ownerId = (int)($currentMerchant->account_type === 'main'
            ? $currentMerchantId
            : ($currentMerchant->club_id ?? $currentMerchantId));
        $id = (int)$this->request->param('id', 0);
        if ($id <= 0) {
            $this->error('参数错误');
        }

        $row = $this->model
            ->where('id', $id)
            ->where('owner_type', 'merchant')
            ->where('owner_id', $ownerId)
            ->where('scene', 'customer_service')
            ->find();

        if (!$row) {
            $this->error('记录不存在');
        }

        if ($this->request->isPost()) {
            $data = $this->request->only(['content', 'status', 'weigh'], 'post');

            if (isset($data['content']) && $data['content'] === '') {
                $this->error('快捷回复内容不能为空');
            }

            // 机审（快捷回复文本）：命中风险拦截
            if (isset($data['content']) && $data['content'] !== '') {
                $moderation = new \app\common\service\ContentModerationService();
                if ($moderation->isEnabled()) {
                    try {
                        $moderation->assertPassOrThrow([(string)$data['content']]);
                    } catch (Throwable $e) {
                        $this->error($e->getMessage());
                    }
                }
            }

            try {
                $row->save($data);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
                return;
            }

            $this->success('编辑成功', ['row' => $row]);
            return;
        }

        $this->success('', ['row' => $row]);
    }

    /**
     * 删除快捷回复
     * @return void
     * @throws Throwable
     */
    public function del(): void
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }

        $currentMerchant = $this->auth->getMerchant();
        $currentMerchantId = (int)$this->auth->id;
        $ownerId = (int)($currentMerchant->account_type === 'main'
            ? $currentMerchantId
            : ($currentMerchant->club_id ?? $currentMerchantId));
        $ids = $this->request->param('ids/a', []);
        if (empty($ids)) {
            $this->error('参数错误');
        }

        try {
            $count = $this->model
                ->whereIn('id', $ids)
                ->where('owner_type', 'merchant')
                ->where('owner_id', $ownerId)
                ->where('scene', 'customer_service')
                ->delete();
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }

        if ($count) {
            $this->success('删除成功');
        } else {
            $this->error('未删除任何数据');
        }
    }
}

