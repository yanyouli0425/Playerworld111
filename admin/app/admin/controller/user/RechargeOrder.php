<?php

namespace app\admin\controller\user;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\user\RechargeOrder as RechargeOrderModel;

/**
 * 用户充值订单管理（支持钻石充值和保证金充值）
 */
class RechargeOrder extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var RechargeOrderModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['order_no'];

    protected array|string $defaultSortField = 'create_time,desc';

    protected array $withJoinTable = ['user', 'package', 'accompany', 'club'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'mobile'],
        'package' => ['id', 'name', 'pay_amount', 'diamond_amount', 'bonus_diamond'],
        'accompany' => ['id', 'user_id'],
        'club' => ['id', 'club_name', 'user_id'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new RechargeOrderModel();
    }
}
