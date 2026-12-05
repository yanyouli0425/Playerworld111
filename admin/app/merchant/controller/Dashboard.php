<?php

namespace app\merchant\controller;

use app\merchant\controller\Backend;
use app\admin\model\merchant\Club;
use app\admin\model\accompany\Order;
use app\admin\model\accompany\Accompany;
use app\admin\model\user\Withdraw;
use think\facade\Db;

class Dashboard extends Backend
{
    public function initialize(): void
    {
        parent::initialize();
    }

    public function index(): void
    {
        $userInfo = $this->auth->getInfo();
        $clubId = $userInfo['club_id'] > 0 ? $userInfo['club_id'] : $userInfo['id'];
        // 获取商家/俱乐部信息
        $club = Club::find($clubId);
        $money = $club ? $club->money : 0; // 当前收益(余额)
        $totalMoney = $club ? $club->total_money : 0; // 总收益
        $deposit = $club ? $club->deposit : 0; // 当前保证金
        $requiredDeposit = 0; // 需保证金（TODO: 从配置获取）

        // 1. 陪玩师统计
        // Accompany 表没有 merchant_id 字段，需要关联 user 表查询
        $accompanyTotal = Accompany::alias('a')
            ->join('user u', 'a.user_id = u.id')
            ->where('u.club_id', $clubId)
            ->count();
        $accompanyActive = Accompany::alias('a')
            ->join('user u', 'a.user_id = u.id')
            ->where('u.club_id', $clubId)
            ->where('a.status', 'enable')
            ->count();

        // 2. 订单统计
        $orderTotal = Order::where('merchant_id', $clubId)->count();
        $orderToday = Order::where('merchant_id', $clubId)->whereTime('create_time', 'today')->count();
        $orderAmount = Order::where('merchant_id', $clubId)->where('pay_status', 'paid')->sum('pay_amount');
        $orderAmountToday = Order::where('merchant_id', $clubId)->where('pay_status', 'paid')->whereTime('pay_time', 'today')->sum('pay_amount');

        // 3. 财务统计（仅统计商家提现）
        $withdrawTotal = Withdraw::where('target_id', $clubId)->where('target_type', 'club')->where('status', 'paid')->sum('amount');
        $withdrawPending = Withdraw::where('target_id', $clubId)->where('target_type', 'club')->where('status', 'pending')->sum('amount');

        // 4. 近7日数据趋势
        $dates = [];
        for ($i = 6; $i >= 0; $i--) {
            $dates[] = date('Y-m-d', strtotime("-$i days"));
        }

        // 订单趋势
        $orderTrend = [];
        $orderAmountTrend = [];

        foreach ($dates as $date) {
            $startTime = strtotime($date . ' 00:00:00');
            $endTime = strtotime($date . ' 23:59:59');

            $orderTrend[] = Order::where('merchant_id', $clubId)->whereBetween('create_time', [$startTime, $endTime])->count();
            $orderAmountTrend[] = Order::where('merchant_id', $clubId)->where('pay_status', 'paid')->whereBetween('pay_time', [$startTime, $endTime])->sum('pay_amount');
        }

        $this->success('', [
            'overview' => [
                'money' => $money,
                'total_money' => $totalMoney,
                'deposit' => $deposit,
                'required_deposit' => $requiredDeposit,
                'accompany_total' => $accompanyTotal,
                'accompany_active' => $accompanyActive,
                'order_total' => $orderTotal,
                'order_today' => $orderToday,
                'order_amount' => $orderAmount,
                'order_amount_today' => $orderAmountToday,
                'withdraw_total' => $withdrawTotal,
                'withdraw_pending' => $withdrawPending,
            ],
            'charts' => [
                'dates' => $dates,
                'order_trend' => $orderTrend,
                'order_amount_trend' => $orderAmountTrend,
            ]
        ]);
    }
}
