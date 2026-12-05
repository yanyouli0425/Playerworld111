<?php

namespace app\admin\controller\scoreMall;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\scoreMall\Order as OrderModel;
use app\common\service\ScoreMallService;

/**
 * 积分商城订单管理
 */
class Order extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var OrderModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['order_no', 'goods_name', 'receiver_name', 'receiver_mobile'];

    protected array|string $defaultSortField = 'id,desc';

    protected array $withJoinTable = ['user', 'goods', 'sku', 'expressCompany', 'address'];

    protected array $relationVisibleFieldList = [
        'user'          => ['id', 'nickname', 'mobile'],
        'goods'         => ['id', 'name', 'image'],
        'sku'           => ['id', 'spec_values'],
        'expressCompany' => ['id', 'name', 'code'],
        'address'       => ['id', 'receiver_name', 'receiver_mobile'],
    ];

    protected ScoreMallService $scoreMallService;

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new OrderModel();
        $this->scoreMallService = new ScoreMallService();
    }

    /**
     * 发货
     * @throws Throwable
     */
    public function ship(): void
    {
        $id = $this->request->param('id/d', 0);
        if (!$id) {
            $this->error(__('Parameter error'));
        }

        $data = $this->request->post();
        if (!$data) {
            $this->error(__('Parameter %s can not be empty', ['']));
        }

        $row = $this->model->find($id);
        if (!$row) {
            $this->error(__('Record not found'));
        }

        if ($row->order_status !== 'pending') {
            $this->error(__('Order status is incorrect, only pending orders can be shipped'));
            return;
        }

        if ($this->modelValidate) {
            try {
                $validate = str_replace("\\model\\", "\\validate\\", get_class($this->model));
                $validate = new $validate();
                $validate->scene('ship')->check($data);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
                return;
            }
        }

        $this->model->startTrans();
        try {
            $row->order_status = 'shipped';
            $row->express_company_id = $data['express_company_id'] ?? 0;
            $row->express_no = $data['express_no'] ?? '';
            $row->ship_time = time();
            $row->save();
            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            $this->error($e->getMessage());
            return;
        }

        $this->success(__('Update successful'));
    }

    /**
     * 取消订单
     * @throws Throwable
     */
    public function cancel(): void
    {
        $ids = $this->request->param('ids/a', []);
        if (!$ids) {
            $this->error(__('Parameter error'));
        }

        $count = 0;
        $this->model->startTrans();
        try {
            foreach ($ids as $id) {
                $row = $this->model->find($id);
                if (!$row) {
                    continue;
                }

                // 只能取消待支付运费和待发货状态的订单
                if ($row->order_status !== 'unpaid' && $row->order_status !== 'pending') {
                    continue;
                }

                $row->order_status = 'cancelled';
                $row->save();
                $count++;
            }
            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            $this->error($e->getMessage());
            return;
        }

        if ($count) {
            $this->success(__('Update successful'));
        } else {
            $this->error(__('No rows updated'));
        }
    }

    /**
     * 完成订单
     * @throws Throwable
     */
    public function complete(): void
    {
        $ids = $this->request->param('ids/a', []);
        if (!$ids) {
            $this->error(__('Parameter error'));
        }

        $count = 0;
        $this->model->startTrans();
        try {
            foreach ($ids as $id) {
                $row = $this->model->find($id);
                if (!$row) {
                    continue;
                }

                // 只能完成已发货状态的订单
                if ($row->order_status !== 'shipped') {
                    continue;
                }

                $row->order_status = 'completed';
                $row->complete_time = time();
                $row->save();
                $count++;
            }
            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            $this->error($e->getMessage());
            return;
        }

        if ($count) {
            $this->success(__('Update successful'));
        } else {
            $this->error(__('No rows updated'));
        }
    }

    /**
     * 同意退款
     * @throws Throwable
     */
    public function approveRefund(): void
    {
        $ids = $this->request->param('ids/a', []);
        if (!$ids) {
            $this->error(__('Parameter error'));
        }

        $remark = $this->request->param('remark', '');

        $count = 0;
        try {
            foreach ($ids as $id) {
                try {
                    $this->scoreMallService->processRefund($id, 'approve', $remark);
                    $count++;
                } catch (\Exception $e) {
                    // 单个订单处理失败，继续处理其他订单
                    continue;
                }
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        if ($count) {
            $this->success(__('Update successful'));
        } else {
            $this->error(__('No rows updated'));
        }
    }

    /**
     * 拒绝退款
     * @throws Throwable
     */
    public function rejectRefund(): void
    {
        $ids = $this->request->param('ids/a', []);
        if (!$ids) {
            $this->error(__('Parameter error'));
        }

        $remark = $this->request->param('remark', '');
        if (empty($remark)) {
            $this->error('拒绝原因不能为空');
        }

        $count = 0;
        try {
            foreach ($ids as $id) {
                try {
                    $this->scoreMallService->processRefund($id, 'reject', $remark);
                    $count++;
                } catch (\Exception $e) {
                    // 单个订单处理失败，继续处理其他订单
                    continue;
                }
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        if ($count) {
            $this->success(__('Update successful'));
        } else {
            $this->error(__('No rows updated'));
        }
    }
}
