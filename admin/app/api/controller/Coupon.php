<?php

namespace app\api\controller;

use app\common\controller\Frontend;
use app\common\service\CouponService;
use think\facade\Db;
use Throwable;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("优惠券管理")]
class Coupon extends Frontend
{
    protected array $noNeedLogin = [];
    protected array $noNeedRight = ['*'];

    /**
     * 获取可领取的优惠券列表
     */
    #[Apidoc\Title("获取可领取的优惠券列表")]
    #[Apidoc\Tag("优惠券")]
    #[Apidoc\Method("GET")]
    #[Apidoc\Url("/api/coupon/index")]
    #[Apidoc\Returned("list", type:"array", desc:"活动列表", children: [
        ["name" => "id", "type" => "int", "desc" => "活动ID"],
        ["name" => "title", "type" => "string", "desc" => "活动标题"],
        ["name" => "type", "type" => "string", "desc" => "活动类型:time_limit=限时领取,register_time=老用户福利"],
        ["name" => "start_time", "type" => "int", "desc" => "开始时间戳"],
        ["name" => "end_time", "type" => "int", "desc" => "结束时间戳"],
        ["name" => "details", "type" => "array", "desc" => "活动详情(包含优惠券信息)", "children" => [
            ["name" => "coupon", "type" => "object", "desc" => "优惠券对象", "children" => [
                ["name" => "id", "type" => "int", "desc" => "优惠券ID"],
                ["name" => "name", "type" => "string", "desc" => "优惠券名称"],
                ["name" => "type", "type" => "string", "desc" => "优惠券类型:full_reduce=满减,no_threshold=无门槛"],
                ["name" => "condition_amount", "type" => "float", "desc" => "满多少可用"],
                ["name" => "deduct_amount", "type" => "float", "desc" => "减免金额"],
            ]],
        ]],
    ])]
    public function index()
    {
        try {
            $service = new CouponService();
            $list = $service->getClaimableList($this->auth->id);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('获取成功', ['list' => $list]);
    }

    /**
     * 我的优惠券列表
     */
    #[Apidoc\Title("我的优惠券列表")]
    #[Apidoc\Tag("优惠券")]
    #[Apidoc\Method("GET")]
    #[Apidoc\Url("/api/coupon/my_list")]
    #[Apidoc\Param("status", type:"string", default:"unused", desc:"状态:unused=待使用,not_started=未生效,used=已使用,expired=已过期")]
    #[Apidoc\Returned("list", type:"array", desc:"优惠券列表", children: [
        ["name" => "id", "type" => "int", "desc" => "记录ID"],
        ["name" => "activity_id", "type" => "int", "desc" => "活动ID"],
        ["name" => "coupon_id", "type" => "int", "desc" => "优惠券ID"],
        ["name" => "coupon_name", "type" => "string", "desc" => "优惠券名称"],
        ["name" => "coupon_code", "type" => "string", "desc" => "核销码"],
        ["name" => "type", "type" => "string", "desc" => "类型:full_reduce=满减,no_threshold=无门槛"],
        ["name" => "condition_amount", "type" => "float", "desc" => "门槛金额"],
        ["name" => "deduct_amount", "type" => "float", "desc" => "减免金额"],
        ["name" => "obtain_time", "type" => "int", "desc" => "领取时间戳"],
        ["name" => "valid_start_time", "type" => "int", "desc" => "生效开始时间戳"],
        ["name" => "expire_time", "type" => "int", "desc" => "过期时间戳(0为永久有效)"],
        ["name" => "is_not_started", "type" => "bool", "desc" => "是否未生效"],
        ["name" => "valid_status", "type" => "string", "desc" => "可用状态:not_started=未生效,unused=可用,used=已使用,expired=已过期"],
        ["name" => "use_status", "type" => "string", "desc" => "使用状态:unused=待使用,used=已使用,expired=已过期"],
        ["name" => "use_time", "type" => "int", "desc" => "使用时间戳"],
    ])]
    public function my_list()
    {
        $status = $this->request->param('status', 'unused');
        try {
            $service = new CouponService();
            $list = $service->getUserCoupons($this->auth->id, $status);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $now = time();
        $result = [];
        foreach ($list as $item) {
            $validStartTime = (int)($item->valid_start_time ?? 0);
            if ($validStartTime <= 0) {
                $validStartTime = (int)($item->obtain_time ?? 0);
            }

            $expireTime = (int)($item->expire_time ?? 0);
            $useStatus = (string)($item->use_status ?? 'unused');
            $validStatus = $useStatus;
            if ($useStatus === 'unused') {
                if ($validStartTime > $now) {
                    $validStatus = 'not_started';
                } elseif ($expireTime > 0 && $expireTime <= $now) {
                    $validStatus = 'expired';
                } else {
                    $validStatus = 'unused';
                }
            }

            $result[] = [
                'id' => (int)$item->id,
                'activity_id' => (int)$item->activity_id,
                'coupon_id' => (int)$item->coupon_id,
                'coupon_name' => (string)$item->coupon_name,
                'coupon_code' => (string)$item->coupon_code,
                'type' => (string)$item->type,
                'condition_amount' => (float)$item->condition_amount,
                'deduct_amount' => (float)$item->deduct_amount,
                'obtain_time' => (int)$item->obtain_time,
                'valid_start_time' => $validStartTime,
                'expire_time' => $expireTime,
                'is_not_started' => $validStatus === 'not_started',
                'valid_status' => $validStatus,
                'use_status' => $useStatus,
                'use_time' => (int)($item->use_time ?? 0),
            ];
        }

        $this->success('获取成功', ['list' => $result]);
    }

    /**
     * CDK 兑换优惠券
     */
    #[Apidoc\Title("CDK兑换优惠券")]
    #[Apidoc\Tag("优惠券")]
    #[Apidoc\Method("POST")]
    #[Apidoc\Url("/api/coupon/exchange")]
    #[Apidoc\Param(name:"cdk", type:"string", require:true, desc:"兑换码")]
    #[Apidoc\Returned("code", type:"int", desc:"状态码:1=成功,0=失败")]
    #[Apidoc\Returned("msg", type:"string", desc:"提示信息")]
    public function exchange()
    {
        $cdk = $this->request->post('cdk');
        if (!$cdk) {
            $this->error('请输入兑换码');
        }

        try {
            $service = new CouponService();
            $service->exchangeCdk($this->auth->id, $cdk);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('兑换成功');
    }

    /**
     * 领取优惠券
     */
    #[Apidoc\Title("领取优惠券")]
    #[Apidoc\Tag("优惠券")]
    #[Apidoc\Method("POST")]
    #[Apidoc\Url("/api/coupon/receive")]
    #[Apidoc\Param(name:"activity_id", type:"int", require:true, desc:"活动ID")]
    #[Apidoc\Returned("code", type:"int", desc:"状态码:1=成功,0=失败")]
    #[Apidoc\Returned("msg", type:"string", desc:"提示信息")]
    public function receive()
    {
        $activityId = $this->request->post('activity_id');
        if (!$activityId) {
            $this->error('参数错误');
        }

        try {
            $service = new CouponService();
            $service->receiveCoupon($this->auth->id, $activityId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('领取成功');
    }
}
