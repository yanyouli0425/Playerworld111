<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\UserFollowService;
use app\admin\service\UserBehaviorService;
use app\admin\model\UserBehaviorType;
use hg\apidoc\annotation as Apidoc;

/**
 * 用户管理控制器
 * @property UserFollowService $userFollowService
 */
#[Apidoc\Title("用户管理")]
class User extends Frontend
{
    /**
     * 无需登录的方法列表
     * @var array
     */
    protected array $noNeedLogin = ['getProfile'];

    /**
     * 用户关注服务
     * @var UserFollowService
     */
    protected UserFollowService $userFollowService;
    protected UserBehaviorService $userBehaviorService;

    /**
     * 初始化控制器
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();
        $this->userFollowService = new UserFollowService();
        $this->userBehaviorService = new UserBehaviorService();
    }

    /**
     * 关注/取关用户（切换状态）
     * @return void
     * @throws Throwable
     */
    #[Apidoc\Title("关注/取关用户")]
    #[Apidoc\Tag("用户管理")]
    #[Apidoc\Method("POST")]
    #[Apidoc\Url("/api/user/follow")]
    #[Apidoc\Param(name:"followed_user_id",type: "int",require: true,desc: "被关注用户ID",mock:"2")]
    #[Apidoc\Returned(name:"success",type: "bool",desc: "是否成功")]
    #[Apidoc\Returned(name:"data",type: "object",desc: "返回数据",children: [
        ["name" => "is_followed", "type" => "bool", "desc" => "当前关注状态"],
        ["name" => "msg", "type" => "string", "desc" => "提示信息"]
    ])]
    public function follow(): void
    {
        $followedUserId = (int)$this->request->param('followed_user_id', 0);
        $followerUserId = $this->auth->id;

        // 参数验证
        if ($followedUserId <= 0) {
            $this->error('被关注用户ID不能为空');
            return;
        }

        if ($followerUserId === $followedUserId) {
            $this->error('不能对自己进行操作');
            return;
        }

        try {
            $result = $this->userFollowService->toggleFollow($followerUserId, $followedUserId);
            $msg = $result['msg'];
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        if (!empty($result['is_followed'])) {
            try {
                $this->userBehaviorService->recordBehavior(
                    (int)$followerUserId,
                    UserBehaviorType::TYPE_FOLLOW_USER,
                    [
                        'content_type' => 0,
                        'content_id' => (int)$followedUserId,
                    ],
                    true
                );
            } catch (Throwable $e) {
            }
        }

        $this->success($msg, $result);
    }

    /**
     * 获取关注列表
     * @return void
     */
    #[Apidoc\Title("获取关注列表")]
    #[Apidoc\Tag("用户管理")]
    #[Apidoc\Method("GET")]
    #[Apidoc\Url("/api/user/following")]
    #[Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1")]
    #[Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"20")]
    #[Apidoc\Returned(name:"list",type: "array",desc: "关注列表",children: [
        ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
        ["name" => "nickname", "type" => "string", "desc" => "昵称"],
        ["name" => "avatar", "type" => "string", "desc" => "头像URL"],
        ["name" => "invite_code", "type" => "string", "desc" => "邀请码"],
        ["name" => "gender", "type" => "int", "desc" => "性别:0=未知,1=男,2=女"],
        ["name" => "gender_text", "type" => "string", "desc" => "性别文本"],
        ["name" => "signature", "type" => "string", "desc" => "个性签名"],
        ["name" => "followed_at", "type" => "string", "desc" => "关注时间"],
    ])]
    #[Apidoc\Returned(name:"total",type: "int",desc: "总数量")]
    #[Apidoc\Returned(name:"page",type: "int",desc: "当前页码")]
    #[Apidoc\Returned(name:"limit",type: "int",desc: "每页数量")]
    public function following(): void
    {
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 20);
        $userId = $this->auth->id;

        try {
            $result = $this->userFollowService->getFollowingList($userId, $page, $limit);
        } catch (Throwable $e) {
            $this->error('获取关注列表失败');
        }
        $this->success('', $result);
    }

    /**
     * 获取粉丝列表
     * @return void
     */
    #[Apidoc\Title("获取粉丝列表")]
    #[Apidoc\Tag("用户管理")]
    #[Apidoc\Method("GET")]
    #[Apidoc\Url("/api/user/followers")]
    #[Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1")]
    #[Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"20")]
    #[Apidoc\Returned(name:"list",type: "array",desc: "粉丝列表",children: [
        ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
        ["name" => "nickname", "type" => "string", "desc" => "昵称"],
        ["name" => "avatar", "type" => "string", "desc" => "头像URL"],
        ["name" => "invite_code", "type" => "string", "desc" => "邀请码"],
        ["name" => "gender", "type" => "int", "desc" => "性别:0=未知,1=男,2=女"],
        ["name" => "gender_text", "type" => "string", "desc" => "性别文本"],
        ["name" => "signature", "type" => "string", "desc" => "个性签名"],
        ["name" => "followed_at", "type" => "string", "desc" => "关注时间"],
        ["name" => "is_mutual_following", "type" => "bool", "desc" => "是否互相关注"],
    ])]
    #[Apidoc\Returned(name:"total",type: "int",desc: "总数量")]
    #[Apidoc\Returned(name:"page",type: "int",desc: "当前页码")]
    #[Apidoc\Returned(name:"limit",type: "int",desc: "每页数量")]
    public function followers(): void
    {
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 20);
        $userId = $this->auth->id;

        // 参数验证
        if ($page <= 0) {
            $page = 1;
        }
        if ($limit <= 0 || $limit > 100) {
            $limit = 20;
        }

        try {
            $result = $this->userFollowService->getFollowerList($userId, $page, $limit);
        } catch (Throwable $e) {
            $this->error('获取粉丝列表失败');
        }
        $this->success('', $result);
    }

    /**
     * 获取关注统计
     * @return void
     */
    #[Apidoc\Title("获取关注统计")]
    #[Apidoc\Tag("用户管理")]
    #[Apidoc\Method("GET")]
    #[Apidoc\Url("/api/user/followStats")]
    #[Apidoc\Returned(name:"following_count",type: "int",desc: "关注数量")]
    #[Apidoc\Returned(name:"follower_count",type: "int",desc: "粉丝数量")]
    public function followStats(): void
    {
        $userId = $this->auth->id;

        try {
            $stats = $this->userFollowService->getFollowStats($userId);
        } catch (Throwable $e) {
            $this->error('获取关注统计失败');
        }
        $this->success('', $stats);
    }

    /**
     * 获取用户主页信息
     * @return void
     */
    #[Apidoc\Title("获取用户主页信息")]
    #[Apidoc\Tag("用户管理")]
    #[Apidoc\Method("GET")]
    #[Apidoc\Url("/api/user/getProfile")]
    #[Apidoc\Query(name:"user_id",type: "int",require: true,desc: "用户ID",mock:"1")]
    #[Apidoc\Returned(name:"user_id",type: "int",desc: "用户ID")]
    #[Apidoc\Returned(name:"nickname",type: "string",desc: "昵称")]
    #[Apidoc\Returned(name:"avatar",type: "string",desc: "头像URL")]
    #[Apidoc\Returned(name:"invite_code",type: "string",desc: "邀请码")]
    #[Apidoc\Returned(name:"background_image",type: "string",desc: "个人主页背景图URL")]
    #[Apidoc\Returned(name:"accompany_home_background",type: "string",desc: "陪玩主页背景图URL")]
    #[Apidoc\Returned(name:"following_count",type: "int",desc: "关注数量")]
    #[Apidoc\Returned(name:"follower_count",type: "int",desc: "粉丝数量")]
    #[Apidoc\Returned(name:"is_accompany",type: "bool",desc: "是否是陪玩")]
    #[Apidoc\Returned(name:"is_followed",type: "bool",desc: "是否已关注（当前登录用户是否关注了该用户，未登录时为false）")]
    #[Apidoc\Returned(name:"vip",type: "object",desc: "VIP信息(未开通为null;仅展示字段,不含累计消费/进度)",children: [
        ["name" => "id", "type" => "int", "desc" => "用户VIP记录ID"],
        ["name" => "vip_id", "type" => "int", "desc" => "VIP等级ID"],
        ["name" => "vip_name", "type" => "string", "desc" => "VIP等级名称"],
        ["name" => "is_permanent", "type" => "bool", "desc" => "是否永久VIP"],
        ["name" => "consume_level", "type" => "object", "desc" => "该VIP绑定的消费等级要求(可能为null)", "children" => [
            ["name" => "id", "type" => "int", "desc" => "消费等级ID"],
            ["name" => "name", "type" => "string", "desc" => "消费等级名称"],
            ["name" => "min_consumed_diamonds", "type" => "int", "desc" => "达到该等级所需累计消费钻石"],
        ]],
    ])]
    #[Apidoc\Returned(name:"consume_level",type: "object",desc: "用户当前消费等级(未开通/无等级时为null;仅当前等级,不含累计消费/下一级/进度)",children: [
        ["name" => "id", "type" => "int", "desc" => "消费等级ID"],
        ["name" => "name", "type" => "string", "desc" => "消费等级名称"],
        ["name" => "min_consumed_diamonds", "type" => "int", "desc" => "该等级最低累计消费钻石(等级门槛)"],
    ])]
    public function getProfile(): void
    {
        $userId = (int)$this->request->param('user_id', 0);
        $currentUserId = $this->auth->id ?? 0;

        // 参数验证
        if ($userId <= 0) {
            $this->error('用户ID不能为空');
            return;
        }

        try {
            $profile = $this->userFollowService->getUserProfile($userId, $currentUserId);
            if (empty($profile)) {
                throw new \Exception('用户不存在');
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        if ($currentUserId > 0 && $currentUserId !== $userId) {
            try {
                $this->userBehaviorService->recordBehavior(
                    (int)$currentUserId,
                    UserBehaviorType::TYPE_SEARCH_CONTENT,
                    [
                        'content_type' => 0,
                        'content_id' => (int)$userId,
                    ],
                    true
                );
            } catch (Throwable $e) {
            }
        }

        $this->success('', $profile);
    }

    /**
     * 批量获取用户 VIP / 消费等级展示信息
     * @return void
     */
    #[Apidoc\Title("批量获取用户VIP与消费等级")]
    #[Apidoc\Tag("用户管理")]
    #[Apidoc\Method("GET")]
    #[Apidoc\Url("/api/user/getUsersVipConsumeLevel")]
    #[Apidoc\Query(name:"user_ids",type: "string",require: true,desc: "用户ID列表，逗号分隔，如 1,2,3",mock:"1,2,3")]
    #[Apidoc\Returned(name:"list",type: "array",desc: "按入参顺序返回",children: [
        ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
        ["name" => "vip", "type" => "object", "desc" => "VIP信息(未开通为null;仅展示字段)", "children" => [
            ["name" => "id", "type" => "int", "desc" => "用户VIP记录ID"],
            ["name" => "vip_id", "type" => "int", "desc" => "VIP等级ID"],
            ["name" => "vip_name", "type" => "string", "desc" => "VIP等级名称"],
            ["name" => "is_permanent", "type" => "bool", "desc" => "是否永久VIP"],
            ["name" => "consume_level", "type" => "object", "desc" => "该VIP绑定的消费等级要求(可能为null)", "children" => [
                ["name" => "id", "type" => "int", "desc" => "消费等级ID"],
                ["name" => "name", "type" => "string", "desc" => "消费等级名称"],
                ["name" => "min_consumed_diamonds", "type" => "int", "desc" => "达到该等级所需累计消费钻石"],
            ]],
        ]],
        ["name" => "consume_level", "type" => "object", "desc" => "用户当前消费等级(无等级时为null)", "children" => [
            ["name" => "id", "type" => "int", "desc" => "消费等级ID"],
            ["name" => "name", "type" => "string", "desc" => "消费等级名称"],
            ["name" => "min_consumed_diamonds", "type" => "int", "desc" => "该等级最低累计消费钻石(等级门槛)"],
        ]],
    ])]
    public function getUsersVipConsumeLevel(): void
    {
        $idsStr = trim((string)$this->request->param('user_ids', ''));
        if ($idsStr === '') {
            $this->error('用户ID不能为空');
            return;
        }

        $parts = array_filter(array_map('intval', explode(',', $idsStr)));
        if (empty($parts)) {
            $this->error('用户ID不能为空');
            return;
        }
        if (count($parts) > 200) {
            $this->error('一次最多查询200个用户ID');
            return;
        }

        $list = $this->userFollowService->getUsersVipConsumeLevel($parts);
        $this->success('', ['list' => $list]);
    }
}
