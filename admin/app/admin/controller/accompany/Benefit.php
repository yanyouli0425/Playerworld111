<?php

namespace app\admin\controller\accompany;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\accompany\Benefit as BenefitModel;

/**
 * 用户陪玩权益管理
 */
class Benefit extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var BenefitModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['title'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new BenefitModel();
    }
}
