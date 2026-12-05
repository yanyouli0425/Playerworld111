<?php

namespace app\common\model;

use app\common\model\WithholdResponse;
use think\Model;
use think\model\relation\BelongsTo;
use think\model\relation\HasMany;

/**
 * 扣单模型
 * @property int    $id                          ID
 * @property int    $user_id                     用户ID(下单用户)
 * @property string $kind                        扣单类型:accompany=陪玩扣单,game_zone=玩法扣单
 * @property int    $zone_id                     玩法专区ID(kind=game_zone 必填)
 * @property int    $merchant_id                 商家(俱乐部)ID(kind=game_zone 必填)
 * @property int    $accompany_club_id           扇出俱乐部ID(kind=game_zone)
 * @property int    $accompany_count_required    需选择陪玩数量(kind=game_zone 必填)
 * @property int    $game_id                     游戏ID
 * @property string $gender_requirement          性别要求:none=不限,male=男,female=女
 * @property int    $type_id                     陪玩类型ID
 * @property int    $level_id                    陪玩等级ID(关联site_game_accompany_level,0=不限)
 * @property float  $min_price                   最低单价(元)
 * @property float  $max_price                   最高单价(元)
 * @property string $price_unit                  价格单位:hour=小时,round=局数
 * @property float  $duration                    服务时长(小时数或局数)
 * @property string $requirement                 其他要求(备注)
 * @property string $status                      状态:active=进行中,closed=已关闭,ordered=已下单
 * @property int    $order_id                    关联订单ID(如果选择了陪玩下单)
 * @property int    $close_time                  关闭时间
 * @property int    $order_time                  下单时间
 */
class WithholdOrder extends Model
{
    protected $name = 'site_withhold_order';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    /**
     * 关联用户
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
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
     * 关联玩法专区(kind=game_zone 时有效)
     * @return BelongsTo
     */
    public function gameZone(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\gameZone\GameZone::class, 'zone_id', 'id');
    }

    /**
     * 关联俱乐部(kind=game_zone 时有效,merchant_id 即俱乐部 id)
     * @return BelongsTo
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\merchant\Club::class, 'merchant_id', 'id');
    }

    /**
     * 关联陪玩类型
     * @return BelongsTo
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\accompany\Type::class, 'type_id', 'id');
    }

    /**
     * 关联陪玩等级(可选,kind=accompany 时有效)
     * @return BelongsTo
     */
    public function level(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\game\GameAccompanyLevel::class, 'level_id', 'id');
    }

    /**
     * 关联订单
     * @return BelongsTo
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\accompany\Order::class, 'order_id', 'id');
    }

    /**
     * 关联扣单响应列表
     * @return HasMany
     */
    public function responses(): HasMany
    {
        return $this->hasMany(WithholdResponse::class, 'withhold_id', 'id');
    }
}
