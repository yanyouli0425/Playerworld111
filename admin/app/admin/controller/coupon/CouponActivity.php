<?php

namespace app\admin\controller\coupon;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\coupon\CouponActivity as CouponActivityModel;
use app\admin\validate\coupon\CouponActivity as CouponActivityValidate;
use app\common\service\CouponService;
use think\facade\Db;

/**
 * 优惠券活动管理
 */
class CouponActivity extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var CouponActivityModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['title'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new CouponActivityModel();
    }

    /**
     * 添加
     * @throws Throwable
     */
    public function add(): void
    {
        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$this->modelValidate) {
                $this->model->validateFail();
            }
            $result = false;
            Db::startTrans();
            try {
                // 处理活动详情（优惠券关联）
                $couponDetails = $data['coupon_details'] ?? [];
                unset($data['coupon_details']);

                // 模型验证
                $validate = new CouponActivityValidate();
                $validate->scene('add')->failException(true)->check($data);

                // 保存活动
                $result = $this->model->save($data);
                if ($result && !empty($couponDetails)) {
                    // 保存活动详情
                    $activityId = $this->model->id;
                    $detailData = [];
                    foreach ($couponDetails as $detail) {
                        $detailData[] = [
                            'activity_id' => $activityId,
                            'coupon_id'   => $detail['coupon_id'] ?? 0,
                            'quantity'    => $detail['quantity'] ?? 1,
                        ];
                    }
                    if (!empty($detailData)) {
                        Db::name('site_coupon_activity_detail')->insertAll($detailData);
                    }
                }
                Db::commit();

                if ($result) {
                    $this->dispatchImmediateIfNeeded((int)$this->model->id);
                }
            } catch (Throwable $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }
            $result ? $this->success(__('Added successfully')) : $this->error(__('No rows were added'));
        }
        $this->error(__('Parameter error'));
    }

    /**
     * 编辑
     * @throws Throwable
     */
    public function edit(): void
    {
        $pk = $this->model->getPk();
        $id = $this->request->param($pk);
        if (!$id) {
            $this->error(__('Parameter error'));
        }
        $row = $this->model->with(['details.coupon'])->find($id);
        if (!$row) {
            $this->error(__('Record not found'));
        }
        
        // 格式化 details 数据，方便前端使用
        if (!empty($row->details)) {
            $couponDetails = [];
            foreach ($row->details as $detail) {
                if ($detail->coupon) {
                    $couponDetails[] = [
                        'coupon_id'   => $detail->coupon_id,
                        'coupon_name' => $detail->coupon->title,
                        'quantity'    => $detail->quantity,
                    ];
                }
            }
            // 将格式化后的数据赋值给 row，或者作为额外字段返回
            // 这里为了配合前端逻辑，我们直接覆盖 details 或者新增字段
            // 假设前端使用的是 row.coupon_details
            $row->coupon_details = $couponDetails;
        }

        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$this->modelValidate) {
                $this->model->validateFail();
            }
            $result = false;
            Db::startTrans();
            try {
                // 处理活动详情（优惠券关联）
                $couponDetails = $data['coupon_details'] ?? [];
                unset($data['coupon_details']);

                // 模型验证
                $validate = new CouponActivityValidate();
                $validate->scene('edit')->failException(true)->check($data);

                // 更新活动
                $result = $this->model->where($this->model->getPk(), $id)->update($data);
                if ($result && isset($couponDetails)) {
                    // 删除旧的活动详情
                    Db::name('site_coupon_activity_detail')->where('activity_id', $id)->delete();
                    // 保存新的活动详情
                    if (!empty($couponDetails)) {
                        $detailData = [];
                        foreach ($couponDetails as $detail) {
                            $detailData[] = [
                                'activity_id' => $id,
                                'coupon_id'   => $detail['coupon_id'] ?? 0,
                                'quantity'    => $detail['quantity'] ?? 1,
                            ];
                        }
                        if (!empty($detailData)) {
                            Db::name('site_coupon_activity_detail')->insertAll($detailData);
                        }
                    }
                }
                Db::commit();

                if ($result) {
                    $this->dispatchImmediateIfNeeded((int)$id);
                }
            } catch (Throwable $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }
            $result ? $this->success(__('Update successful')) : $this->error(__('No rows updated'));
        }

        $this->success('', [
            'row' => $row
        ]);
    }

    /**
     * 详情
     * @throws Throwable
     */
    public function index(): void
    {
        if ($this->request->isAjax()) {
            if ($this->request->get('select')) {
                $id = $this->request->get('id');
                $data = $this->model->with(['details.coupon'])->find($id);
                if ($data) {
                    $this->success('', ['item' => $data]);
                }
            }
        }
        parent::index();
    }

    /**
     * 一次性活动（全员/固定VIP）创建或启用后立即发放
     */
    private function dispatchImmediateIfNeeded(int $activityId): void
    {
        $activity = $this->model->find($activityId);
        if (!$activity) {
            return;
        }

        if ($activity->status !== 'enable') {
            return;
        }

        if (!in_array($activity->type, ['all_user_once', 'fixed_vip_once'], true)) {
            return;
        }

        try {
            (new CouponService())->dispatchImmediateActivity($activityId);
        } catch (Throwable $e) {
            // 立即发放失败不回滚活动配置
        }
    }
}
