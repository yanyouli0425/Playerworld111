<?php

namespace app\admin\model;

use think\Model;
use think\model\relation\BelongsTo;
use app\common\model\User;

/**
 * 用户行为打标日志模型（仅后台可见,无code码）
 * @property int    $id               日志ID
 * @property int    $user_id          用户ID
 * @property int    $behavior_type_id 行为ID
 * @property int    $content_type     关联内容类型:1=帖子,2=陪玩,3=玩法专区
 * @property int    $content_id       关联内容ID
 * @property array  $tag_ids          触发标签ID列表
 * @property array  $add_counts       本次新增次数({tag_id:count})
 * @property array  $add_weights      本次新增权重({tag_id:weight})
 */
class UserBehaviorLog extends Model
{
    protected $name = 'site_user_behavior_log';
    protected $autoWriteTimestamp = 'create_time';
    protected $updateTime         = false;

    /**
     * 关联：用户
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * 关联：行为类型
     */
    public function behaviorType(): BelongsTo
    {
        return $this->belongsTo(UserBehaviorType::class, 'behavior_type_id');
    }

    /**
     * 获取标签ID列表（JSON转数组）
     */
    public function getTagIdsAttr($value)
    {
        if (empty($value)) {
            return [];
        }
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode($value, true);
        return $decoded !== null ? $decoded : [];
    }

    /**
     * 设置标签ID列表（数组转JSON）
     */
    public function setTagIdsAttr($value)
    {
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        return $value;
    }

    /**
     * 获取新增次数（JSON转数组）
     */
    public function getAddCountsAttr($value)
    {
        if (empty($value)) {
            return [];
        }
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode($value, true);
        return $decoded !== null ? $decoded : [];
    }

    /**
     * 设置新增次数（数组转JSON）
     */
    public function setAddCountsAttr($value)
    {
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        return $value;
    }

    /**
     * 获取新增权重（JSON转数组）
     */
    public function getAddWeightsAttr($value)
    {
        if (empty($value)) {
            return [];
        }
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode($value, true);
        return $decoded !== null ? $decoded : [];
    }

    /**
     * 设置新增权重（数组转JSON）
     */
    public function setAddWeightsAttr($value)
    {
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        return $value;
    }
}
