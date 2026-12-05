<?php

namespace app\command;

use app\admin\model\accompany\Order as OrderModel;
use app\common\model\User;
use app\common\service\OrderService;
use app\common\service\UserConsumeLevelService;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;
use Throwable;

/**
 * 回填并同步用户消费等级
 *
 * 使用方法：php think user:syncConsumeLevel
 */
class SyncConsumeLevels extends Command
{
    protected function configure(): void
    {
        $this->setName('user:syncConsumeLevel')
            ->setDescription('按已完成订单净消费回填累计消费经验,并同步消费等级与永久VIP');
    }

    protected function execute(Input $input, Output $output): int
    {
        $consumeService = new UserConsumeLevelService();
        $orderService   = new OrderService();
        $processed      = 0;

        try {
            Db::startTrans();

            // 先按已完成订单重算每单已计入经验
            OrderModel::where('order_status', 'completed')
                ->whereIn('order_type', ['accompany', 'game_zone'])
                ->whereIn('pay_status', ['paid', 'refunded'])
                ->chunk(200, function ($orders) use ($orderService) {
                    foreach ($orders as $order) {
                        $targetNet = $orderService->calculateOrderNetConsumeDiamondsForSync($order);
                        if ((int)($order->consume_exp_recorded ?? 0) !== $targetNet) {
                            $order->consume_exp_recorded = $targetNet;
                            $order->save();
                        }
                    }
                });

            // 再按用户汇总并重算累计消费
            User::field('id')->chunk(200, function ($users) use (&$processed, $consumeService) {
                foreach ($users as $user) {
                    $userId = (int)$user->id;
                    $consumed = (int)OrderModel::where('user_id', $userId)
                        ->where('order_status', 'completed')
                        ->whereIn('order_type', ['accompany', 'game_zone'])
                        ->whereIn('pay_status', ['paid', 'refunded'])
                        ->sum('consume_exp_recorded');

                    User::where('id', $userId)->update([
                        'cumulative_consumed_diamonds' => $consumed,
                    ]);
                    $consumeService->syncLevelAndVip($userId);
                    $processed++;
                }
            });

            Db::commit();

            $output->writeln("<info>已同步 {$processed} 个用户的消费等级</info>");
            return 0;
        } catch (Throwable $e) {
            Db::rollback();
            $output->writeln('<error>同步消费等级失败：' . $e->getMessage() . '</error>');
            return 1;
        }
    }
}
