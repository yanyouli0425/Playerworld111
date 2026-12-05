<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\VipService;
use app\api\validate\Vip as VipValidate;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("VIP会员")]
class Vip extends Frontend
{
    protected array $noNeedLogin = ['getList', 'getDetail', 'getBenefitList'];

    protected VipService $vipService;

    public function initialize(): void
    {
        parent::initialize();
        $this->vipService = new VipService();
    }

    /**
     * 获取VIP列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取VIP列表"),
        Apidoc\Tag("VIP会员"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/vip/getList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码,从1开始",default:"1",mock:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10",mock:"10"),
        Apidoc\Returned(name:"user_consume",type: "object",desc: "当前用户消费等级概览(仅登录时返回)", children: [
            ["name" => "consume_level_id", "type" => "int", "desc" => "当前正式消费等级ID"],
            ["name" => "cumulative_consumed_diamonds", "type" => "int", "desc" => "累计消费钻石"],
            ["name" => "consume_level", "type" => "object", "desc" => "当前消费等级"],
            ["name" => "next_level", "type" => "object", "desc" => "下一消费等级"],
            ["name" => "remaining_diamonds_to_upgrade", "type" => "int", "desc" => "距下一档还差多少钻石"],
            ["name" => "is_max_level", "type" => "bool", "desc" => "是否满级"],
            ["name" => "progress_percent", "type" => "int", "desc" => "升级进度0-100"],
        ]),
        Apidoc\Returned(name:"list",type: "array",desc: "VIP套餐列表", children: [
            ["name" => "id", "type" => "int", "desc" => "VIP套餐ID"],
            ["name" => "name", "type" => "string", "desc" => "VIP套餐名称"],
            ["name" => "original_price", "type" => "float", "desc" => "原价(元)"],
            ["name" => "price", "type" => "float", "desc" => "实付价格(元)"],
            ["name" => "discount", "type" => "float", "desc" => "折扣,如0.8表示8折"],
            ["name" => "duration", "type" => "int", "desc" => "时长(天数)"],
            ["name" => "consume_level", "type" => "object", "desc" => "成为该VIP所需消费等级"],
            ["name" => "required_consumed_diamonds", "type" => "int", "desc" => "所需累计消费钻石"],
            ["name" => "is_unlocked", "type" => "bool", "desc" => "累计消费是否已达门槛(仅登录)"],
            ["name" => "remaining_diamonds", "type" => "int", "desc" => "距解锁还差钻石(仅登录)"],
            ["name" => "is_current_vip", "type" => "bool", "desc" => "是否当前有效VIP(仅登录)"],
            ["name" => "status", "type" => "string", "desc" => "状态:enable=启用,disable=禁用"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
            ["name" => "benefits", "type" => "array", "desc" => "该套餐包含的会员权益", "children" => [
                ["name" => "id", "type" => "int", "desc" => "权益ID"],
                ["name" => "name", "type" => "string", "desc" => "权益名称"],
                ["name" => "image", "type" => "string", "desc" => "权益图标URL"],
                ["name" => "description", "type" => "string", "desc" => "权益描述"],
            ]],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getList(): void
    {
        $page = $this->request->param('page', 1);
        $limit = $this->request->param('limit', 10);
        $userId = $this->auth->isLogin() ? (int)$this->auth->id : 0;

        $result = $this->vipService->getVipList([
            'page' => (int)$page,
            'limit' => (int)$limit,
            'user_id' => $userId,
        ]);

        $this->success('', $result);
    }

    /**
     * 获取VIP套餐详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取VIP套餐详情"),
        Apidoc\Tag("VIP会员"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/vip/getDetail"),
        Apidoc\Query(name:"id",type: "int",require: true,desc: "VIP套餐ID"),
        Apidoc\Returned(name:"id",type: "int",desc: "VIP套餐ID"),
        Apidoc\Returned(name:"name",type: "string",desc: "VIP套餐名称"),
        Apidoc\Returned(name:"original_price",type: "float",desc: "原价(元)"),
        Apidoc\Returned(name:"price",type: "float",desc: "实付价格(元)"),
        Apidoc\Returned(name:"discount",type: "float",desc: "折扣"),
        Apidoc\Returned(name:"duration",type: "int",desc: "时长(天数)"),
        Apidoc\Returned(name:"consume_level",type: "object",desc: "成为该VIP所需消费等级"),
        Apidoc\Returned(name:"required_consumed_diamonds",type: "int",desc: "所需累计消费钻石"),
        Apidoc\Returned(name:"is_unlocked",type: "bool",desc: "累计消费是否已达门槛(仅登录)"),
        Apidoc\Returned(name:"remaining_diamonds",type: "int",desc: "距解锁还差钻石(仅登录)"),
        Apidoc\Returned(name:"is_current_vip",type: "bool",desc: "是否当前有效VIP(仅登录)"),
        Apidoc\Returned(name:"user_consume",type: "object",desc: "当前用户消费等级概览(仅登录)"),
        Apidoc\Returned(name:"status",type: "string",desc: "状态:enable=启用,disable=禁用"),
        Apidoc\Returned(name:"create_time",type: "string",desc: "创建时间"),
        Apidoc\Returned(name:"benefits",type: "array",desc: "该套餐包含的会员权益", children: [
            ["name" => "id", "type" => "int", "desc" => "权益ID"],
            ["name" => "name", "type" => "string", "desc" => "权益名称"],
            ["name" => "image", "type" => "string", "desc" => "权益图标URL"],
            ["name" => "description", "type" => "string", "desc" => "权益描述"],
        ]),
    ]
    public function getDetail(): void
    {
        $id = (int)$this->request->param('id', 0);
        if ($id <= 0) {
            $this->error('参数错误');
        }

        $userId = $this->auth->isLogin() ? (int)$this->auth->id : 0;
        $detail = $this->vipService->getVipDetail($id, $userId);
        if ($detail === null) {
            $this->error('套餐不存在或已下架');
        }

        $this->success('', $detail);
    }

    /**
     * 获取VIP权益列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取VIP权益列表"),
        Apidoc\Tag("VIP会员"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/vip/getBenefitList"),
        Apidoc\Returned(name:"list",type: "array",desc: "VIP权益列表", children: [
            ["name" => "id", "type" => "int", "desc" => "权益ID"],
            ["name" => "name", "type" => "string", "desc" => "权益名称"],
            ["name" => "image", "type" => "string", "desc" => "权益图标(图片URL)"],
            ["name" => "description", "type" => "string", "desc" => "权益描述"],
            ["name" => "status", "type" => "string", "desc" => "状态:enable=启用,disable=禁用"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
    ]
    public function getBenefitList(): void
    {
        $list = $this->vipService->getBenefitList();

        $this->success('', ['list' => $list]);
    }

    /**
     * 购买VIP下单
     * @throws Throwable
     */
    #[
        Apidoc\Title("购买VIP下单（已停用）"),
        Apidoc\Tag("VIP会员"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/vip/purchase"),
        Apidoc\Param(name:"vip_id",type: "int",require: true,desc: "VIP套餐ID,通过获取VIP列表接口获取",mock:"1"),
        Apidoc\Param(name:"pay_type",type: "string",require: true,desc: "已停用：VIP现按消费等级自动获得",mock:"balance"),
        Apidoc\Returned(name:"order_no",type: "string",desc: "订单号,用于后续支付接口",mock:"V2026011400018133"),
        Apidoc\Returned(name:"price",type: "float",desc: "实付价格(元)"),
    ]
    public function purchase(): void
    {
        // VIP购买逻辑已关闭：VIP改为按消费等级自动获得。
        $this->error('VIP已改为消费等级自动获得，暂不支持购买');
    }

