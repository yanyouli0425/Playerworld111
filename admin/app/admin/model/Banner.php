<?php

namespace app\admin\model;

use think\Model;

/**
 * 轮播图模型
 * @property int    $id        ID
 * @property string $position  位置:home=首页轮播,product=商品轮播,game_zone=玩法专区轮播,team=组队轮播
 * @property string $title     标题
 * @property string $image     图片
 * @property string $link_type 链接类型:none=无链接,product=商品,post=帖子,merchant=商家,game=游戏,page=内部页面
 * @property string $link_value 链接值
 * @property string $status    状态:enable=启用,disable=禁用
 * @property int    $weigh     排序
 */
class Banner extends Model
{
    protected $name = 'site_banner';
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
