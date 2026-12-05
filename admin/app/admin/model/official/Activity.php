<?php

namespace app\admin\model\official;

use think\Model;

/**
 * 官网活动模型
 */
class Activity extends Model
{
    protected $name = 'site_official_activity';
    protected $autoWriteTimestamp = true;

    protected static function onAfterInsert($model): void
    {
        $pk = $model->getPk();
        $model->where($pk, $model[$pk])->update(['weigh' => $model[$pk]]);
    }
}