    /**
     * 支付订单
     * @throws Throwable
     */
    #[
        Apidoc\Title("支付订单（已停用）"),
        Apidoc\Tag("VIP会员"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/vip/pay"),
        Apidoc\Param(name:"order_no",type: "string",require: true,desc: "订单号,通过购买VIP下单接口获取",mock:"V2026011400018133"),
        Apidoc\Returned(name:"order_no",type: "string",desc: "订单号"),
        Apidoc\Returned(name:"pay_params",type: "string",desc: "支付参数(JSON字符串),仅支付宝/微信APP支付时返回,需传递给APP端支付SDK;钻石支付时不返回"),
        Apidoc\Returned(name:"pay_type",type: "string",desc: "支付方式:alipay=支付宝APP,wechat=微信APP,balance=钻石"),
        Apidoc\Returned(name:"pay_status",type: "string",desc: "支付状态:paid=已支付(钻石支付时),unpaid=未支付(支付宝/微信支付时)"),
        Apidoc\Returned(name:"price",type: "float",desc: "订单金额(元),仅支付宝/微信支付时返回"),
    ]
    public function pay(): void
    {
        // VIP购买逻辑已关闭：VIP改为按消费等级自动获得。
        $this->error('VIP已改为消费等级自动获得，暂不支持购买');
    }

