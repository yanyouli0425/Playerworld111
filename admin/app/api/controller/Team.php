<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\TeamService;
use app\common\service\AccompanyService;
use app\admin\service\UserBehaviorService;
use app\admin\model\UserBehaviorType;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("组队管理")]
class Team extends Frontend
{
    protected array $noNeedLogin = ['recommendMasters', 'recommendGames', 'getAccompanyDetail', 'getRelatedAccompany', 'getReviewList'];

    protected TeamService $teamService;
    protected AccompanyService $accompanyService;
    protected UserBehaviorService $userBehaviorService;

    public function initialize(): void
    {
        parent::initialize();
        $this->teamService = new TeamService();
        $this->accompanyService = new AccompanyService();
        $this->userBehaviorService = new UserBehaviorService();
    }

    /**
     * 推荐大神（搜索陪玩/游戏卡片）
     * @throws Throwable
     */
    #[
        Apidoc\Title("推荐大神"),
        Apidoc\Tag("组队管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/team/recommendMasters"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Query(name:"gender",type: "int",require: false,desc: "性别筛选(非必选):0=全部,1=男,2=女"),
        Apidoc\Query(name:"game_id",type: "int",require: false,desc: "游戏ID(非必选)"),
        Apidoc\Query(name:"type_id",type: "int",require: false,desc: "陪玩类型ID(非必选)"),
        Apidoc\Query(name:"min_price",type: "float",require: false,desc: "最低价格(非必选,大于0时生效)"),
        Apidoc\Query(name:"max_price",type: "float",require: false,desc: "最高价格(非必选,大于0时生效)"),
        Apidoc\Query(name:"keyword",type: "string",require: false,desc: "关键词(非必选,昵称模糊搜索)"),
        Apidoc\Query(name:"rand_token",type: "string",require: false,desc: "随机分页token(首次不传/为空，翻页必须带上次返回值)"),
        Apidoc\Returned(name:"list",type: "array",desc: "推荐大神列表", children: [
            ["name" => "id", "type" => "int", "desc" => "游戏名片ID"],
            ["name" => "accompany_id", "type" => "int", "desc" => "陪玩ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "game_icon", "type" => "string", "desc" => "游戏图标URL"],
            ["name" => "price_unit", "type" => "string", "desc" => "价格单位:hour=小时,round=局数"],
            ["name" => "type_id", "type" => "int", "desc" => "陪玩类型ID"],
            ["name" => "type_name", "type" => "string", "desc" => "陪玩类型名称"],
            ["name" => "intro", "type" => "string", "desc" => "游戏卡片介绍"],
            ["name" => "price", "type" => "float", "desc" => "接单价格(元)"],
            ["name" => "age", "type" => "int", "desc" => "年龄"],
            ["name" => "gender", "type" => "int", "desc" => "性别:0=未知,1=男,2=女"],
            ["name" => "gender_text", "type" => "string", "desc" => "性别文本"],
            ["name" => "nickname", "type" => "string", "desc" => "用户昵称"],
            ["name" => "avatar", "type" => "string", "desc" => "陪玩用户头像URL(完整地址)"],
            ["name" => "accompany_home_background", "type" => "string", "desc" => "陪玩主页背景图URL(完整地址)"],
            ["name" => "rating", "type" => "float", "desc" => "评分(最高5分)"],
            ["name" => "rank_tag", "type" => "string", "desc" => "段位标签"],
            ["name" => "voice_intro", "type" => "string", "desc" => "录制音频(文件URL)"],
            ["name" => "voice_intro_duration", "type" => "int", "desc" => "录制音频时长(秒)"],
            ["name" => "home_image", "type" => "string", "desc" => "游戏主页图片(文件URL)"],
            ["name" => "is_priority", "type" => "int", "desc" => "是否优先展示:0=否,1=是"],
            ["name" => "presence_status", "type" => "string", "desc" => "心跳在线:online|offline"],
            ["name" => "work_status", "type" => "string", "desc" => "接单中:idle|busy"],
            ["name" => "online_state", "type" => "string", "desc" => "合并态:offline|online|busy"],
            ["name" => "last_seen", "type" => "int", "desc" => "最近心跳时间戳"],
            ["name" => "online_status", "type" => "string", "desc" => "兼容(deprecated):offline|online"],
        ]),
        Apidoc\Returned(name:"page",type: "int",desc: "当前页码"),
        Apidoc\Returned(name:"limit",type: "int",desc: "每页数量"),
        Apidoc\Returned(name:"rand_token",type: "string",desc: "随机分页token(翻页请携带)"),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function recommendMasters(): void
    {
        $params = [
            'page' => $this->request->param('page', 1),
            'limit' => $this->request->param('limit', 10),
            'gender' => $this->request->param('gender', 0),
            'game_id' => $this->request->param('game_id', 0),
            'type_id' => $this->request->param('type_id', 0),
            'min_price' => $this->request->param('min_price', 0),
            'max_price' => $this->request->param('max_price', 0),
            'keyword' => trim($this->request->param('keyword', '')),
            'rand_token' => trim((string)$this->request->param('rand_token', '')),
            'current_user_id' => (int)($this->auth->id ?? 0),
        ];

        try {
            $result = $this->teamService->recommendMasters($params);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $currentUserId = $this->auth->id ?? 0;
        if ($currentUserId > 0 && $params['keyword'] !== '') {
            try {
                $this->userBehaviorService->recordBehavior(
                    (int)$currentUserId,
                    UserBehaviorType::TYPE_SEARCH_CONTENT,
                    [
                        'content_type' => 2,
                        'content_id' => 0,
                        'keyword' => $params['keyword'],
                    ],
                    true
                );
            } catch (Throwable $e) {
            }
        }

        $this->success('', $result);
    }

    /**
     * 推荐游戏
     * @throws Throwable
     */
    #[
        Apidoc\Title("推荐游戏"),
        Apidoc\Tag("组队管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/team/recommendGames"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "数量限制",default:"10",mock:"10"),
        Apidoc\Returned(name:"list",type: "array",desc: "推荐游戏列表", children: [
            ["name" => "id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "category_id", "type" => "int", "desc" => "分类ID"],
            ["name" => "category_name", "type" => "string", "desc" => "分类名称"],
            ["name" => "name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "icon", "type" => "string", "desc" => "游戏图标URL"],
            ["name" => "min_price", "type" => "float", "desc" => "最低接单价格(每小时,元)"],
            ["name" => "max_price", "type" => "float", "desc" => "最高接单价格(每小时,元)"],
            ["name" => "is_hot", "type" => "int", "desc" => "是否热门:0=否,1=是"],
            ["name" => "weigh", "type" => "int", "desc" => "权重(排序)"],
        ])
    ]
    public function recommendGames(): void
    {
        $limit = $this->request->param('limit', 10);
        
        try {
            $result = $this->teamService->recommendGames(['limit' => $limit]);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', $result);
    }

    /**
     * 立即组队（下单）—— 支持单陪玩 game_card_id 与多陪玩 game_card_ids
     * @return void
     */
    #[
        Apidoc\Title("立即组队（支持多陪玩快速下单）"),
        Apidoc\Tag("组队管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/team/placeOrder"),
        Apidoc\Param(name:"game_card_id",type: "int",require: false,desc: "游戏名片ID(单陪玩场景；与 game_card_ids 二选一)",mock:"1"),
        Apidoc\Param(name:"game_card_ids",type: "array",require: false,desc: "游戏名片ID数组(多陪玩快速下单；与 game_card_id 互斥)"),
        Apidoc\Param(name:"duration",type: "int",require: true,desc: "服务时长/局数(所有陪玩共享同一时长)",mock:"2"),
        Apidoc\Param(name:"coupon_id",type: "int",require: false,desc: "优惠券ID(多陪玩订单仅允许一张整单券，按各陪玩金额比例摊到 coupon_share)",default:"0"),
        Apidoc\Param(name:"customer_requirement",type: "string",require: false,desc: "其他要求",default:""),
        Apidoc\Param(name:"appointment_time",type: "int",require: false,desc: "预约时间(时间戳,格式为30分钟间隔,0表示非预约订单)",default:"0"),
        Apidoc\Returned(name:"data",type: "object",desc: "订单信息",children: [
            ["name" => "order_id", "type" => "int", "desc" => "订单ID"],
            ["name" => "order_no", "type" => "string", "desc" => "订单号"],
            ["name" => "unit_price", "type" => "float", "desc" => "单价（由首张名片自动获取，仅供展示）"],
            ["name" => "total_amount", "type" => "float", "desc" => "订单原价(钻石，=∑各陪玩单价×时长)"],
            ["name" => "coupon_amount", "type" => "float", "desc" => "优惠金额(钻石)"],
            ["name" => "pay_amount", "type" => "float", "desc" => "支付金额(钻石)"],
            ["name" => "pay_status", "type" => "string", "desc" => "支付状态:unpaid=未支付(需要调用支付接口)"],
            ["name" => "is_multi_accompany", "type" => "int", "desc" => "是否多陪玩订单:0=否,1=是"],
            ["name" => "participants", "type" => "array", "desc" => "多陪玩订单的参与陪玩列表(仅 is_multi_accompany=1 时返回)", "children" => [
                ["name" => "accompany_user_id", "type" => "int", "desc" => "陪玩用户ID"],
                ["name" => "accompany_id", "type" => "int", "desc" => "陪玩ID"],
                ["name" => "accompany_nickname", "type" => "string", "desc" => "陪玩昵称"],
                ["name" => "accompany_avatar", "type" => "string", "desc" => "陪玩头像URL"],
                ["name" => "game_card_id", "type" => "int", "desc" => "游戏名片ID"],
                ["name" => "unit_price", "type" => "float", "desc" => "该陪玩单价"],
                ["name" => "total_amount", "type" => "float", "desc" => "该陪玩名下原价(钻石)"],
                ["name" => "coupon_share", "type" => "float", "desc" => "分摊到该陪玩的优惠抵扣"],
                ["name" => "pay_amount", "type" => "float", "desc" => "该陪玩名下实付金额"],
                ["name" => "status", "type" => "string", "desc" => "参与状态:pending=待接单"],
            ]],
        ])
    ]
    public function placeOrder(): void
    {
        $params = $this->request->only([
            'game_card_id',
            'game_card_ids',
            'duration',
            'coupon_id',
            'customer_requirement',
            'appointment_time',
        ], 'post');

        try {
            $result = $this->teamService->placeOrder($this->auth->id, $params);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $userId = $this->auth->id;
        if ($userId > 0 && !empty($params['game_card_id'])) {
            try {
                $this->userBehaviorService->recordBehavior(
                    (int)$userId,
                    UserBehaviorType::TYPE_ORDER_ACCOMPANY,
                    [
                        'content_type' => 2,
                        'content_id' => (int)$params['game_card_id'],
                    ],
                    true
                );
            } catch (Throwable $e) {
            }
        }

        $this->success('下单成功', $result);
    }

    /**
     * 订单支付（兼容多陪玩主订单：按拆分后的 pay_amount 整单支付）
     * @return void
     */
    #[
        Apidoc\Title("订单支付（兼容多陪玩主订单）"),
        Apidoc\Tag("组队管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/team/payOrder"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID",mock:"1"),
        Apidoc\Param(name:"pay_type",type: "string",require: true,desc: "支付方式:wechat=微信,alipay=支付宝,balance=钻石",mock:"wechat"),
        Apidoc\Param(name:"pay_client",type: "string",require: false,desc: "支付客户端:app=APP(默认),pc=PC网页二维码支付,balance时忽略",default:"app"),
        Apidoc\Returned(name:"data",type: "object",desc: "支付信息",children: [
            ["name" => "order_id", "type" => "int", "desc" => "订单ID"],
            ["name" => "order_no", "type" => "string", "desc" => "订单号"],
            ["name" => "pay_status", "type" => "string", "desc" => "支付状态:paid=已支付,unpaid=未支付(需要调用支付SDK)"],
            ["name" => "pay_type", "type" => "string", "desc" => "支付方式"],
            ["name" => "pay_client", "type" => "string", "desc" => "支付客户端:app|pc"],
            ["name" => "pay_params", "type" => "string", "desc" => "支付参数:app=SDK; pc=二维码PNG Base64; PC轮询 POST /api/pay/syncPayStatus(biz_type=team)"],
        ])
    ]
    public function payOrder(): void
    {
        $orderId = (int)$this->request->param('order_id', 0);
        $payType = trim($this->request->param('pay_type', ''));
        $payClient = strtolower(trim((string)$this->request->param('pay_client', 'app')));

        // 参数验证
        if ($orderId <= 0) {
            $this->error('订单ID不能为空');
            return;
        }

        if (!in_array($payType, ['wechat', 'alipay', 'balance'])) {
            $this->error('支付方式错误');
            return;
        }

        try {
            $result = $this->teamService->payOrder($this->auth->id, $orderId, $payType, $payClient);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('支付成功', $result);
    }

    /**
     * 游戏名片详情（陪玩详情）
     * @throws Throwable
     */
    #[
        Apidoc\Title("游戏名片详情"),
        Apidoc\Tag("组队管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/team/getAccompanyDetail"),
        Apidoc\Query(name:"user_id",type: "int",require: true,desc: "用户ID",mock:"1"),
        Apidoc\Returned(name:"game_cards",type: "array",desc: "游戏名片列表", children: [
            ["name" => "id", "type" => "int", "desc" => "游戏名片ID"],
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "game_icon", "type" => "string", "desc" => "游戏图标URL"],
            ["name" => "price", "type" => "float", "desc" => "接单价格(每小时,元)"],
            ["name" => "price_unit", "type" => "string", "desc" => "价格单位:hour=小时,round=局"],
            ["name" => "rank_tag", "type" => "string", "desc" => "段位标签"],
            ["name" => "intro", "type" => "string", "desc" => "名片介绍"],
            ["name" => "home_image", "type" => "string", "desc" => "游戏主页图片URL"],
            ["name" => "voice_intro", "type" => "string", "desc" => "语音介绍URL"],
            ["name" => "voice_intro_duration", "type" => "int", "desc" => "语音介绍时长(秒)"],
            ["name" => "home_photos", "type" => "array", "desc" => "主页照片列表(最多三张,文件URL数组)"],
            ["name" => "is_priority", "type" => "int", "desc" => "是否优先展示:0=否,1=是"],
            ["name" => "type_id", "type" => "int", "desc" => "陪玩类型ID(原陪玩类型表:site_accompany_type.id)"],
            ["name" => "type_name", "type" => "string", "desc" => "陪玩类型名称"],
            ["name" => "level_id", "type" => "int", "desc" => "陪玩等级ID"],
            ["name" => "level_code", "type" => "string", "desc" => "陪玩等级编码"],
            ["name" => "level_name", "type" => "string", "desc" => "陪玩等级名称"],
            ["name" => "level_min_price", "type" => "float", "desc" => "该等级最低价格"],
            ["name" => "level_max_price", "type" => "float", "desc" => "该等级最高价格"],
        ]),
        Apidoc\Returned(name:"accompany",type: "object",desc: "陪玩信息", children: [
            ["name" => "id", "type" => "int", "desc" => "陪玩ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "invite_code", "type" => "string", "desc" => "用户邀请码"],
            ["name" => "is_followed", "type" => "bool", "desc" => "是否关注"],
            ["name" => "avatar", "type" => "string", "desc" => "头像"],
            ["name" => "accompany_home_background", "type" => "string", "desc" => "陪玩主页背景图URL"],
            ["name" => "nickname", "type" => "string", "desc" => "昵称"],
            ["name" => "gender", "type" => "int", "desc" => "性别:0=未知,1=男,2=女"],
            ["name" => "gender_text", "type" => "string", "desc" => "性别文本"],
            ["name" => "age", "type" => "int", "desc" => "年龄"],
            ["name" => "type_id", "type" => "int", "desc" => "陪玩类型ID"],
            ["name" => "type_name", "type" => "string", "desc" => "陪玩类型名称"],
            ["name" => "rating", "type" => "float", "desc" => "评分(最高5分)"],
            ["name" => "order_count", "type" => "int", "desc" => "接单量"],
            ["name" => "presence_status", "type" => "string", "desc" => "心跳在线:online|offline"],
            ["name" => "work_status", "type" => "string", "desc" => "接单中:idle|busy"],
            ["name" => "online_state", "type" => "string", "desc" => "合并态:offline|online|busy(前端优先)"],
            ["name" => "last_seen", "type" => "int", "desc" => "最近心跳时间戳"],
            ["name" => "online_status", "type" => "string", "desc" => "兼容(deprecated):offline|online,由online_state映射"],
            ["name" => "club_id", "type" => "int", "desc" => "所属俱乐部ID(商家ID),无则0"],
            ["name" => "club_name", "type" => "string", "desc" => "俱乐部名称"],
            ["name" => "club_logo", "type" => "string", "desc" => "俱乐部LOGO完整URL"],
        ]),
        Apidoc\Returned(name:"game_skills",type: "array",desc: "游戏技能列表", children: [
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "game_icon", "type" => "string", "desc" => "游戏图标URL"],
            ["name" => "skill_intro", "type" => "string", "desc" => "技能介绍"],
            ["name" => "form_data", "type" => "array", "desc" => "表单数据(JSON格式)"],
        ]),
        Apidoc\Returned(name:"benefits",type: "array",desc: "用户陪玩权益列表", children: [
            ["name" => "id", "type" => "int", "desc" => "权益ID"],
            ["name" => "title", "type" => "string", "desc" => "权益"],
            ["name" => "image", "type" => "string", "desc" => "权益图片URL"],
        ]),
    ]
    public function getAccompanyDetail(): void
    {
        $userId = $this->request->param('user_id', 0);
        if (!$userId) {
            $this->error('用户ID不能为空');
        }

        $currentUserId = $this->auth->id ?? null;

        try {
            $result = $this->teamService->getGameCardDetailByUserId($userId, $currentUserId);
            if (!$result) {
                throw new \Exception('陪玩信息不存在或已禁用');
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        if ($currentUserId && $currentUserId > 0 && $currentUserId !== (int)$userId) {
            $contentId = 0;
            if (isset($result['accompany']['id'])) {
                $contentId = (int)$result['accompany']['id'];
            }
            if ($contentId === 0) {
                $contentId = (int)$userId;
            }
            try {
                $this->userBehaviorService->recordBehavior(
                    (int)$currentUserId,
                    UserBehaviorType::TYPE_VIEW_ACCOMPANY,
                    [
                        'content_type' => 2,
                        'content_id' => $contentId,
                    ],
                    true
                );
            } catch (Throwable $e) {
            }
        }

        $this->success('', $result);
    }

    /**
     * 相关推荐（推荐其他陪玩）
     * @throws Throwable
     */
    #[
        Apidoc\Title("相关推荐"),
        Apidoc\Tag("组队管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/team/getRelatedAccompany"),
        Apidoc\Query(name:"accompany_id",type: "int",require: true,desc: "陪玩ID",mock:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "数量限制",default:"10",mock:"10"),
        Apidoc\Returned(name:"list",type: "array",desc: "相关推荐列表", children: [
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
            ["name" => "avatar", "type" => "string", "desc" => "陪玩用户头像URL(完整地址)"],
            ["name" => "accompany_home_background", "type" => "string", "desc" => "陪玩主页背景图URL(完整地址)"],
            ["name" => "rating", "type" => "float", "desc" => "评分(最高5分)"],
            ["name" => "rank_tag", "type" => "string", "desc" => "段位标签"],
            ["name" => "voice_intro", "type" => "string", "desc" => "录制音频(文件URL)"],
            ["name" => "voice_intro_duration", "type" => "int", "desc" => "录制音频时长(秒)"],
            ["name" => "home_image", "type" => "string", "desc" => "游戏主页图片(文件URL)"],
            ["name" => "is_priority", "type" => "int", "desc" => "是否优先展示:0=否,1=是"],
            ["name" => "presence_status", "type" => "string", "desc" => "心跳在线:online|offline"],
            ["name" => "work_status", "type" => "string", "desc" => "接单中:idle|busy"],
            ["name" => "online_state", "type" => "string", "desc" => "合并态:offline|online|busy"],
            ["name" => "last_seen", "type" => "int", "desc" => "最近心跳时间戳"],
            ["name" => "online_status", "type" => "string", "desc" => "兼容(deprecated):offline|online"],
        ]),
    ]
    public function getRelatedAccompany(): void
    {
        $accompanyId = $this->request->param('accompany_id', 0);
        if (!$accompanyId) {
            $this->error('陪玩ID不能为空');
        }

        $limit = $this->request->param('limit', 10);

        try {
            $list = $this->teamService->getRelatedAccompany($accompanyId, $limit);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', ['list' => $list]);
    }

    /**
     * 获取陪玩用户评价列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取陪玩用户评价列表"),
        Apidoc\Tag("组队管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/team/getReviewList"),
        Apidoc\Query(name:"accompany_user_id",type: "int",require: true,desc: "陪玩用户ID",mock:"1"),
        Apidoc\Query(name:"tag_id",type: "int",require: false,desc: "标签ID(可选,根据标签筛选)",mock:"1"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1",mock:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10",mock:"10"),
        Apidoc\Returned(name:"total",type: "int",desc: "总评价数量"),
        Apidoc\Returned(name:"tags",type: "array",desc: "标签列表(包含每个标签的评价数量)", children: [
            ["name" => "id", "type" => "int", "desc" => "标签ID"],
            ["name" => "name", "type" => "string", "desc" => "标签名称"],
            ["name" => "count", "type" => "int", "desc" => "该标签的评价数量"],
        ]),
        Apidoc\Returned(name:"list",type: "array",desc: "评价列表", children: [
            ["name" => "id", "type" => "int", "desc" => "评价ID"],
            ["name" => "user_id", "type" => "int", "desc" => "评价者用户ID"],
            ["name" => "user_nickname", "type" => "string", "desc" => "评价者昵称"],
            ["name" => "user_avatar", "type" => "string", "desc" => "评价者头像"],
            ["name" => "rating", "type" => "float", "desc" => "评分(1-5分)"],
            ["name" => "content", "type" => "string", "desc" => "评价内容"],
            ["name" => "images", "type" => "array", "desc" => "图片(JSON数组)"],
            ["name" => "tags", "type" => "array", "desc" => "评价标签列表", "children" => [
                ["name" => "id", "type" => "int", "desc" => "标签ID"],
                ["name" => "name", "type" => "string", "desc" => "标签名称"],
            ]],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
    ]
    public function getReviewList(): void
    {
        $accompanyUserId = $this->request->param('accompany_user_id', 0);
        $tagId = $this->request->param('tag_id', 0);
        $page = $this->request->param('page', 1);
        $limit = $this->request->param('limit', 10);

        if (!$accompanyUserId) {
            $this->error('陪玩用户ID不能为空');
        }

        try {
            $result = $this->accompanyService->getReviewList([
                'accompany_user_id' => (int)$accompanyUserId,
                'tag_id' => (int)$tagId,
                'page' => (int)$page,
                'limit' => (int)$limit,
            ]);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', $result);
    }

    /**
     * 可用优惠券列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("可用优惠券列表"),
        Apidoc\Tag("组队管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/team/getAvailableCoupons"),
        Apidoc\Query(name:"order_amount",type: "float",require: false,desc: "订单金额(可选,用于筛选满减优惠券,传入后只返回满足条件的满减券和无门槛券)",default:"0"),
        Apidoc\Returned(name:"list",type: "array",desc: "可用优惠券列表", children: [
            ["name" => "id", "type" => "int", "desc" => "用户优惠券ID"],
            ["name" => "coupon_id", "type" => "int", "desc" => "优惠券ID"],
            ["name" => "coupon_name", "type" => "string", "desc" => "优惠券名称"],
            ["name" => "type", "type" => "string", "desc" => "优惠券类型:full_reduce=满减,no_threshold=无门槛"],
            ["name" => "condition_amount", "type" => "float", "desc" => "门槛金额(满多少可用,0表示无门槛)"],
            ["name" => "deduct_amount", "type" => "float", "desc" => "减免金额"],
            ["name" => "obtain_time", "type" => "int", "desc" => "领取时间戳"],
            ["name" => "valid_start_time", "type" => "int", "desc" => "生效开始时间戳"],
            ["name" => "expire_time", "type" => "int", "desc" => "过期时间戳(0为永久有效)"],
            ["name" => "is_not_started", "type" => "bool", "desc" => "是否未生效(该接口默认false，仅返回可用券)"],
            ["name" => "valid_status", "type" => "string", "desc" => "可用状态(该接口默认unused)"],
        ])
    ]
    public function getAvailableCoupons(): void
    {
        $orderAmount = (float)$this->request->param('order_amount', 0);

        try {
            $list = $this->teamService->getAvailableCoupons($this->auth->id, $orderAmount);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('获取成功', ['list' => $list]);
    }

    /**
     * 预约时间列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("预约时间列表"),
        Apidoc\Tag("组队管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/team/getAppointmentTimeList"),
        Apidoc\Query(name:"accompany_id",type: "int",require: true,desc: "陪玩ID",mock:"1"),
        Apidoc\Query(name:"date",type: "string",require: true,desc: "日期(格式:Y-m-d,如:2026-01-27)",mock:"2026-01-27"),
        Apidoc\Returned(name:"list",type: "array",desc: "预约时间列表", children: [
            ["name" => "time", "type" => "int", "desc" => "时间戳"],
            ["name" => "time_text", "type" => "string", "desc" => "时间文本(格式:H:i,如:14:30)"],
            ["name" => "is_available", "type" => "bool", "desc" => "是否可预约(true=可预约,false=不可预约)"],
        ])
    ]
    public function getAppointmentTimeList(): void
    {
        $accompanyId = (int)$this->request->param('accompany_id', 0);
        $date = trim($this->request->param('date', ''));

        if ($accompanyId <= 0) {
            $this->error('陪玩ID不能为空');
        }

        if (empty($date)) {
            $this->error('日期不能为空');
        }

        try {
            $list = $this->teamService->getAppointmentTimeList($accompanyId, $date);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('获取成功', ['list' => $list]);
    }

    /**
     * 陪玩接单列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("陪玩接单列表"),
        Apidoc\Tag("组队管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/team/getAcceptableOrderList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Query(name:"order_status",type: "string",require: false,desc: "订单状态筛选(可选):pending=待接单,accepted=待服务,playing=服务中,completed=已完成,cancelled=已取消"),
        Apidoc\Returned(name:"list",type: "array",desc: "接单列表", children: [
            ["name" => "order_id", "type" => "int", "desc" => "订单ID"],
            ["name" => "order_no", "type" => "string", "desc" => "订单号"],
            ["name" => "order_type", "type" => "string", "desc" => "订单类型:accompany=陪玩订单,game_zone=玩法订单"],
            ["name" => "zone_id", "type" => "int", "desc" => "玩法专区ID(order_type=game_zone 有效;否则为 0)"],
            ["name" => "zone_title", "type" => "string", "desc" => "玩法专区名称(order_type=game_zone 有效;否则为空)"],
            ["name" => "is_multi_accompany", "type" => "int", "desc" => "是否多陪玩订单:0=否,1=是(game_zone 玩法订单恒为 1)"],
            ["name" => "chat_group_id", "type" => "string", "desc" => "订单群聊ID(仅 is_multi_accompany=1 且已建群时非空,accompany/game_zone 多陪玩订单共用)"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "user_nickname", "type" => "string", "desc" => "用户昵称"],
            ["name" => "user_avatar", "type" => "string", "desc" => "用户头像"],
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "game_icon", "type" => "string", "desc" => "游戏图标"],
            ["name" => "game_card_id", "type" => "int", "desc" => "游戏名片ID"],
            ["name" => "unit_price", "type" => "float", "desc" => "订单单价(下单锁价,兼容字段;多陪玩订单为整单语义,前端建议改用 accompany_unit_price)"],
            ["name" => "accompany_unit_price", "type" => "float", "desc" => "当前陪玩本人订单锁价(单陪玩=订单unit_price;多陪玩=本人participant.unit_price)"],
            ["name" => "game_card_price", "type" => "float", "desc" => "当前陪玩名片实时价(GameCard.price,可能与下单锁价不同)"],
            ["name" => "price_unit", "type" => "string", "desc" => "价格单位:hour=小时,round=局数"],
            ["name" => "duration", "type" => "float", "desc" => "时长/局数"],
            ["name" => "total_amount", "type" => "float", "desc" => "订单总金额"],
            ["name" => "coupon_amount", "type" => "float", "desc" => "优惠券减免金额"],
            ["name" => "pay_amount", "type" => "float", "desc" => "实付金额"],
            ["name" => "pay_status", "type" => "string", "desc" => "支付状态:unpaid=未支付,paid=已支付,cancelled=已取消,refunded=已退款"],
            ["name" => "pay_type", "type" => "string", "desc" => "支付方式:wechat=微信,alipay=支付宝,balance=钻石"],
            ["name" => "pay_time", "type" => "int", "desc" => "支付时间戳"],
            ["name" => "pay_time_text", "type" => "string", "desc" => "支付时间文本"],
            ["name" => "order_status", "type" => "string", "desc" => "订单状态:pending=待接单,accepted=待服务,playing=服务中,completed=已完成,cancelled=已取消"],
            ["name" => "my_participant_status", "type" => "string", "desc" => "本人对该订单的接单状态:pending=待接单(可点击接单),accepted=已接单(待服务),playing=服务中,finished=已完成,declined=已拒单,refunded=已退款,completed=订单已完成,cancelled=订单已取消;多陪玩订单取自 participant 行,单陪玩订单 = order.order_status。前端按此值切换按钮态(避免多陪玩订单接单后仍显示倒计时再点报错)"],
            ["name" => "accept_time", "type" => "int", "desc" => "接单时间戳"],
            ["name" => "accept_time_text", "type" => "string", "desc" => "接单时间文本"],
            ["name" => "start_time", "type" => "int", "desc" => "开始时间戳"],
            ["name" => "start_time_text", "type" => "string", "desc" => "开始时间文本"],
            ["name" => "end_time", "type" => "int", "desc" => "结束时间戳"],
            ["name" => "end_time_text", "type" => "string", "desc" => "结束时间文本"],
            ["name" => "complete_time", "type" => "int", "desc" => "完成时间戳"],
            ["name" => "complete_time_text", "type" => "string", "desc" => "完成时间文本"],
            ["name" => "cancel_time", "type" => "int", "desc" => "取消时间戳"],
            ["name" => "cancel_time_text", "type" => "string", "desc" => "取消时间文本"],
            ["name" => "cancel_reason", "type" => "string", "desc" => "取消原因"],
            ["name" => "customer_requirement", "type" => "string", "desc" => "客户要求"],
            ["name" => "appointment_time", "type" => "int", "desc" => "预约时间戳(0表示非预约订单)"],
            ["name" => "appointment_time_text", "type" => "string", "desc" => "预约时间文本(格式:Y-m-d H:i)"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间戳"],
            ["name" => "create_time_text", "type" => "string", "desc" => "创建时间文本(格式:Y-m-d H:i:s)"],
            ["name" => "expire_time", "type" => "int", "desc" => "订单过期时间戳(0表示不自动取消)"],
            ["name" => "expire_time_text", "type" => "string", "desc" => "订单过期时间文本(格式:Y-m-d H:i:s)"],
            ["name" => "is_appointment", "type" => "bool", "desc" => "是否是预约单(true=预约单,false=组队单)"],
            ["name" => "order_sub_type", "type" => "string", "desc" => "订单子类型:appointment=预约单,team=组队单"],
            ["name" => "order_sub_type_text", "type" => "string", "desc" => "订单子类型文本:预约单/组队单"],
            ["name" => "participants", "type" => "array", "desc" => "多陪玩订单参与陪玩列表(is_multi_accompany=1 时非空;accompany 多陪玩与 game_zone 玩法订单共用)", "children" => [
                ["name" => "id", "type" => "int", "desc" => "participant ID"],
                ["name" => "accompany_user_id", "type" => "int", "desc" => "陪玩用户ID"],
                ["name" => "accompany_id", "type" => "int", "desc" => "陪玩ID(game_zone 订单恒为 0)"],
                ["name" => "accompany_nickname", "type" => "string", "desc" => "陪玩昵称"],
                ["name" => "accompany_avatar", "type" => "string", "desc" => "陪玩头像URL"],
                ["name" => "game_card_id", "type" => "int", "desc" => "游戏名片ID(game_zone 订单恒为 0)"],
                ["name" => "unit_price", "type" => "float", "desc" => "该陪玩单价"],
                ["name" => "duration", "type" => "float", "desc" => "服务时长/局数"],
                ["name" => "total_amount", "type" => "float", "desc" => "该陪玩名下原价"],
                ["name" => "coupon_share", "type" => "float", "desc" => "该陪玩分摊优惠"],
                ["name" => "pay_amount", "type" => "float", "desc" => "该陪玩实付"],
                ["name" => "status", "type" => "string", "desc" => "participant 状态:pending/accepted/playing/finished/declined/refunded"],
                ["name" => "accept_time", "type" => "int", "desc" => "该陪玩接单时间戳"],
                ["name" => "decline_time", "type" => "int", "desc" => "该陪玩拒单时间戳"],
                ["name" => "finish_time", "type" => "int", "desc" => "该陪玩完成时间戳"],
                ["name" => "ratio", "type" => "float", "desc" => "分成比例(%,仅 game_zone 有效)"],
                ["name" => "from_withhold_response_id", "type" => "int", "desc" => "来源扣单响应ID(0=非扣单来源)"],
            ]],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
        Apidoc\Returned(name:"page",type: "int",desc: "当前页码"),
        Apidoc\Returned(name:"limit",type: "int",desc: "每页数量"),
    ]
    public function getAcceptableOrderList(): void
    {
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);
        $orderStatus = trim($this->request->param('order_status', ''));

        try {
            // 获取当前登录用户的陪玩信息
            $accompany = \app\admin\model\accompany\Accompany::where('user_id', $this->auth->id)->find();
            if (!$accompany) {
                $this->error('您还不是陪玩，无法查看接单列表');
            }

            $result = $this->teamService->getAcceptableOrderList($this->auth->id, $page, $limit, $orderStatus);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('获取成功', $result);
    }

    /**
     * 陪玩接单操作（多陪玩订单仅更新自身参与项；全部接单后整单进入服务）
     * @throws Throwable
     */
    #[
        Apidoc\Title("陪玩接单操作（多陪玩订单仅更新自身参与项）"),
        Apidoc\Tag("组队管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/team/acceptOrder"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID",mock:"1"),
        Apidoc\Returned(name:"data",type: "object",desc: "接单结果",children: [
            ["name" => "order_id", "type" => "int", "desc" => "订单ID"],
            ["name" => "order_no", "type" => "string", "desc" => "订单号"],
            ["name" => "order_status", "type" => "string", "desc" => "订单状态:pending=待接单(多陪玩仍有未接单),accepted=已接单"],
            ["name" => "accept_time", "type" => "int", "desc" => "接单时间戳"],
            ["name" => "is_multi_accompany", "type" => "int", "desc" => "是否多陪玩订单:0=否,1=是"],
            ["name" => "participant_status", "type" => "string", "desc" => "本人接单状态(仅多陪玩):accepted=已接单"],
            ["name" => "all_accepted", "type" => "bool", "desc" => "是否全员接单完成(仅多陪玩);完成后群聊推送 type=message_notify(消息通知Tab)"],
        ])
    ]
    public function acceptOrder(): void
    {
        $orderId = (int)$this->request->param('order_id', 0);

        if ($orderId <= 0) {
            $this->error('订单ID不能为空');
        }

        try {
            $result = $this->teamService->acceptOrder($this->auth->id, $orderId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('接单成功', $result);
    }

    /**
     * 陪玩拒单（多陪玩订单仅拒自身参与项；单陪玩等价取消并退款）
     * @throws Throwable
     */
    #[
        Apidoc\Title("陪玩拒单（多陪玩仅拒自身，单陪玩等价取消）"),
        Apidoc\Tag("组队管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/team/declineOrder"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID",mock:"1"),
        Apidoc\Param(name:"reason",type: "string",require: false,desc: "拒单原因",default:""),
        Apidoc\Returned(name:"data",type: "object",desc: "拒单结果",children: [
            ["name" => "order_id", "type" => "int", "desc" => "订单ID"],
            ["name" => "order_no", "type" => "string", "desc" => "订单号"],
            ["name" => "order_status", "type" => "string", "desc" => "订单整体状态:pending=待接单(多陪玩还有人未拒/未接),cancelled=已取消"],
            ["name" => "is_multi_accompany", "type" => "int", "desc" => "是否多陪玩订单:0=否,1=是"],
            ["name" => "participant_status", "type" => "string", "desc" => "本人参与状态(多陪玩):declined=已拒单"],
            ["name" => "refund_amount", "type" => "float", "desc" => "本次退款金额(钻石)"],
        ])
    ]
    public function declineOrder(): void
    {
        $orderId = (int)$this->request->param('order_id', 0);
        $reason = trim((string)$this->request->param('reason', ''));
        if ($orderId <= 0) {
            $this->error('订单ID不能为空');
        }
        try {
            $result = $this->teamService->declineOrder($this->auth->id, $orderId, $reason);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('拒单成功', $result);
    }
}
