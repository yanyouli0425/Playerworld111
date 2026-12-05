<?php

namespace app\admin\controller\user;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\user\tag\TagWeight as UserTagWeightModel;
use app\admin\model\user\tag\Tag as UserTagModel;
use app\admin\model\UserBehaviorLog;

/**
 * 标签统计管理
 */
class TagStat extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var UserTagModel
     */
    protected object $model;

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new UserTagModel();
    }

    /**
     * 标签使用统计
     * @throws Throwable
     */
    public function index(): void
    {
        // 获取所有标签的统计信息
        $tags = $this->model->where('status', 'enable')
            ->field('id,name')
            ->select()
            ->toArray();

        foreach ($tags as &$tag) {
            $tagId = $tag['id'];
            
            // 用户数量
            $userCount = UserTagWeightModel::where('tag_id', $tagId)->count();
            
            // 平均权重
            $avgWeight = UserTagWeightModel::where('tag_id', $tagId)->avg('total_weight') ?: 0;
            
            // 总权重
            $totalWeight = UserTagWeightModel::where('tag_id', $tagId)->sum('total_weight') ?: 0;
            
            // 平均次数
            $avgCount = UserTagWeightModel::where('tag_id', $tagId)->avg('trigger_count') ?: 0;

            $tag['user_count'] = $userCount;
            $tag['avg_weight'] = round($avgWeight, 2);
            $tag['total_weight'] = round($totalWeight, 2);
            $tag['avg_count'] = round($avgCount, 2);
        }

        $this->success('', [
            'list' => $tags,
            'total' => count($tags),
            'remark' => get_route_remark(),
        ]);
    }
}
