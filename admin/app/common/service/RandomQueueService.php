<?php

namespace app\common\service;

use Throwable;

/**
 * 随机分页队列服务（Redis 预生成随机ID队列）
 *
 * 约定：
 * - 首次请求不带 rand_token 时生成新 token（或 token 失效时自动重建）
 * - 后续翻页携带 rand_token，按固定队列切片取ID，保证“不重复 + 顺序稳定”
 */
class RandomQueueService
{
    private const KEY_PREFIX = 'randq:';

    /**
     * 默认 TTL（秒）
     */
    private const DEFAULT_TTL = 1800; // 30min

    /**
     * 最大队列长度（避免一次性打散过大列表造成压力）
     */
    private const DEFAULT_MAX_IDS = 8000;

    /**
     * Redis实例（单例）
     * @var mixed
     */
    private static $redisInstance = null;

    /**
     * 获取 Redis 实例（复用 buildadmin token redis 配置）
     * @return mixed
     * @throws Throwable
     */
    private function getRedis()
    {
        if (self::$redisInstance !== null) {
            return self::$redisInstance;
        }

        if (!extension_loaded('redis')) {
            throw new \Exception('未安装Redis扩展');
        }

        $cfg = config('buildadmin');
        $cfg = $cfg['token']['stores']['redis'] ?? [];

        $redis = new \Redis();

        $host = $cfg['host'] ?? '127.0.0.1';
        $port = (int)($cfg['port'] ?? 6379);
        $timeout = (float)($cfg['timeout'] ?? 0);

        if (($cfg['persistent'] ?? false) === true) {
            $persistentId = 'randq_' . (string)($cfg['select'] ?? 0);
            $redis->pconnect($host, $port, $timeout, $persistentId);
        } else {
            $redis->connect($host, $port, $timeout);
        }

        if (!empty($cfg['password'])) {
            $redis->auth($cfg['password']);
        }

        $select = (int)($cfg['select'] ?? 0);
        if ($select > 0) {
            $redis->select($select);
        }

        self::$redisInstance = $redis;
        return $redis;
    }

    /**
     * @param string $scene 场景（如 post_list/accompany_search/team_recommend_masters）
     * @param string $token token
     */
    private function idsKey(string $scene, string $token): string
    {
        return self::KEY_PREFIX . $scene . ':' . $token . ':ids';
    }

    private function metaKey(string $scene, string $token): string
    {
        return self::KEY_PREFIX . $scene . ':' . $token . ':meta';
    }

    /**
     * 生成过滤条件哈希（只包含影响结果集的字段）
     */
    public function buildFiltersHash(array $filters): string
    {
        ksort($filters);
        $json = json_encode($filters, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            // 极端情况下退化为 serialize
            $json = serialize($filters);
        }
        return sha1($json);
    }

    /**
     * 生成 token
     */
    public function newToken(): string
    {
        try {
            return bin2hex(random_bytes(16));
        } catch (Throwable $e) {
            return sha1(uniqid('randq', true) . microtime(true));
        }
    }

    /**
     * 初始化随机队列（写入 Redis）
     *
     * @param string $scene
     * @param string $filtersHash
     * @param array $ids int[]|string[]（将被转成字符串存入 list）
     * @param int $total 总数（可大于 ids 数量）
     * @param int|null $ttl 秒
     * @return string token
     * @throws Throwable
     */
    public function initQueue(string $scene, string $filtersHash, array $ids, int $total, ?int $ttl = null): string
    {
        $ttl = $ttl && $ttl > 0 ? $ttl : self::DEFAULT_TTL;
        $maxIds = (int)(config('random_queue.max_ids') ?? self::DEFAULT_MAX_IDS);
        if ($maxIds > 0 && count($ids) > $maxIds) {
            $ids = array_slice($ids, 0, $maxIds);
        }

        // 打散
        if (!empty($ids)) {
            shuffle($ids);
        }

        $token = $this->newToken();
        $idsKey = $this->idsKey($scene, $token);
        $metaKey = $this->metaKey($scene, $token);

        $redis = $this->getRedis();

        // 写 ids 列表（避免旧数据残留）
        $redis->del($idsKey);
        if (!empty($ids)) {
            // phpredis 的 rPush 支持可变参数；分块防止参数过长
            $chunkSize = 500;
            $strIds = array_map(static fn($v) => (string)$v, $ids);
            foreach (array_chunk($strIds, $chunkSize) as $chunk) {
                $redis->rPush($idsKey, ...$chunk);
            }
        }

        // meta
        $meta = [
            'scene' => $scene,
            'filters_hash' => $filtersHash,
            'total' => (string)$total,
            'queue_size' => (string)count($ids),
            'created_at' => (string)time(),
        ];
        $redis->del($metaKey);
        $redis->hMSet($metaKey, $meta);

        $redis->expire($idsKey, $ttl);
        $redis->expire($metaKey, $ttl);

        return $token;
    }

    /**
     * 读取 meta（不存在返回 null）
     */
    public function getMeta(string $scene, string $token): ?array
    {
        if ($token === '') {
            return null;
        }
        $redis = $this->getRedis();
        $metaKey = $this->metaKey($scene, $token);
        $meta = $redis->hGetAll($metaKey);
        return is_array($meta) && !empty($meta) ? $meta : null;
    }

    /**
     * 从队列切片取 ids
     *
     * @return int[] ids
     * @throws Throwable
     */
    public function sliceIds(string $scene, string $token, int $page, int $limit): array
    {
        if ($page < 1) {
            $page = 1;
        }
        if ($limit < 1) {
            $limit = 10;
        }

        $start = ($page - 1) * $limit;
        $end = $start + $limit - 1;

        $redis = $this->getRedis();
        $idsKey = $this->idsKey($scene, $token);
        $slice = $redis->lRange($idsKey, $start, $end);
        if (!is_array($slice) || empty($slice)) {
            return [];
        }
        $ids = array_values(array_filter(array_map('intval', $slice), static fn($v) => $v > 0));
        return $ids;
    }
}

