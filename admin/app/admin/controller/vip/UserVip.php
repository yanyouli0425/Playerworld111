<?php

namespace app\admin\controller\vip;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\vip\UserVip as UserVipModel;

/**
 * 用户VIP记录（用于按套餐查看会员列表）
 */
class UserVip extends Backend
{
    /**
     * 列表仅用于 VIP 管理页弹窗，无独立菜单；已登录后台即可拉取（与进入 VIP 管理模块一致）
     */
    protected array $noNeedPermission = ['index'];

    /**
     * @var object
     * @phpstan-var UserVipModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['user.nickname', 'user_id', 'id'];

    protected array|string $defaultSortField = 'id,desc';

    protected array $withJoinTable = ['user', 'vip'];

    protected array $relationVisibleFieldList = [
        'user' => ['id', 'nickname', 'mobile'],
        'vip' => ['id', 'name'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new UserVipModel();
    }

    /**
     * 禁止后台直接增删改（数据由订单等业务产生）
     * @throws Throwable
     */
    public function add(): void
    {
        $this->error(__('No permission'));
    }

    /**
     * @throws Throwable
     */
    public function edit(): void
    {
        $this->error(__('No permission'));
    }

    /**
     * @throws Throwable
     */
    public function del(): void
    {
        $this->error(__('No permission'));
    }
}
