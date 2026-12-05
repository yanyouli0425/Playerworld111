<?php

namespace app\merchant\controller\gameZone;

use Throwable;
use app\merchant\controller\Backend;
use app\admin\model\gameZone\Category as CategoryModel;

/**
 * 玩法专区分类管理（商家端，只读，用于remoteSelect）
 */
class Category extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var CategoryModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['name'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new CategoryModel();
    }
}
