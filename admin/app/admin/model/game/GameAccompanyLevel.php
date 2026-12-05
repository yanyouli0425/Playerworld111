<?php

namespace app\admin\model\game;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 游戏陪玩等级模型(各类型下的等级及接单价格区间)
 * @property int    $id                        ID
 * @property int    $game_accompany_type_id   游戏陪玩类型ID
 * @property string $level_code                等级编码:normal/star 或 level1/level2/level3/star
 * @property string $level_name                等级名称
 * @property float  $min_price                最低接单价格(元)
 * @property float  $max_price                最高接单价格(元)
 * @property int    $weigh                    权重(排序)
 */
class GameAccompanyLevel extends Model
{
    protected $name = 'site_game_accompany_level';
    protected $autoWriteTimestamp = true;

    public function gameAccompanyType(): BelongsTo
    {
        return $this->belongsTo(GameAccompanyType::class, 'game_accompany_type_id', 'id');
    }
}
