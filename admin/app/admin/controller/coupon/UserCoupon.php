<?php

namespace app\admin\controller\coupon;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\coupon\UserCoupon as UserCouponModel;

/**
 * 用户优惠券管理
 */
class UserCoupon extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var UserCouponModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['coupon_name', 'coupon_code'];

    protected array|string $defaultSortField = 'create_time,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new UserCouponModel();
        $this->model->withJoinTable = ['user', 'activity', 'coupon'];
    }
}
