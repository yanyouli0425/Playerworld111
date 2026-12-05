<?php

namespace app\admin\controller\user;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\UserTagWeightRule as UserTagWeightRuleModel;

/**
 * 全局权重规则配置管理（单条记录）
 */
class TagWeightRule extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var UserTagWeightRuleModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['update_time'];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new UserTagWeightRuleModel();
    }

    /**
     * 查看（仅返回单条记录）
     * @throws Throwable
     */
    public function index(): void
    {
        // 获取唯一的全局规则记录（ID=1）
        $rule = $this->model->find(1);
        
        if (!$rule) {
            // 如果不存在，创建默认规则
            $rule = $this->model;
            $rule->save([
                'time_decay_rate' => 0.95,
                'max_total_weight' => 200,
                'min_effect_count' => 2,
                'min_effect_weight' => 10,
            ]);
        }

        $this->success('', [
            'list'   => [$rule],
            'total'  => 1,
            'remark' => get_route_remark(),
        ]);
    }

    /**
     * 编辑
     * @throws Throwable
     */
    public function edit(): void
    {
        $id = $this->request->param('id', 1);
        if ($id != 1) {
            $this->error(__('Record not found'));
            return;
        }

        $row = $this->model->find($id);
        if (!$row) {
            $this->error(__('Record not found'));
            return;
        }

        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
                return;
            }

            // 仅保留允许编辑的字段
            $allowedFields = ['time_decay_rate', 'max_total_weight', 'min_effect_count', 'min_effect_weight'];
            $updateData = [];
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateData[$field] = $data[$field];
                }
            }

            $result = false;
            $this->model->startTrans();
            try {
                $result = $row->save($updateData);
                $this->model->commit();
            } catch (Throwable $e) {
                $this->model->rollback();
                $this->error($e->getMessage());
                return;
            }
            if ($result !== false) {
                $this->success(__('Update successful'));
            } else {
                $this->error(__('No rows updated'));
            }
            return;
        }

        $this->success('', [
            'row' => $row
        ]);
    }

    /**
     * 添加（禁止新增）
     * @throws Throwable
     */
    public function add(): void
    {
        $this->error(__('Global weight rule cannot be added'));
    }

    /**
     * 删除（禁止删除）
     * @throws Throwable
     */
    public function del(): void
    {
        $this->error(__('Global weight rule cannot be deleted'));
    }

    /**
     * 若需重写查看、编辑、删除等方法，请复制 @see \app\admin\library\traits\Backend 中对应的方法至此进行重写
     */
}
