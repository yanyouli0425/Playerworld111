<?php

namespace app\api\controller;

use app\admin\model\accompany\Accompany;
use ba\Date;
use Throwable;
use ba\Captcha;
use ba\Random;
use app\common\model\User;
use think\facade\Cache;
use think\facade\Config;
use think\facade\Validate;
use app\common\facade\Token;
use app\common\model\UserScoreLog;
use app\common\model\UserMoneyLog;
use app\common\controller\Frontend;
use app\api\validate\Account as AccountValidate;
use app\common\service\AccountService;
use app\common\service\VipService;
use app\common\service\UserConsumeLevelService;
use app\common\service\UserProfileService;
use app\common\service\ContentModerationService;
use app\common\service\PresenceService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("用户账户API")]
class Account extends Frontend
{
    protected array $noNeedLogin = ['retrievePassword', 'mobileLoginByCode', 'mobileLoginByOneClick', 'mobileLoginByPassword', 'mobileRegister', 'refreshToken'];

    protected array $noNeedPermission = ['verification', 'changeBind'];

    protected AccountService $accountService;
    protected VipService $vipService;
    protected UserProfileService $userProfileService;

    public function initialize(): void
    {
        parent::initialize();
        $this->accountService = new AccountService();
        $this->vipService = new VipService();
        $this->userProfileService = new UserProfileService();
    }

