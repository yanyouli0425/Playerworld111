<?php

namespace app\admin\service;

use app\admin\model\user\tag\TagWeight as UserTagWeight;
use app\admin\model\user\tag\Tag as UserTag;

/**
 * 用户标签权重服务类
 */
class UserTagWeightService
{
    /**
     * 获取用户标签列表
     * @param int   $userId 用户ID
     * @param array $where  额外查询条件
     * @return array
     */
    public function getUserTags(int $userId, array $where = []): array
    {
        $query = UserTagWeight::where('user_id', $userId)
            ->with(['tag'])
            ->order('total_weight desc,id desc');

        if (!empty($where)) {
            $query->where($where);
        }

        return $query->select()->toArray();
    }

    /**
     * 获取用户某个标签权重
     * @param int $userId 用户ID
     * @param int $tagId  标签ID
     * @return UserTagWeight|null
     */
    public function getUserTagWeight(int $userId, int $tagId): ?UserTagWeight
    {
        return UserTagWeight::where([
            'user_id' => $userId,
            'tag_id'  => $tagId,
        ])->with(['tag'])->find();
    }

    /**
     * 获取用户Top标签
     * @param int $userId 用户ID
     * @param int $limit  数量
     * @return array
     */
    public function getTopTags(int $userId, int $limit = 10): array
    {
        return UserTagWeight::where('user_id', $userId)
            ->with(['tag'])
            ->order('total_weight desc')
            ->limit($limit)
            ->select()
            ->toArray();
    }

    /**
     * 手动调整权重（管理员操作）
     * @param int $userId 用户ID
     * @param int $tagId  标签ID
     * @param int $weight 新权重值
     * @return bool
     */
    public function adjustWeight(int $userId, int $tagId, int $weight): bool
    {
        $tagWeight = UserTagWeight::where([
            'user_id' => $userId,
            'tag_id'  => $tagId,
        ])->find();

        if ($tagWeight) {
            $tagWeight->total_weight = $weight;
            return $tagWeight->save();
        } else {
            $tagWeight = new UserTagWeight();
            return $tagWeight->save([
                'user_id'      => $userId,
                'tag_id'       => $tagId,
                'total_weight' => $weight,
                'trigger_count' => 0,
            ]);
        }
    }

    /**
     * 重置标签权重
     * @param int $userId 用户ID
     * @param int $tagId  标签ID
     * @return bool
     */
    public function resetTag(int $userId, int $tagId): bool
    {
        $tagWeight = UserTagWeight::where([
            'user_id' => $userId,
            'tag_id'  => $tagId,
        ])->find();

        if ($tagWeight) {
            return $tagWeight->delete();
        }

        return true;
    }
}
