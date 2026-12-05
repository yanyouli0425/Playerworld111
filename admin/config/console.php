<?php
// +----------------------------------------------------------------------
// | 控制台配置
// +----------------------------------------------------------------------
return [
    // 指令定义
    'commands' => [
        \app\command\ActivityDraw::class,
        \app\command\GoEasyQueueProcess::class,
        \app\command\WithholdAutoClose::class,
        \app\command\OrderAutoCancel::class,
        // 陪玩/玩法专区订单超时自动完成命令
        \app\command\OrderAutoComplete::class,
        // 用户消费等级/永久VIP历史数据同步命令
        \app\command\SyncConsumeLevels::class,
        // 内容机审(视频/语音)异步结果轮询命令
        \app\command\ModerationPoll::class,
    ],
];
