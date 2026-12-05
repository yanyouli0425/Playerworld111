<?php

namespace app\admin\controller\user;

use app\common\controller\Backend;
use app\admin\model\user\IncomeLog as IncomeLogModel;

/**
 * 用户收益记录管理
 */
class IncomeLog extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var IncomeLogModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['memo'];

    protected array|string $defaultSortField = 'create_time,desc';

    protected array $withJoinTable = ['user'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'mobile'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new IncomeLogModel();
    }
}
