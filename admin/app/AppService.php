<?php
declare (strict_types=1);

namespace app;

use think\Service;
use think\facade\Console;

/**
 * 应用服务类
 */
class AppService extends Service
{
    public function register()
    {
        // 服务注册
    }

    public function boot()
    {
        // 服务启动
        // 注册控制台命令
        if ($this->app->request->isCli()) {
            Console::starting(function (\think\Console $console) {
                $console->addCommand(\app\command\GoEasyQueueProcess::class);
                $console->addCommand(\app\command\CouponActivityDispatch::class);
            });
        }
    }
}
