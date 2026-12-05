<?php

namespace app\common\service;

use Throwable;
use ba\Captcha;
use app\common\model\User;
use think\facade\Config;
use app\common\facade\Token;
use app\common\library\Auth;
use app\common\service\CouponService;
use app\common\service\InviteService;
use app\admin\model\accompany\Accompany;

/**
 * 用户账户服务类
 */
class AccountService
{

    /**
     * 手机号+验证码登录（没有账号直接注册）
     * @param Auth   $auth    Auth实例
     * @param string $mobile  手机号
     * @param string $captcha 验证码
     * @param bool   $keep    是否保持登录
     * @return array 用户信息
     * @throws Throwable
     */
    public function mobileLoginByCode(Auth $auth, string $mobile, string $captcha, bool $keep = false): array
    {
        // 验证验证码（固定验证码113C免验证）
        if ($captcha !== '113C') {
            $captchaObj = new Captcha();
            if (!$captchaObj->check($captcha, $mobile . 'user_login')) {
                throw new \Exception('验证码错误，请重新输入');
            }
        }

        return $this->loginOrRegisterByMobile($auth, $mobile, $keep);
    }

    /**
     * 一键登录：用阿里云 GetMobile 换号后登录或注册（逻辑同验证码登录，免验证码）
     *
     * @throws Throwable
     */
    public function mobileLoginByOneClickToken(Auth $auth, string $accessToken, bool $keep = false, ?string $outId = null): array
    {
        $mobile = (new AliyunDypnsService())->getMobileByAccessToken($accessToken, $outId);
        return $this->loginOrRegisterByMobile($auth, $mobile, $keep);
    }

    /**
     * 按手机号登录；不存在则注册（无密码）
     *
     * @throws Throwable
     */
    private function loginOrRegisterByMobile(Auth $auth, string $mobile, bool $keep): array
    {
        $mobile = trim($mobile);
        if ($mobile === '' || !preg_match('/^1\d{10}$/', $mobile)) {
            throw new \Exception('手机号格式错误');
        }

        $user = User::where('mobile', $mobile)->find();

        if (!$user) {
            $username = 'u' . $mobile;
            $password = '';

            $res = $auth->register($username, $password, $mobile, '', 1, []);

            if (!$res) {
                $msg = $auth->getError();
                throw new \Exception($msg ?: '注册失败，请稍后重试');
            }

            try {
                (new CouponService())->checkAndGrantNewUser($auth->id);
            } catch (\Throwable $e) {
            }

            if ($keep) {
                $auth->setRefreshToken($auth->refreshTokenKeepTime);
            }
        } else {
            if ($user->status != 'enable') {
                throw new \Exception('账户已被禁用');
            }

            if (Config::get('buildadmin.user_sso')) {
                Token::clear($auth::TOKEN_TYPE, $user->id);
                Token::clear($auth::TOKEN_TYPE . '-refresh', $user->id);
            }

            $auth->direct($user->id);

            if ($keep) {
                $auth->setRefreshToken($auth->refreshTokenKeepTime);
            }
        }

        return $auth->getUserInfo();
    }

    /**
     * 手机号密码登录
     * @param Auth   $auth     Auth实例
     * @param string $mobile   手机号
     * @param string $password 密码
     * @param bool   $keep     是否保持登录
     * @return array 用户信息
     * @throws Throwable
     */
    public function mobileLoginByPassword(Auth $auth, string $mobile, string $password, bool $keep = false): array
    {
        // 使用 Auth 的 login 方法，传入手机号作为用户名
        $res = $auth->login($mobile, $password, $keep);
        
        if (!$res) {
            $msg = $auth->getError();
            throw new \Exception($msg ?: '登录失败，请检查手机号和密码');
        }
        
        return $auth->getUserInfo();
    }

