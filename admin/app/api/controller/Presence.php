<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\PresenceService;
use think\facade\Cache;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title('陪玩在线心跳')]
class Presence extends Frontend
{
    protected array $noNeedLogin = ['status'];

    protected array $noNeedPermission = ['heartbeat', 'offline', 'status'];

    private PresenceService $presenceService;

    public function initialize(): void
    {
        parent::initialize();
        $this->presenceService = new PresenceService();
    }

    #[
        Apidoc\Title('陪玩在线心跳'),
        Apidoc\Tag('在线状态'),
        Apidoc\Method('POST'),
        Apidoc\Url('/api/presence/heartbeat'),
        Apidoc\Param(name: 'type', type: 'string', require: true, desc: 'accompany=陪玩(本期仅支持); merchant=店铺(未开放)'),
        Apidoc\Param(name: 'device', type: 'string', require: false, desc: '设备标识，如 ios'),
        Apidoc\Param(name: 'ver', type: 'string', require: false, desc: 'App 版本'),
        Apidoc\Returned(name: 'ttl_seconds', type: 'int', desc: '当前服务端 TTL 秒数'),
        Apidoc\Returned(name: 'heartbeat_interval', type: 'int', desc: '建议客户端心跳间隔(秒)'),
    ]
    public function heartbeat(): void
    {
        $rateKey = 'api_presence_hb:' . md5($this->request->ip()) . ':' . $this->auth->id;
        $n = (int)Cache::get($rateKey, 0);
        if ($n >= 120) {
            $this->error('操作过于频繁，请稍后再试');
            return;
        }
        Cache::set($rateKey, $n + 1, 60);

        $type = trim((string)$this->request->post('type', ''));
        if ($type === 'merchant') {
            $this->error('店铺在线心跳本期未开放');
            return;
        }
        if ($type !== 'accompany') {
            $this->error('type 参数错误');
            return;
        }

        $uid = (int)$this->auth->id;
        if ($uid <= 0) {
            $this->error('请先登录');
            return;
        }

        $meta = [
            'device' => trim((string)$this->request->post('device', '')),
            'ver' => trim((string)$this->request->post('ver', '')),
        ];
        try {
            $this->presenceService->heartbeatAccompany($uid, $meta);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }

        $ttl = $this->presenceService->presenceTtlSeconds();
        $interval = (int)(get_sys_config('presence_heartbeat_interval') ?: 30);

        $this->success('', [
            'ttl_seconds' => $ttl,
            'heartbeat_interval' => $interval >= 10 ? $interval : 30,
        ]);
    }

    #[
        Apidoc\Title('陪玩主动下线(尽力而为)'),
        Apidoc\Tag('在线状态'),
        Apidoc\Method('POST'),
        Apidoc\Url('/api/presence/offline'),
        Apidoc\Param(name: 'type', type: 'string', require: true, desc: 'accompany'),
    ]
    public function offline(): void
    {
        $type = trim((string)$this->request->post('type', ''));
        if ($type !== 'accompany') {
            $this->error('type 参数错误');
            return;
        }
        $uid = (int)$this->auth->id;
        if ($uid <= 0) {
            $this->error('请先登录');
            return;
        }
        try {
            $this->presenceService->offlineAccompany($uid);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }
        $this->success('');
    }

    #[
        Apidoc\Title('批量查询陪玩在线态'),
        Apidoc\Tag('在线状态'),
        Apidoc\Method('GET'),
        Apidoc\Url('/api/presence/status'),
        Apidoc\Query(name: 'type', type: 'string', require: true, desc: 'accompany'),
        Apidoc\Query(name: 'ids', type: 'string', require: true, desc: '陪玩用户ID列表，逗号分隔'),
        Apidoc\Returned(name: 'list', type: 'array', desc: '每项含 user_id,presence_status,work_status,online_state,last_seen'),
    ]
    public function status(): void
    {
        $type = trim((string)$this->request->param('type', ''));
        if ($type !== 'accompany') {
            $this->error('type 参数错误');
            return;
        }
        $idsStr = trim((string)$this->request->param('ids', ''));
        if ($idsStr === '') {
            $this->error('ids 不能为空');
            return;
        }
        $parts = array_filter(array_map('intval', explode(',', $idsStr)));
        if (count($parts) > 200) {
            $this->error('一次最多查询200个ID');
            return;
        }
        $parts = array_values(array_unique($parts));
        $batch = $this->presenceService->batchGetOnlineState($parts);
        $list = [];
        foreach ($parts as $uid) {
            $row = $batch[$uid] ?? [
                'presence_status' => 'offline',
                'work_status' => 'idle',
                'online_state' => 'offline',
                'last_seen' => 0,
            ];
            $list[] = array_merge(['user_id' => $uid], $row);
        }
        $this->success('', ['list' => $list]);
    }
}
