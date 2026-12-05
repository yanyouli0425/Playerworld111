<?php

namespace app\worker\controller;

use Throwable;
use think\App;
use GatewayWorker\Lib\Gateway;
use app\admin\library\Auth as AdminAuth;
use app\merchant\library\Auth as MerchantAuth;
use app\worker\library\WorkerWsApp;
use app\common\service\BackendNotifyPushService;

/**
 * 后台管理端 WebSocket:绑定 uid 以接收订单/业务通知
 */
class BackendNotify
{
    public function __construct(protected App $app)
    {
    }

    /**
     * 绑定 uid
     * 消息示例: {"pathInfo":"worker/BackendNotify/bind","app":"admin"}
     * 连接 URL 查询参数: batoken=xxx (与 HTTP 头一致)
     *
     * @throws Throwable
     */
    public function bind(): void
    {
        /** @var WorkerWsApp $app */
        $app   = $this->app;
        $token = (string)$app->request->get('batoken', '') ?: (string)$app->request->get('ba_token', '');
        $kind  = (string)($app->message['app'] ?? 'admin');

        if ($token === '') {
            $app->send('error', ['code' => 401, 'message' => 'missing batoken']);

            return;
        }

        if ($kind === 'merchant') {
            $auth = MerchantAuth::instance();
            if (!$auth->init($token) || !$auth->isLogin()) {
                $app->send('error', ['code' => 401, 'message' => 'merchant auth failed']);

                return;
            }
            $merchantId = (int)$auth->id;
            $uid        = BackendNotifyPushService::wsUidMerchant($merchantId);
            Gateway::bindUid($app->clientId, $uid);
            $app->send('backend_bind', ['ok' => true, 'uid' => $uid, 'app' => 'merchant']);
        } else {
            $auth = AdminAuth::instance();
            if (!$auth->init($token) || !$auth->isLogin()) {
                $app->send('error', ['code' => 401, 'message' => 'admin auth failed']);

                return;
            }
            $uid = BackendNotifyPushService::wsUidPlatformAdmin((int)$auth->id);
            Gateway::bindUid($app->clientId, $uid);
            $app->send('backend_bind', ['ok' => true, 'uid' => $uid, 'app' => 'admin']);
        }
    }
}
