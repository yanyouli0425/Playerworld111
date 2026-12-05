<?php

namespace app\admin\service;

use Throwable;
use app\admin\model\UserBehaviorType;
use app\admin\model\UserBehaviorTagMapping;
use app\admin\model\user\tag\TagWeight as UserTagWeight;
use app\admin\model\UserBehaviorLog;
use app\admin\service\BehaviorTagMappingService;
use app\admin\model\post\Post as PostModel;
use app\admin\model\accompany\GameCard as GameCardModel;
use app\admin\model\gameZone\GameZone as GameZoneModel;

/**
 * 用户行为服务类（核心）
 */
class UserBehaviorService
{
    protected BehaviorTagMappingService $mappingService;

    public function __construct()
    {
        $this->mappingService = new BehaviorTagMappingService();
    }

    /**
     * 记录用户行为（核心方法，无code码依赖）
     * @param int   $userId        用户ID
     * @param int   $behaviorTypeId 行为类型ID（固化10大核心行为）
     * @param array $behaviorData   行为数据（含content_type/content_id/keyword等）
     * @param bool  $log           是否记录日志
     * @return array 触发的标签信息
     * @throws Throwable
     */
    public function recordBehavior(int $userId, int $behaviorTypeId, array $behaviorData = [], bool $log = false): array
    {
        // 获取行为类型（校验状态和是否存在）
        $behaviorType = UserBehaviorType::where('id', $behaviorTypeId)
            ->where('status', 'enable')
            ->find();

        if (!$behaviorType) {
            return [];
        }

        // 校验并补全行为数据（根据 content_type/content_id 查询并验证）
        $behaviorData = $this->validateAndEnrichBehaviorData($behaviorData);
        if ($behaviorData === []) {
            return [];
        }
        // 获取该行为的所有映射规则
        $mappings = $this->mappingService->getMappingsByBehavior($behaviorTypeId);

        $triggeredTags = [];
        $addCounts     = [];
        $addWeights    = [];

        // 计算倍数（核心行为×2）
        $multiplier = $behaviorType->is_core ? 2 : 1;

        // 遍历映射规则，检查条件匹配
        foreach ($mappings as $mapping) {
            // 检查条件是否匹配
            if ($this->mappingService->checkCondition($behaviorData, $mapping)) {
                // 计算本次触发值：次数=base_count×倍数，权重=base_weight×倍数
                $addCount = $mapping['base_count'] * $multiplier;
                $addWeight = $mapping['base_weight'] * $multiplier;

                // 检查累计次数上限
                if ($mapping['max_count'] > 0) {
                    $currentWeight = \app\admin\model\user\tag\TagWeight::where([
                        'user_id' => $userId,
                        'tag_id'  => $mapping['tag_id'],
                    ])->find();
                    $currentCount = $currentWeight ? $currentWeight->trigger_count : 0;
                    if ($currentCount + $addCount > $mapping['max_count']) {
                        continue; // 超过上限，跳过
                    }
                }

                // 更新用户标签权重（带事务+行锁，应用全局规则）
                \app\admin\model\user\tag\TagWeight::updateWeight(
                    $userId,
                    $mapping['tag_id'],
                    $addCount,
                    $addWeight
                );

                $triggeredTags[] = $mapping['tag_id'];
                $addCounts[$mapping['tag_id']] = $addCount;
                $addWeights[$mapping['tag_id']] = $addWeight;
            }
        }

        // 记录行为日志（可选）
        if ($log && !empty($triggeredTags)) {
            try {
                $this->saveBehaviorLog(
                    $userId,
                    $behaviorTypeId,
                    $behaviorData,
                    $triggeredTags,
                    $addCounts,
                    $addWeights
                );
            } catch (Throwable $e) {
                // 日志记录失败不影响主流程
            }
        }

        return [
            'tag_ids' => $triggeredTags,
            'add_counts' => $addCounts,
            'add_weights' => $addWeights,
        ];
    }

    /**
     * 保存行为日志
     * @param int   $userId        用户ID
     * @param int   $behaviorTypeId 行为类型ID
     * @param array $behaviorData   行为数据（含content_type/content_id）
     * @param array $tagIds         标签ID列表
     * @param array $addCounts      本次新增次数({tag_id:count})
     * @param array $addWeights     本次新增权重({tag_id:weight})
     * @return bool
     */
    protected function saveBehaviorLog(
        int $userId,
        int $behaviorTypeId,
        array $behaviorData,
        array $tagIds,
        array $addCounts,
        array $addWeights
    ): bool {
        $log = new UserBehaviorLog();
        return $log->save([
            'user_id'          => $userId,
            'behavior_type_id' => $behaviorTypeId,
            'content_type'     => $behaviorData['content_type'] ?? 0,
            'content_id'       => $behaviorData['content_id'] ?? 0,
            'tag_ids'          => $tagIds,
            'add_counts'       => $addCounts,
            'add_weights'      => $addWeights,
        ]);
    }

    /**
     * 校验并补全行为数据
     * - 根据 content_type 与 content_id 查询对应内容，校验有效性
     * - 陪玩（content_type=2）补充 game_type/type_id 等用于条件匹配的字段
     * @param array $behaviorData
     * @return array 若校验失败返回空数组
     */
    protected function validateAndEnrichBehaviorData(array $behaviorData): array
    {
        $contentType = (int)($behaviorData['content_type'] ?? 0);
        $contentId   = (int)($behaviorData['content_id'] ?? 0);

        $data = [
            'content_type' => $contentType,
            'content_id'   => $contentId,
            'keyword'      => (string)($behaviorData['keyword'] ?? ''),
            'platform'     => (string)($behaviorData['platform'] ?? ''),
        ];

        if ($contentType === 0 || $contentId === 0) {
            return $data + $behaviorData;
        }

        switch ($contentType) {
            case 1:
                $post = PostModel::where('id', $contentId)
                    ->where('status', 'enable')
                    ->find();
                if (!$post) {
                    return [];
                }
                $data['module']  = 'forum';
                $data['title']   = (string)$post->title;
                $data['user_id'] = (int)$post->user_id;
                $data['content'] = (string)$post->content;
                $data['text']    = trim($data['title'] . ' ' . $data['content']);
                return $data;
            case 2:
                $card = GameCardModel::with(['gameAuth'])
                    ->where('id', $contentId)
                    ->where('status', 'enable')
                    ->find();
                if (!$card) {
                    return [];
                }
                $typeId = $card->gameAuth->type_id ?? 0;
                if ($typeId > 0) {
                    $data['type_id']   = (int)$typeId;
                    $data['game_type'] = (string)$typeId;
                }
                $data['module']  = 'play';
                $data['game_id'] = (int)$card->game_id;
                $data['content'] = (string)$card->intro;
                $data['text']    = trim($data['content']);
                return $data;
            case 3:
                $zone = GameZoneModel::where('id', $contentId)
                    ->where('status', 'enable')
                    ->find();
                if (!$zone) {
                    return [];
                }
                $data['module']      = 'game_zone';
                $data['game_id']     = (int)$zone->game_id;
                $data['category_id'] = (int)$zone->category_id;
                $data['merchant_id'] = (int)$zone->merchant_id;
                $data['title']       = (string)$zone->title;
                $data['content']     = (string)strip_tags((string)$zone->detail ?: (string)$zone->description);
                $data['text']        = trim($data['title'] . ' ' . $data['content']);
                return $data;
            default:
                return $data + $behaviorData;
        }
    }
}
