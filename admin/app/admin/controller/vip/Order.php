<?php

namespace app\admin\controller\vip;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\vip\UserVipOrder as UserVipOrderModel;

/**
 * VIP订单管理
 */
class Order extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var UserVipOrderModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['order_no'];

    protected array|string $defaultSortField = 'create_time,desc';

    protected array $withJoinTable = ['vip','user'];

    protected array $relationVisibleFieldList = [
        'vip' => ['id', 'name'],
        'user' => ['id', 'nickname'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new UserVipOrderModel();
    }
}
