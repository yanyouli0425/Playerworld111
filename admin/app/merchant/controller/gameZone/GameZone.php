<?php

namespace app\merchant\controller\gameZone;

use Throwable;
use app\merchant\controller\Backend;
use app\admin\model\gameZone\GameZone as GameZoneModel;

/**
 * 玩法专区管理（商家端）
 */
class GameZone extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var GameZoneModel
     */
    protected object $model;

    /**
     * 仅当前商家数据（主账号 id / 子账号所属 club_id），不按权限组跨商家查看
     */
    protected bool|string|int $dataLimit = true;

    protected string $dataLimitField = 'merchant_id';

    protected array|string $preExcludeFields = ['create_time', 'update_time', 'view_count', 'order_count', 'audit_status', 'audit_remark', 'audit_time', 'is_admin_top'];

    protected array|string $quickSearchField = ['title', 'description'];

    protected array|string $defaultSortField = 'create_time,desc';

    protected array $withJoinTable = ['category', 'gameCategory', 'game'];

    protected array $relationVisibleFieldList = [
        'category' => ['id', 'name'],
        'gameCategory' => ['id', 'name'],
        'game' => ['id', 'name'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new GameZoneModel();
    }

    /**
     * 数据权限：仅当前俱乐部商家 ID（与 add/edit 中 merchant_id 规则一致）
     * 不因「超管」权限（rules 含 *）放开数据范围，否则列表会看到全部商家的玩法
     *
     * @return int[]
     */
    protected function getDataLimitMerchantIds(): array
    {
        if (!$this->dataLimit) {
            return [];
        }
        $mid = $this->getEffectiveMerchantId();

        return [$mid > 0 ? $mid : -1];
    }

    /**
     * 主账号用自身 id，子账号用 club_id
     */
    protected function getEffectiveMerchantId(): int
    {
        $userInfo = $this->auth->getInfo();

        return ((int)($userInfo['club_id'] ?? 0)) > 0
            ? (int)$userInfo['club_id']
            : (int)($userInfo['id'] ?? 0);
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
        $res = $this->model
            ->withJoin($this->withJoinTable, $this->withJoinType)
            ->alias($alias)
            ->where($where)
            ->order($order)
            ->visible($this->relationVisibleFieldList)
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
        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            // 处理images（JSON数组）
            if (isset($data['images']) && is_array($data['images'])) {
                $data['images'] = json_encode($data['images'], JSON_UNESCAPED_UNICODE);
            }

            $data = $this->excludeFields($data);

            $merchantId = $this->getEffectiveMerchantId();
            if ($merchantId <= 0) {
                $this->error('商家ID不能为空');
            }
            $data['merchant_id'] = $merchantId;

            // 富文本字段不过滤HTML
            $data['detail'] = $this->request->post('detail', '', null);

            // 商家端发布默认为草稿状态，待审核
            $data['merchant_status'] = $data['merchant_status'] ?? 'draft';
            // 机审（标题/描述/富文本 + 图片）：违规拦截，疑似转后台人工
            $data['audit_status'] = 'pending';
            $moderation = new \app\common\service\ContentModerationService();
            if ($moderation->isEnabled()) {
                try {
                    $data['audit_status'] = $moderation->auditStatusOrThrow(
                        $this->collectModerationTexts($data),
                        $this->collectModerationImages($data)
                    );
                } catch (Throwable $e) {
                    $this->error($e->getMessage());
                }
            }
            $data['status'] = 'enable';
            $data['view_count'] = 0;
            $data['order_count'] = 0;
            $data['is_admin_top'] = 0;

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
     * 编辑
     * @throws Throwable
     */
    public function edit(): void
    {
        $pk  = $this->model->getPk();
        $id  = $this->request->param($pk);
        $merchantId = $this->getEffectiveMerchantId();
        $row = $this->model->where($pk, $id)->where('merchant_id', $merchantId)->find();
        if (!$row) {
            $this->error(__('Record not found'));
        }

        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            $merchantId = $this->getEffectiveMerchantId();
            if ($merchantId <= 0) {
                $this->error('商家ID不能为空');
            }

            // 处理images（JSON数组）
            if (isset($data['images']) && is_array($data['images'])) {
                $data['images'] = json_encode($data['images'], JSON_UNESCAPED_UNICODE);
            }

            $data = $this->excludeFields($data);
            $data['merchant_id'] = $merchantId;

            // 富文本字段不过滤HTML
            $data['detail'] = $this->request->post('detail', '', null);

            // 商家端不能修改审核状态，如果审核通过后修改，需要重新审核
            if (($row->audit_status ?? 'pending') === 'pass') {
                $data['audit_status'] = 'pending';
            }

            // 机审（标题/描述/富文本 + 图片）：违规拦截，疑似转后台人工
            $moderation = new \app\common\service\ContentModerationService();
            if ($moderation->isEnabled()) {
                try {
                    $data['audit_status'] = $moderation->auditStatusOrThrow(
                        $this->collectModerationTexts($data),
                        $this->collectModerationImages($data)
                    );
                } catch (Throwable $e) {
                    $this->error($e->getMessage());
                }
            }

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

        $this->success('', [
            'row' => $row
        ]);
    }

    /**
     * 收集待机审的文本字段（标题/描述/富文本详情）
     */
    private function collectModerationTexts(array $data): array
    {
        return array_values(array_filter([
            (string)($data['title'] ?? ''),
            (string)($data['description'] ?? ''),
            trim(strip_tags((string)($data['detail'] ?? ''))),
        ], fn($v) => trim($v) !== ''));
    }

    /**
     * 收集待机审的图片URL（封面/图集）
     */
    private function collectModerationImages(array $data): array
    {
        $images = [];
        if (!empty($data['cover'])) {
            $images[] = (string)$data['cover'];
        }
        if (!empty($data['images'])) {
            $decoded = is_array($data['images']) ? $data['images'] : json_decode((string)$data['images'], true);
            if (is_array($decoded)) {
                $images = array_merge($images, $decoded);
            }
        }
        return array_values(array_filter($images, fn($v) => is_string($v) && trim($v) !== ''));
    }

    /**
     * 上下架（商家端操作）
     * @throws Throwable
     */
    public function toggleStatus(): void
    {
        if ($this->request->isPost()) {
            $id = $this->request->post('id', 0);
            $status = $this->request->post('status', '');

            if (empty($id)) {
                $this->error('请选择要操作的记录');
            }
            if (!in_array($status, ['online', 'offline'])) {
                $this->error('状态参数错误');
            }

            $merchantId = $this->getEffectiveMerchantId();
            $row = $this->model->where('id', $id)->where('merchant_id', $merchantId)->find();
            if (!$row) {
                $this->error('记录不存在');
            }

            // 只有审核通过的才能上架
            if ($status === 'online' && ($row->audit_status ?? 'pending') !== 'pass') {
                $this->error('只有审核通过的玩法专区才能上架');
            }

            $row->merchant_status = $status;
            $result = $row->save();

            if ($result !== false) {
                $this->success('操作成功');
            } else {
                $this->error('操作失败');
            }
        }

        $this->error(__('Parameter error'));
    }
}
