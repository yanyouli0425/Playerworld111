<?php

namespace app\admin\model\accompany;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 陪玩订单群聊成员模型
 * @property int    $id           主键ID
 * @property int    $order_id     主订单ID
 * @property string $group_id     群聊ID(与主订单chat_group_id一致)
 * @property string $goeasy_id    成员GoEasy用户ID
 * @property string $role         成员角色:buyer=下单用户,accompany=陪玩
 * @property string $status       成员状态:active=活跃,removed=已移除
 * @property int    $removed_time 移除时间
 * @property int    $create_time  加入时间
 */
class OrderChatMember extends Model
{
    protected $name = 'accompany_order_chat_member';
    protected $autoWriteTimestamp = false;

    /**
     * 关联主订单
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }
}
