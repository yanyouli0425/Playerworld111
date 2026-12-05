<?php

namespace app\common\model;

use think\Model;

/**
 * 会员公共模型
 * @property int    $id              会员ID
 * @property string $password        密码密文
 * @property string $salt            密码盐（废弃待删）
 * @property int    $login_failure   登录失败次数
 * @property string $last_login_time 上次登录时间
 * @property string $last_login_ip   上次登录IP
 * @property string $email           会员邮箱
 * @property string $mobile          会员手机号
 * @property int    $is_realname     是否实名认证:0=否,1=是
 * @property int    $consume_level_id 当前消费等级ID
 * @property int    $cumulative_consumed_diamonds 累计消费钻石（实际钻石数，不乘100）
 * @property string $status          状态:enable=启用,disable=禁用,...(string存储，可自定义其他)
 * @property string $accompany_home_background 陪玩主页背景图(文件URL)
 */
class User extends Model
{
    protected $autoWriteTimestamp = true;

    public function getAvatarAttr($value): string
    {
        return full_url($value, false, config('buildadmin.default_avatar'));
    }

    public function setAvatarAttr($value): string
    {
        return $value == full_url('', false, config('buildadmin.default_avatar')) ? '' : $value;
    }

    public function getBackgroundImageAttr($value): string
    {
        return $value ? full_url($value, false) : '';
    }

    public function getAccompanyHomeBackgroundAttr($value): string
    {
        return $value ? full_url($value, false) : '';
    }

    public function setAccompanyHomeBackgroundAttr($value): string
    {
        return $value ? (string) $value : '';
    }

    public function resetPassword($uid, $newPassword): int|User
    {
        return $this->where(['id' => $uid])->update(['password' => hash_password($newPassword), 'salt' => '']);
    }

    public function getMoneyAttr($value): string
    {
        return bcdiv($value, 100, 2);
    }

    /**
     * 用户的钻石是不可以直接进行修改的，请通过 UserMoneyLog 模型插入记录来实现自动修改钻石
     * 此处定义上 money 的修改器仅为防止直接对钻石的修改造成数据错乱
     */
    public function setMoneyAttr($value): string
    {
        return bcmul($value, 100, 2);
    }
}