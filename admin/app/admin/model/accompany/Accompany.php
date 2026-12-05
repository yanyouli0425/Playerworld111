<?php

namespace app\admin\model\accompany;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 陪玩模型
 * @property int    $id            ID
 * @property int    $user_id      用户ID
 * @property int    $type_id      陪玩类型ID
 * @property int    $game_id      申请时选择的游戏ID
 * @property int    $default_level_id 默认陪玩等级ID(关联game_accompany_level)
 * @property string $mobile       手机号
 * @property string $email        邮箱
 * @property int    $birthday     生日(时间戳)
 * @property string $voice_auth   语音认证(文件URL)
 * @property int    $voice_auth_duration 语音认证时长(秒)
 * @property string $real_photo   真人照片(文件URL)
 * @property string $audit_status 审核状态:pending=待审核,pass=审核通过,reject=审核拒绝
 * @property string $audit_remark 审核备注
 * @property int    $audit_time   审核时间
 * @property float  $rating        评分(最高5分)
 * @property int    $order_count   接单量
 * @property float  $deposit       保证金(元)
 * @property string $deposit_status 保证金状态:unpaid=未缴纳,paid=已缴纳,insufficient=不足
 * @property string $online_status 上线状态:online=在线,offline=离线
 * @property string $status       状态:enable=启用,disable=禁用
 */
class Accompany extends Model
{
    protected $name = 'site_accompany';
    protected $autoWriteTimestamp = true;

    /**
     * 关联用户
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'user_id', 'id');
    }

    /**
     * 关联陪玩类型
     * @return BelongsTo
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(Type::class, 'type_id', 'id');
    }

    /**
     * 关联游戏
     * @return BelongsTo
     */
    public function game(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\game\Game::class, 'game_id', 'id');
    }

    /**
     * 关联默认陪玩等级
     * @return BelongsTo
     */
    public function defaultLevel(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\game\GameAccompanyLevel::class, 'default_level_id', 'id');
    }

    /**
     * 更新后钩子：同步生日到用户表，同步身份标识
     * @param $model
     * @return void
     */
    protected static function onAfterUpdate($model): void
    {
        $changedData = $model->getChangedData();
        
        // 如果生日字段被修改，同步到用户表
        if (isset($changedData['birthday'])) {
            try {
                // 陪玩表存储的是时间戳，用户表存储的是date格式，需要转换
                $birthdayDate = $model->birthday ? date('Y-m-d', $model->birthday) : null;
                \app\common\model\User::where('id', $model->user_id)
                    ->update(['birthday' => $birthdayDate]);
            } catch (\Throwable $e) {
                // 同步失败不影响主流程，只记录日志
                \think\facade\Log::error('陪玩生日同步到用户表失败：' . $e->getMessage());
            }
        }

        // 如果审核状态字段被修改（从 pass 变为 reject），需要将 is_accompany 设置为 0
        if (isset($changedData['audit_status'])) {
            $oldAuditStatus = $model->getOrigin('audit_status');
            $newAuditStatus = $model->audit_status;
            // 如果从审核通过变为审核拒绝，需要更新用户身份标识
            if ($oldAuditStatus === 'pass' && $newAuditStatus === 'reject') {
                try {
                    $userProfileService = new \app\common\service\UserProfileService();
                    $userProfileService->syncUserIdentity($model->user_id, false, null);
                } catch (\Throwable $e) {
                    // 同步失败不影响主流程，只记录日志
                    \think\facade\Log::error('陪玩审核拒绝后更新用户身份标识失败：' . $e->getMessage());
                }
            }
        }

        // 状态变更时同步用户 is_accompany（仅审核通过的有效陪玩）
        if (isset($changedData['status'])) {
            $oldStatus = $model->getOrigin('status');
            $newStatus = $model->status;
            // 启用→禁用：清除陪玩身份标识
            if ($oldStatus === 'enable' && $newStatus === 'disable' && $model->audit_status === 'pass') {
                try {
                    $userProfileService = new \app\common\service\UserProfileService();
                    $userProfileService->syncUserIdentity($model->user_id, false, null);
                } catch (\Throwable $e) {
                    \think\facade\Log::error('陪玩禁用后更新用户身份标识失败：' . $e->getMessage());
                }
                try {
                    \app\common\service\GoEasyMessageService::notifyUserOrderChannelSimple(
                        (int)$model->user_id,
                        'accompany_disabled_by_admin',
                        '陪玩资格通知',
                        '您的陪玩资格已被平台禁用，如有疑问请联系客服。',
                        ['accompany_id' => (int)$model->id]
                    );
                } catch (\Throwable $e) {
                    \think\facade\Log::error('陪玩禁用GoEasy通知用户失败：' . $e->getMessage());
                }
            }
            // 禁用→启用：恢复陪玩身份标识（与禁用逻辑对称）
            if ($oldStatus === 'disable' && $newStatus === 'enable' && $model->audit_status === 'pass') {
                try {
                    $userProfileService = new \app\common\service\UserProfileService();
                    $userProfileService->syncUserIdentity($model->user_id, true, null);
                } catch (\Throwable $e) {
                    \think\facade\Log::error('陪玩启用后更新用户身份标识失败：' . $e->getMessage());
                }
                try {
                    \app\common\service\GoEasyMessageService::notifyUserOrderChannelSimple(
                        (int)$model->user_id,
                        'accompany_enabled_by_admin',
                        '陪玩资格通知',
                        '您的陪玩资格已由平台恢复启用，可正常接单。',
                        ['accompany_id' => (int)$model->id]
                    );
                } catch (\Throwable $e) {
                    \think\facade\Log::error('陪玩启用GoEasy通知用户失败：' . $e->getMessage());
                }
            }
        }
    }

    /**
     * 删除后钩子：同步更新用户身份标识
     * @param $model
     * @return void
     */
    protected static function onAfterDelete($model): void
    {
        // 如果审核状态为 pass，删除时需要将 is_accompany 设置为 0
        if ($model->audit_status === 'pass') {
            try {
                $userProfileService = new \app\common\service\UserProfileService();
                $userProfileService->syncUserIdentity($model->user_id, false, null);
            } catch (\Throwable $e) {
                // 同步失败不影响主流程，只记录日志
                \think\facade\Log::error('陪玩删除后更新用户身份标识失败：' . $e->getMessage());
            }
        }
    }
}
