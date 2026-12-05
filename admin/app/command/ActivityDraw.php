<?php

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Log;
use app\common\service\ActivityService;

/**
 * 活动开奖定时任务
 * 
 * 使用方法：
 * 1. 直接执行：php think activity:draw
 * 2. 配置 crontab 定时执行（建议每分钟执行一次，服务会自动判断是否到达开奖时间）：
 *    * * * * * cd /path/to/buildadmin && php think activity:draw >> /var/log/activity_draw.log 2>&1
 * 
 * 开奖逻辑说明：
 * 1. 读取配置表 ba_config 中的 activity_draw_time 字段，获取每日统一开奖时间
 * 2. 当前时间 >= 今日开奖时间时，执行开奖
 * 3. 查询所有已结束且未开奖的活动（lottery 和 guaranteed 类型）
 * 4. lottery 活动：随机抽取中奖者
 * 5. guaranteed 活动：按报名时间顺序分配奖品
 * 6. 开奖完成后更新活动 is_drawn = 1, draw_time = 当前时间戳
 */
class ActivityDraw extends Command
{
    protected function configure(): void
    {
        $this->setName('activity:draw')
            ->setDescription('执行活动开奖定时任务');
    }

    protected function execute(Input $input, Output $output): int
    {
        $output->writeln('开始执行活动开奖任务...');
        $output->writeln('执行时间: ' . date('Y-m-d H:i:s'));

        try {
            $activityService = new ActivityService();
            $result = $activityService->runDraw();

            if ($result['total'] == 0) {
                $output->writeln('没有需要开奖的活动');
            } else {
                $output->writeln("共处理 {$result['total']} 个活动");
                $output->writeln("成功: {$result['success']}");
                $output->writeln("失败: {$result['failed']}");

                foreach ($result['activities'] as $activity) {
                    if ($activity['status'] == 'success') {
                        $output->writeln("<info>活动 [{$activity['id']}] {$activity['title']} 开奖成功</info>");
                    } else {
                        $output->writeln("<error>活动 [{$activity['id']}] {$activity['title']} 开奖失败: {$activity['error']}</error>");
                    }
                }
            }

            Log::info('活动开奖任务执行完成', $result);
        } catch (\Throwable $e) {
            $output->writeln("<error>开奖任务执行失败: {$e->getMessage()}</error>");
            Log::error('活动开奖任务执行失败', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return 1;
        }

        $output->writeln('活动开奖任务执行完成');
        return 0;
    }
}
