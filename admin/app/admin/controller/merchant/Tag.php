<?php

namespace app\admin\controller\merchant;

use app\common\controller\Backend;
use app\admin\model\merchant\Tag as TagModel;

/**
 * 商家标签管理
 */
class Tag extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var TagModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['name'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new TagModel();
    }
}

