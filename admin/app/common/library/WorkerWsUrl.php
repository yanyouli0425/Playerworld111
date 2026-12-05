<?php
declare(strict_types=1);

namespace app\common\library;

use think\facade\Config;
use think\Request;

/**
 * 后台/商家初始化返回的 WebSocket(Gateway) 地址
 */
class WorkerWsUrl
{
    /**
     * @param Request|null $request 默认取当前请求，便于单元测试传入
     */
    public static function build(?Request $request = null): string
    {
        $request = $request ?? request();
        $override = trim((string) get_sys_config('worker_ws_url', '', true));
        if ($override !== '') {
            // 完整地址：兼容旧配置或需固定到其它域名时
            if (preg_match('#^wss?://#i', $override)) {
                return $override;
            }
            // 路径：与当前访问域名拼接（如 Nginx 反代 wss://当前域名/ws）
            $path = str_starts_with($override, '/') ? $override : '/' . $override;

            return self::schemeHost($request) . $path;
        }
        $gw = Config::get('worker_ws.gateway', []);
        $port = (string) ($gw['port'] ?? '2828');

        return self::schemeHost($request) . ':' . $port;
    }

    private static function schemeHost(Request $request): string
    {
        $scheme = $request->isSsl() ? 'wss' : 'ws';
        // host(true) 去掉 HTTP 端口，避免 ws://ip:8000:2828
        return $scheme . '://' . $request->host(true);
    }
}
