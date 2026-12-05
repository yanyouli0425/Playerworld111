<?php

namespace app\admin\controller\official;

use app\common\controller\Backend;
use app\admin\model\official\Download as DownloadModel;

/**
 * 官网下载链接管理
 */
class Download extends Backend
{
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];
    protected array|string $quickSearchField = ['platform'];
    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new DownloadModel();
    }

    public function add(): void
    {
        $this->error('下载平台固定为IOS、Android、Windows，不支持新增');
    }
}

