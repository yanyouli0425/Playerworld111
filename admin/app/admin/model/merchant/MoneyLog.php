<?php

namespace app\admin\model\merchant;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 商家资金变动日志模型
 * @property int    $id          ID
 * @property int    $merchant_id 商家ID
 * @property float  $money       变动金额
 * @property float  $before      变动前余额
 * @property float  $after       变动后余额
 * @property string $memo        备注
 * @property string $type        变动类型
 * @property int    $after_sale_id 售后单ID(0=非售后流水)
 * @property string $after_sale_handler_type 处理方:club=俱乐部,platform=平台
 * @property int    $is_rollback 是否回滚记录:0=否,1=是(不展示给客户)
 * @property int    $createtime  创建时间
 */
class MoneyLog extends Model
{
    protected $name = 'site_merchant_money_log';
    protected $autoWriteTimestamp = true;
    protected $updateTime = false;
    protected $createTime = 'createtime';

    /**
     * 关联商家
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'merchant_id', 'id');
    }
}
