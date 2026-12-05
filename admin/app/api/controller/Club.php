<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\MerchantClubApplyService;
use app\common\service\MerchantClubService;
use app\api\validate\Club as ClubValidate;
use app\admin\model\merchant\Club as ClubModel;
use app\common\model\ClubChatAssistant as ClubChatAssistantModel;
use think\facade\Cache;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("俱乐部(商家)入驻")]
class Club extends Frontend
{
    protected array $noNeedLogin = [
        'getClubList',
        'getClubDetail',
        'getClubGameCardList',
        'getClubGameZoneList',
        'getClubActivityList',
        'getClubActivityDetail',
        // 问答卡片（C 端免登录）
        'qaCardList',
        'shouldShowQaCard',
        'markQaCardSent',
        // 兼容旧路径，委托至上方新方法
        'chatAssistantList',
        'shouldShowChatAssistant',
        'markChatAssistantSent',
    ];

    protected MerchantClubApplyService $merchantClubApplyService;
    protected MerchantClubService $merchantClubService;

    public function initialize(): void
    {
        parent::initialize();
        $this->merchantClubApplyService = new MerchantClubApplyService();
        $this->merchantClubService = new MerchantClubService();
    }

    /**
     * 俱乐部入驻申请
     * @throws Throwable
     */
    #[
        Apidoc\Title("俱乐部入驻申请"),
        Apidoc\Tag("俱乐部(商家)入驻"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/club/apply"),
        Apidoc\Param(name:"club_name",type: "string",require: true,desc: "俱乐部名称",mock:"XX电竞俱乐部"),
        Apidoc\Param(name:"leader_name",type: "string",require: true,desc: "负责人",mock:"张三"),
        Apidoc\Param(name:"leader_mobile",type: "string",require: true,desc: "负责人手机号",mock:"13800138000"),
        Apidoc\Param(name:"leader_email",type: "string",require: true,desc: "负责人邮箱",mock:"example@example.com"),
        Apidoc\Param(name:"business_license",type: "string",require: false,desc: "营业执照(文件URL)",mock:"/storage/default/license.jpg"),
        Apidoc\Returned(name:"id",type: "int",desc: "俱乐部ID(商家ID)"),
    ]
    public function apply(): void
    {
        $userId = $this->auth->id;
        $data = $this->request->only(['club_name', 'leader_name', 'leader_mobile', 'leader_email', 'business_license']);

        $this->validate($data, ClubValidate::class . '.apply');

        $id = 0;
        try {
            $id = $this->merchantClubApplyService->apply($userId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('申请成功，等待审核', ['id' => $id]);
    }

    /**
     * 获取俱乐部入驻申请详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取俱乐部入驻申请详情"),
        Apidoc\Tag("俱乐部(商家)入驻"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/club/getApplyDetail"),
        Apidoc\Returned(name:"is_applied",type: "bool",desc: "是否已申请入驻"),
        Apidoc\Returned(name:"info",type: "object",desc: "申请信息(未申请时返回null)", children: [
            ["name" => "id", "type" => "int", "desc" => "俱乐部ID(商家ID)"],
            ["name" => "club_name", "type" => "string", "desc" => "俱乐部名称"],
            ["name" => "leader_name", "type" => "string", "desc" => "负责人"],
            ["name" => "leader_mobile", "type" => "string", "desc" => "负责人手机号"],
            ["name" => "leader_email", "type" => "string", "desc" => "负责人邮箱"],
            ["name" => "business_license", "type" => "string", "desc" => "营业执照(文件URL)"],
            ["name" => "is_complete", "type" => "int", "desc" => "信息是否完善:0=否,1=是"],
            ["name" => "audit_status", "type" => "string", "desc" => "审核状态:pending=待审核,pass=审核通过,reject=审核拒绝"],
            ["name" => "audit_remark", "type" => "string", "desc" => "审核备注"],
            ["name" => "audit_time", "type" => "string", "desc" => "审核时间,格式:Y-m-d H:i:s"],
            ["name" => "status", "type" => "string", "desc" => "状态:enable=启用,disable=禁用"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
    ]
    public function getApplyDetail(): void
    {
        $userId = $this->auth->id;
        $info = $this->merchantClubApplyService->getApplyDetail($userId);
        $this->success('', [
            'is_applied' => $info !== null,
            'info' => $info,
        ]);
    }

    /**
     * 重新提交俱乐部入驻申请（驳回后）
     * @throws Throwable
     */
    #[
        Apidoc\Title("重新提交俱乐部入驻申请"),
        Apidoc\Tag("俱乐部(商家)入驻"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/club/reapply"),
        Apidoc\Param(name:"club_name",type: "string",require: true,desc: "俱乐部名称",mock:"XX电竞俱乐部"),
        Apidoc\Param(name:"leader_name",type: "string",require: true,desc: "负责人",mock:"张三"),
        Apidoc\Param(name:"leader_mobile",type: "string",require: true,desc: "负责人手机号",mock:"13800138000"),
        Apidoc\Param(name:"leader_email",type: "string",require: true,desc: "负责人邮箱",mock:"example@example.com"),
        Apidoc\Param(name:"business_license",type: "string",require: false,desc: "营业执照(文件URL)",mock:"/storage/default/license.jpg"),
        Apidoc\Returned(name:"id",type: "int",desc: "俱乐部ID(商家ID)"),
    ]
    public function reapply(): void
    {
        $userId = $this->auth->id;
        $data = $this->request->only(['club_name', 'leader_name', 'leader_mobile', 'leader_email', 'business_license']);

        $this->validate($data, ClubValidate::class . '.reapply');

        $id = 0;
        try {
            $id = $this->merchantClubApplyService->reapply($userId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('重新提交成功，等待审核', ['id' => $id]);
    }

    /**
     * 获取俱乐部列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取俱乐部列表"),
        Apidoc\Tag("俱乐部(商家)入驻"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/club/getClubList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Query(name:"keyword",type: "string",require: false,desc: "关键词(非必选,俱乐部名称模糊搜索)"),
        Apidoc\Query(name:"tag_id",type: "int",require: false,desc: "标签ID(非必选,根据标签筛选)"),
        Apidoc\Returned(name:"list",type: "array",desc: "俱乐部列表", children: [
            ["name" => "id", "type" => "int", "desc" => "俱乐部ID"],
            ["name" => "club_name", "type" => "string", "desc" => "俱乐部名称"],
            ["name" => "logo", "type" => "string", "desc" => "俱乐部LOGO URL"],
            ["name" => "intro", "type" => "string", "desc" => "简介"],
            ["name" => "description", "type" => "string", "desc" => "描述"],
            ["name" => "praise_rate", "type" => "float", "desc" => "好评率(%)"],
            ["name" => "experience_count", "type" => "int", "desc" => "体验人数"],
            ["name" => "tags", "type" => "array", "desc" => "标签列表", "children"=> [
                ["name" => "id", "type" => "int", "desc" => "标签ID"],
                ["name" => "name", "type" => "string", "desc" => "标签名称"],
            ]],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
        Apidoc\Returned(name:"page",type: "int",desc: "当前页码"),
        Apidoc\Returned(name:"limit",type: "int",desc: "每页数量"),
    ]
    public function getClubList(): void
    {
        $params = $this->request->only(['page', 'limit', 'keyword', 'tag_id']);
        $result = $this->merchantClubService->getClubList($params);
        $this->success('', $result);
    }

    /**
     * 获取俱乐部详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取俱乐部详情"),
        Apidoc\Tag("俱乐部(商家)入驻"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/club/getClubDetail"),
        Apidoc\Query(name:"id",type: "int",require: true,desc: "俱乐部ID",mock:"1"),
        Apidoc\Returned(name:"info",type: "object",desc: "俱乐部详情", children: [
            ["name" => "id", "type" => "int", "desc" => "俱乐部ID"],
            ["name" => "club_name", "type" => "string", "desc" => "俱乐部名称"],
            ["name" => "logo", "type" => "string", "desc" => "俱乐部LOGO URL"],
            ["name" => "intro", "type" => "string", "desc" => "简介"],
            ["name" => "description", "type" => "string", "desc" => "描述"],
            ["name" => "praise_rate", "type" => "float", "desc" => "好评率(%)"],
            ["name" => "experience_count", "type" => "int", "desc" => "体验人数"],
            ["name" => "tags", "type" => "array", "desc" => "标签列表", "children"=> [
                ["name" => "id", "type" => "int", "desc" => "标签ID"],
                ["name" => "name", "type" => "string", "desc" => "标签名称"],
            ]],
        ]),
    ]
    public function getClubDetail(): void
    {
        $id = (int)$this->request->param('id', 0);
        if (!$id) {
            $this->error('俱乐部ID不能为空');
        }

        $info = $this->merchantClubService->getClubDetail($id);
        if (!$info) {
            $this->error('俱乐部不存在或未完善信息');
        }

        $this->success('', ['info' => $info]);
    }

    /**
     * 获取俱乐部陪玩游戏卡片列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取俱乐部陪玩游戏卡片列表"),
        Apidoc\Tag("俱乐部(商家)入驻"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/club/getClubGameCardList"),
        Apidoc\Query(name:"merchant_id",type: "int",require: true,desc: "俱乐部ID",mock:"1"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Query(name:"game_id",type: "int",require: false,desc: "游戏ID(非必选)"),
        Apidoc\Query(name:"type_id",type: "int",require: false,desc: "陪玩类型ID(非必选)"),
        Apidoc\Query(name:"gender",type: "int",require: false,desc: "性别筛选(非必选):0=全部,1=男,2=女"),
        Apidoc\Query(name:"keyword",type: "string",require: false,desc: "关键词(非必选,昵称模糊搜索)"),
        Apidoc\Returned(name:"list",type: "array",desc: "游戏卡片列表", children: [
            ["name" => "id", "type" => "int", "desc" => "游戏名片ID"],
            ["name" => "accompany_id", "type" => "int", "desc" => "陪玩ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "game_icon", "type" => "string", "desc" => "游戏图标URL"],
            ["name" => "price_unit", "type" => "string", "desc" => "价格单位:hour=小时,round=局数"],
            ["name" => "type_id", "type" => "int", "desc" => "陪玩类型ID(原陪玩类型表:site_accompany_type.id)"],
            ["name" => "type_name", "type" => "string", "desc" => "陪玩类型名称"],
            ["name" => "level_id", "type" => "int", "desc" => "陪玩等级ID"],
            ["name" => "level_code", "type" => "string", "desc" => "陪玩等级编码"],
            ["name" => "level_name", "type" => "string", "desc" => "陪玩等级名称"],
            ["name" => "level_min_price", "type" => "float", "desc" => "该等级最低价格"],
            ["name" => "level_max_price", "type" => "float", "desc" => "该等级最高价格"],
            ["name" => "intro", "type" => "string", "desc" => "游戏卡片介绍"],
            ["name" => "price", "type" => "float", "desc" => "接单价格(元)"],
            ["name" => "age", "type" => "int", "desc" => "年龄"],
            ["name" => "gender", "type" => "int", "desc" => "性别:0=未知,1=男,2=女"],
            ["name" => "gender_text", "type" => "string", "desc" => "性别文本"],
            ["name" => "nickname", "type" => "string", "desc" => "用户昵称"],
            ["name" => "avatar", "type" => "string", "desc" => "用户头像URL"],
            ["name" => "rating", "type" => "float", "desc" => "评分(最高5分)"],
            ["name" => "rank_tag", "type" => "string", "desc" => "段位标签"],
            ["name" => "voice_intro", "type" => "string", "desc" => "录制音频(文件URL)"],
            ["name" => "voice_intro_duration", "type" => "int", "desc" => "录制音频时长(秒)"],
            ["name" => "home_image", "type" => "string", "desc" => "游戏主页图片(文件URL)"],
            ["name" => "is_priority", "type" => "int", "desc" => "是否优先展示:0=否,1=是"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
        Apidoc\Returned(name:"page",type: "int",desc: "当前页码"),
        Apidoc\Returned(name:"limit",type: "int",desc: "每页数量"),
    ]
    public function getClubGameCardList(): void
    {
        $merchantId = (int)$this->request->param('merchant_id', 0);
        if ($merchantId <= 0) {
            $this->error('俱乐部ID不能为空');
        }

        $params = $this->request->only(['page', 'limit', 'game_id', 'type_id', 'gender', 'keyword']);
        $result = $this->merchantClubService->getClubGameCardList($merchantId, $params);
        $this->success('', $result);
    }

    /**
     * 获取俱乐部玩法专区列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取俱乐部玩法专区列表"),
        Apidoc\Tag("俱乐部(商家)入驻"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/club/getClubGameZoneList"),
        Apidoc\Query(name:"merchant_id",type: "int",require: true,desc: "俱乐部ID",mock:"1"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Query(name:"category_id",type: "int",require: false,desc: "玩法专区分类ID(非必选)"),
        Apidoc\Query(name:"game_id",type: "int",require: false,desc: "游戏ID(非必选)"),
        Apidoc\Query(name:"is_hot",type: "int",require: false,desc: "热门筛选(非必选,1=热门,按下单次数排序)"),
        Apidoc\Query(name:"keyword",type: "string",require: false,desc: "关键词(非必选,标题/描述模糊搜索)"),
        Apidoc\Returned(name:"list",type: "array",desc: "玩法专区列表", children: [
            ["name" => "id", "type" => "int", "desc" => "玩法专区ID"],
            ["name" => "merchant_id", "type" => "int", "desc" => "商家ID"],
            ["name" => "merchant_name", "type" => "string", "desc" => "商家名称"],
            ["name" => "category_id", "type" => "int", "desc" => "分类ID"],
            ["name" => "category_name", "type" => "string", "desc" => "分类名称"],
            ["name" => "image", "type" => "string", "desc" => "封面图片URL"],
            ["name" => "title", "type" => "string", "desc" => "标题"],
            ["name" => "description", "type" => "string", "desc" => "描述"],
            ["name" => "images", "type" => "array", "desc" => "轮播图(文件URL数组)"],
            ["name" => "game_category_id", "type" => "int", "desc" => "游戏分类ID"],
            ["name" => "game_category_name", "type" => "string", "desc" => "游戏分类名称"],
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "game_icon", "type" => "string", "desc" => "游戏图标URL"],
            ["name" => "price", "type" => "float", "desc" => "价格(元)"],
            ["name" => "view_count", "type" => "int", "desc" => "浏览次数"],
            ["name" => "order_count", "type" => "int", "desc" => "下单次数"],
            ["name" => "is_merchant_top", "type" => "int", "desc" => "商家是否置顶:0=否,1=是"],
            ["name" => "is_priority", "type" => "int", "desc" => "是否优先展示:0=否,1=是"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
        Apidoc\Returned(name:"page",type: "int",desc: "当前页码"),
        Apidoc\Returned(name:"limit",type: "int",desc: "每页数量"),
    ]
    public function getClubGameZoneList(): void
    {
        $merchantId = (int)$this->request->param('merchant_id', 0);
        if ($merchantId <= 0) {
            $this->error('俱乐部ID不能为空');
        }

        $params = $this->request->only(['page', 'limit', 'category_id', 'game_id', 'is_hot', 'keyword']);
        $result = $this->merchantClubService->getClubGameZoneList($merchantId, $params);
        $this->success('', $result);
    }

    /**
     * 获取俱乐部近期活动列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取俱乐部近期活动列表"),
        Apidoc\Tag("俱乐部(商家)入驻"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/club/getClubActivityList"),
        Apidoc\Query(name:"merchant_id",type: "int",require: true,desc: "俱乐部ID",mock:"1"),
        Apidoc\Query(name:"type",type: "string",require: false,desc: "活动类型:normal=普通活动,lottery=抽奖活动,guaranteed=百分百中奖"),
        Apidoc\Query(name:"keyword",type: "string",require: false,desc: "关键词(非必选,标题/描述模糊搜索)"),
        Apidoc\Returned(name:"list",type: "array",desc: "活动列表", children: [
            ["name" => "id", "type" => "int", "desc" => "活动ID"],
            ["name" => "type", "type" => "string", "desc" => "活动类型"],
            ["name" => "scope", "type" => "string", "desc" => "活动范围"],
            ["name" => "merchant_id", "type" => "int", "desc" => "俱乐部ID"],
            ["name" => "merchant_name", "type" => "string", "desc" => "俱乐部名称"],
            ["name" => "cover", "type" => "string", "desc" => "封面图片URL"],
            ["name" => "title", "type" => "string", "desc" => "活动标题"],
            ["name" => "description", "type" => "string", "desc" => "活动描述"],
            ["name" => "start_time", "type" => "string", "desc" => "活动开始时间,格式:Y-m-d H:i:s"],
            ["name" => "end_time", "type" => "string", "desc" => "活动结束时间,格式:Y-m-d H:i:s"],
            ["name" => "is_drawn", "type" => "int", "desc" => "是否已开奖:0=未开奖,1=已开奖"],
            ["name" => "participation_type", "type" => "string", "desc" => "参与条件类型"],
            ["name" => "registration_count", "type" => "int", "desc" => "报名人数"],
            ["name" => "activity_status", "type" => "string", "desc" => "活动状态:ongoing=进行中,ended=已结束,upcoming=未开始"],
            ["name" => "is_registered", "type" => "bool", "desc" => "当前用户是否已参加"],
        ]),
    ]
    public function getClubActivityList(): void
    {
        $merchantId = (int)$this->request->param('merchant_id', 0);
        if ($merchantId <= 0) {
            $this->error('俱乐部ID不能为空');
        }

        $params = $this->request->only(['type', 'keyword']);
        $userId = $this->auth->isLogin() ? $this->auth->id : 0;
        $result = $this->merchantClubService->getClubActivityList($merchantId, $params, $userId);
        $this->success('', $result);
    }

    /**
     * 获取俱乐部活动详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取俱乐部活动详情"),
        Apidoc\Tag("俱乐部(商家)入驻"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/club/getClubActivityDetail"),
        Apidoc\Query(name:"id",type: "int",require: true,desc: "活动ID",mock:"1"),
        Apidoc\Returned(name:"info",type: "object",desc: "活动详情", children: [
            ["name" => "id", "type" => "int", "desc" => "活动ID"],
            ["name" => "type", "type" => "string", "desc" => "活动类型"],
            ["name" => "scope", "type" => "string", "desc" => "活动范围"],
            ["name" => "merchant_id", "type" => "int", "desc" => "俱乐部ID"],
            ["name" => "merchant_name", "type" => "string", "desc" => "俱乐部名称"],
            ["name" => "cover", "type" => "string", "desc" => "封面图片URL"],
            ["name" => "title", "type" => "string", "desc" => "活动标题"],
            ["name" => "description", "type" => "string", "desc" => "活动描述"],
            ["name" => "detail", "type" => "string", "desc" => "活动详情(富文本)"],
            ["name" => "start_time", "type" => "string", "desc" => "活动开始时间"],
            ["name" => "end_time", "type" => "string", "desc" => "活动结束时间"],
            ["name" => "is_drawn", "type" => "int", "desc" => "是否已开奖"],
            ["name" => "draw_time", "type" => "string", "desc" => "开奖时间"],
            ["name" => "participation_type", "type" => "string", "desc" => "参与条件类型"],
            ["name" => "participation_tag_id", "type" => "int", "desc" => "标签ID"],
            ["name" => "participation_view_count", "type" => "int", "desc" => "浏览量要求"],
            ["name" => "registration_count", "type" => "int", "desc" => "报名人数"],
            ["name" => "activity_status", "type" => "string", "desc" => "活动状态"],
            ["name" => "is_registered", "type" => "bool", "desc" => "当前用户是否已报名"],
            ["name" => "rewards", "type" => "array", "desc" => "奖励列表"],
        ]),
    ]
    public function getClubActivityDetail(): void
    {
        $id = (int)$this->request->param('id', 0);
        if (!$id) {
            $this->error('活动ID不能为空');
        }

        // 复用Activity控制器的逻辑
        $activity = \app\admin\model\activity\Activity::where('id', $id)
            ->where('status', 'enable')
            ->where('scope', 'club')
            ->find();

        if (!$activity) {
            $this->error('活动不存在或已禁用');
        }

        $merchantName = '';
        if ($activity->merchant_id > 0) {
            $merchant = \app\admin\model\merchant\Club::find($activity->merchant_id);
            $merchantName = $merchant ? $merchant->club_name : '';
        }

        // 获取奖励列表
        $rewards = \app\admin\model\activity\ActivityReward::where('activity_id', $id)
            ->order('weigh', 'desc')
            ->order('id', 'asc')
            ->select();

        $rewardList = [];
        foreach ($rewards as $reward) {
            $rewardName = $reward->reward_name;
            if (empty($rewardName)) {
                switch ($reward->reward_type) {
                    case 'score':
                        $rewardName = $reward->reward_value . '积分';
                        break;
                    case 'diamond':
                        $rewardName = $reward->reward_value . '钻石';
                        break;
                    default:
                        $rewardName = '奖品';
                }
            }
            $rewardList[] = [
                'id' => $reward->id,
                'reward_type' => $reward->reward_type ?? '',
                'reward_name' => $rewardName,
                'reward_value' => intval($reward->reward_value ?? 0),
                'reward_quantity' => intval($reward->reward_quantity ?? 0),
            ];
        }

        $now = time();
        $activityStatus = 'ongoing';
        if ($activity->start_time > $now) {
            $activityStatus = 'upcoming';
        } elseif ($activity->end_time < $now) {
            $activityStatus = 'ended';
        }

        // 报名人数
        $registrationCount = \app\admin\model\activity\ActivityRegistration::where('activity_id', $id)->count();

        // 检查当前用户是否已报名
        $isRegistered = false;
        if ($this->auth->isLogin()) {
            $registration = \app\admin\model\activity\ActivityRegistration::where('activity_id', $id)
                ->where('user_id', $this->auth->id)
                ->find();
            $isRegistered = !empty($registration);
        }

        $this->success('', [
            'info' => [
                'id' => $activity->id,
                'type' => $activity->type ?? '',
                'scope' => $activity->scope ?? '',
                'merchant_id' => intval($activity->merchant_id ?? 0),
                'merchant_name' => $merchantName,
                'cover' => $activity->cover ?? '',
                'title' => $activity->title ?? '',
                'description' => $activity->description ?? '',
                'detail' => $activity->detail ?? '',
                'start_time' => $activity->start_time ? date('Y-m-d H:i:s', $activity->start_time) : '',
                'end_time' => $activity->end_time ? date('Y-m-d H:i:s', $activity->end_time) : '',
                'is_drawn' => intval($activity->is_drawn ?? 0),
                'draw_time' => $activity->draw_time ? date('Y-m-d H:i:s', $activity->draw_time) : '',
                'participation_type' => $activity->participation_type ?? '',
                'participation_tag_id' => intval($activity->participation_tag_id ?? 0),
                'participation_view_count' => intval($activity->participation_view_count ?? 0),
                'registration_count' => $registrationCount,
                'activity_status' => $activityStatus,
                'is_registered' => $isRegistered,
                'rewards' => $rewardList,
            ],
        ]);
    }

    /**
     * 获取当前登录用户关联的俱乐部(商家)，仅商家可访问的接口需先调用此方法
     * @return \app\admin\model\merchant\Club
     */
    private function requireMerchant(): \app\admin\model\merchant\Club
    {
        $userId = $this->auth->id;
        $club = ClubModel::where('user_id', $userId)
            ->where('audit_status', 'pass')
            ->find();
        if (!$club) {
            $this->error('仅商家可访问');
        }
        return $club;
    }

    /**
     * 俱乐部统计（仅商家可访问）
     * @throws Throwable
     */
    #[
        Apidoc\Title("俱乐部统计"),
        Apidoc\Tag("俱乐部(商家)"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/club/getClubStatistics"),
        Apidoc\Returned(name:"current_income",type: "float",desc: "当前收益(元)"),
        Apidoc\Returned(name:"total_income",type: "float",desc: "总收益(元)"),
        Apidoc\Returned(name:"today_order_count",type: "int",desc: "今日订单数"),
        Apidoc\Returned(name:"total_order_count",type: "int",desc: "总订单数"),
        Apidoc\Returned(name:"withdrawn_amount",type: "float",desc: "已提现金额(元)"),
        Apidoc\Returned(name:"withdrawing_amount",type: "float",desc: "提现中金额(元)"),
        Apidoc\Returned(name:"companion_total",type: "int",desc: "陪玩师总数"),
        Apidoc\Returned(name:"companion_online_total",type: "int",desc: "当前陪玩在线总数(基于心跳)"),
        Apidoc\Returned(name:"complaint_count",type: "int",desc: "当前客户投诉数量"),
        Apidoc\Returned(name:"abnormal_order_count",type: "int",desc: "当前异常订单数量"),
    ]
    public function getClubStatistics(): void
    {
        $club = $this->requireMerchant();
        $data = $this->merchantClubService->getClubStatistics((int) $club->id);
        $this->success('', $data);
    }

    /**
     * 俱乐部订单列表（仅商家可访问）
     * @throws Throwable
     */
    #[
        Apidoc\Title("俱乐部订单列表"),
        Apidoc\Tag("俱乐部(商家)"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/club/getClubOrderList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Query(name:"order_status",type: "string",require: false,desc: "订单状态:pending=待接单,accepted=待服务,playing=服务中,waiting_confirmation=待确认,completed=已完成,cancelled=已取消"),
        Apidoc\Query(name:"pay_status",type: "string",require: false,desc: "支付状态:unpaid=未支付,paid=已支付,cancelled=已取消,refunded=已退款"),
        Apidoc\Returned(name:"list",type: "array",desc: "订单列表", children: [
            ["name" => "id", "type" => "int", "desc" => "订单ID"],
            ["name" => "order_no", "type" => "string", "desc" => "订单号"],
            ["name" => "order_type", "type" => "string", "desc" => "订单类型:accompany=陪玩,game_zone=玩法专区"],
            ["name" => "user_nickname", "type" => "string", "desc" => "下单用户昵称"],
            ["name" => "accompany_nickname", "type" => "string", "desc" => "陪玩昵称"],
            ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "unit_price", "type" => "float", "desc" => "单价"],
            ["name" => "price_unit", "type" => "string", "desc" => "价格单位:hour=小时,round=局数"],
            ["name" => "duration", "type" => "float", "desc" => "时长"],
            ["name" => "total_amount", "type" => "float", "desc" => "订单总金额"],
            ["name" => "pay_amount", "type" => "float", "desc" => "实付金额"],
            ["name" => "merchant_income", "type" => "float", "desc" => "商家收益"],
            ["name" => "pay_status", "type" => "string", "desc" => "支付状态:unpaid=未支付,paid=已支付,cancelled=已取消,refunded=已退款"],
            ["name" => "order_status", "type" => "string", "desc" => "订单状态:pending=待接单,accepted=待服务,playing=服务中,waiting_confirmation=待确认,completed=已完成,cancelled=已取消"],
            ["name" => "pay_time", "type" => "int", "desc" => "支付时间戳"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
        Apidoc\Returned(name:"page",type: "int",desc: "当前页"),
        Apidoc\Returned(name:"limit",type: "int",desc: "每页数量"),
    ]
    public function getClubOrderList(): void
    {
        $club = $this->requireMerchant();
        $params = $this->request->only(['page', 'limit', 'order_status', 'pay_status']);
        $result = $this->merchantClubService->getClubOrderList((int) $club->id, $params);
        $this->success('', $result);
    }

    /**
     * 问答卡片「已展示」缓存维度：已登录用会员 ID；未登录优先 visitor_token（客户端本地 UUID），否则 IP+UA。
     */
    private function qaCardVisitorCacheSuffix(): string
    {
        $uid = (int)$this->auth->id;
        if ($uid > 0) {
            return (string)$uid;
        }
        $visitorToken = trim((string)$this->request->param('visitor_token', ''));
        if ($visitorToken !== '') {
            return 'v:' . hash('sha256', $visitorToken);
        }

        return 'g:' . hash('sha256', $this->request->ip() . "\n" . $this->request->header('user-agent', ''));
    }

    #[
        Apidoc\Title("问答卡片列表"),
        Apidoc\Tag("问答卡片"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/club/qaCardList"),
        Apidoc\Query(name:"merchant_id",type: "int",require: true,desc: "俱乐部商家主键ID"),
        Apidoc\Returned(name:"platform",type: "array",desc: "平台问答"),
        Apidoc\Returned(name:"club",type: "array",desc: "该俱乐部问答"),
        Apidoc\Returned(name:"list",type: "array",desc: "合并排序后的扁平列表"),
    ]
    public function qaCardList(): void
    {
        $merchantId = (int)$this->request->param('merchant_id', 0);
        if ($merchantId <= 0) {
            $this->error('merchant_id 不能为空');
        }
        $clubExists = ClubModel::where('id', $merchantId)->where('audit_status', 'pass')->find();
        if (!$clubExists) {
            $this->error('俱乐部不存在或未审核通过');
        }

        $platformRows = ClubChatAssistantModel::where('owner_type', 'platform')
            ->where('owner_id', 0)
            ->where('status', 'enable')
            ->where('audit_status', 'pass')
            ->order('weigh', 'desc')
            ->order('id', 'asc')
            ->select();
        $clubRows = ClubChatAssistantModel::where('owner_type', 'merchant')
            ->where('owner_id', $merchantId)
            ->where('status', 'enable')
            ->where('audit_status', 'pass')
            ->order('weigh', 'desc')
            ->order('id', 'asc')
            ->select();

        $mapRow = static function ($r, string $source): array {
            return [
                'id' => (int)($r['id'] ?? 0),
                'source' => $source,
                'question' => (string)($r['question'] ?? ''),
                'answer' => (string)($r['answer'] ?? ''),
                'weigh' => (int)($r['weigh'] ?? 0),
            ];
        };
        $p = [];
        foreach ($platformRows as $r) {
            $p[] = $mapRow($r->toArray(), 'platform');
        }
        $c = [];
        foreach ($clubRows as $r) {
            $c[] = $mapRow($r->toArray(), 'club');
        }
        $merged = array_merge($p, $c);
        usort($merged, static function (array $a, array $b): int {
            if (($a['weigh'] ?? 0) === ($b['weigh'] ?? 0)) {
                return ($a['id'] ?? 0) <=> ($b['id'] ?? 0);
            }

            return ($b['weigh'] ?? 0) <=> ($a['weigh'] ?? 0);
        });

        $this->success('', [
            'platform' => $p,
            'club' => $c,
            'list' => $merged,
        ]);
    }

    /**
     * @deprecated 使用 qaCardList
     */
    public function chatAssistantList(): void
    {
        $this->qaCardList();
    }

    #[
        Apidoc\Title("是否展示问答卡片"),
        Apidoc\Tag("问答卡片"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/club/shouldShowQaCard"),
        Apidoc\Query(name:"merchant_id",type: "int",require: true,desc: "俱乐部商家主键ID"),
        Apidoc\Query(name:"visitor_token",type: "string",require: false,desc: "未登录访客标识（建议客户端本地 UUID，与 markQaCardSent 一致）"),
        Apidoc\Returned(name:"show",type: "bool",desc: "true=可展示卡片"),
    ]
    public function shouldShowQaCard(): void
    {
        $merchantId = (int)$this->request->param('merchant_id', 0);
        if ($merchantId <= 0) {
            $this->error('merchant_id 不能为空');
        }
        $suffix = $this->qaCardVisitorCacheSuffix();
        $key = 'qa_card_sent:' . $merchantId . ':' . $suffix;
        $exists = false;
        try {
            $exists = Cache::get($key) !== null;
        } catch (Throwable $e) {
            $exists = false;
        }
        $this->success('', ['show' => !$exists]);
    }

    /**
     * @deprecated 使用 shouldShowQaCard
     */
    public function shouldShowChatAssistant(): void
    {
        $this->shouldShowQaCard();
    }

    #[
        Apidoc\Title("标记已展示问答卡片"),
        Apidoc\Tag("问答卡片"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/club/markQaCardSent"),
        Apidoc\Param(name:"merchant_id",type: "int",require: true,desc: "俱乐部商家主键ID"),
        Apidoc\Param(name:"visitor_token",type: "string",require: false,desc: "未登录访客标识（与 shouldShowQaCard 一致）"),
    ]
    public function markQaCardSent(): void
    {
        $merchantId = (int)$this->request->post('merchant_id', 0);
        if ($merchantId <= 0) {
            $this->error('merchant_id 不能为空');
        }
        $suffix = $this->qaCardVisitorCacheSuffix();
        $key = 'qa_card_sent:' . $merchantId . ':' . $suffix;
        try {
            Cache::set($key, 1, 86400);
        } catch (Throwable $e) {
            $this->error('操作失败');
            return;
        }
        $this->success('');
    }

    /**
     * @deprecated 使用 markQaCardSent
     */
    public function markChatAssistantSent(): void
    {
        $this->markQaCardSent();
    }
}

