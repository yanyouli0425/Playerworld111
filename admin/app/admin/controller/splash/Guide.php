<?php

namespace app\admin\controller\splash;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\SplashGuide as SplashGuideModel;

/**
 * 启动页/引导页管理
 */
class Guide extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var SplashGuideModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['title'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new SplashGuideModel();
    }
}
