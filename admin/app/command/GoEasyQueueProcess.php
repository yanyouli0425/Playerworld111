<?php

namespace app\command;

use Throwable;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Log;
use app\common\service\GoEasyQueueService;
use app\common\service\GoEasyMessageService;
use app\common\model\User;
use app\common\model\ExportTask;
use app\admin\model\accompany\Order as OrderModel;

/**
 * GoEasy消息队列处理命令
 * 
 * 使用方法：
 * 1. 直接执行：php think goeasy:queue
 * 2. 配置 crontab 定时执行（建议每10秒执行一次）：
 *    示例：每10秒执行一次，在crontab中添加：0-59/10 * * * * cd /path/to/buildadmin && php think goeasy:queue >> /var/log/goeasy_queue.log 2>&1
 * 3. 或者作为守护进程运行（持续监听）：
 *    nohup php think goeasy:queue --daemon > /var/log/goeasy_queue.log 2>&1 &
 */
class GoEasyQueueProcess extends Command
{
    /**
     * 是否守护进程模式
     * @var bool
     */
    private bool $daemon = false;

    /**
     * 每次处理的任务数量
     * @var int
     */
    private int $batchSize = 10;

    protected function configure(): void
    {
        $this->setName('goeasy:queue')
            ->setDescription('处理GoEasy消息队列任务')
            ->addOption('daemon', 'd', \think\console\input\Option::VALUE_NONE, '守护进程模式（持续监听）')
            ->addOption('batch', 'b', \think\console\input\Option::VALUE_OPTIONAL, '每批处理数量', 10);
    }

    protected function execute(Input $input, Output $output): int
    {
        $this->daemon = $input->hasOption('daemon');
        $this->batchSize = (int)($input->getOption('batch') ?: 10);

        if ($this->daemon) {
            return $this->runDaemon($output);
        } else {
            return $this->runOnce($output);
        }
    }

