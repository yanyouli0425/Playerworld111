<?php

namespace app\common\model;

use think\Model;

/**
 * 扣单符合条件的陪玩关联模型
 * @property int    $id          ID
 * @property int    $withhold_id 扣单ID
 * @property string $kind        扣单类型:accompany=陪玩扣单,game_zone=玩法扣单(玩法版 accompany_id 为陪玩 id,记录俱乐部 active 成员的陪玩)
 * @property int    $accompany_id 陪玩ID
 * @property int    $create_time 创建时间
 */
class WithholdQualifiedAccompany extends Model
{
    protected $name = 'site_withhold_qualified_accompany';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'create_time';
    protected $updateTime = false; // 不需要更新时间
}
