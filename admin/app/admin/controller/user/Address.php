<?php

namespace app\admin\controller\user;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\user\Address as AddressModel;

/**
 * 用户地址管理
 */
class Address extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var AddressModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['receiver_name', 'receiver_mobile', 'address'];

    protected array|string $defaultSortField = 'id,desc';

    protected array $withJoinTable = ['user'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'mobile'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new AddressModel();
    }
}
