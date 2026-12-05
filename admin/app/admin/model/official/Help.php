<?php

namespace app\admin\model\official;

use think\Model;

/**
 * 官网帮助中心模型
 */
class Help extends Model
{
    protected $name = 'site_official_help';
    protected $autoWriteTimestamp = true;

    protected static function onAfterInsert($model): void
    {
        $pk = $model->getPk();
        $model->where($pk, $model[$pk])->update(['weigh' => $model[$pk]]);
    }
}

