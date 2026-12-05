<?php

namespace app\merchant\controller\activity;

use Throwable;
use think\facade\Db;
use app\merchant\controller\Backend;
use app\admin\model\activity\Activity as ActivityModel;
use app\admin\model\activity\ActivityReward;

/**
 * 俱乐部活动管理
 */
class Activity extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var ActivityModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time', 'is_drawn', 'draw_time', 'scope', 'merchant_id'];

    protected array|string $quickSearchField = ['title'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new ActivityModel();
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

        list($where, $alias, $limit, $order) = $this->queryBuilder();

        // 只显示当前俱乐部的活动
        $where[] = ['scope', '=', 'club'];
        $where[] = ['merchant_id', '=', $this->auth->id];

        $res = $this->model
            ->alias($alias)
            ->where($where)
            ->order($order)
            ->paginate($limit);

        // 获取每个活动的报名人数
        $list = [];
        foreach ($res->items() as $item) {
            $row = $item->toArray();
            $row['registration_count'] = \app\admin\model\activity\ActivityRegistration::where('activity_id', $row['id'])->count();
            $list[] = $row;
        }

        $this->success('', [
            'list'   => $list,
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

            $data = $this->excludeFields($data);

            // 富文本字段不过滤HTML
            $data['detail'] = $this->request->post('detail', '', null);

            // 俱乐部活动
            $data['scope'] = 'club';
            $data['merchant_id'] = $this->auth->id;
            // 俱乐部活动只能直接参与
            $data['participation_type'] = 'direct';
            $data['participation_tag_id'] = 0;
            $data['participation_view_count'] = 0;

            // 处理时间字段
            if (!empty($data['start_time']) && !is_numeric($data['start_time'])) {
                $data['start_time'] = strtotime($data['start_time']);
            }
            if (!empty($data['end_time']) && !is_numeric($data['end_time'])) {
                $data['end_time'] = strtotime($data['end_time']);
            }

            // 提取奖励数据
            $rewards = $data['rewards'] ?? [];
            unset($data['rewards']);

            // 机审（标题/富文本 + 图片）：命中风险拦截（活动无审核字段，提交即生效）
            $moderation = new \app\common\service\ContentModerationService();
            if ($moderation->isEnabled()) {
                try {
                    $moderation->assertPassOrThrow($this->collectActivityTexts($data), $this->collectActivityImages($data));
                } catch (Throwable $e) {
                    $this->error($e->getMessage());
                }
            }

            Db::startTrans();
            try {
                $result = $this->model->save($data);
                if ($result && !empty($rewards)) {
                    foreach ($rewards as $reward) {
                        $reward['activity_id'] = $this->model->id;
                        ActivityReward::create($reward);
                    }
                }
                Db::commit();
            } catch (Throwable $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }

            $this->success(__('Added successfully'));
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
        $row = $this->model->where($pk, $id)
            ->where('merchant_id', $this->auth->id)
            ->find();
        if (!$row) {
            $this->error(__('Record not found'));
        }

        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            $data = $this->excludeFields($data);

            // 富文本字段不过滤HTML
            $data['detail'] = $this->request->post('detail', '', null);

            // 处理时间字段
            if (!empty($data['start_time']) && !is_numeric($data['start_time'])) {
                $data['start_time'] = strtotime($data['start_time']);
            }
            if (!empty($data['end_time']) && !is_numeric($data['end_time'])) {
                $data['end_time'] = strtotime($data['end_time']);
            }

            // 提取奖励数据
            $rewards = $data['rewards'] ?? [];
            unset($data['rewards']);

            // 机审（标题/富文本 + 图片）：命中风险拦截（活动无审核字段，提交即生效）
            $moderation = new \app\common\service\ContentModerationService();
            if ($moderation->isEnabled()) {
                try {
                    $moderation->assertPassOrThrow($this->collectActivityTexts($data), $this->collectActivityImages($data));
                } catch (Throwable $e) {
                    $this->error($e->getMessage());
                }
            }

            Db::startTrans();
            try {
                $result = $row->save($data);
                if ($result !== false) {
                    // 删除旧奖励，重新添加
                    ActivityReward::where('activity_id', $id)->delete();
                    if (!empty($rewards)) {
                        foreach ($rewards as $reward) {
                            $reward['activity_id'] = $id;
                            unset($reward['id']);
                            ActivityReward::create($reward);
                        }
                    }
                }
                Db::commit();
            } catch (Throwable $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }

            $this->success(__('Update successful'));
        }

        // 获取奖励列表
        $row['rewards'] = ActivityReward::where('activity_id', $id)
            ->order('weigh', 'desc')
            ->select()
            ->toArray();

        $this->success('', ['row' => $row]);
    }

    /**
     * 收集活动待机审文本（标题/简介/富文本详情）
     */
    private function collectActivityTexts(array $data): array
    {
        return array_values(array_filter([
            (string)($data['title'] ?? ''),
            (string)($data['intro'] ?? ''),
            (string)($data['description'] ?? ''),
            trim(strip_tags((string)($data['detail'] ?? ''))),
        ], fn($v) => trim($v) !== ''));
    }

    /**
     * 收集活动待机审图片（封面/图片/图集）
     */
    private function collectActivityImages(array $data): array
    {
        $images = [];
        foreach (['image', 'cover'] as $k) {
            if (!empty($data[$k])) {
                $images[] = (string)$data[$k];
            }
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
     * 删除
     * @throws Throwable
     */
    public function del(): void
    {
        $ids = $this->request->param('ids', []);
        if (empty($ids)) {
            $this->error(__('Parameter error'));
        }

        $count = $this->model->where('id', 'in', $ids)
            ->where('merchant_id', $this->auth->id)
            ->delete();

        if ($count) {
            // 删除关联的奖励
            ActivityReward::where('activity_id', 'in', $ids)->delete();
            $this->success(__('Deleted successfully'));
        }

        $this->error(__('No rows were deleted'));
    }

    /**
     * 获取活动报名列表
     * @throws Throwable
     */
    public function getRegistrationList(): void
    {
        $activityId = $this->request->param('activity_id', 0);
        $page = $this->request->param('page', 1);
        $limit = $this->request->param('limit', 10);

        if (!$activityId) {
            $this->error(__('Parameter error'));
        }

        // 验证活动归属
        $activity = $this->model->where('id', $activityId)
            ->where('merchant_id', $this->auth->id)
            ->find();
        if (!$activity) {
            $this->error(__('Record not found'));
        }

        $res = \app\admin\model\activity\ActivityRegistration::where('activity_id', $activityId)
            ->with(['user'])
            ->order('create_time', 'desc')
            ->paginate([
                'page' => $page,
                'list_rows' => $limit,
            ]);

        $list = [];
        foreach ($res->items() as $item) {
            $row = $item->toArray();
            $list[] = $row;
        }

        $this->success('', [
            'list' => $list,
            'total' => $res->total(),
        ]);
    }
}
