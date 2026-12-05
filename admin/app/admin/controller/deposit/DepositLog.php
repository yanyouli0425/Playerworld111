<?php

namespace app\admin\controller\deposit;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\deposit\DepositLog as DepositLogModel;

/**
 * 保证金记录管理
 */
class DepositLog extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var DepositLogModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['memo'];

    protected array|string $defaultSortField = 'id,desc';

    protected array $withJoinTable = ['user'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'mobile'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new DepositLogModel();
    }
}
