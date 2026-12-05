<?php

namespace app\admin\model;

use think\Model;

/**
 * 固化10大核心行为类型模型（无code码）
 * @property int    $id          行为类型ID
 * @property string $name        行为名称(固化10大核心)
 * @property string $module      所属模块:forum=论坛,play=陪玩,game_zone=玩法专区,common=通用
 * @property int    $is_core     是否核心行为:1=是(×2倍数),0=否
 * @property string $status      状态:enable=启用,disable=禁用
 */
class UserBehaviorType extends Model
{
    public const TYPE_VIEW_POST = 1;
    public const TYPE_PUBLISH_POST = 2;
    public const TYPE_LIKE_POST = 3;
    public const TYPE_COLLECT_POST = 4;
    public const TYPE_FOLLOW_USER = 5;
    public const TYPE_VIEW_ACCOMPANY = 6;
    public const TYPE_ORDER_ACCOMPANY = 7;
    public const TYPE_SEARCH_CONTENT = 8;
    public const TYPE_VIEW_GAME_ZONE = 9;
    public const TYPE_ORDER_GAME_ZONE = 10;

    protected $name = 'site_user_behavior_type';
    protected $autoWriteTimestamp = true;

    /**
     * 关联：行为-标签映射配置
     */
    public function mappings()
    {
        return $this->hasMany(UserBehaviorTagMapping::class, 'behavior_type_id');
    }

    /**
     * 关联：用户行为日志
     */
    public function behaviorLogs()
    {
        return $this->hasMany(UserBehaviorLog::class, 'behavior_type_id');
    }
}
