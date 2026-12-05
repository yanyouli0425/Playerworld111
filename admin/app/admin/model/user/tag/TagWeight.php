<?php

namespace app\admin\model\user\tag;

use Throwable;
use think\Model;
use think\Exception;
use think\model\relation\BelongsTo;
use app\common\model\User;

/**
 * 用户标签数量+权重核心存储模型
 * 1. 更新标签权重时，请开启事务并使用行锁
 * 2. 参考 UserMoneyLog 的并发处理方式
 * @property int    $id                 权重ID
 * @property int    $user_id            关联用户ID
 * @property int    $tag_id             关联标签ID
 * @property int    $trigger_count     标签累计触发次数(数量维度)
 * @property int    $total_weight      标签累计权重值(权重维度)
 * @property int    $last_trigger_time 最后触发时间
 */
class TagWeight extends Model
{
    protected $name = 'site_user_tag_weight';
    protected $autoWriteTimestamp = true;

    /**
     * 关联：用户
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * 关联：标签
     */
    public function tag(): BelongsTo
    {
        return $this->belongsTo(Tag::class, 'tag_id');
    }

    /**
     * 更新用户标签权重（带事务和行锁，应用全局权重规则）
     * @param int $userId        用户ID
     * @param int $tagId         标签ID
     * @param int $addCount      增加的次数
     * @param int $addWeight     增加的权重值
     * @return bool
     * @throws Throwable
     */
    public static function updateWeight(int $userId, int $tagId, int $addCount, int $addWeight): bool
    {
        $model = new self();
        $model->startTrans();
        try {
            // 使用行锁查询
            $tagWeight = $model->where([
                'user_id' => $userId,
                'tag_id'  => $tagId,
            ])->lock(true)->find();

            // 获取全局权重规则
            $rule = \app\admin\model\UserTagWeightRule::find(1);
            $maxTotalWeight = $rule ? (int)$rule->max_total_weight : 200;

            $now = time();
            if ($tagWeight) {
                // 更新现有记录
                $newTotalWeight = $tagWeight->total_weight + $addWeight;
                // 应用权重上限规则
                if ($newTotalWeight > $maxTotalWeight) {
                    $newTotalWeight = $maxTotalWeight;
                }
                $tagWeight->trigger_count = $tagWeight->trigger_count + $addCount;
                $tagWeight->total_weight = $newTotalWeight;
                $tagWeight->last_trigger_time = $now;
                $result = $tagWeight->save();
            } else {
                // 创建新记录
                $newTotalWeight = $addWeight > $maxTotalWeight ? $maxTotalWeight : $addWeight;
                $result = $model->save([
                    'user_id'         => $userId,
                    'tag_id'          => $tagId,
                    'trigger_count'   => $addCount,
                    'total_weight'    => $newTotalWeight,
                    'last_trigger_time' => $now,
                ]);
            }
            $model->commit();
            return $result !== false;
        } catch (Throwable $e) {
            $model->rollback();
            throw $e;
        }
    }
}
