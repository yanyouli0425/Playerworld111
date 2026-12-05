<?php

namespace app\command;

use Throwable;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Log;
use app\common\service\OrderService;

/**
 * 订单自动完成命令
 *
 * 使用方法：
 * 1. 直接执行：php think order:autoComplete
 * 2. 配置 crontab 定时执行（建议每1分钟执行一次）：
 *    示例：每1分钟执行一次，在crontab中添加：
 *    * * * * * cd /path/to/buildadmin && php think order:autoComplete >> /var/log/order_auto_complete.log 2>&1
 */
class OrderAutoComplete extends Command
{
    /**
     * 配置命令
     */
    protected function configure(): void
    {
        $this->setName('order:autoComplete')
            ->setDescription('自动完成服务结束已超时的陪玩/玩法专区订单');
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
            $orderService = new OrderService();

            $result = $orderService->autoCompleteExpiredOrders();
            $count = (int)($result['count'] ?? 0);
            $orderIds = $result['order_ids'] ?? [];

            if ($count > 0) {
                $output->writeln("<info>成功自动完成 {$count} 个订单</info>");
                $output->writeln("<info>订单ID: " . implode(', ', $orderIds) . "</info>");
            } else {
                $output->writeln("<info>没有需要自动完成的订单</info>");
            }

            return 0;
        } catch (Throwable $e) {
            $errorMsg = $e->getMessage();
            $output->writeln("<error>订单自动完成失败: {$errorMsg}</error>");

            Log::error('订单自动完成任务执行失败：' . $errorMsg);

            return 1;
        }
    }
}

