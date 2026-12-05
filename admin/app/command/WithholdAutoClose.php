<?php

namespace app\command;

use Throwable;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Log;
use app\common\service\WithholdService;

/**
 * 扣单自动关闭命令
 * 
 * 使用方法：
 * 1. 直接执行：php think withhold:autoClose
 * 2. 配置 crontab 定时执行（建议每1秒执行一次）：
 *    示例：每1秒执行一次，在crontab中添加：
 *    0-59/1 * * * * cd /path/to/buildadmin && php think withhold:autoClose >> /var/log/withhold_auto_close.log 2>&1
 */
class WithholdAutoClose extends Command
{
    /**
     * 配置命令
     */
    protected function configure(): void
    {
        $this->setName('withhold:autoClose')
            ->setDescription('自动关闭超时的扣单');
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
            $withholdService = new WithholdService();
            $result = $withholdService->autoCloseExpiredWithholds();

            $count = $result['count'];
            $withholdIds = $result['withhold_ids'];

            if ($count > 0) {
                $output->writeln("<info>成功关闭 {$count} 个超时扣单</info>");
                $output->writeln("<info>扣单ID: " . implode(', ', $withholdIds) . "</info>");
            } else {
                $output->writeln("<info>没有需要关闭的超时扣单</info>");
            }

            return 0;
        } catch (Throwable $e) {
            $errorMsg = $e->getMessage();
            $output->writeln("<error>扣单自动关闭失败: {$errorMsg}</error>");
            
            Log::error('扣单自动关闭任务执行失败：'.$errorMsg);

            return 1;
        }
    }
}