    /**
     * 获取用户信息
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取用户信息"),
        Apidoc\Tag("账户"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/account/getUserInfo"),
        Apidoc\Returned(name:"id",type: "int",desc: "用户ID"),
        Apidoc\Returned(name:"nickname",type: "string",desc: "昵称"),
        Apidoc\Returned(name:"mobile",type: "string",desc: "手机号"),
        Apidoc\Returned(name:"avatar",type: "string",desc: "头像URL"),
        Apidoc\Returned(name:"gender",type: "string",desc: "性别:male=男,female=女,unknown=未知"),
        Apidoc\Returned(name:"money",type: "string",desc: "钻石数量"),
        Apidoc\Returned(name:"cumulative_consumed_diamonds",type: "int",desc: "累计消费钻石"),
        Apidoc\Returned(name:"consume_level",type: "object",desc: "当前消费等级(正式等级,订单完成后同步)"),
        Apidoc\Returned(name:"next_level",type: "object",desc: "下一消费等级(已满级为null)"),
        Apidoc\Returned(name:"remaining_diamonds_to_upgrade",type: "int",desc: "距下一档还差多少钻石"),
        Apidoc\Returned(name:"is_max_level",type: "bool",desc: "是否已达最高启用等级"),
        Apidoc\Returned(name:"progress_percent",type: "int",desc: "当前档到下一档进度0-100"),
        Apidoc\Returned(name:"income_amount",type: "string",desc: "收益金额(元)"),
        Apidoc\Returned(name:"score",type: "int",desc: "积分"),
        Apidoc\Returned(name:"invite_code",type: "string",desc: "邀请码"),
        Apidoc\Returned(name:"is_accompany",type: "int",desc: "是否陪玩:0=否,1=是"),
        Apidoc\Returned(name:"is_merchant",type: "int",desc: "是否商家:0=否,1=是"),
        Apidoc\Returned(name:"background_image",type: "string",desc: "个人主页背景图URL"),
        Apidoc\Returned(name:"accompany_home_background",type: "string",desc: "陪玩主页背景图URL(非陪玩时为空)"),
        Apidoc\Returned(name:"token",type: "string",desc: "访问令牌"),
        Apidoc\Returned(name:"refresh_token",type: "string",desc: "刷新令牌"),
        Apidoc\Returned(name:"is_realname",type: "int",desc: "是否实名认证:0=否,1=是"),
        Apidoc\Returned(name:"has_trade_password",type: "int",desc: "是否设置交易密码:0=否,1=是"),
        Apidoc\Returned(name:"accompany",type: "object",desc: "陪玩信息(如果用户是陪玩则返回,否则为null)", children: [
            ["name" => "presence_status", "type" => "string", "desc" => "心跳在线:online|offline"],
            ["name" => "work_status", "type" => "string", "desc" => "接单中:idle|busy"],
            ["name" => "online_state", "type" => "string", "desc" => "合并态:offline|online|busy(前端优先)"],
            ["name" => "last_seen", "type" => "int", "desc" => "最近心跳时间戳"],
            ["name" => "online_status", "type" => "string", "desc" => "兼容字段(deprecated):offline|online,由online_state映射"],
        ]),
        Apidoc\Returned(name:"vip",type: "object",desc: "VIP信息(如果用户有VIP则返回,否则为null)", children: [
            ["name" => "id", "type" => "int", "desc" => "用户VIP记录ID"],
            ["name" => "vip_id", "type" => "int", "desc" => "VIP套餐ID"],
            ["name" => "vip_name", "type" => "string", "desc" => "VIP套餐名称"],
            ["name" => "start_time", "type" => "string", "desc" => "开始时间,格式:Y-m-d H:i:s"],
            ["name" => "expire_time", "type" => "string", "desc" => "到期时间，永久VIP为空"],
            ["name" => "status", "type" => "string", "desc" => "状态:active=有效,expired=已过期"],
            ["name" => "is_permanent", "type" => "bool", "desc" => "是否永久VIP"],
            ["name" => "is_expired", "type" => "bool", "desc" => "是否已过期"],
            ["name" => "remaining_days", "type" => "int", "desc" => "剩余天数"],
        ]),
    ]
    public function getUserInfo(): void
    {
        $userId = $this->auth->id;
        $userInfo = $this->auth->getUserInfo();
        // 如果是整数移除小数点（例如 100.00 显示为 100）
        $money = floatval($userInfo['money'] ?? 0);
        $userInfo['money'] = ($money == intval($money)) ? intval($money) : $money;
        $userInfo['invite_code'] = $userInfo['invite_code'] ?? '';
        // 检查是否设置交易密码
        $tradePassword = \app\admin\model\user\TradePassword::where('user_id', $userId)->find();
        $userInfo['has_trade_password'] = $tradePassword ? 1 : 0;
        $consumeInfo = (new UserConsumeLevelService())->getUserConsumeInfo((int)$userId);
        $userInfo['consume_level_id'] = $consumeInfo['consume_level_id'];
        $userInfo['cumulative_consumed_diamonds'] = $consumeInfo['cumulative_consumed_diamonds'];
        $userInfo['consume_level'] = $consumeInfo['consume_level'];
        $userInfo['next_level'] = $consumeInfo['next_level'];
        $userInfo['remaining_diamonds_to_upgrade'] = $consumeInfo['remaining_diamonds_to_upgrade'];
        $userInfo['is_max_level'] = $consumeInfo['is_max_level'];
        $userInfo['progress_percent'] = $consumeInfo['progress_percent'];

        // 获取用户陪玩信息
        if($userInfo['is_accompany'] == 1) {
            $accompanyInfo = Accompany::where('user_id', $userId)->find();
            if ($accompanyInfo) {
                $pst = (new PresenceService())->getOnlineState((int)$userId);
                $userInfo['accompany'] = [
                    'presence_status' => $pst['presence_status'],
                    'work_status' => $pst['work_status'],
                    'online_state' => $pst['online_state'],
                    'last_seen' => $pst['last_seen'],
                    'online_status' => ($pst['online_state'] === 'offline') ? 'offline' : 'online',
                ];
            }
        }else{
            $userInfo['accompany'] = null;
        }
        // 获取用户VIP信息
        $vipInfo = $this->vipService->getUserVip($userId);
        if ($vipInfo) {
            $userInfo['vip'] = $vipInfo;
        } else {
            $userInfo['vip'] = null;
        }
        
        $this->success('', $userInfo);
    }

    /**
     * 修改个人信息（头像、个人主页背景图、陪玩主页背景图需审核）
     * @throws Throwable
     */
    #[
        Apidoc\Title("修改个人信息"),
        Apidoc\Tag("账户"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/account/updateProfile"),
        Apidoc\Param(name:"nickname",type: "string",require: false,desc: "昵称(2-20个字符)",mock:"张三"),
        Apidoc\Param(name:"avatar",type: "string",require: false,desc: "头像(文件URL,需审核)",mock:"/storage/default/xxx.jpg"),
        Apidoc\Param(name:"background_image",type: "string",require: false,desc: "个人主页背景图(文件URL,需审核)",mock:"/storage/default/xxx.jpg"),
        Apidoc\Param(name:"accompany_home_background",type: "string",require: false,desc: "陪玩主页背景图(单图,文件URL,需审核,仅陪玩可提交)",mock:"/storage/default/xxx.jpg"),
        Apidoc\Param(name:"gender",type: "int",require: false,desc: "性别:0=未知,1=男,2=女",mock:"1"),
        Apidoc\Param(name:"motto",type: "string",require: false,desc: "签名(最多100个字符)",mock:"个性签名"),
        Apidoc\Returned(name:"message",type: "string",desc: "提示信息"),
        Apidoc\Returned(name:"avatar_audit_id",type: "int",desc: "头像审核记录ID(如果提交了头像)"),
        Apidoc\Returned(name:"background_audit_id",type: "int",desc: "个人主页背景图审核记录ID(如果提交了)"),
        Apidoc\Returned(name:"accompany_home_background_audit_id",type: "int",desc: "陪玩主页背景图审核记录ID(如果提交了)"),
    ]
    public function updateProfile(): void
    {
        $userId = $this->auth->id;
        $data = $this->request->only(['nickname', 'avatar', 'background_image', 'accompany_home_background', 'gender', 'motto']);

        $user = User::find($userId);
        if (!$user) {
            $this->error('用户不存在');
        }

        // 验证昵称长度（2-20个字符）
        if (isset($data['nickname']) && !empty($data['nickname'])) {
            $nicknameLength = mb_strlen($data['nickname'], 'UTF-8');
            if ($nicknameLength < 2 || $nicknameLength > 20) {
                $this->error('昵称长度必须在2-20个字符之间');
            }
        }

        // 验证签名长度（0-100个字符）
        if (isset($data['motto']) && !empty($data['motto'])) {
            $mottoLength = mb_strlen($data['motto'], 'UTF-8');
            if ($mottoLength > 100) {
                $this->error('签名长度不能超过100个字符');
            }
        }

        $avatarAuditId = null;
        $backgroundAuditId = null;
        $accompanyHomeBackgroundAuditId = null;

        $moderation = new ContentModerationService();

        try {
            // 昵称/签名文本机审（开关开启时）：命中风险拦截
            if ($moderation->isEnabled()) {
                $moderationTexts = [];
                if (isset($data['nickname']) && $data['nickname'] !== '') {
                    $moderationTexts[] = (string)$data['nickname'];
                }
                if (isset($data['motto']) && $data['motto'] !== '') {
                    $moderationTexts[] = (string)$data['motto'];
                }
                if (!empty($moderationTexts)) {
                    $moderation->assertPassOrThrow($moderationTexts);
                }
            }

            // 处理头像审核
            if (isset($data['avatar']) && !empty($data['avatar']) && $data['avatar'] !== $user->avatar) {
                $avatarAuditId = $this->userProfileService->submitAudit($userId, 'avatar', $data['avatar']);
                unset($data['avatar']); // 不直接更新，等待审核通过
            }

            // 处理个人主页背景图审核
            if (isset($data['background_image']) && !empty($data['background_image']) && $data['background_image'] !== ($user->background_image ?? '')) {
                $backgroundAuditId = $this->userProfileService->submitAudit($userId, 'background', $data['background_image']);
                unset($data['background_image']); // 不直接更新，等待审核通过
            }

            // 陪玩主页背景图审核（仅陪玩）
            if (isset($data['accompany_home_background'])) {
                if ((int)($user->is_accompany ?? 0) === 1
                    && !empty($data['accompany_home_background'])
                    && $data['accompany_home_background'] !== ($user->accompany_home_background ?? '')) {
                    $accompanyHomeBackgroundAuditId = $this->userProfileService->submitAudit(
                        $userId,
                        'accompany_background',
                        $data['accompany_home_background']
                    );
                }
                unset($data['accompany_home_background']);
            }

            // 更新其他字段
            if (!empty($data)) {
                $user->save($data);
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        // 构建返回结果
        $result = ['message' => '保存成功'];
        if ($avatarAuditId !== null) {
            $result['avatar_audit_id'] = $avatarAuditId;
        }
        if ($backgroundAuditId !== null) {
            $result['background_audit_id'] = $backgroundAuditId;
        }
        if ($accompanyHomeBackgroundAuditId !== null) {
            $result['accompany_home_background_audit_id'] = $accompanyHomeBackgroundAuditId;
        }
        // 仅统计「仍待审核」的项（机审合规会即时生效，不再提示审核中）
        $pendingIds = array_filter([
            '头像'           => $avatarAuditId,
            '个人主页背景图' => $backgroundAuditId,
            '陪玩主页背景图' => $accompanyHomeBackgroundAuditId,
        ]);
        $auditLabels = [];
        if (!empty($pendingIds)) {
            $stillPending = \app\admin\model\user\ProfileAudit::whereIn('id', array_values($pendingIds))
                ->where('audit_status', 'pending')
                ->column('id');
            $stillPending = array_flip($stillPending);
            foreach ($pendingIds as $label => $id) {
                if (isset($stillPending[$id])) {
                    $auditLabels[] = $label;
                }
            }
        }
        if (!empty($auditLabels)) {
            $result['message'] = '保存成功，' . implode('、', $auditLabels) . '已提交审核';
        }

        $this->success($result['message'], $result);
    }

    /**
     * 手机号+验证码登录（没有账号直接注册）
     * @throws Throwable
     */
    #[Apidoc\Title("手机号验证码登录")]
    #[Apidoc\Tag("账户,登录")]
    #[Apidoc\Method("POST")]
    #[Apidoc\Url("/api/account/mobileLoginByCode")]
    #[Apidoc\Param(name:"mobile",type: "string",require: true,desc: "手机号",mock:"@phone")]
    #[Apidoc\Param(name:"captcha",type: "string",require: true,desc: "验证码")]
    #[Apidoc\Returned(name:"userInfo",type: "object",desc: "用户信息",children:[
        ["name" => "id", "type" => "int", "desc" => "用户ID"],
        ["name" => "nickname", "type" => "string", "desc" => "昵称"],
        ["name" => "mobile", "type" => "string", "desc" => "手机号"],
        ["name" => "avatar", "type" => "string", "desc" => "头像URL"],
        ["name" => "gender", "type" => "string", "desc" => "性别"],
        ["name" => "money", "type" => "string", "desc" => "钻石"],
        ["name" => "score", "type" => "int", "desc" => "积分"],
        ["name" => "invite_code", "type" => "string", "desc" => "邀请码"],
        ["name" => "token", "type" => "string", "desc" => "访问令牌"],
        ["name" => "refresh_token", "type" => "string", "desc" => "刷新令牌"],
    ])]
    public function mobileLoginByCode(): void
    {
        $params = $this->request->only(['mobile', 'captcha']);
        
        // 验证参数
        $validate = Validate::rule([
            'mobile'  => 'require|mobile',
            'captcha' => 'require',
        ])->message([
            'mobile.require'  => '手机号不能为空',
            'mobile.mobile'   => '手机号格式错误',
            'captcha.require' => '验证码不能为空',
        ]);
        
        if (!$validate->check($params)) {
            $this->error($validate->getError());
        }

        try {
            $userInfo = $this->accountService->mobileLoginByCode($this->auth, $params['mobile'], $params['captcha']);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }
        
        $this->success('登录成功', [
            'userInfo' => $userInfo,
        ]);
    }

    /**
     * APP 一键登录（阿里云号码认证 GetMobile）
     * @throws Throwable
     */
    #[Apidoc\Title("一键登录(阿里云取号)")]
    #[Apidoc\Tag("账户,登录")]
    #[Apidoc\Method("POST")]
    #[Apidoc\Url("/api/account/mobileLoginByOneClick")]
    #[Apidoc\Param(name:"access_token",type: "string",require: true,desc: "APP 号码认证 SDK 返回的 AccessToken（一次性）")]
    #[Apidoc\Param(name:"out_id",type: "string",require: false,desc: "可选外部流水号，对应阿里云 OutId")]
    #[Apidoc\Param(name:"keep",type: "int",require: false,desc: "是否保持登录(1=是,0=否)")]
    #[Apidoc\Returned(name:"userInfo",type: "object",desc: "用户信息",children:[
        ["name" => "id", "type" => "int", "desc" => "用户ID"],
        ["name" => "nickname", "type" => "string", "desc" => "昵称"],
        ["name" => "mobile", "type" => "string", "desc" => "手机号"],
        ["name" => "avatar", "type" => "string", "desc" => "头像URL"],
        ["name" => "gender", "type" => "string", "desc" => "性别"],
        ["name" => "money", "type" => "string", "desc" => "钻石"],
        ["name" => "score", "type" => "int", "desc" => "积分"],
        ["name" => "invite_code", "type" => "string", "desc" => "邀请码"],
        ["name" => "token", "type" => "string", "desc" => "访问令牌"],
        ["name" => "refresh_token", "type" => "string", "desc" => "刷新令牌"],
    ])]
    public function mobileLoginByOneClick(): void
    {
        $rateKey = 'api_oneclick_login:' . md5($this->request->ip());
        $n       = (int)Cache::get($rateKey, 0);
        if ($n >= 30) {
            $this->error('操作过于频繁，请稍后再试');
            return;
        }
        Cache::set($rateKey, $n + 1, 60);

        $params = $this->request->post(['access_token', 'out_id', 'keep']);
        $token  = isset($params['access_token']) ? trim((string)$params['access_token']) : '';
        if ($token === '') {
            $this->error('access_token 不能为空');
            return;
        }

        $outId = isset($params['out_id']) ? trim((string)$params['out_id']) : '';
        $keep  = !empty($params['keep']);

        try {
            $userInfo = $this->accountService->mobileLoginByOneClickToken(
                $this->auth,
                $token,
                $keep,
                $outId !== '' ? $outId : null
            );
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }

        $this->success('登录成功', [
            'userInfo' => $userInfo,
        ]);
    }

    /**
     * 手机号密码登录
     * @throws Throwable
     */
    #[Apidoc\Title("手机号密码登录")]
    #[Apidoc\Tag("账户,登录")]
    #[Apidoc\Method("POST")]
    #[Apidoc\Url("/api/account/mobileLoginByPassword")]
    #[Apidoc\Param(name:"mobile",type: "string",require: true,desc: "手机号",default:"18888888888")]
    #[Apidoc\Param(name:"password",type: "string",require: true,desc: "密码",default:"123456")]
    #[Apidoc\Param(name:"keep",type: "int",require: false,desc: "是否保持登录(1=是,0=否)")]
    #[Apidoc\Returned(name:"userInfo",type: "object",desc: "用户信息",children:[
        ["name" => "id", "type" => "int", "desc" => "用户ID"],
        ["name" => "nickname", "type" => "string", "desc" => "昵称"],
        ["name" => "mobile", "type" => "string", "desc" => "手机号"],
        ["name" => "avatar", "type" => "string", "desc" => "头像URL"],
        ["name" => "gender", "type" => "string", "desc" => "性别"],
        ["name" => "money", "type" => "string", "desc" => "钻石"],
        ["name" => "score", "type" => "int", "desc" => "积分"],
        ["name" => "invite_code", "type" => "string", "desc" => "邀请码"],
        ["name" => "token", "type" => "string", "desc" => "访问令牌"],
        ["name" => "refresh_token", "type" => "string", "desc" => "刷新令牌"],
    ])]
    public function mobileLoginByPassword(): void
    {
        $params = $this->request->only(['mobile', 'password', 'keep']);
        
        // 验证参数
        $validate = Validate::rule([
            'mobile'   => 'require|mobile',
            'password' => 'require|regex:^(?!.*[&<>"\'\n\r]).{6,32}$',
        ])->message([
            'mobile.require'   => '手机号不能为空',
            'mobile.mobile'    => '手机号格式错误',
            'password.require' => '密码不能为空',
            'password.regex'   => '密码格式不正确',
        ]);
        
        if (!$validate->check($params)) {
            $this->error($validate->getError());
        }

        try {
            $userInfo = $this->accountService->mobileLoginByPassword(
                $this->auth,
                $params['mobile'],
                $params['password'],
                !empty($params['keep'])
            );
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }
        
        $this->success('登录成功', [
            'userInfo' => $userInfo,
        ]);
    }

    /**
     * 用户注册
     * @throws Throwable
     */
    #[
        Apidoc\Title("用户注册"),
        Apidoc\Tag("账户,注册"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/account/mobileRegister"),
        Apidoc\Param(name:"mobile",type: "string",require: true,desc: "手机号",mock:"@phone"),
        Apidoc\Param(name:"captcha",type: "string",require: true,desc: "验证码"),
        Apidoc\Param(name:"password",type: "string",require: true,desc: "密码"),
        Apidoc\Param(name:"invite_code",type: "string",require: false,desc: "邀请码"),
        Apidoc\Param(name:"keep",type: "int",require: false,desc: "是否保持登录(1=是,0=否)"),
        Apidoc\Returned(name:"userInfo",type: "object",desc: "用户信息",children:[
        ["name" => "id", "type" => "int", "desc" => "用户ID"],
        ["name" => "nickname", "type" => "string", "desc" => "昵称"],
        ["name" => "mobile", "type" => "string", "desc" => "手机号"],
        ["name" => "avatar", "type" => "string", "desc" => "头像URL"],
        ["name" => "gender", "type" => "string", "desc" => "性别"],
        ["name" => "money", "type" => "string", "desc" => "钻石"],
        ["name" => "score", "type" => "int", "desc" => "积分"],
        ["name" => "invite_code", "type" => "string", "desc" => "邀请码"],
        ["name" => "token", "type" => "string", "desc" => "访问令牌"],
        ["name" => "refresh_token", "type" => "string", "desc" => "刷新令牌"],
    ])]
    public function mobileRegister(): void
    {
        $params = $this->request->only(['mobile', 'captcha', 'password', 'invite_code', 'keep']);
        
        // 验证参数
        $validate = Validate::rule([
            'mobile'     => 'require|mobile|unique:user',
            'captcha'    => 'require',
            'password'   => 'require|regex:^(?!.*[&<>"\'\n\r]).{6,32}$',
            'invite_code' => 'string',
        ])->message([
            'mobile.require'     => '手机号不能为空',
            'mobile.mobile'      => '手机号格式错误',
            'mobile.unique'      => '手机号已被注册',
            'captcha.require'    => '验证码不能为空',
            'password.require'   => '密码不能为空',
            'password.regex'     => '密码格式不正确',
        ]);
        
        if (!$validate->check($params)) {
            $this->error($validate->getError());
        }

        try {
            $userInfo = $this->accountService->mobileRegister(
                $this->auth,
                $params['mobile'],
                $params['captcha'],
                $params['password'],
                $params['invite_code'] ?? '',
                !empty($params['keep'])
            );
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }
        
        $this->success('注册并登录成功', [
            'userInfo' => $userInfo,
        ]);
    }

    /**
     * 刷新token
     * 无需主动删除原 token，由 token 驱动自行实现过期 token 清理，可避免并发场景下无法获取到过期 token 数据
     * 注意：需要使用 refresh_token（刷新令牌），而不是 token（访问令牌）
     * refresh_token 在登录时，如果传入 keep=1 参数，会在返回的 userInfo.refresh_token 中获取
     * @throws Throwable
     */
    #[
        Apidoc\Title("刷新token"),
        Apidoc\Tag("账户,登录"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/account/refreshToken"),
        Apidoc\Param(name:"refreshToken",type: "string",require: true,desc: "刷新令牌（注意：不是访问令牌token，而是登录时返回的refresh_token）",mock:"uuid-string"),
        Apidoc\Returned(name:"token",type: "string",desc: "新的访问令牌"),
        Apidoc\Returned(name:"type",type: "string",desc: "令牌类型"),
    ]
    public function refreshToken(): void
    {
        $refreshToken = $this->request->post('refreshToken');
        if (empty($refreshToken)) {
            $this->error('刷新令牌不能为空');
        }
        
        $refreshTokenData = Token::get($refreshToken);

        if (!$refreshTokenData || $refreshTokenData['expire_time'] < time()) {
            $this->error('刷新令牌已过期，请重新登录');
        }

        // 只处理会员token刷新
        if ($refreshTokenData['type'] != $this->auth::TOKEN_TYPE . '-refresh') {
            $this->error('无效的刷新令牌，请使用登录时返回的 refresh_token，而不是 token');
        }

        $newToken = Random::uuid();
        Token::set($newToken, $this->auth::TOKEN_TYPE, $refreshTokenData['user_id'], (int)Config::get('buildadmin.user_token_keep_time'));

        $this->success('', [
            'type'  => $this->auth::TOKEN_TYPE . '-refresh',
            'token' => $newToken,
        ]);
    }

    /**
     * 退出登录
     * @throws Throwable
     */
    #[Apidoc\Title("退出登录")]
    #[Apidoc\Tag("账户,登录")]
    #[Apidoc\Method("POST")]
    #[Apidoc\Url("/api/account/logout")]
    #[Apidoc\Param(name:"refreshToken",type: "string",require: false,desc: "刷新令牌（可选，传入则删除刷新令牌）")]
    #[Apidoc\Returned(name:"message",type: "string",desc: "提示信息")]
    public function logout(): void
    {
        if ($this->request->isPost()) {
            $refreshToken = $this->request->post('refreshToken', '');
            if ($refreshToken) {
                Token::delete((string)$refreshToken);
            }
            $this->auth->logout();
            $this->success('退出登录成功');
        }
    }

    /**
     * 修改密码（需要验证码和新密码）
     * @throws Throwable
     */
    #[Apidoc\Title("修改密码")]
    #[Apidoc\Tag("账户,密码")]
    #[Apidoc\Method("POST")]
    #[Apidoc\Url("/api/account/changePassword")]
    #[Apidoc\Param(name:"captcha",type: "string",require: true,desc: "验证码")]
    #[Apidoc\Param(name:"newPassword",type: "string",require: true,desc: "新密码")]
    #[Apidoc\Returned(name:"message",type: "string",desc: "提示信息")]
    public function changePassword(): void
    {
        if ($this->request->isPost()) {
            $model  = $this->auth->getUser();
            $params = $this->request->only(['captcha', 'newPassword']);

            // 验证参数
            $validate = Validate::rule([
                'captcha'    => 'require',
                'newPassword' => 'require|regex:^(?!.*[&<>"\'\n\r]).{6,32}$',
            ])->message([
                'captcha.require'    => '验证码不能为空',
                'newPassword.require' => '新密码不能为空',
                'newPassword.regex'   => '密码格式不正确',
            ]);
            
            if (!$validate->check($params)) {
                $this->error($validate->getError());
            }

            // 获取用户手机号用于验证码验证
            if (!$model->mobile) {
                $this->error('账户未绑定手机号，请先绑定');
            }

            // 验证密码格式
            try {
                $validate = new AccountValidate();
                $validate->scene('changePassword')->check(['password' => $params['newPassword']]);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
            }

            try {
                $this->accountService->changePassword(
                    $this->auth->id,
                    $model->mobile,
                    $params['captcha'],
                    $params['newPassword']
                );
            } catch (Throwable $e) {
                $this->error($e->getMessage());
                return;
            }
            
            $this->auth->logout();
            $this->success('密码修改成功，请重新登录');
        }
    }

    /**
     * 积分日志
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取积分记录列表"),
        Apidoc\Tag("账户"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/account/integral"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"20"),
        Apidoc\Query(name:"start_time",type: "string",require: false,desc: "开始时间(时间戳或日期字符串,如:2024-01-01 00:00:00)"),
        Apidoc\Query(name:"end_time",type: "string",require: false,desc: "结束时间(时间戳或日期字符串,如:2024-12-31 23:59:59)"),
        Apidoc\Returned(name:"list",type: "array",desc: "积分记录列表",children: [
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "score", "type" => "int", "desc" => "变更积分(正数为增加,负数为减少)"],
            ["name" => "before", "type" => "int", "desc" => "变更前积分"],
            ["name" => "after", "type" => "int", "desc" => "变更后积分"],
            ["name" => "memo", "type" => "string", "desc" => "备注"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间(时间戳)"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function integral(): void
    {
        $page = (int)$this->request->request('page', 1);
        $limit = (int)$this->request->request('limit', 20);
        $startTime = $this->request->request('start_time', '');
        $endTime = $this->request->request('end_time', '');

        $integralModel = new UserScoreLog();
        $query = $integralModel->where('user_id', $this->auth->id);

        // 时间范围筛选
        if (!empty($startTime) || !empty($endTime)) {
            $startTimestamp = null;
            $endTimestamp = null;

            // 处理开始时间
            if (!empty($startTime)) {
                if (is_numeric($startTime)) {
                    $startTimestamp = (int)$startTime;
                } else {
                    $startTimestamp = strtotime($startTime);
                }
                if ($startTimestamp === false) {
                    $this->error('开始时间格式错误');
                    return;
                }
            }

            // 处理结束时间
            if (!empty($endTime)) {
                if (is_numeric($endTime)) {
                    $endTimestamp = (int)$endTime;
                } else {
                    $endTimestamp = strtotime($endTime);
                    if ($endTimestamp === false) {
                        $this->error('结束时间格式错误');
                        return;
                    }
                    // 如果结束时间不包含时分秒（且是日期字符串），则设置为当天的23:59:59
                    if (!str_contains($endTime, ':')) {
                        $adjustedTimestamp = strtotime(date('Y-m-d', $endTimestamp) . ' 23:59:59');
                        if ($adjustedTimestamp === false) {
                            $this->error('结束时间格式错误');
                            return;
                        }
                        $endTimestamp = $adjustedTimestamp;
                    }
                }
            }

            // 应用时间范围筛选
            if ($startTimestamp !== null && $endTimestamp !== null) {
                $query->whereBetween('create_time', [$startTimestamp, $endTimestamp]);
            } elseif ($startTimestamp !== null) {
                $query->where('create_time', '>=', $startTimestamp);
            } elseif ($endTimestamp !== null) {
                $query->where('create_time', '<=', $endTimestamp);
            }
        }

        // 同一秒内可能插入多条记录（支付扣款/自动充值/退款等），仅按 create_time 会导致顺序不稳定
        $res = $query->order('create_time desc,id desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ]);

        $this->success('', [
            'list'  => $res->items(),
            'total' => $res->total(),
        ]);
    }

    /**
     * 钻石日志
     * @throws Throwable
     */
    public function balance(): void
    {
        $limit      = $this->request->request('limit');
        $moneyModel = new UserMoneyLog();
        $res        = $moneyModel->where('user_id', $this->auth->id)
            // 同一秒内可能插入多条记录（支付扣款/自动充值/退款等），仅按 create_time 会导致顺序不稳定
            ->order('create_time desc,id desc')
            ->paginate($limit);

        $this->success('', [
            'list'  => $res->items(),
            'total' => $res->total(),
        ]);
    }

    /**
     * 注销账户（需验证码确认，注销后退出登录）
     * @throws Throwable
     */
    #[
        Apidoc\Title("注销账户"),
        Apidoc\Tag("账户"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/account/cancelAccount"),
        Apidoc\Param(name:"captcha",type: "string",require: true,desc: "验证码（发送到当前绑定手机号）"),
        Apidoc\Returned(name:"message",type: "string",desc: "提示信息"),
    ]
    public function cancelAccount(): void
    {
        $userId = $this->auth->id;
        $user = $this->auth->getUser();
        if (!$user || !$user->mobile) {
            $this->error('账户未绑定手机号，无法注销');
        }
        $captcha = $this->request->post('captcha', '');
        if ($captcha === '') {
            $this->error('验证码不能为空');
        }
        try {
            $this->accountService->cancelAccount($userId, $user->mobile, $captcha);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }
        $this->auth->logout();
        $this->success('账户已注销');
    }

    /**
     * 忘记密码（找回密码）
     * @throws Throwable
     */
    #[
        Apidoc\Title("忘记密码"),
        Apidoc\Tag("账户,密码"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/account/retrievePassword"),
        Apidoc\Param(name:"type",type: "string",require: true,desc: "找回方式:email=邮箱,mobile=手机号",mock:"mobile"),
        Apidoc\Param(name:"account",type: "string",require: true,desc: "账号(邮箱或手机号,根据type决定)",mock:"18888888888"),
        Apidoc\Param(name:"captcha",type: "string",require: true,desc: "验证码"),
        Apidoc\Param(name:"password",type: "string",require: true,desc: "新密码(6-32位,不能包含特殊字符)"),
        Apidoc\Returned(name:"message",type: "string",desc: "提示信息"),
    ]
    public function retrievePassword(): void
    {
        $params = $this->request->only(['type', 'account', 'captcha', 'password']);
        try {
            $validate = new AccountValidate();
            $validate->scene('retrievePassword')->check($params);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        if ($params['type'] == 'email') {
            $user = User::where('email', $params['account'])->find();
        } else {
            $user = User::where('mobile', $params['account'])->find();
        }
        if (!$user) {
            $this->error(__('Account does not exist~'));
        }

        // 验证验证码（固定验证码113C免验证）
        if ($params['captcha'] !== '113C') {
            $captchaObj = new Captcha();
            if (!$captchaObj->check($params['captcha'], $params['account'] . 'user_retrieve_pwd')) {
                $this->error(__('Please enter the correct verification code'));
            }
        }

        if ($user->resetPassword($user->id, $params['password'])) {
            $this->success(__('Password has been changed~'));
        } else {
            $this->error(__('Failed to modify password, please try again later~'));
        }
    }
}