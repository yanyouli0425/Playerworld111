<?php

namespace app\common\service;

use Throwable;
use Redis;

/**
 * GoEasy消息队列服务类（基于Redis）
 */
class GoEasyQueueService
{
    /**
     * 队列前缀
     */
    private const QUEUE_PREFIX = 'goeasy:queue:';

    /**
     * 任务类型常量
     */
    public const TYPE_ACTIVITY = 'activity';                    // 活动通知
    public const TYPE_ACCEPT = 'accept';                        // 接单通知
    public const TYPE_WITHHOLD = 'withhold';                    // 扣单推送
    public const TYPE_WITHHOLD_RESPONSE = 'withhold_response';  // 扣单响应回推
    public const TYPE_WITHHOLD_STATUS_UPDATE = 'withhold_status_update'; // 扣单状态更新推送
    public const TYPE_INTERACTION = 'interaction';              // 互动通知
    public const TYPE_EXPORT_ORDER = 'export_order';            // 订单导出

    /**
     * Redis实例（单例）
     * @var Redis|null
     */
    private static $redisInstance = null;

    /**
     * 获取Redis实例
     * @return Redis
     * @throws Throwable
     */
    private function getRedis()
    {
        if (self::$redisInstance !== null) {
            return self::$redisInstance;
        }

        // 检查Redis扩展
        if (!extension_loaded('redis')) {
            throw new \Exception('未安装Redis扩展');
        }

        // 从buildadmin配置中获取redis配置
        $config = config('buildadmin');
        $config = $config['token']['stores']['redis'];

        $redis = new \Redis();
        
        // 连接Redis
        $host = $config['host'] ?? '127.0.0.1';
        $port = $config['port'] ?? 6379;
        $timeout = $config['timeout'] ?? 0;
        
        if ($config['persistent'] ?? false) {
            $persistentId = 'goeasy_queue_' . ($config['select'] ?? 0);
            $redis->pconnect($host, $port, $timeout, $persistentId);
        } else {
            $redis->connect($host, $port, $timeout);
        }

        // 认证
        if (!empty($config['password'])) {
            $redis->auth($config['password']);
        }

        // 选择数据库
        $select = $config['select'] ?? 0;
        if ($select > 0) {
            $redis->select($select);
        }

        self::$redisInstance = $redis;
        return $redis;
    }

    /**
     * 获取队列名称
     * @param string $type 任务类型
     * @return string
     */
    private function getQueueName(string $type): string
    {
        return self::QUEUE_PREFIX . $type;
    }

    /**
     * 添加任务到队列
     * @param string $type 任务类型
     * @param array $payload 任务数据
     * @return bool
     * @throws Throwable
     */
    public function push(string $type, array $payload): bool
    {
        try {
            $redis = $this->getRedis();
            $queueName = $this->getQueueName($type);
            
            $task = [
                'type' => $type,
                'payload' => $payload,
                'create_time' => time(),
            ];
            
            $data = json_encode($task, JSON_UNESCAPED_UNICODE);
            if ($data === false) {
                throw new \Exception('任务数据JSON编码失败');
            }
            
            $result = $redis->lPush($queueName, $data);
            if ($result === false) {
                throw new \Exception('Redis lPush操作失败，队列名称: ' . $queueName);
            }
            
            // 记录成功日志
            \think\facade\Log::info('任务已加入队列', [
                'type' => $type,
                'queue_name' => $queueName,
                'queue_length' => $result,
            ]);
            
            return true;
        } catch (Throwable $e) {
            throw $e;
        }
    }

    /**
     * 从队列获取任务（阻塞式）
     * @param string $type 任务类型
     * @param int $timeout 超时时间（秒），0表示不阻塞
     * @return array|null
     * @throws Throwable
     */
    public function pop(string $type, int $timeout = 0): ?array
    {
        $redis = $this->getRedis();
        $queueName = $this->getQueueName($type);
        
        if ($timeout > 0) {
            // 阻塞式获取（BRPOP）
            $result = $redis->brPop([$queueName], $timeout);
            if ($result === false || empty($result)) {
                return null;
            }
            $data = $result[1];
        } else {
            // 非阻塞式获取（RPOP）
            $data = $redis->rPop($queueName);
            if ($data === false || $data === null) {
                return null;
            }
        }
        
        $task = json_decode($data, true);
        return is_array($task) ? $task : null;
    }

    /**
     * 从多个队列获取任务（阻塞式，按优先级顺序）
     * @param array $types 任务类型列表
     * @param int $timeout 超时时间（秒），0表示不阻塞
     * @return array|null 返回任务数据，包含type字段
     * @throws Throwable
     */
    public function popMulti(array $types, int $timeout = 0): ?array
    {
        if (empty($types)) {
            return null;
        }

        $redis = $this->getRedis();
        $queueNames = [];
        foreach ($types as $type) {
            $queueNames[] = $this->getQueueName($type);
        }

        $data = null;
        $queueName = null;

        if ($timeout > 0) {
            // 阻塞式获取（BRPOP）
            $result = $redis->brPop($queueNames, $timeout);
            if ($result === false || empty($result)) {
                return null;
            }
            $queueName = $result[0];
            $data = $result[1];
        } else {
            // 非阻塞式获取，按顺序尝试每个队列
            foreach ($queueNames as $index => $name) {
                $data = $redis->rPop($name);
                if ($data !== false && $data !== null) {
                    $queueName = $name;
                    break;
                }
            }
            
            if ($data === false || $data === null || $queueName === null) {
                return null;
            }
        }

        // 从队列名称中提取类型
        $type = str_replace(self::QUEUE_PREFIX, '', $queueName);
        
        $task = json_decode($data, true);
        if (!is_array($task)) {
            return null;
        }
        
        // 确保包含type字段
        $task['type'] = $type;
        return $task;
    }

    /**
     * 获取所有队列类型
     * @return array
     */
    public function getAllTypes(): array
    {
        return [
            self::TYPE_ACTIVITY,
            self::TYPE_ACCEPT,
            self::TYPE_WITHHOLD,
            self::TYPE_WITHHOLD_RESPONSE,
            self::TYPE_WITHHOLD_STATUS_UPDATE,
            self::TYPE_INTERACTION,
            self::TYPE_EXPORT_ORDER,
        ];
    }

    /**
     * 获取队列长度
     * @param string $type 任务类型
     * @return int
     * @throws Throwable
     */
    public function length(string $type): int
    {
        $redis = $this->getRedis();
        $queueName = $this->getQueueName($type);
        return $redis->lLen($queueName);
    }

    /**
     * 清空队列
     * @param string $type 任务类型
     * @return bool
     * @throws Throwable
     */
    public function clear(string $type): bool
    {
        $redis = $this->getRedis();
        $queueName = $this->getQueueName($type);
        return $redis->del($queueName) > 0;
    }
}
