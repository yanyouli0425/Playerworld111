<?php

namespace app\admin\controller\consume;

use app\admin\model\consume\Level as ConsumeLevelModel;
use app\common\controller\Backend;

/**
 * 用户消费等级管理
 */
class Level extends Backend
{
    /**
     * @var object
     * @phpstan-var ConsumeLevelModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['name'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new ConsumeLevelModel();
    }
}
