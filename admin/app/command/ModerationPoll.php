<?php

namespace app\command;

use Throwable;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Log;
use app\common\service\ContentModerationService;

/**
 * 内容机审异步结果轮询命令（视频/语音）
 *
 * 使用方法：
 * 1. 直接执行：php think moderation:poll
 * 2. 配置 crontab 定时执行（建议每1分钟执行一次）：
 *    * * * * * cd /path/to/buildadmin && php think moderation:poll >> /var/log/moderation_poll.log 2>&1
 */
class ModerationPoll extends Command
{
    protected function configure(): void
    {
        $this->setName('moderation:poll')
            ->setDescription('轮询阿里云视频/语音机审异步结果并回写业务审核状态');
    }

    protected function execute(Input $input, Output $output): int
    {
        try {
            $service = new ContentModerationService();
            if (!$service->isEnabled()) {
                $output->writeln('<info>机审开关未开启，跳过</info>');
                return 0;
            }

            $result = $service->pollPending(50);
            $output->writeln("<info>机审轮询完成：已出结果 {$result['done']} 条，仍待定 {$result['pending']} 条</info>");
            return 0;
        } catch (Throwable $e) {
            $errorMsg = $e->getMessage();
            $output->writeln("<error>机审轮询失败: {$errorMsg}</error>");
            Log::error('内容机审轮询任务执行失败：' . $errorMsg);
            return 1;
        }
    }
}
