<?php

namespace app\admin\controller\user;

use app\common\controller\Backend;
use app\admin\model\user\PaymentAccount as PaymentAccountModel;

/**
 * 用户收款账户管理
 */
class PaymentAccount extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var PaymentAccountModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['account', 'real_name'];

    protected array $withJoinTable = ['user'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'mobile'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new PaymentAccountModel();
    }
}
