<?php

namespace app\admin\model\scoreMall;

use think\Model;

/**
 * 快递公司模型
 * @property int    $id         ID
 * @property string $name       快递公司名称
 * @property string $code       快递公司代码
 * @property string $status     状态:enable=启用,disable=禁用
 * @property int    $weigh      权重
 */
class ExpressCompany extends Model
{
    protected $name = 'site_express_company';
    protected $autoWriteTimestamp = true;

    /**
     * 插入后自动设置权重
     * @param $model
     * @return void
     */
    protected static function onAfterInsert($model): void
    {
        $pk = $model->getPk();
        $model->where($pk, $model[$pk])->update(['weigh' => $model[$pk]]);
    }
}
