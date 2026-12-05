<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\GameZoneService;
use app\admin\service\UserBehaviorService;
use app\admin\model\UserBehaviorType;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("玩法专区")]
class GameZone extends Frontend
{
    protected array $noNeedLogin = ['getGameZoneList', 'getGameZoneDetail', 'getGameZoneTree', 'getGameZoneReviews'];

    protected GameZoneService $gameZoneService;
    protected UserBehaviorService $userBehaviorService;

    public function initialize(): void
    {
        parent::initialize();
        $this->gameZoneService = new GameZoneService();
        $this->userBehaviorService = new UserBehaviorService();
    }

    /**
     * 获取玩法专区列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取玩法专区列表"),
        Apidoc\Tag("玩法专区"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/gameZone/getGameZoneList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Query(name:"category_id",type: "int",require: false,desc: "玩法专区分类ID(非必选)"),
        Apidoc\Query(name:"game_id",type: "int",require: false,desc: "游戏ID(非必选)"),
        Apidoc\Query(name:"merchant_id",type: "int",require: false,desc: "俱乐部ID(非必选)"),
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
    public function getGameZoneList(): void
    {
        $params = $this->request->only(['page', 'limit', 'category_id', 'game_id', 'merchant_id', 'is_hot', 'keyword']);
        $params['current_user_id'] = (int)($this->auth->id ?? 0);
        $result = $this->gameZoneService->getGameZoneList($params);

        $currentUserId = $this->auth->id ?? 0;
        $keyword = isset($params['keyword']) ? trim((string)$params['keyword']) : '';
        if ($currentUserId > 0 && $keyword !== '') {
            try {
                $this->userBehaviorService->recordBehavior(
                    (int)$currentUserId,
                    UserBehaviorType::TYPE_SEARCH_CONTENT,
                    [
                        'content_type' => 3,
                        'content_id' => 0,
                        'keyword' => $keyword,
                    ],
                    true
                );
            } catch (Throwable $e) {
            }
        }

        $this->success('', $result);
    }

    /**
     * 获取玩法专区树状结构
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取玩法专区树状结构"),
        Apidoc\Tag("玩法专区"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/gameZone/getGameZoneTree"),
        Apidoc\Returned(name:"list",type: "array",desc: "玩法专区树状结构", children: [
            ["name" => "id", "type" => "int", "desc" => "分类ID"],
            ["name" => "name", "type" => "string", "desc" => "分类名称"],
            ["name" => "children", "type" => "array", "desc" => "玩法专区列表(每个俱乐部只显示优先展示的)", "children"=> [
                ["name" => "id", "type" => "int", "desc" => "玩法专区ID"],
                ["name" => "merchant_id", "type" => "int", "desc" => "商家ID"],
                ["name" => "merchant_name", "type" => "string", "desc" => "商家名称"],
                ["name" => "merchant_logo", "type" => "string", "desc" => "商家LOGO"],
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
            ]],
        ]),
    ]
    public function getGameZoneTree(): void
    {
        $result = $this->gameZoneService->getGameZoneTree();
        $this->success('', ['list' => $result]);
    }

    /**
     * 获取玩法专区详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取玩法专区详情"),
        Apidoc\Tag("玩法专区"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/gameZone/getGameZoneDetail"),
        Apidoc\Query(name:"id",type: "int",require: true,desc: "玩法专区ID",mock:"1"),
        Apidoc\Returned(name:"info",type: "object",desc: "玩法专区详情", children: [
            ["name" => "id", "type" => "int", "desc" => "玩法专区ID"],
            ["name" => "merchant_id", "type" => "int", "desc" => "商家ID"],
            ["name" => "merchant_name", "type" => "string", "desc" => "商家名称"],
            ["name" => "merchant_logo", "type" => "string", "desc" => "商家LOGO"],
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
            ["name" => "price_unit", "type" => "string", "desc" => "价格单位:hour=小时,round=局数"],
            ["name" => "accompany_count", "type" => "int", "desc" => "所需陪玩数量(N):下单时必须勾选恰好 N 名陪玩"],
            ["name" => "detail", "type" => "string", "desc" => "玩法详情(富文本)"],
            ["name" => "view_count", "type" => "int", "desc" => "浏览次数"],
            ["name" => "order_count", "type" => "int", "desc" => "下单次数"],
            ["name" => "is_merchant_top", "type" => "int", "desc" => "商家是否置顶:0=否,1=是"],
            ["name" => "is_priority", "type" => "int", "desc" => "是否优先展示:0=否,1=是"],
        ]),
    ]
    public function getGameZoneDetail(): void
    {
        $id = $this->request->param('id', 0);
        if (!$id) {
            $this->error('玩法专区ID不能为空');
        }

        $info = $this->gameZoneService->getGameZoneDetail((int)$id);
        if (!$info) {
            $this->error('玩法专区不存在或已下架');
        }

        $currentUserId = $this->auth->id ?? 0;
        if ($currentUserId > 0) {
            try {
                $this->userBehaviorService->recordBehavior(
                    (int)$currentUserId,
                    UserBehaviorType::TYPE_VIEW_GAME_ZONE,
                    [
                        'content_type' => 3,
                        'content_id' => (int)$id,
                    ],
                    true
                );
            } catch (Throwable $e) {
            }
        }

        $this->success('', ['info' => $info]);
    }

    /**
     * 玩法专区下单(已废弃直下，请使用 WithholdOrder.create(kind=game_zone)+WithholdOrder.createGameZoneOrder)
     * @throws Throwable
     */
    #[
        Apidoc\Title("玩法专区下单(已废弃直下，请走扣单流程 /api/withholdOrder/createGameZoneOrder)"),
        Apidoc\Tag("玩法专区"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/gameZone/placeOrder"),
        Apidoc\Param(name:"zone_id",type: "int",require: true,desc: "玩法专区ID"),
        Apidoc\Param(name:"duration",type: "int",require: true,desc: "服务时长/局数"),
        Apidoc\Param(name:"gender_requirement",type: "string",require: false,desc: "性别要求:none=不限,male=男,female=女",default:"none"),
        Apidoc\Param(name:"coupon_id",type: "int",require: false,desc: "优惠券ID",default:"0"),
        Apidoc\Param(name:"remark",type: "string",require: false,desc: "备注",default:""),
        Apidoc\Returned(name:"data",type: "object",desc: "订单信息"),
    ]
    public function placeOrder(): void
    {
        $params = $this->request->only([
            'zone_id',
            'duration',
            'gender_requirement',
            'coupon_id',
            'remark',
        ], 'post');

        try {
            $result = $this->gameZoneService->placeOrder($this->auth->id, $params);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $userId = $this->auth->id;
        if ($userId > 0 && !empty($params['zone_id'])) {
            try {
                $this->userBehaviorService->recordBehavior(
                    (int)$userId,
                    UserBehaviorType::TYPE_ORDER_GAME_ZONE,
                    [
                        'content_type' => 3,
                        'content_id' => (int)$params['zone_id'],
                    ],
                    true
                );
            } catch (Throwable $e) {
            }
        }

        $this->success('下单成功', $result);
    }

    /**
     * 玩法专区订单支付
     * @throws Throwable
     */
    #[
        Apidoc\Title("玩法专区订单支付"),
        Apidoc\Tag("玩法专区"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/gameZone/payOrder"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID",mock:"1"),
        Apidoc\Param(name:"pay_type",type: "string",require: true,desc: "支付方式:wechat=微信,alipay=支付宝,balance=钻石",mock:"wechat"),
        Apidoc\Param(name:"pay_client",type: "string",require: false,desc: "支付客户端:app=APP(默认),pc=PC网页二维码支付,balance时忽略",default:"app"),
        Apidoc\Returned(name:"data",type: "object",desc: "支付信息",children: [
            ["name" => "order_id", "type" => "int", "desc" => "订单ID"],
            ["name" => "order_no", "type" => "string", "desc" => "订单号"],
            ["name" => "pay_status", "type" => "string", "desc" => "支付状态:paid=已支付,unpaid=未支付(需要调用支付SDK)"],
            ["name" => "pay_type", "type" => "string", "desc" => "支付方式"],
            ["name" => "pay_client", "type" => "string", "desc" => "支付客户端:app|pc"],
            ["name" => "pay_params", "type" => "string", "desc" => "支付参数:app=SDK; pc=二维码PNG Base64; PC轮询 POST /api/pay/syncPayStatus(biz_type=game_zone)"],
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
            $result = $this->gameZoneService->payOrder($this->auth->id, $orderId, $payType, $payClient);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('支付成功', $result);
    }


    /**
     * 获取玩法专区评价信息
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取玩法专区评价信息"),
        Apidoc\Tag("玩法专区"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/gameZone/getGameZoneReviews"),
        Apidoc\Query(name:"zone_id",type: "int",require: true,desc: "玩法专区ID",mock:"1"),
        Apidoc\Query(name:"tag_id",type: "int",require: false,desc: "标签ID(非必选,筛选指定标签的评价)"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Returned(name:"rating",type: "float",desc: "平均评分"),
        Apidoc\Returned(name:"total",type: "int",desc: "总评价数量"),
        Apidoc\Returned(name:"tags",type: "array",desc: "标签列表(包含每个标签的评价数量)", children: [
            ["name" => "id", "type" => "int", "desc" => "标签ID"],
            ["name" => "name", "type" => "string", "desc" => "标签名称"],
            ["name" => "count", "type" => "int", "desc" => "该标签的评价数量"],
        ]),
        Apidoc\Returned(name:"list",type: "array",desc: "评价列表", children: [
            ["name" => "id", "type" => "int", "desc" => "评价ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "user_nickname", "type" => "string", "desc" => "用户昵称"],
            ["name" => "user_avatar", "type" => "string", "desc" => "用户头像URL"],
            ["name" => "rating", "type" => "float", "desc" => "评分(1-5分)"],
            ["name" => "content", "type" => "string", "desc" => "评价内容"],
            ["name" => "images", "type" => "array", "desc" => "评价图片(文件URL数组)"],
            ["name" => "tags", "type" => "array", "desc" => "评价标签列表", "children"=> [
                ["name" => "id", "type" => "int", "desc" => "标签ID"],
                ["name" => "name", "type" => "string", "desc" => "标签名称"],
            ]],
            ["name" => "create_time", "type" => "string", "desc" => "评价时间"],
        ]),
        Apidoc\Returned(name:"page",type: "int",desc: "当前页码"),
        Apidoc\Returned(name:"limit",type: "int",desc: "每页数量"),
    ]
    public function getGameZoneReviews(): void
    {
        $zoneId = (int)$this->request->param('zone_id', 0);
        $params = $this->request->only(['tag_id', 'page', 'limit']);

        try {
            $result = $this->gameZoneService->getGameZoneReviews($zoneId, $params);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('', $result);
    }

}
