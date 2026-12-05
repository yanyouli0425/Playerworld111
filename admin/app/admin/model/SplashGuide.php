<?php

namespace app\admin\model;

use think\Model;

/**
 * 启动页/引导页模型
 * @property int    $id        ID
 * @property string $type      类型:splash=启动页,guide=引导页
 * @property string $title     标题
 * @property string $image     图片
 * @property int    $weigh     排序
 * @property int    $duration  显示时长(秒)
 * @property string $platform  平台:all=全部,ios=iOS,android=Android
 * @property string $status    状态:enable=启用,disable=禁用
 */
class SplashGuide extends Model
{
    protected $name = 'site_splash_guide';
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
