<?php

namespace app\admin\controller\official;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\official\Info as InfoModel;
use app\admin\validate\official\Info as InfoValidate;

/**
 * 官网信息管理（单条记录 id=1）
 */
class Info extends Backend
{
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['company_name'];

    protected array|string $defaultSortField = 'id,asc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new InfoModel();
    }

    /**
     * 确保存在默认记录
     */
    private function ensureDefaultRow(): InfoModel
    {
        $row = $this->model->find(1);
        if (!$row) {
            InfoModel::create([
                'id' => 1,
                'company_name' => '',
                'company_address' => '',
                'after_sale_email' => '',
                'recruit_email' => '',
                'cooperate_email' => '',
                'record_number' => '',
                'status' => 'enable',
            ]);
            $row = $this->model->find(1);
        }
        return $row;
    }

    /**
     * 列表（仅一条）
     * @throws Throwable
     */
    public function index(): void
    {
        if ($this->request->param('select')) {
            $this->select();
        }

        $row = $this->ensureDefaultRow();
        $this->success('', [
            'list' => [$row->toArray()],
            'total' => 1,
            'remark' => get_route_remark(),
        ]);
    }

    public function add(): void
    {
        $this->error('官网信息为单条记录，不支持新增');
    }

    public function del(): void
    {
        $this->error('官网信息为单条记录，不支持删除');
    }

    /**
     * 编辑
     * @throws Throwable
     */
    public function edit(): void
    {
        $pk = $this->model->getPk();
        $id = (int)$this->request->param($pk, 1);
        if ($id !== 1) {
            $this->error('参数错误');
        }

        $row = $this->ensureDefaultRow();
        if (!$row) {
            $this->error(__('Record not found'));
        }

        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }
            $data = $this->excludeFields($data);
            unset($data['id']);

            $this->validate($data, InfoValidate::class . '.edit');

            try {
                $result = $row->save($data);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
            }

            $result !== false ? $this->success(__('Update successful')) : $this->error(__('No rows were updated'));
        }

        $this->success('', ['row' => $row]);
    }
}
