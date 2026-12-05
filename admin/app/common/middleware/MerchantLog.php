<?php

namespace app\common\middleware;

use Closure;
use Throwable;
use think\facade\Config;
use app\merchant\model\MerchantLog as MerchantLogModel;

class MerchantLog
{
    /**
     * 写入商家日志
     * @throws Throwable
     */
    public function handle($request, Closure $next)
    {
        $response = $next($request);
        if (($request->isPost() || $request->isDelete()) && Config::get('buildadmin.auto_write_admin_log')) {
            MerchantLogModel::instance()->record();
        }
        return $response;
    }
}
