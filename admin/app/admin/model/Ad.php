<?php

namespace app\admin\model;

use think\Model;

/**
 * 广告模型
 * @property int    $id         ID
 * @property string $title      标题
 * @property string $image      图片
 * @property string $content    详情内容
 * @property string $link_type  链接类型:none=无链接,product=商品,post=帖子,merchant=商家,game=游戏,page=内部页面
 * @property string $link_value 链接值
 * @property string $status     状态:enable=启用,disable=禁用
 * @property int    $weigh      排序
 */
class Ad extends Model
{
    protected $name = 'site_ad';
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
