<?php

namespace app\command;

use app\common\service\CouponService;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Log;

/**
 * 优惠券活动定时分发任务
 *
 * 推荐 crontab:
 * * * * * cd /path/to/project && php think coupon:activity-dispatch >> /var/log/coupon_activity_dispatch.log 2>&1
 */
class CouponActivityDispatch extends Command
{
    protected function configure(): void
    {
        $this->setName('coupon:activity-dispatch')
            ->setDescription('执行优惠券活动定时分发任务');
    }

    protected function execute(Input $input, Output $output): int
    {
        $output->writeln('开始执行优惠券活动分发任务...');
        $output->writeln('执行时间: ' . date('Y-m-d H:i:s'));

        try {
            $count = (new CouponService())->dispatchVipMonthlyActivities();
            $output->writeln("本次发放用户数: {$count}");

            Log::info('优惠券活动分发任务执行完成', [
                'dispatch_count' => $count,
                'run_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            $output->writeln("<error>优惠券活动分发失败: {$e->getMessage()}</error>");
            Log::error('优惠券活动分发任务执行失败', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return 1;
        }

        $output->writeln('优惠券活动分发任务执行完成');
        return 0;
    }
}
