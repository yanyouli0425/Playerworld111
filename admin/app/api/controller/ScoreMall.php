<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\ScoreMallService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("积分商城")]
class ScoreMall extends Frontend
{
    protected array $noNeedLogin = ['getCategoryList', 'getGoodsList', 'getGoodsDetail'];

    protected ScoreMallService $scoreMallService;

    public function initialize(): void
    {
        parent::initialize();
        $this->scoreMallService = new ScoreMallService();
    }

    /**
     * 获取商品分类列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取商品分类列表"),
        Apidoc\Tag("积分商城"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/scoreMall/getCategoryList"),
        Apidoc\Returned(name:"list",type: "array",desc: "商品分类列表", children: [
            ["name" => "id", "type" => "int", "desc" => "分类ID"],
            ["name" => "name", "type" => "string", "desc" => "分类名称"],
            ["name" => "status", "type" => "string", "desc" => "状态:enable=启用,disable=禁用"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
    ]
    public function getCategoryList(): void
    {
        $list = $this->scoreMallService->getCategoryList();
        $this->success('', ['list' => $list]);
    }

    /**
     * 获取商品列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取商品列表"),
        Apidoc\Tag("积分商城"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/scoreMall/getGoodsList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码,从1开始",default:"1",mock:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10",mock:"10"),
        Apidoc\Query(name:"category_id",type: "int",require: false,desc: "分类ID,不传则获取所有分类商品",mock:"1"),
        Apidoc\Query(name:"keyword",type: "string",require: false,desc: "搜索关键词,模糊查询商品名称",mock:"手机"),
        Apidoc\Returned(name:"list",type: "array",desc: "商品列表", children: [
            ["name" => "id", "type" => "int", "desc" => "商品ID"],
            ["name" => "category_id", "type" => "int", "desc" => "分类ID"],
            ["name" => "category_name", "type" => "string", "desc" => "分类名称"],
            ["name" => "name", "type" => "string", "desc" => "商品名称"],
            ["name" => "image", "type" => "string", "desc" => "商品主图URL"],
            ["name" => "images", "type" => "array", "desc" => "商品图片列表(URL数组)"],
            ["name" => "price", "type" => "float", "desc" => "基础价格(积分)"],
            ["name" => "freight", "type" => "float", "desc" => "运费(元)"],
            ["name" => "stock", "type" => "int", "desc" => "库存"],
            ["name" => "sales", "type" => "int", "desc" => "销量"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getGoodsList(): void
    {
        $page = $this->request->param('page', 1);
        $limit = $this->request->param('limit', 10);
        $categoryId = $this->request->param('category_id', 0);
        $keyword = $this->request->param('keyword', '');

        $result = $this->scoreMallService->getGoodsList([
            'page' => (int)$page,
            'limit' => (int)$limit,
            'category_id' => (int)$categoryId,
            'keyword' => trim($keyword),
        ]);

        $this->success('', $result);
    }

    /**
     * 获取商品详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取商品详情"),
        Apidoc\Tag("积分商城"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/scoreMall/getGoodsDetail"),
        Apidoc\Query(name:"id",type: "int",require: true,desc: "商品ID",mock:"1"),
        Apidoc\Returned(name:"goodsInfo",type: "object",desc: "商品基本信息", children: [
            ["name" => "id", "type" => "int", "desc" => "商品ID"],
            ["name" => "category_id", "type" => "int", "desc" => "分类ID"],
            ["name" => "name", "type" => "string", "desc" => "商品名称"],
            ["name" => "image", "type" => "string", "desc" => "商品主图URL"],
            ["name" => "images", "type" => "array", "desc" => "商品图片列表(URL数组)"],
            ["name" => "description", "type" => "string", "desc" => "商品描述(HTML格式)"],
            ["name" => "price", "type" => "float", "desc" => "基础价格(积分)"],
            ["name" => "freight", "type" => "float", "desc" => "运费(元)"],
            ["name" => "stock", "type" => "int", "desc" => "库存"],
            ["name" => "sales", "type" => "int", "desc" => "销量"],
        ]),
        Apidoc\Returned(name:"skuTree",type: "array",desc: "SKU树形结构", children: [
            ["name" => "label", "type" => "string", "desc" => "规格标签(显示名称)"],
            ["name" => "name", "type" => "string", "desc" => "规格名称(字段名)"],
            ["name" => "children", "type" => "array", "desc" => "规格值列表", "children" => [
                ["name" => "id", "type" => "int", "desc" => "规格值ID"],
                ["name" => "name", "type" => "string", "desc" => "规格值名称"],
            ]],
        ]),
        Apidoc\Returned(name:"skuList",type: "array",desc: "SKU列表", children: [
            ["name" => "id", "type" => "int", "desc" => "SKU ID"],
            ["name" => "sku_code", "type" => "string", "desc" => "SKU唯一编码(用于创建订单)"],
            ["name" => "{规格名称}", "type" => "int", "desc" => "规格值ID(动态字段,如color、size等)"],
            ["name" => "price", "type" => "float", "desc" => "SKU价格(积分)"],
            ["name" => "stock", "type" => "int", "desc" => "SKU库存"],
        ]),
    ]
    public function getGoodsDetail(): void
    {
        $id = $this->request->param('id/d', 0);
        if ($id <= 0) {
            $this->error('商品ID不能为空');
        }

        $goodsDetail = $this->scoreMallService->getGoodsDetail($id);
        if (!$goodsDetail) {
            $this->error('商品不存在');
        }

        $this->success('', $goodsDetail);
    }

    /**
     * 创建订单并支付（合并下单和支付接口）
     * @throws Throwable
     */
    #[
        Apidoc\Title("创建订单并支付"),
        Apidoc\Tag("积分商城"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/scoreMall/createOrder"),
        Apidoc\Param(name:"goods_id",type: "int",require: true,desc: "商品ID",mock:"1"),
        Apidoc\Param(name:"sku_code",type: "string",require: false,desc: "SKU唯一编码,如果商品有规格则必传",mock:"G1_1_1_2_1"),
        Apidoc\Param(name:"quantity",type: "int",require: true,desc: "购买数量",default:"1",mock:"1"),
        Apidoc\Param(name:"address_id",type: "int",require: true,desc: "收货地址ID",mock:"1"),
        Apidoc\Param(name:"pay_type",type: "string",require: false,desc: "支付方式:alipay,wechat,运费为0时无需传",mock:"alipay"),
        Apidoc\Param(name:"pay_client",type: "string",require: false,desc: "支付客户端:app=APP(默认),pc=PC网页二维码支付",default:"app"),
        Apidoc\Returned(name:"order_no",type: "string",desc: "订单号",mock:"S2026011500012345"),
        Apidoc\Returned(name:"order_status",type: "string",desc: "订单状态:unpaid=待支付运费,pending=待发货"),
        Apidoc\Returned(name:"total_score",type: "int",desc: "总积分(仅商品价格,不含运费)"),
        Apidoc\Returned(name:"freight",type: "float",desc: "运费(元)"),
        Apidoc\Returned(name:"pay_params",type: "string",desc: "支付参数,仅运费>0时返回; pc=二维码PNG Base64; PC轮询 POST /api/pay/syncPayStatus(biz_type=score_mall,需传pay_type)"),
        Apidoc\Returned(name:"pay_type",type: "string",desc: "支付方式,仅运费>0时返回"),
        Apidoc\Returned(name:"pay_client",type: "string",desc: "支付客户端:app|pc,仅运费>0时返回"),
    ]
    public function createOrder(): void
    {
        $userId = $this->auth->id;
        $data = $this->request->only(['goods_id', 'sku_code', 'quantity', 'address_id', 'pay_type', 'pay_client']);

        try {
            $result = $this->scoreMallService->createAndPayOrder($userId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('订单创建成功', $result);
    }

    /**
     * 获取订单列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取订单列表"),
        Apidoc\Tag("积分商城"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/scoreMall/getOrderList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码,从1开始",default:"1",mock:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10",mock:"10"),
        Apidoc\Query(name:"order_status",type: "string",require: false,desc: "订单状态:unpaid=待支付运费,pending=待发货,shipped=已发货,completed=已完成,cancelled=已取消,不传则获取所有状态",mock:"pending"),
        Apidoc\Returned(name:"list",type: "array",desc: "订单列表", children: [
            ["name" => "id", "type" => "int", "desc" => "订单ID"],
            ["name" => "order_no", "type" => "string", "desc" => "订单号"],
            ["name" => "goods_id", "type" => "int", "desc" => "商品ID"],
            ["name" => "goods_name", "type" => "string", "desc" => "商品名称"],
            ["name" => "goods_image", "type" => "string", "desc" => "商品图片URL"],
            ["name" => "spec_info", "type" => "string", "desc" => "规格信息"],
            ["name" => "price", "type" => "float", "desc" => "单价(积分)"],
            ["name" => "quantity", "type" => "int", "desc" => "购买数量"],
            ["name" => "freight", "type" => "float", "desc" => "运费(元)"],
            ["name" => "total_score", "type" => "int", "desc" => "总积分"],
            ["name" => "receiver_name", "type" => "string", "desc" => "收货人姓名"],
            ["name" => "receiver_mobile", "type" => "string", "desc" => "收货人手机号"],
            ["name" => "receiver_address", "type" => "string", "desc" => "收货地址"],
            ["name" => "order_status", "type" => "string", "desc" => "订单状态:unpaid=待支付运费,pending=待发货,shipped=已发货,completed=已完成,cancelled=已取消"],
            ["name" => "express_company_name", "type" => "string", "desc" => "快递公司名称"],
            ["name" => "express_no", "type" => "string", "desc" => "快递单号"],
            ["name" => "ship_time", "type" => "string", "desc" => "发货时间,格式:Y-m-d H:i:s"],
            ["name" => "complete_time", "type" => "string", "desc" => "完成时间,格式:Y-m-d H:i:s"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getOrderList(): void
    {
        $userId = $this->auth->id;
        $page = $this->request->param('page', 1);
        $limit = $this->request->param('limit', 10);
        $orderStatus = $this->request->param('order_status', '');

        $result = $this->scoreMallService->getOrderList($userId, [
            'page' => (int)$page,
            'limit' => (int)$limit,
            'order_status' => $orderStatus,
        ]);

        $this->success('', $result);
    }

    /**
     * 获取订单详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取订单详情"),
        Apidoc\Tag("积分商城"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/scoreMall/getOrderDetail"),
        Apidoc\Query(name:"order_id",type: "int",require: true,desc: "订单ID",mock:"1"),
        Apidoc\Returned(name:"id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"order_no",type: "string",desc: "订单号"),
        Apidoc\Returned(name:"goods_id",type: "int",desc: "商品ID"),
        Apidoc\Returned(name:"goods_name",type: "string",desc: "商品名称"),
        Apidoc\Returned(name:"goods_image",type: "string",desc: "商品主图URL"),
        Apidoc\Returned(name:"goods_images",type: "array",desc: "商品图片列表(URL数组)"),
        Apidoc\Returned(name:"spec_info",type: "string",desc: "规格信息"),
        Apidoc\Returned(name:"price",type: "float",desc: "单价(积分)"),
        Apidoc\Returned(name:"quantity",type: "int",desc: "购买数量"),
        Apidoc\Returned(name:"freight",type: "float",desc: "运费(元)"),
        Apidoc\Returned(name:"total_score",type: "int",desc: "总积分"),
        Apidoc\Returned(name:"receiver_name",type: "string",desc: "收货人姓名"),
        Apidoc\Returned(name:"receiver_mobile",type: "string",desc: "收货人手机号"),
        Apidoc\Returned(name:"receiver_address",type: "string",desc: "收货地址"),
        Apidoc\Returned(name:"order_status",type: "string",desc: "订单状态:unpaid=待支付运费,pending=待发货,shipped=已发货,completed=已完成,cancelled=已取消"),
        Apidoc\Returned(name:"refund_status",type: "string",desc: "退款状态:none=无退款,applying=申请中,approved=已同意,rejected=已拒绝,refunded=已退款"),
        Apidoc\Returned(name:"refund_reason",type: "string",desc: "退款原因"),
        Apidoc\Returned(name:"refund_score",type: "int",desc: "退款积分"),
        Apidoc\Returned(name:"refund_freight",type: "float",desc: "退款运费(元)"),
        Apidoc\Returned(name:"refund_time",type: "string",desc: "退款时间,格式:Y-m-d H:i:s"),
        Apidoc\Returned(name:"express_company_id",type: "int",desc: "快递公司ID"),
        Apidoc\Returned(name:"express_company_name",type: "string",desc: "快递公司名称"),
        Apidoc\Returned(name:"express_company_code",type: "string",desc: "快递公司编码"),
        Apidoc\Returned(name:"express_no",type: "string",desc: "快递单号"),
        Apidoc\Returned(name:"ship_time",type: "string",desc: "发货时间,格式:Y-m-d H:i:s"),
        Apidoc\Returned(name:"complete_time",type: "string",desc: "完成时间,格式:Y-m-d H:i:s"),
        Apidoc\Returned(name:"create_time",type: "string",desc: "创建时间,格式:Y-m-d H:i:s"),
        Apidoc\Returned(name:"update_time",type: "string",desc: "更新时间,格式:Y-m-d H:i:s"),
    ]
    public function getOrderDetail(): void
    {
        $userId = $this->auth->id;
        $orderId = $this->request->param('order_id/d', 0);

        if ($orderId <= 0) {
            $this->error('订单ID不能为空');
        }

        try {
            $orderDetail = $this->scoreMallService->getOrderDetail($userId, $orderId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('', $orderDetail);
    }

    /**
     * 取消订单
     * @throws Throwable
     */
    #[
        Apidoc\Title("取消订单"),
        Apidoc\Tag("积分商城"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/scoreMall/cancelOrder"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID",mock:"1"),
    ]
    public function cancelOrder(): void
    {
        $userId = $this->auth->id;
        $orderId = $this->request->param('order_id/d', 0);

        if ($orderId <= 0) {
            $this->error('订单ID不能为空');
        }

        try {
            $this->scoreMallService->cancelOrder($userId, $orderId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('订单取消成功');
    }

    /**
     * 去支付（重新生成支付参数）
     * @throws Throwable
     */
    #[
        Apidoc\Title("去支付"),
        Apidoc\Tag("积分商城"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/scoreMall/payOrder"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID",mock:"1"),
        Apidoc\Param(name:"pay_type",type: "string",require: true,desc: "支付方式:alipay,wechat",mock:"alipay"),
        Apidoc\Param(name:"pay_client",type: "string",require: false,desc: "支付客户端:app=APP(默认),pc=PC网页二维码支付",default:"app"),
        Apidoc\Returned(name:"order_no",type: "string",desc: "订单号"),
        Apidoc\Returned(name:"pay_params",type: "string",desc: "支付参数; pc=二维码PNG Base64; PC轮询 POST /api/pay/syncPayStatus(biz_type=score_mall,需传pay_type)"),
        Apidoc\Returned(name:"pay_type",type: "string",desc: "支付方式"),
        Apidoc\Returned(name:"pay_client",type: "string",desc: "支付客户端:app|pc"),
        Apidoc\Returned(name:"freight",type: "float",desc: "运费(元)"),
    ]
    public function payOrder(): void
    {
        $userId = $this->auth->id;
        $orderId = $this->request->param('order_id/d', 0);
        $payType = $this->request->param('pay_type', '');
        $payClient = strtolower(trim((string)$this->request->param('pay_client', 'app')));

        if ($orderId <= 0) {
            $this->error('订单ID不能为空');
        }

        if (empty($payType)) {
            $this->error('支付方式不能为空');
        }

        try {
            $result = $this->scoreMallService->payOrder($userId, $orderId, $payType, $payClient);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('', $result);
    }

    /**
     * 申请退款
     * @throws Throwable
     */
    #[
        Apidoc\Title("申请退款"),
        Apidoc\Tag("积分商城"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/scoreMall/applyRefund"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID",mock:"1"),
        Apidoc\Param(name:"reason",type: "string",require: false,desc: "退款原因",mock:"商品质量问题"),
        Apidoc\Returned(name:"message",type: "string",desc: "提示信息"),
    ]
    public function applyRefund(): void
    {
        $userId = $this->auth->id;
        $orderId = $this->request->param('order_id/d', 0);
        $reason = $this->request->param('reason', '');

        if ($orderId <= 0) {
            $this->error('订单ID不能为空');
        }

        try {
            $this->scoreMallService->applyRefund($userId, $orderId, $reason);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('退款申请成功');
    }

    /**
     * 确认收货
     * @throws Throwable
     */
    #[
        Apidoc\Title("确认收货"),
        Apidoc\Tag("积分商城"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/scoreMall/confirmReceive"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID",mock:"1"),
    ]
    public function confirmReceive(): void
    {
        $userId = $this->auth->id;
        $orderId = $this->request->param('order_id/d', 0);

        if ($orderId <= 0) {
            $this->error('订单ID不能为空');
        }

        try {
            $this->scoreMallService->confirmReceive($userId, $orderId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('确认收货成功');
    }

    /**
     * 删除订单
     * @throws Throwable
     */
    #[
        Apidoc\Title("删除订单"),
        Apidoc\Tag("积分商城"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/scoreMall/deleteOrder"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID",mock:"1"),
    ]
    public function deleteOrder(): void
    {
        $userId = $this->auth->id;
        $orderId = $this->request->param('order_id/d', 0);

        if ($orderId <= 0) {
            $this->error('订单ID不能为空');
        }

        try {
            $this->scoreMallService->deleteOrder($userId, $orderId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('订单删除成功');
    }
}
