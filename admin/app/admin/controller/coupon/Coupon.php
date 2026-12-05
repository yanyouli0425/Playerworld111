<?php

namespace app\admin\controller\coupon;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\coupon\Coupon as CouponModel;

/**
 * 优惠券管理
 */
class Coupon extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var CouponModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['name'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new CouponModel();
    }
}
