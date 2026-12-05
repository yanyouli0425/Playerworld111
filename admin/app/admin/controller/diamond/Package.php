<?php

namespace app\admin\controller\diamond;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\diamond\Package as PackageModel;

/**
 * 钻石充值套餐管理
 */
class Package extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var PackageModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['name'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new PackageModel();
    }

    /**
     * 添加
     * @throws Throwable
     */
    public function add(): void
    {
        if ($this->request->isPost()) {
            // 自动计算总钻石数量
            if (isset($_POST['diamond_amount']) && isset($_POST['bonus_diamond'])) {
                $_POST['total_diamond'] = intval($_POST['diamond_amount']) + intval($_POST['bonus_diamond']);
            }
        }
        
        // 只调用一次父方法，它会处理GET和POST请求
        parent::add();
    }

    /**
     * 编辑
     * @throws Throwable
     */
    public function edit(): void
    {
        if ($this->request->isPost()) {
            // 自动计算总钻石数量
            if (isset($_POST['diamond_amount']) && isset($_POST['bonus_diamond'])) {
                $_POST['total_diamond'] = intval($_POST['diamond_amount']) + intval($_POST['bonus_diamond']);
            }
        }
        
        // 只调用一次父方法，它会处理GET和POST请求
        parent::edit();
    }

    /**
     * 获取现金-钻石转换比例（供套餐表单根据支付金额自动计算钻石数量）
     */
    public function getCashRatio(): void
    {
        $ratio = (int)(get_sys_config('diamond_cash_ratio') ?: 10);
        $ratio = $ratio >= 1 ? $ratio : 10;
        $this->success('', ['diamond_cash_ratio' => $ratio]);
    }
}