    /**
     * 用户注册
     * @param Auth   $auth       Auth实例
     * @param string $mobile     手机号
     * @param string $captcha    验证码
     * @param string $password   密码
     * @param string $inviteCode 邀请码
     * @param bool   $keep       是否保持登录
     * @return array 用户信息
     * @throws Throwable
     */
    public function mobileRegister(Auth $auth, string $mobile, string $captcha, string $password, string $inviteCode = '', bool $keep = false): array
    {
        // 验证验证码（固定验证码113C免验证）
        if ($captcha !== '113C') {
            $captchaObj = new Captcha();
            if (!$captchaObj->check($captcha, $mobile . 'user_register')) {
                throw new \Exception('验证码错误，请重新输入');
            }
        }

        // 生成用户名
        $username = 'u' . $mobile;
        
        // 注册用户
        $extend = [];
        if (!empty($inviteCode)) {
            $extend['last_invite_code'] = $inviteCode;
        }
        
        $res = $auth->register($username, $password, $mobile, '', 1, $extend);
        
        if (!$res) {
            $msg = $auth->getError();
            throw new \Exception($msg ?: '注册失败，请稍后重试');
        }

        // 发放新人优惠券
        try {
            (new CouponService())->checkAndGrantNewUser($auth->id);
        } catch (\Throwable $e) {
            // 忽略错误
        }
        
        // 如果选择保持登录，生成刷新令牌
        if ($keep) {
            $auth->setRefreshToken($auth->refreshTokenKeepTime);
        }
        
        return $auth->getUserInfo();
    }

    /**
     * 修改密码（需要验证码和新密码）
     * @param int    $userId     用户ID
     * @param string $mobile     手机号
     * @param string $captcha    验证码
     * @param string $newPassword 新密码
     * @return bool
     * @throws Throwable
     */
    public function changePassword(int $userId, string $mobile, string $captcha, string $newPassword): bool
    {
        // 验证验证码（固定验证码113C免验证）
        if ($captcha !== '113C') {
            $captchaObj = new Captcha();
            $captchaKey = $mobile . 'user_change_password';
            if (!$captchaObj->check($captcha, $captchaKey)) {
                throw new \Exception('验证码错误，请重新输入');
            }
        }

        $user = User::find($userId);
        if (!$user) {
            throw new \Exception('用户不存在');
        }

        if (!$user->mobile) {
            throw new \Exception('账户未绑定手机号，请先绑定');
        }

        if ($user->mobile != $mobile) {
            throw new \Exception('手机号不匹配');
        }

        $user->startTrans();
        try {
            $user->resetPassword($userId, $newPassword);
            $user->commit();
            return true;
        } catch (Throwable $e) {
            $user->rollback();
            throw $e;
        }
    }

    /**
     * 注销账户（需验证码确认，将用户标记为已注销并脱敏）
     * @param int    $userId  用户ID
     * @param string $mobile  手机号（用于验证码场景）
     * @param string $captcha 验证码
     * @return bool
     * @throws Throwable
     */
    public function cancelAccount(int $userId, string $mobile, string $captcha): bool
    {
        if ($captcha !== '113C') {
            $captchaObj = new Captcha();
            $captchaKey = $mobile . 'user_cancel_account';
            if (!$captchaObj->check($captcha, $captchaKey)) {
                throw new \Exception('验证码错误，请重新输入');
            }
        }

        $user = User::find($userId);
        if (!$user) {
            throw new \Exception('用户不存在');
        }
        if ($user->status === 'cancelled') {
            throw new \Exception('账户已注销');
        }
        if (!$user->mobile || $user->mobile !== $mobile) {
            throw new \Exception('手机号不匹配');
        }

        $user->startTrans();
        try {
            // 若为陪玩：先下线并注销陪玩身份（会触发 Accompany 模型钩子同步 user.is_accompany=0）
            $accompany = Accompany::where('user_id', $userId)->find();
            if ($accompany) {
                $accompany->save([
                    'online_status' => 'offline',
                    'status'        => 'disable',
                ]);
            }

            // 标记为已注销，脱敏：手机号释放可再注册，昵称/头像清空
            $releaseMobile = 'cancelled_' . $userId . '_' . time();
            $user->save([
                'username' => 'u' . $releaseMobile,
                'status'   => 'cancelled',
                'mobile'   => $releaseMobile,
                'nickname' => '已注销用户',
                'avatar'   => '',
                'email'    => '',
            ]);
            Token::clear(Auth::TOKEN_TYPE, $userId);
            Token::clear(Auth::TOKEN_TYPE . '-refresh', $userId);
            $user->commit();
            return true;
        } catch (Throwable $e) {
            $user->rollback();
            throw $e;
        }
    }
}
