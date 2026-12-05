<?php

namespace app\admin\controller;

use app\common\controller\Backend;
use app\admin\model\User;
use app\admin\model\accompany\Order;
use app\admin\model\user\RechargeOrder;
use app\admin\model\user\Withdraw;
use app\admin\model\PlatformIncomeLog;
use think\facade\Db;

class Dashboard extends Backend
{
    public function initialize(): void
    {
        parent::initialize();
    }

    public function index(): void
    {
        // 1. 用户统计
        $userTotal = User::count();
        $userToday = User::whereTime('create_time', 'today')->count();
        $userMoney = User::sum('money'); // 单位：分
        $userMoney = bcdiv((string)$userMoney, '100', 2); // 转为元

        // 2. 陪玩订单统计
        $orderTotal = Order::count();
        $orderToday = Order::whereTime('create_time', 'today')->count();
        $orderAmount = Order::where('pay_status', 'paid')->sum('pay_amount');
        $orderAmountToday = Order::where('pay_status', 'paid')->whereTime('pay_time', 'today')->sum('pay_amount');

        // 3. 财务统计
        $rechargeTotal = RechargeOrder::where('pay_status', 'paid')->sum('amount');
        $withdrawTotal = Withdraw::where('status', 'paid')->sum('amount');
        
        // 4. 平台收益统计
        $platformIncomeTotal = PlatformIncomeLog::sum('amount');
        $platformIncomeToday = PlatformIncomeLog::whereTime('createtime', 'today')->sum('amount');

        // 5. 近7日数据趋势
        $dates = [];
        for ($i = 6; $i >= 0; $i--) {
            $dates[] = date('Y-m-d', strtotime("-$i days"));
        }

        // 订单趋势
        $orderTrend = [];
        $orderAmountTrend = [];
        $userTrend = [];
        $platformIncomeTrend = [];

        foreach ($dates as $date) {
            $startTime = strtotime($date . ' 00:00:00');
            $endTime = strtotime($date . ' 23:59:59');

            $orderTrend[] = Order::whereBetween('create_time', [$startTime, $endTime])->count();
            $orderAmountTrend[] = Order::where('pay_status', 'paid')->whereBetween('pay_time', [$startTime, $endTime])->sum('pay_amount');
            $userTrend[] = User::whereBetween('create_time', [$startTime, $endTime])->count();
            $platformIncomeTrend[] = PlatformIncomeLog::whereBetween('createtime', [$startTime, $endTime])->sum('amount');
        }

        $this->success('', [
            'overview' => [
                'user_total' => $userTotal,
                'user_today' => $userToday,
                'user_money' => $userMoney,
                'recharge_total' => $rechargeTotal,
                'withdraw_total' => $withdrawTotal,
                'order_total' => $orderTotal,
                'order_today' => $orderToday,
                'order_amount' => $orderAmount,
                'order_amount_today' => $orderAmountToday,
                'platform_income_total' => $platformIncomeTotal,
                'platform_income_today' => $platformIncomeToday,
            ],
            'charts' => [
                'dates' => $dates,
                'order_trend' => $orderTrend,
                'order_amount_trend' => $orderAmountTrend,
                'user_trend' => $userTrend,
                'platform_income_trend' => $platformIncomeTrend,
            ]
        ]);
    }
}