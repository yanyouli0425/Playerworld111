<?php

namespace app\admin\model;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * User 模型
 * @property int    $id      用户ID
 * @property string password 密码密文
 * @property int    $consume_level_id 当前消费等级ID
 * @property int    $cumulative_consumed_diamonds 累计消费钻石（实际钻石数，不乘100）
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

    public function getAccompanyHomeBackgroundAttr($value): string
    {
        return $value ? full_url($value, false) : '';
    }

    public function setAccompanyHomeBackgroundAttr($value): string
    {
        return $value ? (string) $value : '';
    }

    public function getMoneyAttr($value): string
    {
        return bcdiv($value, 100, 2);
    }

    public function setMoneyAttr($value): string
    {
        return bcmul($value, 100, 2);
    }

    public function userGroup(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class, 'group_id');
    }

    /**
     * 重置用户密码
     * @param int|string $uid         用户ID
     * @param string     $newPassword 新密码
     * @return int|User
     */
    public function resetPassword(int|string $uid, string $newPassword): int|User
    {
        return $this->where(['id' => $uid])->update(['password' => hash_password($newPassword), 'salt' => '']);
    }

    /**
     * 更新后钩子：同步生日到陪玩表（如果有陪玩）
     * @param $model
     * @return void
     */
    protected static function onAfterUpdate($model): void
    {
        // 如果生日字段被修改，同步到陪玩表
        $changedData = $model->getChangedData();
        if (isset($changedData['birthday'])) {
            try {
                // 检查是否有陪玩记录
                $accompany = \app\admin\model\accompany\Accompany::where('user_id', $model->id)->find();
                if ($accompany) {
                    // 用户表存储的是date格式，陪玩表存储的是时间戳，需要转换
                    $birthdayTimestamp = $model->birthday ? strtotime($model->birthday) : null;
                    $accompany->birthday = $birthdayTimestamp;
                    $accompany->save();
                }
            } catch (\Throwable $e) {
                // 同步失败不影响主流程，只记录日志
                \think\facade\Log::error('用户生日同步到陪玩表失败：' . $e->getMessage());
            }
        }
    }
}