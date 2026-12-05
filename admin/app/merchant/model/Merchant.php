<?php

namespace app\merchant\model;

use think\Model;
use app\merchant\model\MerchantGroupAccess;

/**
 * Merchant模型
 * @property int    $id              商家ID
 * @property string $username        商家用户名
 * @property string $nickname        商家昵称
 * @property string $email           商家邮箱
 * @property string $mobile          商家手机号
 * @property string $last_login_ip   上次登录IP
 * @property string $last_login_time 上次登录时间
 * @property int    $login_failure   登录失败次数
 * @property string $password        密码密文
 * @property string $salt            密码盐（废弃待删）
 * @property string $status          状态:enable=启用,disable=禁用,...(string存储，可自定义其他)
 * @property float  $money           余额
 * @property float  $total_money     累计收益
 */
class Merchant extends Model
{
    /**
     * 数据表名称
     */
    protected $name = 'site_merchant';

    /**
     * @var string 自动写入时间戳
     */
    protected $autoWriteTimestamp = true;

    /**
     * 创建时间字段
     */
    protected $createTime = 'createtime';

    /**
     * 更新时间字段
     */
    protected $updateTime = 'updatetime';

    /**
     * 追加属性
     */
    protected $append = [
        'group_arr',
        'group_name_arr',
    ];

    public function getGroupArrAttr($value, $row): array
    {
        return MerchantGroupAccess::where('uid', $row['id'])
            ->column('group_id');
    }

    public function getGroupNameArrAttr($value, $row): array
    {
        $groupAccess = MerchantGroupAccess::where('uid', $row['id'])
            ->column('group_id');
        return MerchantGroup::whereIn('id', $groupAccess)->column('name');
    }

    public function getAvatarAttr($value): string
    {
        return full_url($value, false, config('buildadmin.default_avatar'));
    }

    public function setAvatarAttr($value): string
    {
        return $value == full_url('', false, config('buildadmin.default_avatar')) ? '' : $value;
    }

    /**
     * 重置用户密码
     * @param int|string $uid         商家ID
     * @param string     $newPassword 新密码
     * @return int|Merchant
     */
    public function resetPassword(int|string $uid, string $newPassword): int|Merchant
    {
        return $this->where(['id' => $uid])->update(['password' => hash_password($newPassword), 'salt' => '']);
    }

    /**
     * 关联资金变动日志
     */
    public function moneyLogs()
    {
        return $this->hasMany(\app\admin\model\merchant\MoneyLog::class, 'merchant_id', 'id');
    }
}
