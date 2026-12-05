<?php

namespace app\admin\model\official;

use think\Model;

/**
 * 官网轮播图模型
 */
class Banner extends Model
{
    protected $name = 'site_official_banner';
    protected $autoWriteTimestamp = true;

    protected static function onAfterInsert($model): void
    {
        $pk = $model->getPk();
        $model->where($pk, $model[$pk])->update(['weigh' => $model[$pk]]);
    }
}

