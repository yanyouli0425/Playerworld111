<?php

namespace app\admin\model;

use think\Model;

/**
 * 热更新版本模型
 */
class HotUpdateVersion extends Model
{
    protected $name = 'site_hot_update_versions';
    protected $autoWriteTimestamp = true;

    protected static function onAfterInsert($model): void
    {
        $pk = $model->getPk();
        $model->where($pk, $model[$pk])->update(['publish_time' => $model['publish_time'] ?: time()]);
    }
}

