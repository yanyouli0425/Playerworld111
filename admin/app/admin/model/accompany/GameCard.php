<?php

namespace app\admin\model\accompany;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 游戏名片模型
 * @property int    $id                  ID
 * @property int    $accompany_id        陪玩ID
 * @property int    $user_id            用户ID
 * @property int    $game_id            游戏ID
 * @property int    $type_id            陪玩类型ID(关联site_accompany_type)
 * @property int    $level_id           陪玩等级ID(关联game_accompany_level)
 * @property float  $price              接单价格(每小时,元)
 * @property string $rank_tag           段位标签
 * @property string $intro              名片介绍
 * @property string $home_image         游戏主页图片(文件URL)
 * @property string $voice_intro        语音介绍(文件URL)
 * @property int    $voice_intro_duration 语音介绍时长(秒)
 * @property string $home_photos        主页照片(JSON数组,最多三张)
 * @property string $price_audit_status 价格审核状态:none=无需审核,pending=待审核,pass=审核通过,reject=审核拒绝
 * @property string $price_audit_remark 价格审核备注
 * @property int    $price_audit_time   价格审核时间
 * @property string $status             状态:enable=启用,disable=禁用
 * @property int    $is_complete        信息是否完善:0=未完善,1=已完善
 * @property int    $is_priority        是否优先展示:0=否,1=是
 */
class GameCard extends Model
{
    protected $name = 'site_game_card';
    protected $autoWriteTimestamp = true;

    // JSON字段自动转换
    protected $json = ['home_photos'];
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
     * 关联陪玩类型（全局陪玩类型表）
     * @return BelongsTo
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(Type::class, 'type_id', 'id');
    }

    /**
     * 关联陪玩等级(游戏下的具体等级)
     * @return BelongsTo
     */
    public function level(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\game\GameAccompanyLevel::class, 'level_id', 'id');
    }

    /**
     * 关联游戏认证
     * @return BelongsTo
     */
    public function gameAuth(): BelongsTo
    {
        return $this->belongsTo(GameAuth::class, 'game_id', 'game_id')
            ->whereColumn('accompany_id', 'site_game_card.accompany_id');
    }
}
