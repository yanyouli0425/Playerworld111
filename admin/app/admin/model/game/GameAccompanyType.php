<?php

namespace app\admin\model\game;

use think\Model;
use think\model\relation\BelongsTo;
use think\model\relation\HasMany;

/**
 * 游戏陪玩类型模型(娱乐陪/技术陪,各有一套表单配置)
 * @property int    $id           ID
 * @property int    $game_id      游戏ID
 * @property string $type_kind    类型:entertainment=娱乐陪,technical=技术陪
 * @property array  $form_config   申请表单配置(JSON)
 * @property int    $weigh        权重
 * @property string $status       状态:enable=启用,disable=禁用
 */
class GameAccompanyType extends Model
{
    protected $name = 'site_game_accompany_type';
    protected $autoWriteTimestamp = true;

    protected $json = ['form_config'];
    protected $jsonAssoc = true;

    /** 类型: 娱乐陪 */
    public const KIND_ENTERTAINMENT = 'entertainment';
    /** 类型: 技术陪 */
    public const KIND_TECHNICAL = 'technical';

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'game_id', 'id');
    }

    /** 关联等级列表 */
    public function levels(): HasMany
    {
        return $this->hasMany(GameAccompanyLevel::class, 'game_accompany_type_id', 'id')->order('weigh', 'desc');
    }
}
