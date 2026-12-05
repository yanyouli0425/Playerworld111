<?php

namespace app\admin\model\accompany;

use think\Model;
use think\model\relation\BelongsTo;
use think\model\relation\HasMany;

/**
 * 用户评价陪玩模型
 * @property int    $id                ID
 * @property string $review_type       评价类型:accompany=陪玩评价,game_zone=玩法专区评价
 * @property int    $zone_id           玩法专区ID(review_type=game_zone时有效)
 * @property int    $user_id           用户ID(评价者)
 * @property int    $accompany_id      陪玩ID(被评价者)
 * @property int    $accompany_user_id 陪玩用户ID(被评价者的用户ID,便于关联显示昵称)
 * @property int    $order_id          订单ID(可选,关联订单)
 * @property float  $rating            评分(1-5分)
 * @property string $content           评价内容
 * @property array  $images            图片(JSON数组,最多三张)
 * @property string $audit_status      审核状态:pending=待审核,pass=审核通过,reject=审核拒绝
 * @property string $audit_remark      审核备注
 * @property int    $audit_time        审核时间
 * @property int    $is_anonymous      是否匿名:0=否,1=是
 * @property string $status            状态:enable=启用,disable=禁用
 */
class Review extends Model
{
    protected $name = 'site_accompany_review';
    protected $autoWriteTimestamp = true;

    // JSON字段自动转换
    protected $json = ['images'];
    protected $jsonAssoc = true;

    /**
     * 关联订单
     * @return BelongsTo
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    /**
     * 关联用户(评价者)
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'user_id', 'id');
    }

    /**
     * 关联陪玩用户(被评价者)
     * @return BelongsTo
     */
    public function accompanyUser(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'accompany_user_id', 'id');
    }

    /**
     * 关联陪玩
     * @return BelongsTo
     */
    public function accompany(): BelongsTo
    {
        return $this->belongsTo(Accompany::class, 'accompany_id', 'id');
    }

    /**
     * 关联评价标签
     * @return HasMany
     */
    public function reviewTags(): HasMany
    {
        return $this->hasMany(ReviewTagRelation::class, 'review_id', 'id');
    }

    /**
     * 关联玩法专区（review_type=game_zone时有效）
     * @return BelongsTo
     */
    public function gameZone(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\gameZone\GameZone::class, 'zone_id', 'id');
    }
}
