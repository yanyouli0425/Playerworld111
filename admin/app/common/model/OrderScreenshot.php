<?php

namespace app\common\model;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 订单完单截图模型
 * @property int    $id             ID
 * @property int    $order_id       订单ID
 * @property string $screenshot_url 截图URL
 * @property int    $sort           排序(0-3)
 */
class OrderScreenshot extends Model
{
    protected $name = 'site_accompany_order_screenshot';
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
}
