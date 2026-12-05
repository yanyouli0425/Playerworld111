<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\OrderService;
use app\common\service\TeamService;
use app\common\service\GameZoneService;
use app\admin\model\accompany\Order as OrderModel;
use hg\apidoc\annotation as Apidoc;

/**
 * 订单管理控制器
 */
#[Apidoc\Title("订单管理")]
class Order extends Frontend
{
    /**
     * 订单服务
     * @var OrderService
     */
    protected OrderService $orderService;
    protected TeamService $teamService;
    protected GameZoneService $gameZoneService;

    /**
     * 初始化
     */
    public function initialize(): void
    {
        parent::initialize();
        $this->orderService = new OrderService();
        $this->teamService = new TeamService();
        $this->gameZoneService = new GameZoneService();
    }

    /**
     * 上传完单截图
     * @throws Throwable
     */
    #[
        Apidoc\Title("上传完单截图"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/order/uploadScreenshots"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID"),
        Apidoc\Param(name:"screenshots",type: "array",require: true,desc: "截图URL数组（最多4张）"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"screenshots",type: "array",desc: "截图列表"),
    ]
    public function uploadScreenshots(): void
    {
        $userId = $this->auth->id;
        $orderId = $this->request->param('order_id', 0);
        $screenshots = $this->request->param('screenshots', []);

        if (empty($orderId)) {
            $this->error('订单ID不能为空');
        }

        if (empty($screenshots) || !is_array($screenshots)) {
            $this->error('请至少上传一张截图');
        }

        try {
            $result = $this->orderService->uploadScreenshots($orderId, $userId, $screenshots);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('上传成功', $result);
    }

    /**
     * 获取订单完单截图列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取订单完单截图列表"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/order/getScreenshots"),
        Apidoc\Query(name:"order_id",type: "int",require: true,desc: "订单ID"),
        Apidoc\Returned(name:"screenshots",type: "array",desc: "截图列表"),
    ]
    public function getScreenshots(): void
    {
        $orderId = $this->request->param('order_id', 0);

        if (empty($orderId)) {
            $this->error('订单ID不能为空');
        }

        try {
            $screenshots = $this->orderService->getScreenshots($orderId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('获取成功', ['screenshots' => $screenshots]);
    }

    /**
     * 申请提前结束订单
     * @throws Throwable
     */
    #[
        Apidoc\Title("申请提前结束订单"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/order/applyEarlyEnd"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID"),
        Apidoc\Param(name:"applicant_type",type: "string",require: true,desc: "申请人类型:user=用户,accompany=陪玩"),
        Apidoc\Param(name:"reason",type: "string",require: true,desc: "申请结束原因"),
        Apidoc\Param(name:"refund_amount",type: "float",require: true,desc: "申退金额(元)"),
        Apidoc\Returned(name:"early_end_id",type: "int",desc: "提前结束申请ID"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"status",type: "string",desc: "申请状态"),
    ]
    public function applyEarlyEnd(): void
    {
        $userId = $this->auth->id;
        $orderId = $this->request->param('order_id', 0);
        $applicantType = $this->request->param('applicant_type', '');
        $reason = $this->request->param('reason', '');
        $refundAmount = $this->request->param('refund_amount', 0);

        if (empty($orderId)) {
            $this->error('订单ID不能为空');
        }

        if (empty($applicantType) || !in_array($applicantType, ['user', 'accompany'])) {
            $this->error('申请人类型错误');
        }

        if (empty($reason)) {
            $this->error('请填写申请结束原因');
        }

        if ($refundAmount < 0) {
            $this->error('申退金额不能为负数');
        }

        try {
            $result = $this->orderService->applyEarlyEnd($orderId, $applicantType, $userId, $reason, floatval($refundAmount));
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('操作成功', $result);
    }

    /**
     * 同意提前结束申请
     * @throws Throwable
     */
    #[
        Apidoc\Title("同意提前结束申请"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/order/agreeEarlyEnd"),
        Apidoc\Param(name:"early_end_id",type: "int",require: true,desc: "提前结束申请ID"),
        Apidoc\Returned(name:"early_end_id",type: "int",desc: "提前结束申请ID"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"status",type: "string",desc: "申请状态"),
    ]
    public function agreeEarlyEnd(): void
    {
        $userId = $this->auth->id;
        $earlyEndId = $this->request->param('early_end_id', 0);

        if (empty($earlyEndId)) {
            $this->error('提前结束申请ID不能为空');
        }

        try {
            $result = $this->orderService->agreeEarlyEnd($earlyEndId, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('操作成功', $result);
    }

    /**
     * 拒绝提前结束申请
     * @throws Throwable
     */
    #[
        Apidoc\Title("拒绝提前结束申请"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/order/rejectEarlyEnd"),
        Apidoc\Param(name:"early_end_id",type: "int",require: true,desc: "提前结束申请ID"),
        Apidoc\Param(name:"reject_reason",type: "string",require: true,desc: "拒绝原因"),
        Apidoc\Returned(name:"early_end_id",type: "int",desc: "提前结束申请ID"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"status",type: "string",desc: "申请状态"),
    ]
    public function rejectEarlyEnd(): void
    {
        $userId = $this->auth->id;
        $earlyEndId = $this->request->param('early_end_id', 0);
        $rejectReason = $this->request->param('reject_reason', '');

        if (empty($earlyEndId)) {
            $this->error('提前结束申请ID不能为空');
        }

        if (empty($rejectReason)) {
            $this->error('请填写拒绝原因');
        }

        try {
            $result = $this->orderService->rejectEarlyEnd($earlyEndId, $userId, $rejectReason);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('操作成功', $result);
    }

    /**
     * 取消提前结束申请
     * @throws Throwable
     */
    #[
        Apidoc\Title("取消提前结束申请"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/order/cancelEarlyEnd"),
        Apidoc\Param(name:"early_end_id",type: "int",require: true,desc: "提前结束申请ID"),
        Apidoc\Returned(name:"early_end_id",type: "int",desc: "提前结束申请ID"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"status",type: "string",desc: "申请状态"),
    ]
    public function cancelEarlyEnd(): void
    {
        $userId = $this->auth->id;
        $earlyEndId = $this->request->param('early_end_id', 0);

        if (empty($earlyEndId)) {
            $this->error('提前结束申请ID不能为空');
        }

        try {
            $result = $this->orderService->cancelEarlyEnd($earlyEndId, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('操作成功', $result);
    }

    /**
     * 提交订单评价（统一入口，自动区分陪玩/玩法专区）
     * @throws Throwable
     */
    #[
        Apidoc\Title("提交订单评价"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/order/submitReview"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID",mock:"1"),
        Apidoc\Param(name:"rating",type: "int",require: true,desc: "评分(1-5分)",mock:"5"),
        Apidoc\Param(name:"content",type: "string",require: true,desc: "评价内容",mock:"服务很好，很满意"),
        Apidoc\Param(name:"images",type: "array",require: false,desc: "评价图片(文件URL数组,最多3张)",default:"[]"),
        Apidoc\Param(name:"tag_ids",type: "array",require: false,desc: "评价标签ID列表",default:"[]"),
        Apidoc\Param(name:"is_anonymous",type: "int",require: false,desc: "是否匿名:0=否,1=是",default:"0"),
        Apidoc\Returned(name:"data",type: "object",desc: "评价信息",children: [
            ["name" => "id", "type" => "int", "desc" => "评价ID"],
            ["name" => "order_id", "type" => "int", "desc" => "订单ID"],
        ])
    ]
    public function submitReview(): void
    {
        $userId = (int)($this->auth->id ?? 0);
        $params = $this->request->only([
            'order_id',
            'rating',
            'content',
            'images',
            'tag_ids',
            'is_anonymous'
        ], 'post');

        if (!empty($params['images']) && is_string($params['images'])) {
            $images = json_decode($params['images'], true);
            $params['images'] = json_last_error() === JSON_ERROR_NONE ? $images : [];
        }
        if (!empty($params['tag_ids']) && is_string($params['tag_ids'])) {
            $tagIds = json_decode($params['tag_ids'], true);
            $params['tag_ids'] = json_last_error() === JSON_ERROR_NONE ? $tagIds : [];
        }

        $orderId = (int)($params['order_id'] ?? 0);
        if ($orderId <= 0) {
            $this->error('订单ID不能为空');
        }

        $order = OrderModel::find($orderId);
        if (!$order) {
            $this->error('订单不存在');
        }

        try {
            if (($order->order_type ?? 'accompany') === 'game_zone') {
                $result = $this->gameZoneService->submitReview($userId, $params);
            } else {
                $result = $this->teamService->submitReview($userId, $params);
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success($result['tip'] ?? '评价提交成功，等待审核', $result);
    }

    /**
     * 获取评价标签列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取订单评价标签列表"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/order/getReviewTags"),
        Apidoc\Query(name:"review_type",type: "string",require: false,desc: "评价类型(可选):accompany|game_zone"),
        Apidoc\Returned(name:"list",type: "array",desc: "评价标签列表", children: [
            ["name" => "id", "type" => "int", "desc" => "标签ID"],
            ["name" => "name", "type" => "string", "desc" => "标签名称"],
            ["name" => "weigh", "type" => "int", "desc" => "权重"],
        ])
    ]
    public function getReviewTags(): void
    {
        $reviewType = $this->request->param('review_type', null);
        try {
            $result = $this->orderService->getReviewTags($reviewType ? (string)$reviewType : null);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('', $result);
    }
    /**
     * 获取提前结束申请详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取提前结束申请详情"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/order/getEarlyEnd"),
        Apidoc\Query(name:"order_id",type: "int",require: true,desc: "订单ID"),
        Apidoc\Returned(name:"early_end",type: "object",desc: "提前结束申请详情", children: [
            ["name" => "id", "type" => "int", "desc" => "申请ID"],
            ["name" => "order_id", "type" => "int", "desc" => "订单ID"],
            ["name" => "applicant_type", "type" => "string", "desc" => "申请人类型:user=用户,accompany=陪玩"],
            ["name" => "applicant_id", "type" => "int", "desc" => "申请人ID"],
            ["name" => "reason", "type" => "string", "desc" => "申请原因"],
            ["name" => "refund_amount", "type" => "float", "desc" => "申退金额"],
            ["name" => "status", "type" => "string", "desc" => "状态:pending=待处理,agreed=已同意,rejected=已拒绝,cancelled=已取消"],
            ["name" => "reject_reason", "type" => "string", "desc" => "拒绝原因"],
            ["name" => "process_time", "type" => "int", "desc" => "处理时间戳"],
            ["name" => "cancel_time", "type" => "int", "desc" => "取消时间戳"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间戳"],
        ]),
    ]
    public function getEarlyEnd(): void
    {
        $orderId = $this->request->param('order_id', 0);

        if (empty($orderId)) {
            $this->error('订单ID不能为空');
        }

        try {
            $earlyEnd = $this->orderService->getEarlyEnd($orderId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('获取成功', ['early_end' => $earlyEnd]);
    }

    /**
     * 申请售后
     * @throws Throwable
     */
    #[
        Apidoc\Title("申请售后（待服务/服务中/已完成可申请）"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/order/applyAfterSale"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID(订单状态为待服务accepted、服务中playing、已完成completed时可申请)"),
        Apidoc\Param(name:"applicant_type",type: "string",require: true,desc: "申请人类型:user=用户,accompany=陪玩"),
        Apidoc\Param(name:"reason",type: "string",require: true,desc: "申请原因"),
        Apidoc\Param(name:"description",type: "string",require: false,desc: "补充说明"),
        Apidoc\Param(name:"images",type: "array",require: false,desc: "图片URL数组（最多3张）"),
        Apidoc\Returned(name:"after_sale_id",type: "int",desc: "售后申请ID"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"status",type: "string",desc: "申请状态"),
    ]
    public function applyAfterSale(): void
    {
        $userId = $this->auth->id;
        $orderId = $this->request->param('order_id', 0);
        $applicantType = $this->request->param('applicant_type', '');
        $reason = $this->request->param('reason', '');
        $description = $this->request->param('description', '');
        $images = $this->request->param('images', []);

        if (empty($orderId)) {
            $this->error('订单ID不能为空');
        }

        if (empty($applicantType) || !in_array($applicantType, ['user', 'accompany'])) {
            $this->error('申请人类型错误');
        }

        if (empty($reason)) {
            $this->error('请填写申请原因');
        }

        $data = [
            'reason' => $reason,
            'description' => $description,
            'images' => is_array($images) ? $images : [],
        ];

        try {
            $result = $this->orderService->applyAfterSale($orderId, $applicantType, $userId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('申请成功', $result);
    }

    /**
     * 取消售后申请
     * @throws Throwable
     */
    #[
        Apidoc\Title("取消售后申请"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/order/cancelAfterSale"),
        Apidoc\Param(name:"after_sale_id",type: "int",require: true,desc: "售后申请ID"),
        Apidoc\Returned(name:"after_sale_id",type: "int",desc: "售后申请ID"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"status",type: "string",desc: "申请状态"),
    ]
    public function cancelAfterSale(): void
    {
        $userId = $this->auth->id;
        $afterSaleId = $this->request->param('after_sale_id', 0);

        if (empty($afterSaleId)) {
            $this->error('售后申请ID不能为空');
        }

        try {
            $result = $this->orderService->cancelAfterSale($afterSaleId, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('操作成功', $result);
    }

    /**
     * 删除售后申请
     * @throws Throwable
     */
    #[
        Apidoc\Title("删除售后申请"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/order/deleteAfterSale"),
        Apidoc\Param(name:"after_sale_id",type: "int",require: true,desc: "售后申请ID"),
        Apidoc\Returned(name:"after_sale_id",type: "int",desc: "售后申请ID"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
    ]
    public function deleteAfterSale(): void
    {
        $userId = $this->auth->id;
        $afterSaleId = $this->request->param('after_sale_id', 0);

        if (empty($afterSaleId)) {
            $this->error('售后申请ID不能为空');
        }

        try {
            $result = $this->orderService->deleteAfterSale($afterSaleId, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('删除成功', $result);
    }

    /**
     * 获取售后申请详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取售后申请详情"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/order/getAfterSale"),
        Apidoc\Query(name:"order_id",type: "int",require: true,desc: "订单ID"),
        Apidoc\Returned(name:"after_sale",type: "object",desc: "售后申请详情", children: [
            ["name" => "id", "type" => "int", "desc" => "申请ID"],
            ["name" => "order_id", "type" => "int", "desc" => "订单ID"],
            ["name" => "applicant_type", "type" => "string", "desc" => "申请人类型:user=用户,accompany=陪玩"],
            ["name" => "applicant_id", "type" => "int", "desc" => "申请人ID"],
            ["name" => "reason", "type" => "string", "desc" => "申请原因"],
            ["name" => "description", "type" => "string", "desc" => "补充说明"],
            ["name" => "pay_amount", "type" => "float", "desc" => "订单实付金额"],
            ["name" => "service_deduct_amount", "type" => "float", "desc" => "服务扣除金额"],
            ["name" => "refund_amount", "type" => "float", "desc" => "退回金额"],
            ["name" => "status", "type" => "string", "desc" => "状态:processing=处理中,processed=已处理,cancelled=已取消"],
            ["name" => "handler_type", "type" => "string", "desc" => "处理方:club=俱乐部,platform=平台"],
            ["name" => "handler_type_text", "type" => "string", "desc" => "处理方描述:俱乐部处理/平台处理"],
            ["name" => "process_remark", "type" => "string", "desc" => "处理备注"],
            ["name" => "process_time", "type" => "int", "desc" => "处理时间戳"],
            ["name" => "cancel_time", "type" => "int", "desc" => "取消时间戳"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间戳"],
            ["name" => "update_time", "type" => "int", "desc" => "更新时间戳"],
            ["name" => "images", "type" => "array", "desc" => "图片列表", "children" => [
                ["name" => "id", "type" => "int", "desc" => "图片ID"],
                ["name" => "image_url", "type" => "string", "desc" => "图片URL"],
            ]],
        ]),
    ]
    public function getAfterSale(): void
    {
        $orderId = $this->request->param('order_id', 0);

        if (empty($orderId)) {
            $this->error('订单ID不能为空');
        }

        try {
            $afterSale = $this->orderService->getAfterSale($orderId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('获取成功', ['after_sale' => $afterSale]);
    }

    /**
     * 售后上诉平台（处理中时用户可提交，转交平台处理）
     * @throws Throwable
     */
    #[
        Apidoc\Title("售后上诉平台"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/order/appealAfterSale"),
        Apidoc\Param(name:"after_sale_id",type: "int",require: true,desc: "售后申请ID"),
        Apidoc\Param(name:"process_remark",type: "string",require: true,desc: "上诉说明"),
        Apidoc\Returned(name:"message",type: "string",desc: "提示信息"),
    ]
    public function appealAfterSale(): void
    {
        $userId = $this->auth->id;
        $afterSaleId = (int)$this->request->post('after_sale_id', 0);
        $processRemark = $this->request->post('process_remark', '');

        if ($afterSaleId <= 0) {
            $this->error('售后申请ID不能为空');
        }
        if (trim($processRemark) === '') {
            $this->error('请填写上诉说明');
        }

        try {
            $this->orderService->appealAfterSaleToPlatform($afterSaleId, 'user', $userId, $processRemark);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('已提交平台客服处理');
    }

    /**
     * 陪玩订单角标数量（待服务、服务中、待确认、已完成）
     * @throws Throwable
     */
    #[
        Apidoc\Title("陪玩订单角标数量"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/order/accompanyOrderBadgeCounts"),
        Apidoc\Returned(name:"accepted",type: "int",desc: "待服务数量"),
        Apidoc\Returned(name:"playing",type: "int",desc: "服务中数量"),
        Apidoc\Returned(name:"waiting_confirmation",type: "int",desc: "待确认数量"),
        Apidoc\Returned(name:"completed",type: "int",desc: "已完成数量"),
    ]
    public function accompanyOrderBadgeCounts(): void
    {
        $userId = $this->auth->id;
        try {
            $counts = $this->orderService->getAccompanyOrderBadgeCounts($userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('', $counts);
    }

    /**
     * 用户订单角标数量（待接单、待服务、服务中、已完成、投诉/售后）
     * @throws Throwable
     */
    #[
        Apidoc\Title("用户订单角标数量"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/order/userOrderBadgeCounts"),
        Apidoc\Returned(name:"pending",type: "int",desc: "待接单数量"),
        Apidoc\Returned(name:"accepted",type: "int",desc: "待服务数量"),
        Apidoc\Returned(name:"playing,waiting_confirmation",type: "int",desc: "服务中数量"),
        Apidoc\Returned(name:"completed",type: "int",desc: "已完成数量"),
        Apidoc\Returned(name:"after_sales",type: "int",desc: "投诉/售后数量(处理中)"),
    ]
    public function userOrderBadgeCounts(): void
    {
        $userId = $this->auth->id;
        try {
            $counts = $this->orderService->getUserOrderBadgeCounts($userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('', $counts);
    }

    /**
     * 获取订单过期时间配置（陪玩订单）
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取订单过期时间配置"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/order/getExpireConfig"),
        Apidoc\Returned(name:"player_order_auto_close_time",type: "int",desc: "组队单陪玩未接单自动取消时间"),
        Apidoc\Returned(name:"player_subscribe_auto_close_time",type: "int",desc: "预约单陪玩未接单自动取消时间"),
        Apidoc\Returned(name:"withhold_auto_close_time",type: "int",desc: "扣单自动关闭时间"),
        Apidoc\Returned(name:"order_auto_close_time",type: "int",desc: "订单自动关闭时间"),
    ]
    public function getExpireConfig(): void
    {
        $player_order_auto_close_time = (int)get_sys_config('player_order_auto_close_time', 'order', true); // 组队单陪玩未接单自动取消时间
        $player_subscribe_auto_close_time = (int)get_sys_config('player_subscribe_auto_close_time', 'order', true); // 预约单陪玩未接单自动取消时间
        $withhold_auto_close_time = (int)get_sys_config('withhold_auto_close_time', '', true); // 扣单自动关闭时间
        $order_auto_close_time = (int)get_sys_config('order_auto_close_time', 'order', true); // 订单自动关闭时间
        if ($player_order_auto_close_time < 0) {
            $player_order_auto_close_time = 0;
        }
        if ($player_subscribe_auto_close_time < 0) {
            $player_subscribe_auto_close_time = 0;
        }
        if ($withhold_auto_close_time < 0) {
            $withhold_auto_close_time = 0;
        }
        if ($order_auto_close_time < 0) {
            $order_auto_close_time = 0;
        }
        $this->success('获取成功', [
            'player_order_auto_close_time' => $player_order_auto_close_time,
            'player_subscribe_auto_close_time' => $player_subscribe_auto_close_time,
            'withhold_auto_close_time' => $withhold_auto_close_time,
            'order_auto_close_time' => $order_auto_close_time,
        ]);
    }

    /**
     * 获取订单列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取订单列表（仅已支付订单）"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/order/getList"),
        Apidoc\Query(name:"user_type",type: "string",require: true,desc: "用户类型:user=用户,accompany=陪玩"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"20"),
        Apidoc\Query(name:"order_status",type: "string",require: false,desc: "订单状态筛选:pending=待接单,accepted=待服务,playing=服务中,completed=已完成,cancelled=已取消"),
        Apidoc\Returned(name:"list",type: "array",desc: "订单列表", children: [
            ["name" => "id", "type" => "int", "desc" => "订单ID"],
            ["name" => "order_no", "type" => "string", "desc" => "订单号"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "accompany_user_id", "type" => "int", "desc" => "陪玩用户ID"],
            ["name" => "zone_id", "type" => "int", "desc" => "玩法专区ID(order_type=game_zone有效)"],
            ["name" => "zone_title", "type" => "string", "desc" => "玩法专区标题(order_type=game_zone有效)"],
            ["name" => "zone_image", "type" => "string", "desc" => "玩法封面图(order_type=game_zone有效)"],
            ["name" => "merchant_name", "type" => "string", "desc" => "俱乐部名称(order_type=game_zone有效)"],
            ["name" => "accompany_count_required", "type" => "int", "desc" => "玩法最少需选陪玩数量(order_type=game_zone有效)"],
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "merchant_id", "type" => "int", "desc" => "商家ID"],
            ["name" => "order_type", "type" => "string", "desc" => "订单类型:accompany=陪玩,game_zone=玩法专区"],
            ["name" => "unit_price", "type" => "float", "desc" => "单价"],
            ["name" => "price_unit", "type" => "string", "desc" => "价格单位:hour=小时,round=局"],
            ["name" => "duration", "type" => "float", "desc" => "时长/局数"],
            ["name" => "total_amount", "type" => "float", "desc" => "总金额"],
            ["name" => "pay_amount", "type" => "float", "desc" => "实付金额"],
            ["name" => "pay_status", "type" => "string", "desc" => "支付状态:unpaid=未支付,paid=已支付,cancelled=已取消,refunded=已退款"],
            ["name" => "order_status", "type" => "string", "desc" => "订单状态:pending=待接单,accepted=待服务,playing=服务中,waiting_confirmation=待确认,completed=已完成,cancelled=已取消"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间戳"],
            ["name" => "is_reviewed", "type" => "bool", "desc" => "是否已评价"],
            ["name" => "has_processing_after_sale", "type" => "bool", "desc" => "是否已申请售后且处理中"],
            ["name" => "is_multi_accompany", "type" => "int", "desc" => "是否多陪玩订单:0=否,1=是(game_zone 玩法订单恒为 1)"],
            ["name" => "chat_group_id", "type" => "string", "desc" => "订单群聊ID(仅 is_multi_accompany=1 且已建群时非空,accompany/game_zone 多陪玩订单共用)"],
            ["name" => "participants", "type" => "array", "desc" => "多陪玩订单参与陪玩列表(仅 is_multi_accompany=1 非空,accompany 多陪玩与 game_zone 玩法订单共用)", "children" => [
                ["name" => "id", "type" => "int", "desc" => "participant ID"],
                ["name" => "accompany_user_id", "type" => "int", "desc" => "陪玩用户ID"],
                ["name" => "accompany_id", "type" => "int", "desc" => "陪玩ID(game_zone 订单恒为 0)"],
                ["name" => "accompany_nickname", "type" => "string", "desc" => "陪玩昵称"],
                ["name" => "accompany_avatar", "type" => "string", "desc" => "陪玩头像"],
                ["name" => "game_card_id", "type" => "int", "desc" => "游戏名片ID(game_zone 订单恒为 0)"],
                ["name" => "unit_price", "type" => "float", "desc" => "该陪玩单价"],
                ["name" => "duration", "type" => "float", "desc" => "服务时长/局数"],
                ["name" => "total_amount", "type" => "float", "desc" => "该陪玩名下原价"],
                ["name" => "coupon_share", "type" => "float", "desc" => "该陪玩分摊优惠券抵扣"],
                ["name" => "pay_amount", "type" => "float", "desc" => "该陪玩实付金额"],
                ["name" => "status", "type" => "string", "desc" => "participant 状态:pending/accepted/playing/finished/declined/refunded"],
                ["name" => "accept_time", "type" => "int", "desc" => "该陪玩接单时间戳"],
                ["name" => "decline_time", "type" => "int", "desc" => "该陪玩拒单时间戳"],
                ["name" => "finish_time", "type" => "int", "desc" => "该陪玩完成时间戳"],
                ["name" => "ratio", "type" => "float", "desc" => "分成比例(%,仅 game_zone 有效;accompany 多陪玩恒 0)"],
                ["name" => "from_withhold_response_id", "type" => "int", "desc" => "来源扣单响应ID(0=非扣单来源)"],
            ]],
            ["name" => "screenshots", "type" => "array", "desc" => "完单截图列表"],
            ["name" => "early_end", "type" => "object", "desc" => "最新的提前结束申请(若存在)", "children" => [
                ["name" => "id", "type" => "int", "desc" => "申请ID"],
                ["name" => "applicant_type", "type" => "string", "desc" => "申请人类型:user=用户,accompany=陪玩"],
                ["name" => "reason", "type" => "string", "desc" => "申请原因"],
                ["name" => "refund_amount", "type" => "float", "desc" => "申退金额"],
                ["name" => "status", "type" => "string", "desc" => "状态:pending=待处理,agreed=已同意,rejected=已拒绝,cancelled=已取消"],
                ["name" => "create_time", "type" => "int", "desc" => "申请时间戳"],
            ]],
            ["name" => "game", "type" => "object", "desc" => "游戏信息", "children" => [
                ["name" => "id", "type" => "int", "desc" => "游戏ID"],
                ["name" => "name", "type" => "string", "desc" => "游戏名称"],
                ["name" => "icon", "type" => "string", "desc" => "游戏图标"],
            ]],
            ["name" => "user", "type" => "object", "desc" => "用户信息", "children" => [
                ["name" => "id", "type" => "int", "desc" => "用户ID"],
                ["name" => "nickname", "type" => "string", "desc" => "用户昵称"],
                ["name" => "avatar", "type" => "string", "desc" => "用户头像"],
            ]],
            ["name" => "accompanyUser", "type" => "object", "desc" => "陪玩用户信息", "children" => [
                ["name" => "id", "type" => "int", "desc" => "用户ID"],
                ["name" => "nickname", "type" => "string", "desc" => "用户昵称"],
                ["name" => "avatar", "type" => "string", "desc" => "用户头像"],
            ]],
            ["name" => "merchant", "type" => "object", "desc" => "商户信息", "children" => [
                ["name" => "id", "type" => "int", "desc" => "商户ID"],
                ["name" => "club_name", "type" => "string", "desc" => "俱乐部名称"],
            ]],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getList(): void
    {
        $userId = $this->auth->id;
        $userType = $this->request->param('user_type', '');
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 20);
        $orderStatus = $this->request->param('order_status');

        if (empty($userType) || !in_array($userType, ['user', 'accompany'])) {
            $this->error('用户类型错误');
        }

        try {
            $result = $this->orderService->getOrderList($userType, $userId, $page, $limit, $orderStatus);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('获取成功', $result);
    }

    /**
     * 取消订单
     * @throws Throwable
     */
    #[
        Apidoc\Title("取消订单"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/order/cancelOrder"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID"),
        Apidoc\Param(name:"user_type",type: "string",require: true,desc: "用户类型:user=用户,accompany=陪玩"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"order_no",type: "string",desc: "订单号"),
        Apidoc\Returned(name:"order_status",type: "string",desc: "订单状态:cancelled=已取消"),
        Apidoc\Returned(name:"cancel_time",type: "int",desc: "取消时间戳"),
        Apidoc\Returned(name:"cancel_time_text",type: "string",desc: "取消时间文本"),
        Apidoc\Returned(name:"cancel_reason",type: "string",desc: "取消原因"),
        Apidoc\Returned(name:"type_id",type: "int",desc: "陪玩类型ID"),
        Apidoc\Returned(name:"type_name",type: "string",desc: "陪玩类型名称"),
    ]
    public function cancelOrder(): void
    {
        $userId = $this->auth->id;
        $orderId = $this->request->param('order_id', 0);
        $userType = $this->request->param('user_type', '');

        if (empty($orderId)) {
            $this->error('订单ID不能为空');
        }

        if (empty($userType) || !in_array($userType, ['user', 'accompany'])) {
            $this->error('用户类型错误');
        }

        try {
            $result = $this->orderService->cancelOrder($orderId, $userType, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('操作成功', $result);
    }

    /**
     * 删除订单
     * @throws Throwable
     */
    #[
        Apidoc\Title("删除订单"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/order/deleteOrder"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID"),
        Apidoc\Param(name:"user_type",type: "string",require: true,desc: "用户类型:user=用户,accompany=陪玩"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"deleted",type: "bool",desc: "是否删除成功"),
    ]
    public function deleteOrder(): void
    {
        $userId = $this->auth->id;
        $orderId = $this->request->param('order_id', 0);
        $userType = $this->request->param('user_type', '');

        if (empty($orderId)) {
            $this->error('订单ID不能为空');
        }
        if (empty($userType) || !in_array($userType, ['user', 'accompany'])) {
            $this->error('用户类型错误');
        }

        try {
            $result = $this->orderService->deleteOrder($orderId, $userType, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('删除成功', $result);
    }
    /**
     * 获取订单详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取订单详情（多陪玩附 participants）"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/order/getDetail"),
        Apidoc\Query(name:"order_id",type: "int",require: true,desc: "订单ID"),
        Apidoc\Query(name:"user_type",type: "string",require: true,desc: "用户类型:user=用户,accompany=陪玩"),
        Apidoc\Returned(name:"order",type: "object",desc: "订单详情", children: [
            ["name" => "id", "type" => "int", "desc" => "订单ID"],
            ["name" => "order_no", "type" => "string", "desc" => "订单号"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "accompany_user_id", "type" => "int", "desc" => "陪玩用户ID"],
            ["name" => "zone_id", "type" => "int", "desc" => "玩法专区ID(order_type=game_zone有效)"],
            ["name" => "zone_title", "type" => "string", "desc" => "玩法专区标题(order_type=game_zone有效)"],
            ["name" => "zone_image", "type" => "string", "desc" => "玩法封面图(order_type=game_zone有效)"],
            ["name" => "merchant_name", "type" => "string", "desc" => "俱乐部名称(order_type=game_zone有效)"],
            ["name" => "accompany_count_required", "type" => "int", "desc" => "玩法最少需选陪玩数量(order_type=game_zone有效)"],
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "merchant_id", "type" => "int", "desc" => "商家ID"],
            ["name" => "order_type", "type" => "string", "desc" => "订单类型:accompany=陪玩,game_zone=玩法专区"],
            ["name" => "unit_price", "type" => "float", "desc" => "单价"],
            ["name" => "price_unit", "type" => "string", "desc" => "价格单位:hour=小时,round=局"],
            ["name" => "duration", "type" => "float", "desc" => "时长/局数"],
            ["name" => "total_amount", "type" => "float", "desc" => "总金额"],
            ["name" => "coupon_amount", "type" => "float", "desc" => "优惠券金额"],
            ["name" => "pay_amount", "type" => "float", "desc" => "实付金额"],
            ["name" => "pay_type", "type" => "string", "desc" => "支付方式:wechat=微信,alipay=支付宝,balance=钻石"],
            ["name" => "pay_status", "type" => "string", "desc" => "支付状态:unpaid=未支付,paid=已支付,cancelled=已取消,refunded=已退款"],
            ["name" => "pay_time", "type" => "int", "desc" => "支付时间戳"],
            ["name" => "order_status", "type" => "string", "desc" => "订单状态:pending=待接单,accepted=待服务,playing=服务中,waiting_confirmation=待确认,completed=已完成,cancelled=已取消"],
            ["name" => "accept_time", "type" => "int", "desc" => "接单时间戳"],
            ["name" => "start_time", "type" => "int", "desc" => "开始时间戳"],
            ["name" => "end_time", "type" => "int", "desc" => "结束时间戳"],
            ["name" => "complete_time", "type" => "int", "desc" => "完成时间戳"],
            ["name" => "cancel_time", "type" => "int", "desc" => "取消时间戳"],
            ["name" => "cancel_reason", "type" => "string", "desc" => "取消原因"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间戳"],
            ["name" => "customer_requirement", "type" => "string", "desc" => "客户要求"],
            ["name" => "remark", "type" => "string", "desc" => "备注"],
            ["name" => "is_reviewed", "type" => "bool", "desc" => "是否已评价"],
            ["name" => "has_processing_after_sale", "type" => "bool", "desc" => "是否已申请售后且处理中"],
            ["name" => "type_id", "type" => "int", "desc" => "陪玩类型ID"],
            ["name" => "type_name", "type" => "string", "desc" => "陪玩类型名称"],
            ["name" => "game", "type" => "object", "desc" => "游戏信息", "children" => [
                ["name" => "id", "type" => "int", "desc" => "游戏ID"],
                ["name" => "name", "type" => "string", "desc" => "游戏名称"],
                ["name" => "icon", "type" => "string", "desc" => "游戏图标"],
            ]],
            ["name" => "user", "type" => "object", "desc" => "用户信息", "children" => [
                ["name" => "id", "type" => "int", "desc" => "用户ID"],
                ["name" => "nickname", "type" => "string", "desc" => "用户昵称"],
                ["name" => "avatar", "type" => "string", "desc" => "用户头像"],
            ]],
            ["name" => "accompanyUser", "type" => "object", "desc" => "陪玩用户信息", "children" => [
                ["name" => "id", "type" => "int", "desc" => "用户ID"],
                ["name" => "nickname", "type" => "string", "desc" => "用户昵称"],
                ["name" => "avatar", "type" => "string", "desc" => "用户头像"],
            ]],
            ["name" => "merchant", "type" => "object", "desc" => "商户信息", "children" => [
                ["name" => "id", "type" => "int", "desc" => "商户ID"],
                ["name" => "club_name", "type" => "string", "desc" => "俱乐部名称"],
            ]],
            ["name" => "screenshots", "type" => "array", "desc" => "完单截图"],
            ["name" => "early_end", "type" => "object", "desc" => "提前结束申请", "children" => [
                ["name" => "id", "type" => "int", "desc" => "申请ID"],
                ["name" => "applicant_type", "type" => "string", "desc" => "申请人类型:user=用户,accompany=陪玩"],
                ["name" => "reason", "type" => "string", "desc" => "申请原因"],
                ["name" => "refund_amount", "type" => "float", "desc" => "申退金额"],
                ["name" => "status", "type" => "string", "desc" => "状态:pending=待处理,agreed=已同意,rejected=已拒绝,cancelled=已取消"],
            ]],
            ["name" => "after_sale", "type" => "object", "desc" => "售后申请", "children" => [
                ["name" => "id", "type" => "int", "desc" => "申请ID"],
                ["name" => "reason", "type" => "string", "desc" => "申请原因"],
                ["name" => "refund_amount", "type" => "float", "desc" => "退回金额"],
                ["name" => "status", "type" => "string", "desc" => "状态:processing=处理中,processed=已处理,cancelled=已取消"],
                ["name" => "images", "type" => "array", "desc" => "图片列表", "children" => [
                    ["name" => "id", "type" => "int", "desc" => "图片ID"],
                    ["name" => "image_url", "type" => "string", "desc" => "图片URL"],
                ]],
            ]],
            ["name" => "is_multi_accompany", "type" => "int", "desc" => "是否多陪玩订单:0=否,1=是(game_zone 玩法订单恒为 1)"],
            ["name" => "chat_group_id", "type" => "string", "desc" => "订单群聊ID(仅 is_multi_accompany=1 且已建群时非空,accompany/game_zone 多陪玩订单共用)"],
            ["name" => "refund_total", "type" => "float", "desc" => "多陪玩订单累计退款金额(钻石)"],
            ["name" => "participants", "type" => "array", "desc" => "多陪玩订单参与陪玩列表(accompany 多陪玩与 game_zone 玩法订单共用同一份表)", "children" => [
                ["name" => "id", "type" => "int", "desc" => "参与项ID"],
                ["name" => "accompany_user_id", "type" => "int", "desc" => "陪玩用户ID"],
                ["name" => "accompany_id", "type" => "int", "desc" => "陪玩ID(game_zone 订单恒为 0)"],
                ["name" => "accompany_nickname", "type" => "string", "desc" => "陪玩昵称"],
                ["name" => "accompany_avatar", "type" => "string", "desc" => "陪玩头像URL"],
                ["name" => "game_card_id", "type" => "int", "desc" => "游戏名片ID(game_zone 订单恒为 0)"],
                ["name" => "unit_price", "type" => "float", "desc" => "陪玩单价"],
                ["name" => "total_amount", "type" => "float", "desc" => "该陪玩名下原价"],
                ["name" => "coupon_share", "type" => "float", "desc" => "分摊到该陪玩的优惠"],
                ["name" => "pay_amount", "type" => "float", "desc" => "该陪玩名下实付金额"],
                ["name" => "status", "type" => "string", "desc" => "参与状态:pending=待接单,accepted=已接单,playing=服务中,finished=已完成,declined=已拒单,refunded=已退款"],
                ["name" => "platform_commission", "type" => "float", "desc" => "平台抽成(订单完成时写入)"],
                ["name" => "club_commission", "type" => "float", "desc" => "俱乐部抽成(订单完成时写入)"],
                ["name" => "accompany_income", "type" => "float", "desc" => "陪玩到手收益(订单完成时写入)"],
                ["name" => "accept_time", "type" => "int", "desc" => "接单时间戳"],
                ["name" => "decline_time", "type" => "int", "desc" => "拒单时间戳"],
                ["name" => "finish_time", "type" => "int", "desc" => "完成时间戳"],
                ["name" => "refund_time", "type" => "int", "desc" => "退款时间戳"],
                ["name" => "refund_amount", "type" => "float", "desc" => "已退金额"],
                ["name" => "decline_reason", "type" => "string", "desc" => "拒单原因"],
                ["name" => "ratio", "type" => "float", "desc" => "分成比例(%,仅 game_zone 有效;accompany 多陪玩恒 0)"],
                ["name" => "from_withhold_response_id", "type" => "int", "desc" => "来源扣单响应ID(0=非扣单来源)"],
            ]],
        ]),
    ]
    public function getDetail(): void
    {
        $userId = $this->auth->id;
        $orderId = $this->request->param('order_id', 0);
        $userType = $this->request->param('user_type', '');

        if (empty($orderId)) {
            $this->error('订单ID不能为空');
        }

        if (empty($userType) || !in_array($userType, ['user', 'accompany'])) {
            $this->error('用户类型错误');
        }

        try {
            $order = $this->orderService->getOrderDetail($orderId, $userType, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('获取成功', ['order' => $order]);
    }

    /**
     * 开始服务
     * @throws Throwable
     */
    #[
        Apidoc\Title("开始服务（多陪玩同步全部非拒单 participants→playing）"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/order/startService"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"order_no",type: "string",desc: "订单号"),
        Apidoc\Returned(name:"order_status",type: "string",desc: "订单状态:playing=服务中"),
        Apidoc\Returned(name:"start_time",type: "int",desc: "开始时间戳"),
        Apidoc\Returned(name:"start_time_text",type: "string",desc: "开始时间文本"),
        Apidoc\Returned(name:"type_id",type: "int",desc: "陪玩类型ID"),
        Apidoc\Returned(name:"type_name",type: "string",desc: "陪玩类型名称"),
    ]
    public function startService(): void
    {
        $userId = $this->auth->id;
        $orderId = $this->request->param('order_id', 0);

        if (empty($orderId)) {
            $this->error('订单ID不能为空');
        }

        try {
            $result = $this->orderService->startService($orderId, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('操作成功', $result);
    }

    /**
     * 结束订单(支持同时上传完单截图)
     * @throws Throwable
     */
    #[
        Apidoc\Title("结束订单（多陪玩订单整单进入待用户确认）"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/order/finishService"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID"),
        Apidoc\Param(name:"screenshots",type: "array",require: false,desc: "完单截图URL数组（可选，最多4张）"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"order_no",type: "string",desc: "订单号"),
        Apidoc\Returned(name:"order_status",type: "string",desc: "订单状态:completed=已完成"),
        Apidoc\Returned(name:"end_time",type: "int",desc: "结束时间戳"),
        Apidoc\Returned(name:"end_time_text",type: "string",desc: "结束时间文本"),
        Apidoc\Returned(name:"complete_time",type: "int",desc: "完成时间戳"),
        Apidoc\Returned(name:"complete_time_text",type: "string",desc: "完成时间文本"),
        Apidoc\Returned(name:"type_id",type: "int",desc: "陪玩类型ID"),
        Apidoc\Returned(name:"type_name",type: "string",desc: "陪玩类型名称"),
    ]
    public function finishService(): void
    {
        $userId = $this->auth->id;
        $orderId = $this->request->param('order_id', 0);
        $screenshots = $this->request->param('screenshots', []);

        if (empty($orderId)) {
            $this->error('订单ID不能为空');
        }

        try {
            // 如果上传了截图，先处理截图上传
            if (!empty($screenshots) && is_array($screenshots)) {
                $this->orderService->uploadScreenshots($orderId, $userId, $screenshots);
            }
            
            // 再结束订单
            $result = $this->orderService->finishService($orderId, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('操作成功', $result);
    }

    /**
     * 用户确认完成订单
     * @throws Throwable
     */
    #[
        Apidoc\Title("用户确认完成订单（多陪玩按 participants 各结各的）"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/order/confirmComplete"),
        Apidoc\Param(name:"order_id",type: "int",require: true,desc: "订单ID"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"order_status",type: "string",desc: "订单状态:completed=已完成"),
        Apidoc\Returned(name:"complete_time",type: "int",desc: "完成时间戳"),
        Apidoc\Returned(name:"complete_time_text",type: "string",desc: "完成时间文本"),
    ]
    public function confirmComplete(): void
    {
        $userId = $this->auth->id;
        $orderId = (int)$this->request->param('order_id', 0);

        if (empty($orderId)) {
            $this->error('订单ID不能为空');
        }

        try {
            $result = $this->orderService->confirmComplete($orderId, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('操作成功', $result);
    }

    /**
     * 获取我的投诉售后列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取我的投诉售后列表"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/order/getMyAfterSaleList"),
        Apidoc\Query(name:"user_type",type: "string",require: true,desc: "用户类型:user=用户,accompany=陪玩"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"20"),
        Apidoc\Query(name:"status",type: "string",require: false,desc: "状态筛选:processing=处理中,processed=已处理,cancelled=已取消"),
        Apidoc\Returned(name:"list",type: "array",desc: "投诉售后列表", children: [
            ["name" => "id", "type" => "int", "desc" => "售后申请ID"],
            ["name" => "order_id", "type" => "int", "desc" => "订单ID"],
            ["name" => "order_no", "type" => "string", "desc" => "订单号"],
            ["name" => "order_type", "type" => "string", "desc" => "订单类型"],
            ["name" => "applicant_type", "type" => "string", "desc" => "申请人类型:user=用户,accompany=陪玩"],
            ["name" => "applicant_id", "type" => "int", "desc" => "申请人ID"],
            ["name" => "reason", "type" => "string", "desc" => "申请原因"],
            ["name" => "description", "type" => "string", "desc" => "补充说明"],
            ["name" => "pay_amount", "type" => "float", "desc" => "订单实付金额(元)"],
            ["name" => "service_deduct_amount", "type" => "float", "desc" => "服务扣除金额(元)"],
            ["name" => "refund_amount", "type" => "float", "desc" => "退回金额(元)"],
            ["name" => "status", "type" => "string", "desc" => "状态:processing=处理中,processed=已处理,cancelled=已取消"],
            ["name" => "handler_type", "type" => "string", "desc" => "处理方:club=俱乐部,platform=平台"],
            ["name" => "handler_type_text", "type" => "string", "desc" => "处理方描述:俱乐部处理/平台处理"],
            ["name" => "process_remark", "type" => "string", "desc" => "处理备注"],
            ["name" => "process_time", "type" => "string", "desc" => "处理时间"],
            ["name" => "cancel_time", "type" => "string", "desc" => "取消时间"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间"],
            ["name" => "update_time", "type" => "string", "desc" => "更新时间"],
            ["name" => "images", "type" => "array", "desc" => "图片列表", "children" => [
                ["name" => "id", "type" => "int", "desc" => "图片ID"],
                ["name" => "image_url", "type" => "string", "desc" => "图片URL"],
            ]],
            ["name" => "order_info", "type" => "object", "desc" => "订单相关信息", "children" => [
                ["name" => "id", "type" => "int", "desc" => "订单ID"],
                ["name" => "order_no", "type" => "string", "desc" => "订单号"],
                ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
                ["name" => "game_icon", "type" => "string", "desc" => "游戏图标"],
                ["name" => "unit_price", "type" => "float", "desc" => "单价"],
                ["name" => "price_unit", "type" => "string", "desc" => "价格单位"],
                ["name" => "duration", "type" => "float", "desc" => "时长/局数"],
                ["name" => "total_amount", "type" => "float", "desc" => "总金额"],
                ["name" => "pay_amount", "type" => "float", "desc" => "实付金额"],
                ["name" => "order_status", "type" => "string", "desc" => "订单状态"],
                ["name" => "accompany_nickname", "type" => "string", "desc" => "陪玩昵称"],
                ["name" => "accompany_avatar", "type" => "string", "desc" => "陪玩头像"],
                ["name" => "user_nickname", "type" => "string", "desc" => "用户昵称"],
                ["name" => "user_avatar", "type" => "string", "desc" => "用户头像"],
            ]],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
        Apidoc\Returned(name:"page",type: "int",desc: "当前页码"),
        Apidoc\Returned(name:"limit",type: "int",desc: "每页数量"),
    ]
    public function getMyAfterSaleList(): void
    {
        $userId = $this->auth->id;
        $userType = $this->request->param('user_type', '');
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 20);
        $status = $this->request->param('status');

        if (empty($userType) || !in_array($userType, ['user', 'accompany'])) {
            $this->error('用户类型错误');
        }

        try {
            $result = $this->orderService->getMyAfterSaleList($userType, $userId, $page, $limit, $status);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('获取成功', $result);
    }

    /**
     * 获取我的投诉售后详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取我的投诉售后详情"),
        Apidoc\Tag("订单管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/order/getMyAfterSaleDetail"),
        Apidoc\Query(name:"after_sale_id",type: "int",require: true,desc: "售后申请ID"),
        Apidoc\Query(name:"user_type",type: "string",require: true,desc: "用户类型:user=用户,accompany=陪玩"),
        Apidoc\Returned(name:"after_sale",type: "object",desc: "投诉售后详情", children: [
            ["name" => "id", "type" => "int", "desc" => "售后申请ID"],
            ["name" => "order_id", "type" => "int", "desc" => "订单ID"],
            ["name" => "order_no", "type" => "string", "desc" => "订单号"],
            ["name" => "order_type", "type" => "string", "desc" => "订单类型"],
            ["name" => "applicant_type", "type" => "string", "desc" => "申请人类型:user=用户,accompany=陪玩"],
            ["name" => "applicant_id", "type" => "int", "desc" => "申请人ID"],
            ["name" => "reason", "type" => "string", "desc" => "申请原因"],
            ["name" => "description", "type" => "string", "desc" => "补充说明"],
            ["name" => "pay_amount", "type" => "float", "desc" => "订单实付金额(元)"],
            ["name" => "service_deduct_amount", "type" => "float", "desc" => "服务扣除金额(元)"],
            ["name" => "refund_amount", "type" => "float", "desc" => "退回金额(元)"],
            ["name" => "status", "type" => "string", "desc" => "状态:processing=处理中,processed=已处理,cancelled=已取消"],
            ["name" => "handler_type", "type" => "string", "desc" => "处理方:club=俱乐部,platform=平台"],
            ["name" => "handler_type_text", "type" => "string", "desc" => "处理方描述:俱乐部处理/平台处理"],
            ["name" => "process_remark", "type" => "string", "desc" => "处理备注"],
            ["name" => "process_time", "type" => "string", "desc" => "处理时间"],
            ["name" => "cancel_time", "type" => "string", "desc" => "取消时间"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间"],
            ["name" => "update_time", "type" => "string", "desc" => "更新时间"],
            ["name" => "images", "type" => "array", "desc" => "图片列表", "children" => [
                ["name" => "id", "type" => "int", "desc" => "图片ID"],
                ["name" => "image_url", "type" => "string", "desc" => "图片URL"],
            ]],
            ["name" => "order_info", "type" => "object", "desc" => "订单相关信息", "children" => [
                ["name" => "id", "type" => "int", "desc" => "订单ID"],
                ["name" => "order_no", "type" => "string", "desc" => "订单号"],
                ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
                ["name" => "game_icon", "type" => "string", "desc" => "游戏图标"],
                ["name" => "unit_price", "type" => "float", "desc" => "单价"],
                ["name" => "price_unit", "type" => "string", "desc" => "价格单位"],
                ["name" => "duration", "type" => "float", "desc" => "时长/局数"],
                ["name" => "total_amount", "type" => "float", "desc" => "总金额"],
                ["name" => "pay_amount", "type" => "float", "desc" => "实付金额"],
                ["name" => "order_status", "type" => "string", "desc" => "订单状态"],
                ["name" => "accompany_nickname", "type" => "string", "desc" => "陪玩昵称"],
                ["name" => "accompany_avatar", "type" => "string", "desc" => "陪玩头像"],
                ["name" => "user_nickname", "type" => "string", "desc" => "用户昵称"],
                ["name" => "user_avatar", "type" => "string", "desc" => "用户头像"],
                ["name" => "create_time", "type" => "string", "desc" => "订单创建时间"],
            ]],
        ]),
    ]
    public function getMyAfterSaleDetail(): void
    {
        $userId = $this->auth->id;
        $afterSaleId = (int)$this->request->param('after_sale_id', 0);
        $userType = $this->request->param('user_type', '');

        if (empty($afterSaleId)) {
            $this->error('售后申请ID不能为空');
        }

        if (empty($userType) || !in_array($userType, ['user', 'accompany'])) {
            $this->error('用户类型错误');
        }

        try {
            $result = $this->orderService->getMyAfterSaleDetail($afterSaleId, $userType, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('获取成功', ['after_sale' => $result]);
    }
}
