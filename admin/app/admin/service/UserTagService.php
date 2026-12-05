<?php

namespace app\admin\service;

use app\admin\model\user\tag\Tag as UserTag;
use app\admin\model\user\tag\TagWeight as UserTagWeight;

/**
 * 用户标签服务类
 */
class UserTagService
{
    /**
     * 获取标签列表
     * @param string $status 状态
     * @return array
     */
    public function getTags(string $status = 'enable'): array
    {
        $where = [];
        if ($status) {
            $where[] = ['status', '=', $status];
        }

        return UserTag::where($where)
            ->order('weigh desc,id desc')
            ->select()
            ->toArray();
    }

    /**
     * 创建标签
     * @param array $data 标签数据
     * @return UserTag
     */
    public function createTag(array $data): UserTag
    {
        $tag = new UserTag();
        $tag->save($data);
        return $tag;
    }

    /**
     * 更新标签
     * @param int   $id   标签ID
     * @param array $data 标签数据
     * @return bool
     */
    public function updateTag(int $id, array $data): bool
    {
        $tag = UserTag::find($id);
        if (!$tag) {
            return false;
        }
        return $tag->save($data);
    }

    /**
     * 删除标签（检查关联）
     * @param int $id 标签ID
     * @return bool
     */
    public function deleteTag(int $id): bool
    {
        $tag = UserTag::find($id);
        if (!$tag) {
            return false;
        }

        // 检查是否有关联的用户标签权重
        $count = UserTagWeight::where('tag_id', $id)->count();
        if ($count > 0) {
            throw new \Exception('该标签已有关联数据，无法删除');
        }

        return $tag->delete();
    }

    /**
     * 获取标签使用统计
     * @param int $tagId 标签ID
     * @return array
     */
    public function getTagStatistics(int $tagId): array
    {
        $userCount = UserTagWeight::where('tag_id', $tagId)->count();
        $avgWeight = UserTagWeight::where('tag_id', $tagId)->avg('total_weight') ?: 0;
        $totalWeight = UserTagWeight::where('tag_id', $tagId)->sum('total_weight') ?: 0;
        $avgCount = UserTagWeight::where('tag_id', $tagId)->avg('trigger_count') ?: 0;

        return [
            'user_count'   => $userCount,
            'avg_weight'   => round($avgWeight, 2),
            'total_weight' => round($totalWeight, 2),
            'avg_count'    => round($avgCount, 2),
        ];
    }
}
