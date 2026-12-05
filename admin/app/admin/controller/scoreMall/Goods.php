<?php

namespace app\admin\controller\scoreMall;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\scoreMall\Goods as GoodsModel;
use app\admin\service\ScoreMallGoodsService;

/**
 * 积分商城商品管理
 */
class Goods extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var GoodsModel
     */
    protected object $model; 

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['name'];

    protected array|string $defaultSortField = 'weigh,desc';

    protected array $withJoinTable = ['category'];

    protected array $relationVisibleFieldList = [
        'category' => ['id', 'name'],
    ];

    protected ScoreMallGoodsService $goodsService;

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new GoodsModel();
        $this->goodsService = new ScoreMallGoodsService();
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

            if ($this->modelValidate) {
                try {
                    $validate = str_replace("\\model\\", "\\validate\\", get_class($this->model));
                    $validate = new $validate();
                    $validate->scene('add')->check($data);
                } catch (Throwable $e) {
                    $this->error($e->getMessage());
                    return;
                }
            }

            $data = $this->excludeFields($data);

            // 富文本字段不过滤HTML
            $data['description'] = $this->request->post('description', '', null);

            try {
                $result = $this->goodsService->createGoods($data);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
                return;
            }
            if ($result !== false) {
                $this->success(__('Added successfully'));
            } else {
                $this->error(__('No rows were added'));
            }
            return;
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
        $row = $this->model->find($id);
        if (!$row) {
            $this->error(__('Record not found'));
        }

        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            if ($this->modelValidate) {
                try {
                    $validate = str_replace("\\model\\", "\\validate\\", get_class($this->model));
                    $validate = new $validate();
                    $validate->scene('edit')->check($data);
                } catch (Throwable $e) {
                    $this->error($e->getMessage());
                    return;
                }
            }

            $data = $this->excludeFields($data);

            // 富文本字段不过滤HTML
            $data['description'] = $this->request->post('description', '', null);

            try {
                $result = $this->goodsService->updateGoods($id, $data);
            } catch (Throwable $e) {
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

        // 获取商品详情（包含规格和SKU）
        $goodsDetail = $this->goodsService->getGoodsDetail($id);
        if ($goodsDetail) {
            $row = $goodsDetail;
        }

        $this->success('', [
            'row' => $row
        ]);
    }
}
