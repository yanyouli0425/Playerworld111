<?php

namespace app\admin\model\official;

use think\Model;

/**
 * 官网下载链接模型
 */
class Download extends Model
{
    protected $name = 'site_official_download';
    protected $autoWriteTimestamp = true;

    protected static function onAfterInsert($model): void
    {
        $pk = $model->getPk();
        $model->where($pk, $model[$pk])->update(['weigh' => $model[$pk]]);
    }
}

