<?php

namespace app\admin\model\diamond;

use think\Model;

/**
 * 钻石充值套餐模型
 * @property int    $id            套餐ID
 * @property string $name          套餐名称
 * @property string $apple_product_id 苹果IAP商品ID(App Store Connect Product ID)
 * @property float  $pay_amount    支付金额(元)
 * @property int    $diamond_amount 钻石数量
 * @property int    $bonus_diamond  赠送钻石数量
 * @property int    $total_diamond  总钻石数量
 * @property string $status         状态:enable=启用,disable=禁用
 * @property int    $weigh          权重(排序)
 */
class Package extends Model
{
    protected $name = 'site_diamond_package';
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
     * 计算总钻石数量（钻石数量+赠送钻石）
     * @param $value
     * @param $data
     * @return int
     */
    public function getTotalDiamondAttr($value, $data): int
    {
        if (isset($data['diamond_amount']) && isset($data['bonus_diamond'])) {
            return intval($data['diamond_amount']) + intval($data['bonus_diamond']);
        }
        return intval($value ?? 0);
    }

    /**
     * 设置总钻石数量（自动计算）
     * @param $value
     * @param $data
     * @return int
     */
    public function setTotalDiamondAttr($value, $data): int
    {
        if (isset($data['diamond_amount']) && isset($data['bonus_diamond'])) {
            return intval($data['diamond_amount']) + intval($data['bonus_diamond']);
        }
        return intval($value ?? 0);
    }
}
