<?php
declare (strict_types=1);

namespace app\merchant\controller;

use Throwable;
use ba\ClickCaptcha;
use ba\Random;
use think\facade\Config;
use think\facade\Validate;
use app\common\facade\Token;
use app\merchant\model\MerchantLog;
use app\merchant\controller\Backend;
use app\common\library\WorkerWsUrl;

class Index extends Backend
{
    protected array $noNeedLogin      = ['logout', 'login', 'refreshToken'];
    protected array $noNeedPermission = ['index'];

    /**
     * 商家端初始化请求
     * @return void
     * @throws Throwable
     */
    public function index(): void
    {
        $merchantInfo          = $this->auth->getInfo();
        if(!empty($merchantInfo)){
            $shop_id = ($merchantInfo['club_id'] ?? 0) > 0 ? $merchantInfo['club_id'] : $merchantInfo['id'];
            $merchantInfo['shop_id'] = $shop_id . '-merchant';
        }
        $merchantInfo['super'] = $this->auth->isSuperAdmin();
        unset($merchantInfo['token'], $merchantInfo['refresh_token']);

        $menus = $this->auth->getMenus();
        if (!$menus) {
            $this->error(__('No background menu, please contact super administrator!'));
        }
        $this->success('', [
            'merchantInfo'  => $merchantInfo,
            'menus'      => $menus,
            'siteConfig' => [
                'siteName'     => get_sys_config('site_name'),
                'version'      => get_sys_config('version'),
                'apiUrl'       => Config::get('buildadmin.api_url'),
                'upload'       => keys_to_camel_case(get_upload_config(), ['max_size', 'save_name', 'allowed_suffixes', 'allowed_mime_types']),
                'cdnUrl'       => full_url(),
                'cdnUrlParams' => Config::get('buildadmin.cdn_url_params'),
                'workerWsUrl'  => WorkerWsUrl::build(),
            ],
            'terminal'   => [
                'phpDevelopmentServer' => str_contains($_SERVER['SERVER_SOFTWARE'], 'Development Server'),
                'npmPackageManager'    => Config::get('terminal.npm_package_manager'),
            ]
        ]);
    }

    /**
     * 商家登录
     * @return void
     * @throws Throwable
     */
    public function login(): void
    {
        // 检查登录态
        if ($this->auth->isLogin()) {
            $this->success(__('You have already logged in. There is no need to log in again~'), [
                'type' => $this->auth::LOGGED_IN
            ], $this->auth::LOGIN_RESPONSE_CODE);
        }

        $captchaSwitch = Config::get('buildadmin.admin_login_captcha');

        // 检查提交
        if ($this->request->isPost()) {
            $username = $this->request->post('username');
            $password = $this->request->post('password');
            $keep     = $this->request->post('keep');

            $rule = [
                'username|' . __('Username') => 'require|length:3,30',
                'password|' . __('Password') => 'require|regex:^(?!.*[&<>"\'\n\r]).{6,32}$',
            ];
            $data = [
                'username' => $username,
                'password' => $password,
            ];
            if ($captchaSwitch) {
                $rule['captchaId|' . __('CaptchaId')] = 'require';
                $rule['captchaInfo|' . __('Captcha')] = 'require';

                $data['captchaId']   = $this->request->post('captchaId');
                $data['captchaInfo'] = $this->request->post('captchaInfo');
            }
            $validate = Validate::rule($rule);
            if (!$validate->check($data)) {
                $this->error($validate->getError());
            }

            if ($captchaSwitch) {
                $captchaObj = new ClickCaptcha();
                if (!$captchaObj->check($data['captchaId'], $data['captchaInfo'])) {
                    $this->error(__('Captcha error'));
                }
            }

            MerchantLog::instance()->setTitle(__('Login'));

            $res = $this->auth->login($username, $password, (bool)$keep);
            if ($res === true) {
                $info = $this->auth->getInfo();
                if(!empty($info)){
                    $shop_id = ($info['club_id'] ?? 0) > 0 ? $info['club_id'] : $info['id'];
                    $info['shop_id'] = $shop_id . '-merchant';
                }
                $this->success(__('Login succeeded!'), [
                    'userInfo' => $info
                ]);
            } else {
                $msg = $this->auth->getError();
                $msg = $msg ?: __('Incorrect user name or password!');
                $this->error($msg);
            }
        }

        $this->success('', [
            'captcha' => $captchaSwitch
        ]);
    }

    /**
     * 商家注销
     * @return void
     */
    public function logout(): void
    {
        if ($this->request->isPost()) {
            $refreshToken = $this->request->post('refreshToken', '');
            if ($refreshToken) Token::delete((string)$refreshToken);
            $this->auth->logout();
            $this->success();
        }
    }

    /**
     * 刷新访问令牌（需 POST refresh_token）
     */
    public function refreshToken(): void
    {
        $refreshToken = $this->request->post('refreshToken');
        if (empty($refreshToken)) {
            $this->error('刷新令牌不能为空');
        }
        $refreshTokenData = Token::get((string)$refreshToken);
        if (!$refreshTokenData || $refreshTokenData['expire_time'] < time()) {
            $this->error('刷新令牌已过期，请重新登录');
        }
        if ($refreshTokenData['type'] != $this->auth::TOKEN_TYPE . '-refresh') {
            $this->error('无效的刷新令牌，请使用登录时返回的 refresh_token，而不是 token');
        }
        $newToken = Random::uuid();
        Token::set($newToken, $this->auth::TOKEN_TYPE, $refreshTokenData['user_id'], (int)Config::get('buildadmin.admin_token_keep_time'));
        $this->success('', [
            'type'  => $this->auth::TOKEN_TYPE . '-refresh',
            'token' => $newToken,
        ]);
    }

}
