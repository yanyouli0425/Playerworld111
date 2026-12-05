<?php

namespace app\common\service;

use Throwable;
use ba\Captcha;
use think\facade\Event;
use app\common\model\User;
use modules\sms\Sms as smsLib;

/**
 * 短信服务类
 */
class SmsService
{
    /**
     * 发送短信验证码
     * @param string $mobile       手机号
     * @param string $templateCode 模板代码
     * @param bool   $isLogin      是否已登录
     * @param string $authMobile   已登录用户的手机号
     * @return void
     * @throws Throwable
     */
    public function send(
        string $mobile,
        string $templateCode,
        bool $isLogin = false,
        string $authMobile = ''
    ): void {
        // 检查频繁发送
        $captchaObj = new Captcha();
        $captcha = $captchaObj->getCaptchaData($mobile . $templateCode);
        // if ($captcha && time() - $captcha['create_time'] < 60) {
        //     throw new \Exception('短信发送过于频繁，请稍后再试');
        // }

        // 检查号码占用
        $userInfo = User::where('mobile', $mobile)->find();
        if ($templateCode == 'user_register' && $userInfo) {
            throw new \Exception('手机号已被注册，请直接登录');
        } elseif ($templateCode == 'user_change_mobile' && $userInfo) {
            throw new \Exception('手机号已被占用');
        } elseif (in_array($templateCode, ['user_retrieve_pwd', 'user_mobile_verify']) && !$userInfo) {
            throw new \Exception('手机号未注册');
        }
        
        // user_change_password 模板码需要已登录且手机号匹配
        if ($templateCode == 'user_change_password') {
            if (!$isLogin) {
                throw new \Exception('请先登录');
            }
            if ($authMobile != $mobile) {
                throw new \Exception('请使用账户绑定的手机号发送验证码');
            }
        }

        // 通过手机号验证账户（密码验证在Controller层完成）
        if ($templateCode == 'user_mobile_verify') {
            if (!$isLogin) {
                throw new \Exception('请先登录');
            }
            if ($authMobile != $mobile) {
                throw new \Exception('请使用账户绑定的手机号发送验证码');
            }
        }

        // 监听短信模板分析完成
        Event::listen('TemplateAnalysisAfter', function ($templateData) use ($mobile, $templateCode, $captchaObj) {
            // 存储验证码
            if (array_key_exists('code', $templateData['variables'])) {
                $captchaObj->create($mobile . $templateCode, $templateData['variables']['code']);
            }
            if (array_key_exists('alnum', $templateData['variables'])) {
                $captchaObj->create($mobile . $templateCode, $templateData['variables']['alnum']);
            }
        });

        try {
            smsLib::send($templateCode, $mobile);
        } catch (Throwable $e) {
            if (!env('APP_DEBUG', false)) {
                throw new \Exception('短信发送失败，请联系网站管理员');
            } else {
                throw $e;
            }
        }
    }
}
