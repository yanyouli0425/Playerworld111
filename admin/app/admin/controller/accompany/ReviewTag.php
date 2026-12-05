<?php

namespace app\admin\controller\accompany;

use app\common\controller\Backend;
use app\admin\model\accompany\ReviewTag as ReviewTagModel;

/**
 * 评价标签管理
 */
class ReviewTag extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var ReviewTagModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['name'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new ReviewTagModel();
    }
}
