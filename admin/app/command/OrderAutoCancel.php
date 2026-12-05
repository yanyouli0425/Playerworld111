<?php

namespace app\command;

use Throwable;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Log;
use app\common\service\TeamService;
use app\common\service\IncomeService;

/**
 * 订单自动取消命令
 * 
 * 使用方法：
 * 1. 直接执行：php think order:autoCancel
 * 2. 配置 crontab 定时执行（建议每1分钟执行一次）：
 *    示例：每1分钟执行一次，在crontab中添加：
 *    * * * * * cd /path/to/buildadmin && php think order:autoCancel >> /var/log/order_auto_cancel.log 2>&1
 */
class OrderAutoCancel extends Command
{
    /**
     * 配置命令
     */
    protected function configure(): void
    {
        $this->setName('order:autoCancel')
            ->setDescription('自动取消超时的订单（预约单、组队单、未支付订单）');
    }

    /**
     * 执行命令
     * @param Input $input
     * @param Output $output
     * @return int
     */
    protected function execute(Input $input, Output $output): int
    {
        try {
            $teamService = new TeamService();
            $incomeService = new IncomeService();

            $totalCount = 0;
            $totalOrderIds = [];

            // 1. 自动取消超时的预约单
            $appointmentResult = $teamService->autoCancelExpiredAppointmentOrders();
            $appointmentCount = $appointmentResult['count'];
            $appointmentIds = $appointmentResult['order_ids'];
            
            if ($appointmentCount > 0) {
                $output->writeln("<info>成功取消 {$appointmentCount} 个超时预约单</info>");
                $output->writeln("<info>预约单ID: " . implode(', ', $appointmentIds) . "</info>");
                $totalCount += $appointmentCount;
                $totalOrderIds = array_merge($totalOrderIds, $appointmentIds);
            }

            // 2. 自动取消超时的组队单
            $teamResult = $teamService->autoCancelExpiredTeamOrders();
            $teamCount = $teamResult['count'];
            $teamIds = $teamResult['order_ids'];
            
            if ($teamCount > 0) {
                $output->writeln("<info>成功取消 {$teamCount} 个超时组队单</info>");
                $output->writeln("<info>组队单ID: " . implode(', ', $teamIds) . "</info>");
                $totalCount += $teamCount;
                $totalOrderIds = array_merge($totalOrderIds, $teamIds);
            }

            // 3. 自动取消超时的未支付订单（所有订单类型）
            $unpaidResult = $incomeService->autoCancelExpiredUnpaidOrders();
            $unpaidCount = $unpaidResult['count'];
            $unpaidIds = $unpaidResult['order_ids'];
            
            if ($unpaidCount > 0) {
                $output->writeln("<info>成功取消 {$unpaidCount} 个超时未支付订单</info>");
                $output->writeln("<info>未支付订单ID: " . implode(', ', $unpaidIds) . "</info>");
                $totalCount += $unpaidCount;
                $totalOrderIds = array_merge($totalOrderIds, $unpaidIds);
            }

            // 4. 多陪玩订单：扫描超时未接单 participants，逐个自动拒单
            $multiResult = $teamService->autoDeclineExpiredMultiParticipants();
            $multiCount = $multiResult['count'];
            $multiOrderIds = $multiResult['order_ids'];

            if ($multiCount > 0) {
                $output->writeln("<info>多陪玩订单超时自动拒单 {$multiCount} 条（涉及订单: " . implode(', ', $multiOrderIds) . "）</info>");
                $totalCount += $multiCount;
                $totalOrderIds = array_merge($totalOrderIds, $multiOrderIds);
            }

            if ($totalCount > 0) {
                $output->writeln("<info>总共取消 {$totalCount} 个超时订单</info>");
            } else {
                $output->writeln("<info>没有需要取消的超时订单</info>");
            }

            return 0;
        } catch (Throwable $e) {
            $errorMsg = $e->getMessage();
            $output->writeln("<error>订单自动取消失败: {$errorMsg}</error>");
            
            Log::error('订单自动取消任务执行失败：'.$errorMsg);

            return 1;
        }
    }
}
