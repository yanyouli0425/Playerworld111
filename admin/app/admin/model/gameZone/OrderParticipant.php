<?php

namespace app\admin\model\gameZone;

use think\Model;

/**
 * 玩法专区订单参与陪玩分成模型
 * @property int    $id
 * @property int    $order_id
 * @property int    $accompany_user_id
 * @property float  $ratio
 * @property int    $create_time
 */
class OrderParticipant extends Model
{
    protected $name = 'game_zone_order_participant';
    protected $autoWriteTimestamp = false;
}

