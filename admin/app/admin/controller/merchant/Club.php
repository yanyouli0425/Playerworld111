<?php

namespace app\admin\controller\merchant;

use app\common\controller\Backend;
use app\admin\model\merchant\Club as ClubModel;
use app\common\service\MerchantClubService;
use app\common\service\HomeFeatureService;
use Throwable;

/**
 * 俱乐部(商家)入驻管理
 */
class Club extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var ClubModel
     */
    protected object $model;

    protected MerchantClubService $merchantClubService;

    protected array|string $preExcludeFields = ['createtime', 'updatetime', 'tag_ids', 'tag_names', 'account_type', 'club_id'];

    protected array|string $quickSearchField = ['club_name', 'leader_name', 'leader_mobile', 'username'];

    protected array|string $defaultSortField = 'createtime,desc';

    protected array $withJoinTable = ['user'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'mobile'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new ClubModel();
        $this->merchantClubService = new MerchantClubService();
    }

    /**
     * 查看（只展示主账号=俱乐部）
     * @throws Throwable
     */
    public function index(): void
    {
        if ($this->request->param('select')) {
            $this->select();
        }

        list($where, $alias, $limit, $order) = $this->queryBuilder();
        $where[] = [$alias[strtolower($this->model->getTable())] . '.account_type', '=', 'main'];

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
     * 添加（支持标签关联）
     * @throws Throwable
     */
    public function add(): void
    {
        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            $tagIds = $data['tag_ids'] ?? [];
            if (!is_array($tagIds)) {
                $tagIds = [];
            }

            $data = $this->excludeFields($data);
            // 强制主账号=俱乐部
            $data['account_type'] = 'main';
            $data['club_id'] = 0;
            $this->normalizePlatformCommissionRate($data);
            $this->normalizeClubCommissionRates($data);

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
                $merchantId = intval($this->model->id);
                $this->merchantClubService->syncMerchantTags($merchantId, $tagIds);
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
     * 编辑（支持标签关联）
     * @throws Throwable
     */
    public function edit(): void
    {
        $pk  = $this->model->getPk();
        $id  = $this->request->param($pk);
        $row = $this->model->where($pk, $id)->where('account_type', 'main')->find();
        if (!$row) {
            $this->error(__('Record not found'));
        }

        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            $tagIds = $data['tag_ids'] ?? [];
            if (!is_array($tagIds)) {
                $tagIds = [];
            }

            $data = $this->excludeFields($data);
            // 强制主账号=俱乐部
            $data['account_type'] = 'main';
            $data['club_id'] = 0;
            $this->normalizePlatformCommissionRate($data);
            $this->normalizeClubCommissionRates($data);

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
                $this->merchantClubService->syncMerchantTags(intval($row[$pk]), $tagIds);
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

        $this->success('', [
            'row' => $row
        ]);
    }

    /**
     * 设置/取消"新店开业"(最多3个)
     * @throws Throwable
     */
    public function setNewStore(): void
    {
        $id    = (int)$this->request->param('id', 0);
        $value = (int)$this->request->param('value', 0);
        if ($id <= 0) {
            $this->error('俱乐部ID不能为空');
        }

        try {
            (new HomeFeatureService())->toggleClubFlag($id, 'is_new_store', $value);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success(__('Update successful'));
    }

    /**
     * 设置/取消"首页俱乐部"(最多4个)
     * @throws Throwable
     */
    public function setHomeClub(): void
    {
        $id    = (int)$this->request->param('id', 0);
        $value = (int)$this->request->param('value', 0);
        if ($id <= 0) {
            $this->error('俱乐部ID不能为空');
        }

        try {
            (new HomeFeatureService())->toggleClubFlag($id, 'is_home_club', $value);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success(__('Update successful'));
    }

    /**
     * 审核通过
     * @throws Throwable
     */
    public function auditPass(): void
    {
        if ($this->request->isPost()) {
            $ids = $this->request->post('ids', '');
            if (empty($ids)) {
                $this->error('请选择要审核的记录');
            }
            $ids = explode(',', $ids);

            try {
                $this->merchantClubService->auditPass($ids);
            } catch (Throwable $e) {
                $this->error('审核失败：' . $e->getMessage());
            }

            $this->success('审核成功');
        }
    }

    /**
     * 平台抽成比例：空转为 null，便于使用统一配置
     */
    protected function normalizePlatformCommissionRate(array &$data): void
    {
        if (!array_key_exists('platform_commission_rate', $data)) {
            return;
        }
        $v = $data['platform_commission_rate'];
        if ($v === '' || $v === null) {
            $data['platform_commission_rate'] = null;
        }
    }

    /**
     * 玩法订单抽成、陪玩订单抽成：空转为 null，便于使用平台默认
     */
    protected function normalizeClubCommissionRates(array &$data): void
    {
        foreach (['game_zone_commission_rate', 'accompany_commission_rate'] as $key) {
            if (!array_key_exists($key, $data)) {
                continue;
            }
            $v = $data[$key];
            if ($v === '' || $v === null) {
                $data[$key] = null;
            }
        }
    }

    /**
     * 审核拒绝
     * @throws Throwable
     */
    public function auditReject(): void
    {
        if ($this->request->isPost()) {
            $ids = $this->request->post('ids', '');
            $auditRemark = $this->request->post('audit_remark', '');

            if (empty($ids)) {
                $this->error('请选择要审核的记录');
            }
            if (empty($auditRemark)) {
                $this->error('请填写审核备注');
            }

            $ids = explode(',', $ids);

            try {
                $this->merchantClubService->auditReject($ids, (string)$auditRemark);
            } catch (Throwable $e) {
                $this->error('审核失败：' . $e->getMessage());
            }

            $this->success('审核成功');
        }
    }

    /**
     * 获取保证金信息（用于管理保证金弹窗）
     * @throws Throwable
     */
    public function getDepositInfo(): void
    {
        $id = (int)$this->request->param('id', 0);
        if ($id <= 0) {
            $this->error('俱乐部ID不能为空');
        }

        $row = $this->model->find($id);
        if (!$row) {
            $this->error('俱乐部信息不存在');
        }

        $currentDeposit = (float)($row->deposit ?? 0);
        $requiredAmount = (float)get_sys_config('deposit_club_amount', 'deposit', false, 0);
        $depositStatus = $row->deposit_status ?? 'unpaid';

        $this->success('', [
            'current_deposit' => $currentDeposit,
            'required_amount' => $requiredAmount,
            'deposit_status' => $depositStatus,
        ]);
    }

    /**
     * 管理保证金（增加或减少）
     * @throws Throwable
     */
    public function manageDeposit(): void
    {
        $id = (int)$this->request->post('id', 0);
        $amount = (float)$this->request->post('amount', 0);
        $memo = trim($this->request->post('memo', ''));

        if ($id <= 0) {
            $this->error('俱乐部ID不能为空');
        }

        if ($amount == 0) {
            $this->error('变动金额不能为0');
        }

        if (empty($memo)) {
            $this->error('备注不能为空');
        }

        $row = $this->model->find($id);
        if (!$row) {
            $this->error('俱乐部信息不存在');
        }

        try {
            $incomeService = new \app\common\service\IncomeService();
            $result = $incomeService->manageDeposit('club', $id, $amount, $memo);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $actionText = $amount > 0 ? '增加' : '扣除';
        $this->success($actionText . '保证金成功', $result);
    }
}

