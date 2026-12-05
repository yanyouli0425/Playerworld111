<?php

namespace app\admin\model\user;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 用户交易密码模型
 * @property int    $id       ID
 * @property int    $user_id  用户ID
 * @property string $password 密码(加密存储)
 * @property string $salt     密码盐
 */
class TradePassword extends Model
{
    protected $name = 'site_user_trade_password';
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
