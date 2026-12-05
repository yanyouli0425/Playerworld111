<?php

namespace app\worker\events;

use ba\Filesystem;
use Workerman\Timer;
use think\facade\Db;
use think\facade\App;
use Workerman\Worker;
use think\facade\Config;
use app\worker\library\Monitor;
use think\db\exception\PDOException;
use app\worker\library\WorkerHttpApp;
use Workerman\Protocols\Http\Request;
use Workerman\Protocols\Http\Response;
use Workerman\Connection\TcpConnection;

/**
 * http的回调类
 * 实现了静态文件访问和API访问
 */
class Http
{

    /**
     * 文件监听配置
     */
    protected static array $monitorConfig = [];

    /**
     * 等待响应的请求计数
     */
    protected static int $waitResponseCount = 0;

    /**
     * 初始 $_SERVER 数据
     */
    protected static array $serverData;

    /**
     * 需要绑定到 app 的类实例
     */
    protected static array $bind = [];

    /**
     * 构造函数
     * 此函数内不能初始化资源(MySQL连接、Redis连接、Memcache连接等，比如不能使用Db)
     */
    public function __construct()
    {
    }

    /**
     * Worker子进程启动时的回调函数，每个子进程启动时都会执行。
     */
    public function onWorkerStart(Worker $worker): void
    {
        self::$bind['worker'] = $worker;
        self::$serverData     = $_SERVER;

        // 文件监听配置
        if (!self::$monitorConfig) {
            self::$monitorConfig = Config::get('worker_monitor');
        }

        // 初始化 Db 类单例，并在所有进程中共用
        if (!isset(self::$bind['db'])) {
            try {
                Db::execute("SELECT 1");
                $app                 = App::getInstance();
                self::$bind['db']    = $app->db;
                self::$bind['cache'] = $app->cache;
            } catch (PDOException) {
            }
        }

        if (0 == $worker->id) {
            new Monitor(self::$monitorConfig);
        }
    }

    /**
     * 当客户端通过连接发来数据时(WorkerMan收到数据时)触发的回调函数
     */
    public function onMessage(TcpConnection $connection, Request $request): void
    {
        $app = new WorkerHttpApp(root_path());
        foreach (self::$bind as $key => $item) {
            $app->$key = $item;
        }
        $app->init($connection, $request, self::$serverData);

        $path = $request->path() ?: '/';
        
        // 处理包含 /index.php 的路径，提取实际的路径
        // 例如：/index.php/apidoc/config -> /apidoc/config
        if (str_starts_with($path, '/index.php/')) {
            $path = substr($path, 10); // 移除 '/index.php'
        } elseif ($path === '/index.php') {
            $path = '/';
        }
        
        $file = Filesystem::fsFit(public_path() . urldecode($path));
        
        // 处理 apidoc 前端路由：只对前端路由返回 index.html，API 路由让路由系统处理
        if (str_starts_with($path, '/apidoc')) {
            // apidoc 的 API 路由列表（这些应该由路由系统处理，不返回 index.html）
            $apiRoutes = [
                '/apidoc/config', '/apidoc/apiMenus', '/apidoc/apiDetail', '/apidoc/docMenus',
                '/apidoc/docDetail', '/apidoc/verifyAuth', '/apidoc/generator', '/apidoc/cancelAllCache',
                '/apidoc/createAllCache', '/apidoc/renderCodeTemplate', '/apidoc/allApiMenus',
                '/apidoc/addApiShare', '/apidoc/getApiShareList', '/apidoc/getApiShareDetail',
                '/apidoc/deleteApiShare', '/apidoc/handleApiShareAction', '/apidoc/exportSwagger',
            ];
            
            // 检查是否是 API 路由（支持带查询参数）
            $pathWithoutQuery = strstr($path, '?', true) ?: $path;
            $isApiRoute = in_array($pathWithoutQuery, $apiRoutes);
            
            // 如果不是 API 路由，且不是静态资源，则返回 index.html（用于前端路由）
            if (!$isApiRoute) {
                $apidocIndex = Filesystem::fsFit(public_path() . 'apidoc/index.html');
                if (is_file($apidocIndex)) {
                    $pathInfo = pathinfo($path);
                    $staticExtensions = ['js', 'css', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'ico', 'woff', 'woff2', 'ttf', 'eot', 'json'];
                    if (empty($pathInfo['extension']) || !in_array(strtolower($pathInfo['extension']), $staticExtensions)) {
                        $file = $apidocIndex;
                    }
                }
            }
        }

        if (!is_file($file)) {
            // 访问控制器

            self::$waitResponseCount++;
            if (self::$monitorConfig['soft_reboot'] && !Monitor::isPaused()) {
                Monitor::pause();
            }

            // 避免输出到命令行窗口
            while (ob_get_level() > 1) {
                ob_end_clean();
            }

            ob_start();

            // 确保路由已加载（触发 RouteLoaded 事件，注册延迟路由如 apidoc）
            // 这必须在 http->run() 之前执行，否则路由可能无法正确匹配
            $http = $app->http;
            // 手动触发路由加载，确保 apidoc 等延迟注册的路由被正确注册
            $reflection = new \ReflectionClass($http);
            if ($reflection->hasMethod('loadRoutes')) {
                $method = $reflection->getMethod('loadRoutes');
                $method->setAccessible(true);
                $method->invoke($http);
            }
            
            $response = $http->run();
            $content  = ob_get_clean();

            ob_start();
            $response->send();
            $app->http->end($response);
            $content .= ob_get_clean() ?: '';

            $connection->send(new Response($response->getCode(), $response->getHeader(), $content));

            self::$waitResponseCount--;
            if (self::$waitResponseCount <= 0 && self::$monitorConfig['soft_reboot']) {
                // 隔一次时间间隔再启动检测
                Timer::add(self::$monitorConfig['interval'], function () {
                    if (Monitor::isPaused()) {
                        Monitor::resume();
                    }
                }, [], false);
            }
        } else {
            // 访问静态文件

            // 文件未修改，且存在 if-modified-since 则返回 304
            if (!empty($ifModifiedSince = $request->header('if-modified-since'))) {
                $modifiedTime = date('D, d M Y H:i:s', filemtime($file)) . ' ' . date_default_timezone_get();
                if ($modifiedTime === $ifModifiedSince) {
                    $connection->send(new Response(304));
                    return;
                }
            }

            $pathInfo = pathinfo($file);
            $response = (new Response())->withFile($file);

            // 已经检查过文件存在，无需担心后缀识别上的 /.（无后缀） 攻击
            if (!empty($pathInfo['extension'])) {
                $extension = strtolower($pathInfo['extension']);

                // 禁止访问的文件
                if (in_array($extension, Config::get('worker_http.staticServer.deny'))) {
                    $connection->send(new Response(404));
                    return;
                }

                // 要求浏览器下载而不是预览
                if (in_array($extension, Config::get('worker_http.staticServer.attachment'))) {
                    $response->withHeader('Content-Disposition', "attachment; filename={$pathInfo['basename']}");
                }
            }

            // 文件修改过或没有 if-modified-since 头则发送文件
            $connection->send($response);
        }
    }

    /**
     * 当客户端的连接上发生错误时触发。
     */
    public function onError(TcpConnection $connection, $code, $msg)
    {
    }
}