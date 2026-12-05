<?php

namespace app\common\service;

use app\admin\model\HotSearch;
use think\facade\Db;

/**
 * 热门搜索服务类
 */
class HotSearchService
{
    /**
     * 记录搜索关键词
     * @param string $type 搜索类型:post=帖子,accompany=陪玩
     * @param string $keyword 搜索关键词
     * @return void
     */
    public function recordSearch(string $type, string $keyword): void
    {
        if (empty($keyword) || !in_array($type, ['post', 'accompany'])) {
            return;
        }

        // 去除首尾空格，限制长度
        $keyword = trim($keyword);
        if (mb_strlen($keyword) > 100) {
            $keyword = mb_substr($keyword, 0, 100);
        }

        if (empty($keyword)) {
            return;
        }

        $now = time();

        // 使用 INSERT ... ON DUPLICATE KEY UPDATE 解决并发问题
        // 这是原子操作，可以避免并发情况下的竞态条件
        // 如果记录不存在则插入，如果存在则更新搜索次数和最后搜索时间
        // 使用 AS new_row 别名语法，兼容 MySQL 8.0.20+
        // 使用事务包装，符合项目规范
        Db::startTrans();
        try {
            $sql = "INSERT INTO `ba_site_hot_search` (`type`, `keyword`, `search_count`, `last_search_time`, `audit_status`, `status`, `create_time`, `update_time`)
                    VALUES (?, ?, 1, ?, 'pending', 'enable', ?, ?)
                    AS new_row
                    ON DUPLICATE KEY UPDATE 
                        `ba_site_hot_search`.`search_count` = `ba_site_hot_search`.`search_count` + 1,
                        `ba_site_hot_search`.`last_search_time` = new_row.`last_search_time`,
                        `ba_site_hot_search`.`update_time` = new_row.`update_time`";
            
            Db::execute($sql, [$type, $keyword, $now, $now, $now]);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            // 记录失败不影响搜索功能，只记录日志
            \think\facade\Log::error('记录热门搜索关键词失败：' . $e->getMessage());
        }
    }

    /**
     * 获取热门搜索列表
     * @param string $type 搜索类型:post=帖子,accompany=陪玩,空值=查询全部
     * @param int $limit 数量限制
     * @param string $timeRange 时间范围:today=今日,week=本周,month=本月,all=全部
     * @return array
     */
    public function getHotSearchList(string $type = '', int $limit = 10, string $timeRange = 'all'): array
    {
        $where = [
            ['audit_status', '=', 'pass'], // 只显示审核通过的
            ['status', '=', 'enable'],
        ];

        // 如果指定了类型，添加类型筛选
        if (!empty($type) && in_array($type, ['post', 'accompany'])) {
            $where[] = ['type', '=', $type];
        }

        // 时间范围筛选
        if ($timeRange !== 'all') {
            $now = time();
            switch ($timeRange) {
                case 'today':
                    $startTime = strtotime(date('Y-m-d 00:00:00'));
                    $where[] = ['last_search_time', '>=', $startTime];
                    break;
                case 'week':
                    $startTime = strtotime('-7 days');
                    $where[] = ['last_search_time', '>=', $startTime];
                    break;
                case 'month':
                    $startTime = strtotime('-30 days');
                    $where[] = ['last_search_time', '>=', $startTime];
                    break;
            }
        }

        $list = HotSearch::where($where)
            ->order('weigh', 'desc')
            ->order('search_count', 'desc')
            ->order('last_search_time', 'desc')
            ->limit($limit)
            ->select();

        $result = [];
        foreach ($list as $item) {
            $result[] = [
                'id' => $item->id,
                'type' => $item->type,
                'keyword' => $item->keyword,
                'search_count' => $item->search_count,
                'last_search_time' => $item->last_search_time ? date('Y-m-d H:i:s', $item->last_search_time) : '',
            ];
        }

        return $result;
    }
}
