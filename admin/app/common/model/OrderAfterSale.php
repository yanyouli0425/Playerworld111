<?php

namespace app\common\model;

use think\Model;
use think\model\relation\BelongsTo;
use think\model\relation\HasMany;

/**
 * 售后订单模型
 * @property int    $id                    ID
 * @property int    $order_id              订单ID
 * @property string $applicant_type        申请人类型:user=用户,accompany=陪玩
 * @property int    $applicant_id          申请人ID(用户ID或陪玩ID)
 * @property string $reason                申请原因
 * @property string $description           补充说明
 * @property float  $pay_amount            订单实付金额(元)
 * @property float  $service_deduct_amount 服务扣除金额(元)
 * @property float  $refund_amount         退回金额(元)
 * @property string $status                状态:processing=处理中,processed=已处理,cancelled=已取消
 * @property string $handler_type          处理方:club=俱乐部处理,platform=平台处理
 * @property string $process_remark        处理备注
 * @property int    $process_time          处理时间
 * @property int    $cancel_time           取消时间
 * @property int    $is_deleted            是否已删除:0=否,1=是
 * @property int    $delete_time           删除时间
 */
class OrderAfterSale extends Model
{
    protected $name = 'site_accompany_order_after_sale';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    /**
     * 关联订单
     * @return BelongsTo
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\accompany\Order::class, 'order_id', 'id');
    }

    /**
     * 关联申请人（用户）
     * @return BelongsTo
     */
    public function applicantUser(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'applicant_id', 'id');
    }

    /**
     * 关联售后订单图片
     * @return HasMany
     */
    public function images(): HasMany
    {
        return $this->hasMany(OrderAfterSaleImage::class, 'after_sale_id', 'id');
    }
}
