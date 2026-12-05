<?php

namespace app\common\service;

use app\admin\model\user\ProfileAudit;
use app\common\model\User;
use app\common\service\ContentModerationService;
use think\facade\Db;

/**
 * 用户资料服务类
 */
class UserProfileService
{
    /**
     * 提交头像/背景图审核
     * @param int $userId 用户ID
     * @param string $type 类型:avatar=头像,background=个人主页背景图,accompany_background=陪玩主页背景图
     * @param string $fileUrl 文件URL
     * @return int 审核记录ID
     * @throws \Exception
     */
    public function submitAudit(int $userId, string $type, string $fileUrl): int
    {
        if (!in_array($type, ['avatar', 'background', 'accompany_background'], true)) {
            throw new \Exception('审核类型错误');
        }

        if (empty($fileUrl)) {
            throw new \Exception('文件URL不能为空');
        }

        // 获取用户当前的头像或背景图
        $user = User::find($userId);
        if (!$user) {
            throw new \Exception('用户不存在');
        }

        $oldFileUrl = '';
        if ($type === 'avatar') {
            $oldFileUrl = $user->avatar ?? '';
        } elseif ($type === 'background') {
            $oldFileUrl = $user->background_image ?? '';
        }

        // 机审（图片）：违规拦截、合规即时生效、疑似转后台人工
        $moderation = new ContentModerationService();
        $autoPass = false;
        if ($moderation->isEnabled()) {
            $result = $moderation->moderateImage($fileUrl);
            if ($result === \app\common\service\AliyunModerationService::RESULT_REJECT) {
                throw new \Exception(ContentModerationService::VIOLATION_MESSAGE);
            }
            $autoPass = $result === \app\common\service\AliyunModerationService::RESULT_PASS;
        }

        // 检查是否已有待审核的记录
        $existingAudit = ProfileAudit::where('user_id', $userId)
            ->where('type', $type)
            ->where('audit_status', 'pending')
            ->find();

        if ($existingAudit) {
            // 更新现有记录
            $existingAudit->file_url = $fileUrl;
            $existingAudit->old_file_url = $oldFileUrl;
            $existingAudit->save();
            $audit = $existingAudit;
        } else {
            // 创建新记录
            $audit = ProfileAudit::create([
                'user_id' => $userId,
                'type' => $type,
                'file_url' => $fileUrl,
                'old_file_url' => $oldFileUrl,
                'audit_status' => 'pending',
            ]);
        }

        // 机审合规：直接审核通过，即时写入用户资料
        if ($autoPass) {
            $this->auditPass($audit);
        }

        return $audit->id;
    }

    /**
     * 审核通过
     * @param ProfileAudit $audit 审核记录
     * @return void
     * @throws \Exception
     */
    public function auditPass(ProfileAudit $audit): void
    {
        Db::startTrans();
        try {
            $user = User::find($audit->user_id);
            if (!$user) {
                throw new \Exception('用户不存在');
            }

            // 更新用户表的对应字段
            if ($audit->type === 'avatar') {
                $user->avatar = $audit->file_url;
            } elseif ($audit->type === 'background') {
                $user->background_image = $audit->file_url;
            } elseif ($audit->type === 'accompany_background') {
                $user->accompany_home_background = $audit->file_url;
            }
            $user->save();

            // 更新审核记录
            $audit->audit_status = 'pass';
            $audit->audit_time = time();
            $audit->save();

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 同步更新用户身份标识（陪玩/商家审核通过时调用）
     * @param int $userId 用户ID
     * @param bool|null $isAccompany 是否陪玩（null表示不更新）
     * @param bool|null $isMerchant 是否商家（null表示不更新）
     * @return void
     */
    public function syncUserIdentity(int $userId, ?bool $isAccompany = null, ?bool $isMerchant = null): void
    {
        $user = User::find($userId);
        if (!$user) {
            return;
        }

        $updateData = [];
        if ($isAccompany !== null) {
            $updateData['is_accompany'] = $isAccompany ? 1 : 0;
        }
        if ($isMerchant !== null) {
            $updateData['is_merchant'] = $isMerchant ? 1 : 0;
        }

        if (!empty($updateData)) {
            $user->save($updateData);
        }
    }
}
