<?php

namespace app\admin\controller\accompany;

use app\common\controller\Backend;
use app\admin\model\accompany\Type as TypeModel;

/**
 * 陪玩类型管理
 */
class Type extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var TypeModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['name'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new TypeModel();
    }
}
