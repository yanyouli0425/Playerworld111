<?php

namespace app\admin\model\user;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 用户收款账户模型
 * @property int    $id          ID
 * @property int    $user_id     用户ID
 * @property string $type        类型:wechat=微信,alipay=支付宝,bank=银行卡
 * @property string $account     账号(微信账号或支付宝账号)
 * @property string $real_name   真实姓名
 * @property string $mobile      手机号(仅微信)
 * @property string $bank_name   银行名称(仅银行卡)
 * @property string $bank_account 银行卡号(仅银行卡)
 * @property string $qr_code     收款码(文件URL)
 * @property string $status      状态:enable=启用,disable=禁用
 * @property int    $is_default 是否默认:0=否,1=是
 */
class PaymentAccount extends Model
{
    protected $name = 'site_user_payment_account';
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
