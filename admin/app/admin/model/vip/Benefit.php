<?php

namespace app\admin\model\vip;

use think\Model;
use think\model\relation\BelongsToMany;

/**
 * 会员权益模型
 * @property int    $id          ID
 * @property string $name        权益名称
 * @property string $image       图片
 * @property string $description 描述
 * @property string $status      状态:enable=启用,disable=禁用
 * @property int    $weigh       权重(排序)
 */
class Benefit extends Model
{
    protected $name = 'site_vip_benefit';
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

    /**
     * 关联VIP会员（多对多）
     * @return BelongsToMany
     */
    public function vips(): BelongsToMany
    {
        return $this->belongsToMany(Vip::class, 'site_vip_benefit_relation', 'vip_id', 'benefit_id');
    }
}
