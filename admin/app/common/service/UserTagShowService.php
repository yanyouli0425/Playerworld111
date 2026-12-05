<?php

namespace app\common\service;

use app\admin\model\UserTagWeightRule;
use app\admin\model\user\tag\TagWeight as UserTagWeight;
use app\admin\service\ContentCateTagService;

/**
 * 用户标签匹配/个性化内容查询服务类
 */
class UserTagShowService
{
    protected ContentCateTagService $contentCateTagService;

    public function __construct()
    {
        $this->contentCateTagService = new ContentCateTagService();
    }

    /**
     * 获取用户有效标签（过滤掉次数/权重低于全局阈值的标签）
     * @param int $userId 用户ID
     * @return array 有效标签列表（tag_id/total_weight/trigger_count）
     */
    public function getUserEffectiveTags(int $userId): array
    {
        // 获取全局权重规则
        $rule = UserTagWeightRule::find(1);
        $minEffectCount = $rule ? (int)$rule->min_effect_count : 2;
        $minEffectWeight = $rule ? (int)$rule->min_effect_weight : 10;

        // 查询用户标签，过滤掉低于阈值的
        $tags = UserTagWeight::where('user_id', $userId)
            ->where('trigger_count', '>=', $minEffectCount)
            ->where('total_weight', '>=', $minEffectWeight)
            ->order('total_weight desc')
            ->select()
            ->toArray();

        return $tags;
    }

    /**
     * 获取个性化内容列表（根据用户标签匹配）
     * @param int $userId       用户ID
     * @param int $content_type 内容类型：1=帖子/2=陪玩/3=玩法专区
     * @param int $page         页码
     * @param int $limit        每页数量
     * @return array 内容列表
     */
    public function getList(int $userId, int $content_type, int $page = 1, int $limit = 20): array
    {
        // 1. 获取用户有效标签
        $userTags = $this->getUserEffectiveTags($userId);

        // 2. 无有效标签 → 直接返回项目原有热门内容列表（兜底，避免空页面）
        if (empty($userTags)) {
            return $this->getHotContentList($content_type, $page, $limit);
        }

        // 3. 有有效标签 → 按tag_id匹配「内容最终标签集」，计算匹配度
        $tagIds = array_column($userTags, 'tag_id');
        $tagWeights = [];
        foreach ($userTags as $tag) {
            $tagWeights[$tag['tag_id']] = $tag['total_weight'];
        }

        // 获取所有内容的标签匹配度
        $contentScores = $this->calculateContentScores($content_type, $tagIds, $tagWeights);

        // 4. 按匹配度从高到低排序内容
        arsort($contentScores);

        // 5. 根据排序后的内容ID，调用项目原有内容服务查询内容列表
        $contentIds = array_keys($contentScores);
        if (empty($contentIds)) {
            return $this->getHotContentList($content_type, $page, $limit);
        }

        // 分页
        $offset = ($page - 1) * $limit;
        $pagedIds = array_slice($contentIds, $offset, $limit);

        return $this->getContentListByIds($content_type, $pagedIds);
    }

    /**
     * 计算内容标签匹配度（用户标签权重 × 内容匹配权重）
     * @param int   $content_type 内容类型
     * @param array $tagIds        用户标签ID列表
     * @param array $tagWeights    用户标签权重（tag_id => weight）
     * @return array 内容匹配度（content_id => score）
     */
    protected function calculateContentScores(int $content_type, array $tagIds, array $tagWeights): array
    {
        $contentScores = [];

        // 获取所有该类型的内容ID（简化版，实际可优化为批量查询）
        $contents = $this->getAllContentIds($content_type);

        foreach ($contents as $contentId) {
            // 获取该内容的最终标签集
            $contentTags = $this->contentCateTagService->getContentFinalTags($content_type, $contentId);

            if (empty($contentTags)) {
                continue; // 无标签配置，跳过
            }

            // 计算匹配度：用户标签权重 × 内容匹配权重
            $score = 0;
            foreach ($contentTags as $contentTag) {
                $contentTagId = $contentTag['tag_id'];
                if (in_array($contentTagId, $tagIds)) {
                    $userWeight = $tagWeights[$contentTagId] ?? 0;
                    $matchWeight = $contentTag['match_weight'] ?? 1;
                    $score += $userWeight * $matchWeight;
                }
            }

            if ($score > 0) {
                $contentScores[$contentId] = $score;
            }
        }

        return $contentScores;
    }

    /**
     * 获取所有内容ID（简化版，实际可优化）
     * @param int $content_type 内容类型
     * @return array 内容ID列表
     */
    protected function getAllContentIds(int $content_type): array
    {
        try {
            switch ($content_type) {
                case 1: // 帖子
                    return \think\facade\Db::name('site_post')
                        ->where('status', 'normal')
                        ->column('id');
                
                case 2: // 陪玩
                    return \think\facade\Db::name('site_accompany')
                        ->where('status', 'normal')
                        ->column('id');
                
                case 3: // 玩法专区
                    return \think\facade\Db::name('site_game_zone')
                        ->where('status', 'normal')
                        ->column('id');
                
                default:
                    return [];
            }
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * 根据内容ID列表获取内容详情（调用项目原有内容服务）
     * @param int   $content_type 内容类型
     * @param array $contentIds    内容ID列表
     * @return array 内容列表
     */
    protected function getContentListByIds(int $content_type, array $contentIds): array
    {
        if (empty($contentIds)) {
            return [];
        }

        // 这里应该调用项目原有的内容服务，返回格式与原有接口一致
        // 示例：根据content_type调用不同的Service
        switch ($content_type) {
            case 1: // 帖子
                // return PostService::getListByIds($contentIds);
                break;
            case 2: // 陪玩
                // return AccompanyService::getListByIds($contentIds);
                break;
            case 3: // 玩法专区
                // return GameZoneService::getListByIds($contentIds);
                break;
        }

        return [];
    }

    /**
     * 获取热门内容列表（兜底方案）
     * @param int $content_type 内容类型
     * @param int $page         页码
     * @param int $limit        每页数量
     * @return array 内容列表
     */
    protected function getHotContentList(int $content_type, int $page, int $limit): array
    {
        // 这里应该调用项目原有的热门内容接口
        // 示例：根据content_type调用不同的Service获取热门列表
        switch ($content_type) {
            case 1: // 帖子
                // return PostService::getHotList($page, $limit);
                break;
            case 2: // 陪玩
                // return AccompanyService::getHotList($page, $limit);
                break;
            case 3: // 玩法专区
                // return GameZoneService::getHotList($page, $limit);
                break;
        }

        return [];
    }
}