    /**
     * 获取用户VIP信息
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取用户VIP信息"),
        Apidoc\Tag("VIP会员"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/vip/getUserVip"),
        Apidoc\Returned(name:"id",type: "int",desc: "用户VIP记录ID"),
        Apidoc\Returned(name:"vip_id",type: "int",desc: "VIP套餐ID"),
        Apidoc\Returned(name:"vip_name",type: "string",desc: "VIP套餐名称"),
        Apidoc\Returned(name:"start_time",type: "string",desc: "开始时间,格式:Y-m-d H:i:s"),
        Apidoc\Returned(name:"expire_time",type: "string",desc: "到期时间,格式:Y-m-d H:i:s"),
        Apidoc\Returned(name:"status",type: "string",desc: "状态:active=有效,expired=已过期,cancelled=已取消"),
        Apidoc\Returned(name:"is_permanent",type: "bool",desc: "是否永久VIP"),
        Apidoc\Returned(name:"is_expired",type: "bool",desc: "是否已过期"),
        Apidoc\Returned(name:"remaining_days",type: "int",desc: "剩余天数,仅VIP有效时返回"),
        Apidoc\Returned(name:"next_vip",type: "object",desc: "下一个可解锁的VIP,已是最高档VIP时为null", children: [
            ["name" => "id", "type" => "int", "desc" => "下一个VIP套餐ID"],
            ["name" => "name", "type" => "string", "desc" => "下一个VIP套餐名称"],
            ["name" => "required_consumed_diamonds", "type" => "int", "desc" => "解锁该VIP所需的累计消费钻石(经验)门槛"],
            ["name" => "remaining_diamonds", "type" => "int", "desc" => "距离解锁下一个VIP还需消费多少钻石(经验)"],
        ]),
        Apidoc\Returned(name:"is_max_vip",type: "bool",desc: "是否已达最高档VIP(无更高VIP可升级)"),
        Apidoc\Returned(name:"user_consume",type: "object",desc: "用户消费等级概览(含升级进度)", children: [
            ["name" => "consume_level_id", "type" => "int", "desc" => "当前正式消费等级ID,0表示暂无等级"],
            ["name" => "cumulative_consumed_diamonds", "type" => "int", "desc" => "累计消费钻石"],
            ["name" => "consume_level", "type" => "object", "desc" => "当前消费等级,未达任何等级时为null", "children" => [
                ["name" => "id", "type" => "int", "desc" => "消费等级ID"],
                ["name" => "name", "type" => "string", "desc" => "消费等级名称"],
                ["name" => "min_consumed_diamonds", "type" => "int", "desc" => "该等级所需累计消费钻石"],
            ]],
            ["name" => "next_level", "type" => "object", "desc" => "下一消费等级,已满级时为null", "children" => [
                ["name" => "id", "type" => "int", "desc" => "下一等级ID"],
                ["name" => "name", "type" => "string", "desc" => "下一等级名称"],
                ["name" => "min_consumed_diamonds", "type" => "int", "desc" => "升至下一等级所需累计消费钻石"],
                ["name" => "remaining_diamonds", "type" => "int", "desc" => "距下一等级还需消费的钻石(同remaining_diamonds_to_upgrade)"],
            ]],
            ["name" => "remaining_diamonds_to_upgrade", "type" => "int", "desc" => "距下一消费等级(下一档VIP)还需消费多少钻石,已满级为0"],
            ["name" => "is_max_level", "type" => "bool", "desc" => "是否已是最高等级"],
            ["name" => "progress_percent", "type" => "int", "desc" => "当前等级到下一等级的升级进度0-100"],
        ]),
    ]
    public function getUserVip(): void
    {
        $userId = $this->auth->id;

        $result = $this->vipService->getUserVip($userId);
        if ($result === null) {
            $consumeInfo = (new \app\common\service\UserConsumeLevelService())->getUserConsumeInfo((int)$userId);
            $nextVip     = $this->vipService->getNextVipInfo((int)$consumeInfo['cumulative_consumed_diamonds']);
            $this->success('', [
                'next_vip'     => $nextVip['next_vip'],
                'is_max_vip'   => $nextVip['is_max_vip'],
                'user_consume' => $consumeInfo,
            ]);
            return;
        }

        $this->success('', $result);
    }

    /**
     * 获取用户VIP订单列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取用户VIP订单列表"),
        Apidoc\Tag("VIP会员"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/vip/getUserOrderList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码,从1开始",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Query(name:"pay_status",type: "string",require: false,desc: "支付状态,默认paid=已支付,可选:unpaid=未支付,paid=已支付",default:"paid"),
        Apidoc\Returned(name:"list",type: "array",desc: "订单列表,默认只返回已支付的订单", children: [
            ["name" => "id", "type" => "int", "desc" => "订单ID"],
            ["name" => "order_no", "type" => "string", "desc" => "订单号"],
            ["name" => "vip_id", "type" => "int", "desc" => "VIP套餐ID"],
            ["name" => "vip_name", "type" => "string", "desc" => "VIP套餐名称"],
            ["name" => "original_price", "type" => "float", "desc" => "原价(元)"],
            ["name" => "price", "type" => "float", "desc" => "实付价格(元)"],
            ["name" => "discount", "type" => "float", "desc" => "折扣"],
            ["name" => "pay_type", "type" => "string", "desc" => "支付方式:alipay=支付宝APP,wechat=微信APP,balance=钻石"],
            ["name" => "pay_status", "type" => "string", "desc" => "支付状态:unpaid=未支付,paid=已支付"],
            ["name" => "pay_time", "type" => "string", "desc" => "支付时间,格式:Y-m-d H:i:s"],
            ["name" => "start_time", "type" => "string", "desc" => "开通时间,格式:Y-m-d H:i:s"],
            ["name" => "expire_time", "type" => "string", "desc" => "到期时间,格式:Y-m-d H:i:s"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getUserOrderList(): void
    {
        $userId = $this->auth->id;
        $page = $this->request->param('page', 1);
        $limit = $this->request->param('limit', 10);
        $payStatus = $this->request->param('pay_status', 'paid');

        $result = $this->vipService->getUserOrderList([
            'user_id' => $userId,
            'page' => (int)$page,
            'limit' => (int)$limit,
            'pay_status' => empty($payStatus) ? 'paid' : $payStatus,
        ]);

        $this->success('', $result);
    }
}
