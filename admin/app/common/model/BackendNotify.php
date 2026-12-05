<?php

namespace app\common\model;

use think\Model;

/**
 * 后台管理端订单/业务通知
 * @property int    $id
 * @property string $receiver_type platform|merchant
 * @property int    $receiver_id
 * @property string $scene
 * @property string $title
 * @property string $summary
 * @property string $payload
 * @property int    $is_read
 * @property int    $read_time
 */
class BackendNotify extends Model
{
    protected $name = 'site_backend_notify';

    protected $autoWriteTimestamp = true;

    protected $type = [
        'payload' => 'json',
    ];

    protected $json = ['payload'];

    protected $jsonAssoc = true;
}
