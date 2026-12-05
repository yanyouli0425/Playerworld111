<?php

namespace app\admin\model\accompany;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 游戏认证模型
 * @property int    $id            ID
 * @property int    $accompany_id 陪玩ID
 * @property int    $user_id      用户ID
 * @property int    $game_id      游戏ID
 * @property int    $type_id      陪玩类型ID
 * @property int    $level_id     陪玩等级ID(关联game_accompany_level)
 * @property string $skill_intro  技能介绍
 * @property string $form_data    表单数据(JSON格式)
 * @property string $audit_status 审核状态:pending=待审核,pass=审核通过,reject=审核拒绝
 * @property string $audit_remark 审核备注
 * @property int    $audit_time   审核时间
 */
class GameAuth extends Model
{
    protected $name = 'site_game_auth';
    protected $autoWriteTimestamp = true;

    // JSON字段自动转换
    protected $json = ['form_data'];
    protected $jsonAssoc = true;

    /**
     * 关联陪玩
     * @return BelongsTo
     */
    public function accompany(): BelongsTo
    {
        return $this->belongsTo(Accompany::class, 'accompany_id', 'id');
    }

    /**
     * 关联用户
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'user_id', 'id');
    }

    /**
     * 关联游戏
     * @return BelongsTo
     */
    public function game(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\game\Game::class, 'game_id', 'id');
    }

    /**
     * 关联陪玩类型
     * @return BelongsTo
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(Type::class, 'type_id', 'id');
    }

    /**
     * 关联陪玩等级(游戏下娱乐陪/技术陪的等级)
     * @return BelongsTo
     */
    public function level(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\game\GameAccompanyLevel::class, 'level_id', 'id');
    }
}
