<?php

namespace app\admin\service;

use app\admin\model\UserBehaviorTagMapping;

/**
 * 行为-标签映射配置服务类
 */
class BehaviorTagMappingService
{
    /**
     * 根据行为类型获取映射规则
     * @param int $behaviorTypeId 行为类型ID
     * @return array
     */
    public function getMappingsByBehavior(int $behaviorTypeId): array
    {
        return UserBehaviorTagMapping::where('behavior_type_id', $behaviorTypeId)
            ->where('status', 'enable')
            ->order('id asc')
            ->select()
            ->toArray();
    }

    /**
     * 检查条件是否匹配
     * @param array $behaviorData 行为数据
     * @param array $mapping      映射规则
     * @return bool
     */
    public function checkCondition(array $behaviorData, array $mapping): bool
    {
        $conditionType = (int)($mapping['condition_type'] ?? 0);
        $conditionConfig = $mapping['condition_config'] ?? [];

        if ($conditionType === 0 || empty($conditionConfig)) {
            return true;
        }

        if (isset($conditionConfig['module'])) {
            if (($behaviorData['module'] ?? '') !== (string)$conditionConfig['module']) {
                return false;
            }
        }

        if (isset($conditionConfig['content_type'])) {
            if ((int)($behaviorData['content_type'] ?? 0) !== (int)$conditionConfig['content_type']) {
                return false;
            }
        }

        if (isset($conditionConfig['type_id'])) {
            if ((int)($behaviorData['type_id'] ?? 0) !== (int)$conditionConfig['type_id']) {
                return false;
            }
        }

        return match ($conditionType) {
            1 => $this->checkGameTypeCondition($behaviorData, $conditionConfig),
            2 => $this->checkKeywordCondition($behaviorData, $conditionConfig),
            default => true,
        };
    }

    /**
     * 检查游戏类型条件（condition_type=1）
     * @param array $behaviorData   行为数据
     * @param array $conditionConfig 条件配置（含game_type/platform等）
     * @return bool
     */
    protected function checkGameTypeCondition(array $behaviorData, array $conditionConfig): bool
    {
        if (isset($conditionConfig['type_id'])) {
            if ((int)($behaviorData['type_id'] ?? 0) !== (int)$conditionConfig['type_id']) {
                return false;
            }
        } elseif (isset($conditionConfig['game_type'])) {
            if (($behaviorData['game_type'] ?? '') !== (string)$conditionConfig['game_type']) {
                return false;
            }
        }

        if (isset($conditionConfig['platform'])) {
            $platform = $behaviorData['platform'] ?? '';
            if ($platform !== $conditionConfig['platform']) {
                return false;
            }
        }

        return true;
    }

    /**
     * 检查关键词条件（condition_type=2，模糊匹配）
     * @param array $behaviorData   行为数据
     * @param array $conditionConfig 条件配置（含keywords数组）
     * @return bool
     */
    protected function checkKeywordCondition(array $behaviorData, array $conditionConfig): bool
    {
        $keywords = $conditionConfig['keywords'] ?? [];
        $searchField = $conditionConfig['field'] ?? 'text';
        $searchText = (string)($behaviorData[$searchField] ?? '');
        if (empty($keywords) || empty($searchText)) {
            return false;
        }

        $mode = strtolower((string)($conditionConfig['mode'] ?? 'any'));
        $haystack = mb_strtolower($searchText);
        $needles = array_map(fn($k) => mb_strtolower((string)$k), (array)$keywords);

        if ($mode === 'all') {
            foreach ($needles as $kw) {
                if ($kw === '') {
                    continue;
                }
                if (mb_strpos($haystack, $kw) === false) {
                    return false;
                }
            }
            return true;
        } else {
            foreach ($needles as $kw) {
                if ($kw === '') {
                    continue;
                }
                if (mb_strpos($haystack, $kw) !== false) {
                    return true;
                }
            }
        }

        return false;
    }
}
