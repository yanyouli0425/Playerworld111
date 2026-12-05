<?php

namespace app\admin\model;

use think\Model;

/**
 * 平台收益日志模型
 * @property int    $id         ID
 * @property float  $amount     变动金额
 * @property float  $before     变动前余额
 * @property float  $after      变动后余额
 * @property string $type       变动类型:order_commission=订单抽成,withdraw_fee=提现手续费
 * @property int    $source_id  来源ID
 * @property string $source_no  来源单号
 * @property int    $after_sale_id 售后单ID(0=非售后流水)
 * @property string $after_sale_handler_type 处理方:club=俱乐部,platform=平台
 * @property int    $is_rollback 是否回滚记录:0=否,1=是(不展示给客户)
 * @property string $memo       备注
 */
class PlatformIncomeLog extends Model
{
    protected $name = 'site_platform_income_log';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
}
