<?php

namespace app\admin\model;

use think\Model;

/**
 * 用户标签全局权重规则模型（单条记录，固定ID=1）
 * @property int   $id                 固定ID=1(单条全局规则,无需新增)
 * @property float $time_decay_rate    日衰减率(0.9-1,越小衰减越快)
 * @property int   $max_total_weight   单标签权重上限
 * @property int   $min_effect_count   标签有效最小次数(低于不参与匹配)
 * @property int   $min_effect_weight   标签有效最小权重(低于不参与匹配)
 */
class UserTagWeightRule extends Model
{
    protected $name = 'site_user_tag_weight_rule';
    protected $autoWriteTimestamp = 'update_time';
    protected $createTime = false;
    protected $pk = 'id';
}
