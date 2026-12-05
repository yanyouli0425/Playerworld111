<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\SmsService;
use think\facade\Validate;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("短信验证码")]
class Sms extends Frontend
{
    protected array $noNeedLogin = ['send'];

    protected SmsService $smsService;

    public function initialize(): void
    {
        parent::initialize();
        $this->smsService = new SmsService();
    }

    /**
     * 发送短信验证码
     * @throws Throwable
     */
    #[Apidoc\Title("发送短信验证码")]
    #[Apidoc\Tag("短信,验证码")]
    #[Apidoc\Method("POST")]
    #[Apidoc\Url("/api/sms/send")]
    #[Apidoc\Param(name:"mobile",type: "string",require: true,desc: "手机号",mock:"@phone")]
    #[Apidoc\Param(name:"template_code",type: "string",require: true,desc: "模板代码(user_register=用户注册,user_login=用户登录,user_retrieve_pwd=找回密码,user_change_password=修改密码,user_change_mobile=修改手机号,user_mobile_verify=验证账户,user_cancel_account=注销账户)")]
    #[Apidoc\Param(name:"password",type: "string",require: false,desc: "账户密码(仅user_mobile_verify模板需要)")]
    #[Apidoc\Returned(name:"message",type: "string",desc: "提示信息")]
    public function send()
    {
        $params   = $this->request->post(['mobile', 'template_code', 'password']);
        $validate = Validate::rule([
            'mobile'        => 'require|mobile',
            'template_code' => 'require',
        ])->message([
            'mobile'        => '手机号格式错误',
            'template_code' => '参数错误',
        ]);
        if (!$validate->check($params)) {
            $this->error($validate->getError());
        }

        // 通过手机号验证账户（user_mobile_verify模板需要验证密码）
        if ($params['template_code'] == 'user_mobile_verify') {
            if (!$this->auth->isLogin()) {
                $this->error('请先登录');
            }
            if ($this->auth->mobile != $params['mobile']) {
                $this->error('请使用账户绑定的手机号发送验证码');
            }
            // 验证账户密码
            if (empty($params['password'])) {
                $this->error('密码不能为空');
            }
            if (!verify_password($params['password'], $this->auth->password, ['salt' => $this->auth->salt])) {
                $this->error('密码错误');
            }
        }

        try {
            $this->smsService->send(
                $params['mobile'],
                $params['template_code'],
                $this->auth->isLogin(),
                $this->auth->isLogin() ? $this->auth->mobile : ''
            );
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }
        
        $this->success('短信发送成功');
    }
}