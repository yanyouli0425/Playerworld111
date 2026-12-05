<?php

namespace app\common\service;

use app\common\model\User;
use app\common\model\UserInvite;
use think\facade\Db;
use think\facade\Log;
use Exception;
use Throwable;

/**
 * 邀请服务类
 */
class InviteService
{
    /**
     * 生成邀请码
     * @return string
     */
    private function generateInviteCode(): string
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        $maxAttempts = 100;
        $attempts = 0;

        while ($attempts < $maxAttempts) {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $chars[mt_rand(0, strlen($chars) - 1)];
            }

            // 检查是否已存在
            $exists = UserInvite::where('invite_code', $code)->find();
            if (!$exists) {
                return $code;
            }

            $attempts++;
        }

        throw new Exception('生成邀请码失败，请重试');
    }

    /**
     * 为用户生成邀请码
     * @param int $userId 用户ID
     * @return UserInvite
     * @throws Throwable
     */
    public function generateInviteCodeForUser(int $userId): UserInvite
    {
        if ($userId <= 0) {
            throw new Exception('用户ID不能为空');
        }

        // 检查是否已有邀请码
        $invite = UserInvite::where('user_id', $userId)->find();
        if ($invite) {
            return $invite;
        }

        Db::startTrans();
        try {
            // 使用行锁获取用户（防止并发问题）
            $user = User::where('id', $userId)->lock(true)->find();
            if (!$user) {
                throw new Exception('用户不存在');
            }

            // 再次检查是否已有邀请码（防止并发创建）
            $invite = UserInvite::where('user_id', $userId)->find();
            if ($invite) {
                Db::commit();
                return $invite;
            }

            $inviteCode = $this->generateInviteCode();

            // 创建邀请码记录
            $invite = UserInvite::create([
                'user_id' => $userId,
                'invite_code' => $inviteCode,
                'invite_count' => 0,
                'total_commission' => 0.00,
            ]);

            // 更新用户表的邀请码
            $user->invite_code = $inviteCode;
            $user->save();

            Db::commit();
            return $invite;
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('生成邀请码失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * 根据邀请码查找推荐人
     * @param string $inviteCode 邀请码
     * @return int 推荐人用户ID，如果不存在返回0
     */
    public function findInviterByCode(string $inviteCode): int
    {
        if (empty($inviteCode)) {
            return 0;
        }

        $invite = UserInvite::where('invite_code', $inviteCode)->find();
        if (!$invite) {
            return 0;
        }

        // 检查推荐人是否存在且有效
        $inviter = User::where('id', $invite->user_id)
            ->where('status', 'enable')
            ->find();

        return $inviter ? $inviter->id : 0;
    }

    /**
     * 绑定推荐关系
     * @param int $userId 用户ID
     * @param string $inviteCode 推荐码
     * @return bool
     * @throws Throwable
     */
    public function bindInviter(int $userId, string $inviteCode): bool
    {
        if ($userId <= 0) {
            return false;
        }

        if (empty($inviteCode)) {
            return false;
        }

        // 查找推荐人
        $inviterId = $this->findInviterByCode($inviteCode);
        if ($inviterId <= 0) {
            return false;
        }

        // 不能自己推荐自己
        if ($inviterId == $userId) {
            return false;
        }

        Db::startTrans();
        try {
            // 使用行锁获取用户（防止并发问题）
            $user = User::where('id', $userId)->lock(true)->find();
            if (!$user) {
                Db::commit();
                return false;
            }

            // 检查用户是否已有上级
            if ($user->parent_id > 0) {
                // 已有上级，不重复绑定
                Db::commit();
                return false;
            }

            // 设置上级关系
            $user->parent_id = $inviterId;
            $user->save();

            Db::commit();
            return true;
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('绑定推荐关系失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'invite_code' => $inviteCode,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * 获取邀请统计
     * @param int $userId 用户ID
     * @return array
     */
    public function getInviteStats(int $userId): array
    {
        if ($userId <= 0) {
            return [
                'invite_code' => '',
                'invite_count' => 0,
                'total_commission' => 0.00,
            ];
        }

        $invite = UserInvite::where('user_id', $userId)->find();
        if (!$invite) {
            return [
                'invite_code' => '',
                'invite_count' => 0,
                'total_commission' => 0.00,
            ];
        }

        return [
            'invite_code' => $invite->invite_code,
            'invite_count' => $invite->invite_count,
            'total_commission' => $invite->total_commission,
        ];
    }
}
