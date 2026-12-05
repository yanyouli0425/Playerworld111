<?php

namespace app\admin\controller\official;

use app\common\controller\Backend;
use app\admin\model\official\Help as HelpModel;

/**
 * 官网帮助中心管理
 */
class Help extends Backend
{
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];
    protected array|string $quickSearchField = ['title'];
    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new HelpModel();
    }
}

