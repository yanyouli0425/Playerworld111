<?php

namespace app\admin\model\user;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 用户实名认证记录模型
 * @property int    $id
 * @property int    $user_id
 * @property string $verify_type
 * @property string $outer_order_no
 * @property string $certify_id
 * @property int    $scene_id
 * @property string $product_code
 * @property string $status
 * @property string $success
 * @property string $passed
 * @property string $sub_code
 * @property string $raw_result
 * @property int    $verify_time
 */
class RealnameLog extends Model
{
    protected $name = 'site_user_realname_log';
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