    /**
     * 单次执行模式
     * @param Output $output
     * @return int
     */
    private function runOnce(Output $output): int
    {
        $output->writeln('开始处理GoEasy消息队列任务...');
        $output->writeln('执行时间: ' . date('Y-m-d H:i:s'));

        $queueService = new GoEasyQueueService();
        $messageService = new GoEasyMessageService();

        try {
            $successCount = 0;
            $failCount = 0;

            // 处理指定数量的任务
            for ($i = 0; $i < $this->batchSize; $i++) {
                $task = $this->popTask($queueService);
                if ($task === null) {
                    break;
                }

                try {
                    $this->processTask($task, $messageService);
                    $successCount++;
                    $output->writeln("<info>任务 [{$task['type']}] 处理成功</info>");
                } catch (Throwable $e) {
                    $failCount++;
                    $errorMsg = $e->getMessage();
                    $output->writeln("<error>任务 [{$task['type']}] 处理失败: {$errorMsg}</error>");
                    Log::error('GoEasy队列任务处理失败：'.$errorMsg);
                }
            }

            if ($successCount > 0 || $failCount > 0) {
                $output->writeln("处理完成，成功 {$successCount} 个，失败 {$failCount} 个");
            } else {
                $output->writeln('没有待处理的任务');
            }

        } catch (Throwable $e) {
            $output->writeln("<error>队列处理失败: {$e->getMessage()}</error>");
            Log::error('GoEasy队列处理失败', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return 1;
        }

        return 0;
    }

    /**
     * 守护进程模式（持续监听）
     * @param Output $output
     * @return int
     */
    private function runDaemon(Output $output): int
    {
        $output->writeln('GoEasy消息队列守护进程启动...');
        $output->writeln('执行时间: ' . date('Y-m-d H:i:s'));
        $output->writeln('按 Ctrl+C 停止');

        $queueService = new GoEasyQueueService();
        $messageService = new GoEasyMessageService();

        // 设置信号处理（优雅退出）
        if (function_exists('pcntl_signal')) {
            pcntl_signal(SIGTERM, function () use ($output) {
                $output->writeln("\n收到退出信号，正在停止...");
                exit(0);
            });
            pcntl_signal(SIGINT, function () use ($output) {
                $output->writeln("\n收到中断信号，正在停止...");
                exit(0);
            });
        }

        $processedCount = 0;
        $lastLogTime = time();

        while (true) {
            try {
                // 处理信号
                if (function_exists('pcntl_signal_dispatch')) {
                    pcntl_signal_dispatch();
                }

                // 从所有队列中获取任务（阻塞5秒）
                $task = $queueService->popMulti($queueService->getAllTypes(), 5);
                
                if ($task === null) {
                    // 没有任务，继续等待
                    continue;
                }

                try {
                    $this->processTask($task, $messageService);
                    $processedCount++;
                    
                    // 每处理100个任务输出一次日志
                    if ($processedCount % 100 === 0) {
                        $output->writeln("已处理 {$processedCount} 个任务");
                    }
                } catch (Throwable $e) {
                    $errorMsg = $e->getMessage();
                    Log::error('GoEasy队列任务处理失败：'.$errorMsg );
                    $output->writeln("<error>任务处理失败: {$errorMsg}</error>");
                }

                // 每小时输出一次统计信息
                if (time() - $lastLogTime >= 3600) {
                    $output->writeln('[' . date('Y-m-d H:i:s') . '] 运行中，已处理 ' . $processedCount . ' 个任务');
                    $lastLogTime = time();
                }

            } catch (Throwable $e) {
                Log::error('GoEasy队列守护进程错误', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                // 发生错误时等待1秒再继续
                sleep(1);
            }
        }

        return 0;
    }

    /**
     * 从队列获取任务
     * @param GoEasyQueueService $queueService
     * @return array|null
     * @throws Throwable
     */
    private function popTask(GoEasyQueueService $queueService): ?array
    {
        // 从所有队列类型中获取任务（非阻塞）
        return $queueService->popMulti($queueService->getAllTypes(), 0);
    }

    /**
     * 处理单个任务
     * @param array $task 任务数据
     * @param GoEasyMessageService $messageService 消息服务
     * @return void
     * @throws Throwable
     */
    private function processTask(array $task, GoEasyMessageService $messageService): void
    {
        $type = $task['type'] ?? '';
        $payload = $task['payload'] ?? [];

        switch ($type) {
            case GoEasyQueueService::TYPE_ACTIVITY:
                // 活动通知
                $this->processActivityNotification($payload, $messageService);
                break;

            case GoEasyQueueService::TYPE_ACCEPT:
                // 接单通知
                $this->processAcceptNotification($payload, $messageService);
                break;

            case GoEasyQueueService::TYPE_WITHHOLD:
                // 扣单推送
                $this->processWithholdNotification($payload, $messageService);
                break;

            case GoEasyQueueService::TYPE_WITHHOLD_RESPONSE:
                // 扣单响应回推
                $this->processWithholdResponseNotification($payload, $messageService);
                break;

            case GoEasyQueueService::TYPE_WITHHOLD_STATUS_UPDATE:
                // 扣单状态更新推送
                $this->processWithholdStatusUpdateNotification($payload, $messageService);
                break;

            case GoEasyQueueService::TYPE_INTERACTION:
                // 互动通知
                $this->processInteractionNotification($payload, $messageService);
                break;

            case GoEasyQueueService::TYPE_EXPORT_ORDER:
                // 订单导出
                $this->processExportOrder($payload);
                break;

            default:
                throw new \Exception("未知的任务类型: {$type}");
        }
    }

    /**
     * 处理活动通知
     * @param array $payload 任务数据
     * @param GoEasyMessageService $messageService 消息服务
     * @return void
     * @throws Throwable
     */
    private function processActivityNotification(array $payload, GoEasyMessageService $messageService): void
    {
        $activityId = $payload['activity_id'] ?? 0;
        $activityData = $payload['activity_data'] ?? [];

        if ($activityId <= 0) {
            throw new \Exception('活动ID无效');
        }

        // 获取所有启用状态的用户
        $users = User::where('status', 'enable')
            ->field('id,nickname,avatar')
            ->select();

        if ($users->isEmpty()) {
            return;
        }

        // 构建活动数据payload
        $activityPayload = [
            'activity_id' => $activityId,
            'title' => $activityData['title'] ?? '',
            'description' => $activityData['description'] ?? '',
            'cover' => $activityData['cover'] ?? '',
            'start_time' => $activityData['start_time'] ?? 0,
            'end_time' => $activityData['end_time'] ?? 0,
        ];

        // 构建通知内容
        $notification = [
            'title' => '活动公告',
            'body' => $activityData['title'] ?? '您有新的活动公告',
        ];

        // GoEasy批量发送限制：私聊最多500个用户
        // 将用户分批处理，每批最多500个
        $batchSize = 500;
        $userList = $users->toArray();
        $batches = array_chunk($userList, $batchSize);

        foreach ($batches as $batch) {
            // 构建接收方列表
            $receivers = [];
            foreach ($batch as $user) {
                $receivers[] = [
                    'id' => (string)$user['id'],
                    'data' => [
                        'avatar' => $user['avatar'] ?? '',
                        'name' => $user['nickname'] ?? '用户',
                    ],
                ];
            }

            try {
                // 批量发送通知
                $messageService->sendBatchPrivateMessage(
                    GoEasyMessageService::TYPE_ACTIVITY,
                    $receivers,
                    $activityPayload,
                    [],
                    $notification
                );
            } catch (Throwable $e) {
                // 记录错误但继续发送下一批
                Log::error('批量发送活动通知失败', [
                    'activity_id' => $activityId,
                    'batch_size' => count($receivers),
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }
    }

    /**
     * 处理接单通知
     * @param array $payload 任务数据
     * @param GoEasyMessageService $messageService 消息服务
     * @return void
     * @throws Throwable
     */
    private function processAcceptNotification(array $payload, GoEasyMessageService $messageService): void
    {
        $receiverId = $payload['receiver_id'] ?? 0;
        $receiverData = $payload['receiver_data'] ?? [];
        $orderData = $payload['order_data'] ?? [];
        $notification = $payload['notification'] ?? null;

        if ($receiverId <= 0) {
            throw new \Exception('接收方ID无效');
        }

        $messageService->sendAcceptNotification(
            $receiverId,
            $receiverData,
            $orderData,
            $notification
        );
    }

    /**
     * 处理扣单推送（批量推送给符合条件的陪玩）
     * @param array $payload 任务数据
     * @param GoEasyMessageService $messageService 消息服务
     * @return void
     * @throws Throwable
     */
    private function processWithholdNotification(array $payload, GoEasyMessageService $messageService): void
    {
        $withholdId = $payload['withhold_id'] ?? 0;
        $accompanyList = $payload['accompany_list'] ?? [];
        $kind = (string)($payload['kind'] ?? 'accompany');

        if ($withholdId <= 0) {
            Log::error('扣单推送失败：扣单ID无效：'.$withholdId);
            return;
        }

        if (empty($accompanyList)) {
            Log::info('扣单推送跳过：没有符合条件的陪玩：'.$withholdId);
            return;
        }

        // 获取扣单详情和游戏信息（玩法版顺带带出 gameZone+merchant）
        $withhold = \app\common\model\WithholdOrder::with(['game', 'type', 'user', 'gameZone', 'merchant'])->find($withholdId);
        if (!$withhold) {
            Log::warning('扣单推送跳过：扣单不存在（可能已被删除）：'.$withholdId);
            return;
        }

        $game = $withhold->game;
        $type = $withhold->type;
        $user = $withhold->user;

        if (!$game) {
            Log::warning('扣单推送跳过：游戏不存在：'.$withholdId);
            return;
        }
        // 玩法扣单不要求 type，陪玩扣单要求 type
        if ($kind === 'accompany' && !$type) {
            Log::warning('扣单推送跳过：陪玩类型不存在：'.$withholdId);
            return;
        }
        if (!$user) {
            Log::warning('扣单推送跳过：用户不存在：'.$withholdId);
            return;
        }

        // 获取配置的自动关闭时间（分钟）
        $autoCloseTime = (int)get_sys_config('withhold_auto_close_time', '', true);
        $expireTime = $withhold->create_time + ($autoCloseTime > 0 ? $autoCloseTime * 60 : 0);

        // 构建扣单推送数据
        $withholdPayload = [
            'id' => $withholdId,
            'kind' => $kind,
            'user_id' => $withhold->user_id,
            'user_nickname' => $user->nickname ?? '',
            'user_avatar' => $user->avatar ?? '',
            'game_id' => $withhold->game_id,
            'game_name' => $game->name ?? '',
            'game_icon' => $game->icon ?? '',
            'type_id' => $withhold->type_id,
            'type_name' => $type->name ?? '',
            'gender_requirement' => $withhold->gender_requirement,
            'min_price' => floatval($withhold->min_price),
            'max_price' => floatval($withhold->max_price),
            'price_unit' => $withhold->price_unit,
            'duration' => floatval($withhold->duration),
            'requirement' => $withhold->requirement,
            'create_time' => $withhold->create_time,
            'expire_time' => $expireTime,
            'auto_close_time' => $autoCloseTime,
            'status' => $withhold->status,
            'zone_id' => (int)($withhold->zone_id ?? 0),
            'zone_title' => $withhold->gameZone->title ?? '',
            'zone_image' => $withhold->gameZone->image ?? '',
            'merchant_id' => (int)($withhold->merchant_id ?? 0),
            'merchant_name' => $withhold->merchant->club_name ?? '',
            'accompany_count_required' => (int)($withhold->accompany_count_required ?? 1),
        ];

        // 构建通知内容
        if ($kind === 'game_zone') {
            $notification = [
                'title' => '玩法扣单',
                'body' => ($withhold->merchant->club_name ?? '') . ' · ' . ($withhold->gameZone->title ?? ($game->name ?? '')) . '(需' . $withholdPayload['accompany_count_required'] . '人)',
            ];
        } else {
            $notification = [
                'title' => '扣单通知',
                'body' => ($game->name ?? '') . ' - ' . ($type->name ?? '') . ' - ' . floatval($withhold->min_price) . '-' . floatval($withhold->max_price) . '元',
            ];
        }

        // 获取陪玩用户信息（用于构建接收方数据）
        $accompanyUserIds = array_unique(array_column($accompanyList, 'accompany_user_id'));
        $users = User::where('id', 'in', $accompanyUserIds)
            ->field('id,nickname,avatar')
            ->select()
            ->toArray();
        $userMap = [];
        foreach ($users as $user) {
            $userMap[$user['id']] = $user;
        }

        // 批量推送（每批500个）
        $batches = array_chunk($accompanyList, 500);
        foreach ($batches as $batch) {
            // 构建接收方列表（格式：['id' => 'userId', 'data' => ['avatar' => '', 'name' => '']]）
            $receivers = [];
            foreach ($batch as $accompany) {
                $userId = $accompany['accompany_user_id'];
                $userInfo = $userMap[$userId] ?? null;
                
                $receivers[] = [
                    'id' => (string)$userId,
                    'data' => [
                        'avatar' => $userInfo['avatar'] ?? '',
                        'name' => $userInfo['nickname'] ?? '用户',
                    ],
                ];
            }

            try {
                // 批量发送通知
                $messageService->sendBatchPrivateMessage(
                    GoEasyMessageService::TYPE_WITHHOLD,
                    $receivers,
                    $withholdPayload,
                    [],
                    $notification
                );
            } catch (Throwable $e) {
                // 记录错误但继续发送下一批
                Log::error('批量发送扣单推送失败：'.$e->getMessage());
            }
        }
    }

    /**
     * 处理扣单响应回推（陪玩->用户）
     * @param array $payload 任务数据
     * @param GoEasyMessageService $messageService 消息服务
     * @return void
     * @throws Throwable
     */
    private function processWithholdResponseNotification(array $payload, GoEasyMessageService $messageService): void
    {
        $withholdId = $payload['withhold_id'] ?? 0;
        $responseId = $payload['response_id'] ?? 0;
        $accompanyUserId = $payload['accompany_user_id'] ?? 0;
        $gameCardId = $payload['game_card_id'] ?? 0;
        $kind = (string)($payload['kind'] ?? 'accompany');

        if ($withholdId <= 0 || $accompanyUserId <= 0) {
            throw new \Exception('参数无效');
        }
        if ($kind === 'accompany' && $gameCardId <= 0) {
            throw new \Exception('参数无效');
        }

        $withhold = \app\common\model\WithholdOrder::with(['game', 'gameZone', 'merchant'])->find($withholdId);
        if (!$withhold) {
            throw new \Exception('扣单不存在');
        }

        if ($responseId <= 0) {
            throw new \Exception('响应ID无效');
        }

        $response = \app\common\model\WithholdResponse::with([
            'accompany.type',
            'accompanyUser',
            'gameCard.game',
            'gameCard.type',
            'gameCard.level',
        ])->find($responseId);
        if (!$response) {
            throw new \Exception('扣单响应不存在');
        }

        if (!$response->accompany || !$response->accompanyUser) {
            throw new \Exception('数据不存在');
        }
        if ($kind === 'accompany' && !$response->gameCard) {
            throw new \Exception('数据不存在');
        }

        $responseData = (new \app\common\service\WithholdService())->buildWithholdResponsePublicPayload($response, $withhold);

        $user = $response->accompanyUser;

        // 构建接收方数据
        $receiverData = [
            'id' => $withhold->user_id,
        ];

        // 构建通知内容
        $notification = [
            'title' => '扣单响应',
            'body' => ($user->nickname ?? '') . '响应了您的扣单',
        ];

        // 发送回推通知
        $messageService->sendWithholdResponseNotification(
            $withhold->user_id,
            $receiverData,
            $responseData,
            $notification
        );
    }

    /**
     * 处理扣单状态更新推送
     * @param array $payload 任务数据
     * @param GoEasyMessageService $messageService 消息服务
     * @return void
     * @throws Throwable
     */
    private function processWithholdStatusUpdateNotification(array $payload, GoEasyMessageService $messageService): void
    {
        $withholdId = $payload['withhold_id'] ?? 0;
        $status = $payload['status'] ?? '';
        $accompanyUserIds = $payload['accompany_user_ids'] ?? [];
        $kind = (string)($payload['kind'] ?? 'accompany');
        $orderId = (int)($payload['order_id'] ?? 0);
        $selectedUserIds = isset($payload['selected_user_ids']) && is_array($payload['selected_user_ids'])
            ? array_map('intval', $payload['selected_user_ids'])
            : [];

        if ($withholdId <= 0 || empty($status)) {
            throw new \Exception('参数无效');
        }

        if (empty($accompanyUserIds)) {
            Log::info('扣单状态更新推送跳过：没有符合条件的陪玩', [
                'withhold_id' => $withholdId,
            ]);
            return;
        }

        // 获取扣单信息
        $withhold = \app\common\model\WithholdOrder::find($withholdId);
        if (!$withhold) {
            Log::warning('扣单状态更新推送跳过：扣单不存在', [
                'withhold_id' => $withholdId,
            ]);
            return;
        }

        // 构建状态数据
        $statusData = [
            'kind' => $kind,
            'withhold_id' => $withholdId,
            'status' => $status,
            'order_id' => $orderId,
            'selected_user_ids' => $selectedUserIds,
            'zone_id' => (int)($withhold->zone_id ?? 0),
            'merchant_id' => (int)($withhold->merchant_id ?? 0),
        ];

        // 构建通知内容
        $statusText = $status === 'closed' ? '已关闭' : ($status === 'ordered' ? '已下单' : '状态已更新');
        $notification = [
            'title' => '扣单状态更新',
            'body' => '扣单' . $statusText,
        ];

        // 获取用户信息（用于构建接收方数据）
        $users = User::where('id', 'in', $accompanyUserIds)
            ->field('id,nickname,avatar')
            ->select()
            ->toArray();
        $userMap = [];
        foreach ($users as $user) {
            $userMap[$user['id']] = $user;
        }

        // 批量推送（每批500个）
        $batches = array_chunk($accompanyUserIds, 500);
        foreach ($batches as $batch) {
            // 构建接收方列表
            $receivers = [];
            foreach ($batch as $userId) {
                $userInfo = $userMap[$userId] ?? null;
                $receivers[] = [
                    'id' => (string)$userId,
                    'data' => [
                        'avatar' => $userInfo['avatar'] ?? '',
                        'name' => $userInfo['nickname'] ?? '用户',
                    ],
                ];
            }

            try {
                // 批量发送通知
                $messageService->sendBatchPrivateMessage(
                    GoEasyMessageService::TYPE_WITHHOLD_STATUS_UPDATE,
                    $receivers,
                    $statusData,
                    [],
                    $notification
                );
            } catch (Throwable $e) {
                // 记录错误但继续发送下一批
                Log::error('批量发送扣单状态更新失败', [
                    'withhold_id' => $withholdId,
                    'batch_size' => count($receivers),
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }
    }

    /**
     * 处理互动通知
     * @param array $payload 任务数据
     * @param GoEasyMessageService $messageService 消息服务
     * @return void
     * @throws Throwable
     */
    private function processInteractionNotification(array $payload, GoEasyMessageService $messageService): void
    {
        $receiverId = $payload['receiver_id'] ?? 0;
        $receiverData = $payload['receiver_data'] ?? [];
        $interactionData = $payload['interaction_data'] ?? [];
        $notification = $payload['notification'] ?? null;
        $senderOverride = $payload['sender_override'] ?? null;

        if ($receiverId === '' || $receiverId === null || (is_numeric($receiverId) && (int)$receiverId <= 0)) {
            throw new \Exception('接收方ID无效');
        }

        $messageService->sendInteractionNotification(
            $receiverId,
            $receiverData,
            $interactionData,
            $notification,
            is_array($senderOverride) ? $senderOverride : null
        );
    }

    /**
     * 处理订单导出任务
     * @param array $payload
     * @return void
     * @throws Throwable
     */
    private function processExportOrder(array $payload): void
    {
        $taskId = $payload['task_id'] ?? 0;
        if ($taskId <= 0) {
            throw new \Exception('任务ID无效');
        }

        $task = ExportTask::find($taskId);
        if (!$task) {
            throw new \Exception('任务不存在');
        }

        if ($task->status == ExportTask::STATUS_COMPLETED) {
            return;
        }

        // 更新状态为处理中
        $task->status = ExportTask::STATUS_PROCESSING;
        $task->save();

        try {
            $params = json_decode($task->params, true) ?: [];
            $rawParams = $params['raw'] ?? [];
            
            // 构建查询条件
            // 注意：这里需要模拟Controller的查询逻辑，或者复用Model的scope
            // 由于OrderModel逻辑较多，这里尽量简化复用
            
            $model = new OrderModel();
            
            // 解析查询条件 (简易版，只支持部分通用查询)
            // 实际场景中，最好将Controller的queryBuilder逻辑提取到Service或Trait
            // 这里为了稳妥，我们根据 params 中的 filter 重新构建 where
            
            $where = [];
            // 如果是商家端导出，会有 merchant_id 限制
            if (!empty($params['merchant_id'])) {
                $where[] = ['merchant_id', '=', $params['merchant_id']];
            }

            // 使用原始参数中的 quickSearch
            if (!empty($rawParams['quickSearch'])) {
                $search = $rawParams['quickSearch'];
                $where[] = ['order_no|id', 'like', "%{$search}%"];
            }

            // 处理 filter 和 op 参数
            if (!empty($rawParams['filter']) && !empty($rawParams['op'])) {
                $filter = json_decode($rawParams['filter'], true);
                $op = json_decode($rawParams['op'], true);
                
                if (is_array($filter) && is_array($op)) {
                    foreach ($filter as $key => $value) {
                        if (!isset($op[$key])) {
                            continue;
                        }
                        
                        $operator = strtoupper($op[$key]);
                        
                        // 特殊字段处理
                        if ($key == 'user.nickname') {
                            $model->hasWhere('user', [['nickname', 'like', "%{$value}%"]]);
                            continue;
                        }
                        if ($key == 'accompanyUser.nickname') {
                            $model->hasWhere('accompanyUser', [['nickname', 'like', "%{$value}%"]]);
                            continue;
                        }
                        if ($key == 'game.name') {
                            $model->hasWhere('game', [['name', 'like', "%{$value}%"]]);
                            continue;
                        }
                        if ($key == 'gameZone.title') {
                            $model->hasWhere('gameZone', [['title', 'like', "%{$value}%"]]);
                            continue;
                        }

                        // 关联字段处理（移除关联前缀）
                        $field = $key;
                        if (strpos($key, '.') !== false) {
                            list($table, $field) = explode('.', $key);
                            // 暂时只支持主表字段查询，或者通过 hasWhere 支持关联表
                            // 这里简单处理，如果带点的字段不是上面特殊处理的，可能需要忽略或者特殊处理
                            // 为了安全起见，我们只处理主表字段
                            if ($table != 'site_accompany_order') { // 假设主表别名
                                // continue; 
                            }
                        }

                        switch ($operator) {
                            case '=':
                            case '<>':
                            case '>':
                            case '>=':
                            case '<':
                            case '<=':
                                $where[] = [$key, $operator, $value];
                                break;
                            case 'LIKE':
                            case 'NOT LIKE':
                                $where[] = [$key, $operator, "%{$value}%"];
                                break;
                            case 'IN':
                            case 'NOT IN':
                                $value = is_array($value) ? $value : explode(',', $value);
                                $where[] = [$key, $operator, $value];
                                break;
                            case 'BETWEEN':
                            case 'NOT BETWEEN':
                                $value = is_array($value) ? $value : explode(',', $value);
                                if (count($value) == 2) {
                                    $where[] = [$key, $operator, $value];
                                }
                                break;
                            case 'RANGE':
                            case 'NOT RANGE':
                                $value = is_array($value) ? $value : explode(',', $value);
                                // RANGE 转换成 BETWEEN 或者 >= <=
                                $value = array_map(function($item) {
                                    return $item === '' ? null : $item;
                                }, $value);
                                
                                if (count($value) == 2) {
                                    if ($value[0] !== null && $value[1] !== null) {
                                        $where[] = [$key, 'between', [strtotime($value[0]), strtotime($value[1])]];
                                    } elseif ($value[0] !== null) {
                                        $where[] = [$key, '>=', strtotime($value[0])];
                                    } elseif ($value[1] !== null) {
                                        $where[] = [$key, '<=', strtotime($value[1])];
                                    }
                                }
                                break;
                            case 'NULL':
                            case 'IS NULL':
                            case 'NOT NULL':
                            case 'IS NOT NULL':
                                $where[] = [$key, str_replace('IS ', '', $operator)];
                                break;
                            case 'FIND_IN_SET':
                                $where[] = [$key, 'find in set', $value];
                                break;
                        }
                    }
                }
            }

            // 执行查询
            $res = $model->with(['user', 'accompanyUser', 'game', 'gameZone'])
                ->where($where)
                ->order('create_time', 'desc')
                ->select();

            // 生成CSV
            $filename = 'order_export_' . date('YmdHis') . '_' . mt_rand(1000, 9999) . '.csv';
            $saveDir = public_path() . 'storage/export/';
            if (!is_dir($saveDir)) {
                mkdir($saveDir, 0755, true);
            }
            $filePath = $saveDir . $filename;

            $fp = fopen($filePath, 'w');
            fwrite($fp, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM

            // 列表字段: ID, 订单类型, 订单号, 用户昵称, 陪玩昵称, 玩法专区, 游戏名称, 单价, 单位, 时长/数量, 性别要求, 总金额, 优惠金额, 实付金额, 支付方式, 支付状态, 订单状态, 创建时间
            $header = ['ID', '订单类型', '订单号', '用户昵称', '陪玩昵称', '玩法专区', '游戏名称', '单价', '单位', '时长/数量', '性别要求', '总金额', '优惠金额', '实付金额', '支付方式', '支付状态', '订单状态', '创建时间'];
            fputcsv($fp, $header);

            // 状态映射
            $orderTypeMap = [
                'accompany' => '陪玩订单',
                'game_zone' => '玩法专区订单'
            ];
            $priceUnitMap = [
                'hour' => '小时',
                'round' => '局'
            ];
            $genderMap = [
                'none' => '不限',
                'male' => '男',
                'female' => '女'
            ];
            $payTypeMap = [
                'wechat' => '微信',
                'alipay' => '支付宝',
                'balance' => '钻石'
            ];
            $payStatusMap = [
                'unpaid' => '待支付',
                'paid' => '已支付',
                'cancelled' => '已取消',
                'refunded' => '已退款'
            ];
            $orderStatusMap = [
                'pending' => '待接单',
                'accepted' => '已接单',
                'playing' => '服务中',
                'waiting_confirmation' => '待确认',
                'completed' => '已完成',
                'cancelled' => '已取消',
                'refunded' => '已退款'
            ];

            foreach ($res as $row) {
                $line = [
                    $row->id,
                    $orderTypeMap[$row->order_type] ?? $row->order_type,
                    $row->order_no . "\t", // 防止Excel转科学计数法
                    $row->user->nickname ?? '',
                    $row->accompanyUser->nickname ?? '',
                    $row->gameZone->title ?? '',
                    $row->game->name ?? '',
                    $row->unit_price,
                    $priceUnitMap[$row->price_unit] ?? $row->price_unit,
                    $row->duration,
                    $genderMap[$row->gender_requirement] ?? $row->gender_requirement,
                    $row->total_amount,
                    $row->coupon_amount,
                    $row->pay_amount,
                    $payTypeMap[$row->pay_type] ?? $row->pay_type,
                    $payStatusMap[$row->pay_status] ?? $row->pay_status,
                    $orderStatusMap[$row->order_status] ?? $row->order_status,
                    is_numeric($row->create_time) ? date('Y-m-d H:i:s', $row->create_time) : $row->create_time,
                ];
                fputcsv($fp, $line);
            }

            fclose($fp);

            // 更新任务状态
            $task->status = ExportTask::STATUS_COMPLETED;
            $task->file_path = '/storage/export/' . $filename;
            $task->file_name = $filename;
            $task->file_size = filesize($filePath);
            $task->save();

        } catch (Throwable $e) {
            $task->status = ExportTask::STATUS_FAILED;
            $task->error_msg = $e->getMessage();
            $task->save();
            throw $e;
        }
    }
}
