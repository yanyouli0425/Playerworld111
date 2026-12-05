<?php

namespace app\common\model;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 扣单陪玩响应模型
 * @property int    $id                  ID
 * @property int    $withhold_id         扣单ID
 * @property string $kind                扣单类型:accompany=陪玩扣单,game_zone=玩法扣单
 * @property int    $accompany_id       陪玩ID
 * @property int    $accompany_user_id  陪玩用户ID
 * @property int    $game_card_id       游戏名片ID(用于回推时显示陪玩信息;玩法扣单可为0)
 * @property string $status             状态:responded=已响应,selected=已选择,closed=已关闭
 * @property int    $is_selected        是否被买家选中:0=否,1=是
 * @property int    $selected_at        被选中时间(0=未选中)
 * @property int    $respond_time        响应时间
 */
class WithholdResponse extends Model
{
    protected $name = 'site_withhold_response';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    /**
     * 关联扣单
     * @return BelongsTo
     */
    public function withhold(): BelongsTo
    {
        return $this->belongsTo(WithholdOrder::class, 'withhold_id', 'id');
    }

    /**
     * 关联陪玩
     * @return BelongsTo
     */
    public function accompany(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\accompany\Accompany::class, 'accompany_id', 'id');
    }

    /**
     * 关联陪玩用户
     * @return BelongsTo
     */
    public function accompanyUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accompany_user_id', 'id');
    }

    /**
     * 关联游戏名片
     * @return BelongsTo
     */
    public function gameCard(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\accompany\GameCard::class, 'game_card_id', 'id');
    }
}
