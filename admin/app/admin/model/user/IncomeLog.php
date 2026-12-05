<?php

namespace app\admin\model\user;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 用户收益记录模型
 * @property int    $id          ID
 * @property int    $user_id     用户ID
 * @property string $type        类型:income=收入,withdraw=提现
 * @property float  $amount      金额(正数为收入,负数为支出)
 * @property float  $before      变动前金额
 * @property float  $after      变动后金额
 * @property int    $relation_id 关联ID(订单ID或提现ID)
 * @property string $memo        备注
 * @property int    $after_sale_id 售后单ID(0=非售后流水)
 * @property string $after_sale_handler_type 处理方:club=俱乐部,platform=平台
 * @property int    $is_rollback 是否回滚记录:0=否,1=是(不展示给客户)
 */
class IncomeLog extends Model
{
    protected $name = 'site_user_income_log';
    protected $autoWriteTimestamp = true;

    /**
     * 关联用户
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'user_id', 'id');
    }
}
