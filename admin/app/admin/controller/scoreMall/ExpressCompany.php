<?php

namespace app\admin\controller\scoreMall;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\scoreMall\ExpressCompany as ExpressCompanyModel;

/**
 * 快递公司管理
 */
class ExpressCompany extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var ExpressCompanyModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['name', 'code'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new ExpressCompanyModel();
    }
}
