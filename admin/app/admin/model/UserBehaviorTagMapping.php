<?php

namespace app\admin\model;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 行为-标签核心映射配置模型（无code码）
 * @property int    $id               映射ID
 * @property int    $behavior_type_id 关联行为ID
 * @property int    $tag_id           关联标签ID
 * @property int    $condition_type   条件类型:0=无,1=游戏类型,2=关键词
 * @property array  $condition_config 条件配置(仅对应条件类型,后台自动转换)
 * @property int    $base_count       单次触发基础次数
 * @property int    $base_weight      单次触发基础权重
 * @property int    $max_count        该规则累计次数上限(0=无上限)
 * @property string $status           状态:enable=启用,disable=禁用
 */
class UserBehaviorTagMapping extends Model
{
    protected $name = 'site_user_behavior_tag_mapping';
    protected $autoWriteTimestamp = true;

    /**
     * 关联：行为类型
     */
    public function behaviorType(): BelongsTo
    {
        return $this->belongsTo(UserBehaviorType::class, 'behavior_type_id');
    }

    /**
     * 关联：标签
     */
    public function tag(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\user\tag\Tag::class, 'tag_id');
    }

    /**
     * 获取条件配置（JSON转数组）
     */
    public function getConditionConfigAttr($value)
    {
        if (empty($value)) {
            return [];
        }
        // 如果已经是数组，直接返回
        if (is_array($value)) {
            return $value;
        }
        // 尝试解析JSON
        $decoded = json_decode($value, true);
        return $decoded !== null ? $decoded : $value;
    }

    /**
     * 设置条件配置（数组转JSON）
     */
    public function setConditionConfigAttr($value): string
    {
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        // 如果是JSON字符串，验证格式
        if (is_string($value) && !empty($value)) {
            json_decode($value);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $value;
            }
        }
        return '';
    }

}
