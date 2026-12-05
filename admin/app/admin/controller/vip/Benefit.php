<?php

namespace app\admin\controller\vip;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\vip\Benefit as VipBenefitModel;

/**
 * 会员权益管理
 */
class Benefit extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var VipBenefitModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['name'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new VipBenefitModel();
    }
}
