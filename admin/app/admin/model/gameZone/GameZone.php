<?php

namespace app\admin\model\gameZone;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 玩法专区模型
 * @property int    $id              ID
 * @property int    $merchant_id     商家ID
 * @property int    $category_id     分类ID
 * @property string $image           封面图片
 * @property string $title           标题
 * @property string $description     描述
 * @property string $images          轮播图(JSON数组)
 * @property int    $game_category_id 游戏分类ID
 * @property int    $game_id         关联游戏ID
 * @property float  $price            价格
 * @property int    $accompany_count 所需陪玩数量(N)=下单时必须勾选的人数, 1=单陪玩玩法
 * @property string $detail          玩法详情(富文本)
 * @property string $merchant_status 上架状态
 * @property string $audit_status    审核状态
 * @property string $audit_remark    审核备注
 * @property int    $audit_time      审核时间
 * @property int    $is_admin_top    后台是否置顶
 * @property int    $is_merchant_top 商家是否置顶
 * @property int    $is_priority     是否优先展示
 * @property int    $view_count      浏览次数
 * @property int    $order_count     下单次数
 * @property string $status          状态
 */
class GameZone extends Model
{
    protected $name = 'site_game_zone';
    protected $autoWriteTimestamp = true;

    protected $append = [
        'images_array',
    ];

    /**
     * 关联：玩法专区分类
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    /**
     * 关联：商家
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\merchant\Club::class, 'merchant_id', 'id');
    }

    /**
     * 关联：游戏分类
     */
    public function gameCategory(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\game\Category::class, 'game_category_id', 'id');
    }

    /**
     * 关联：游戏
     */
    public function game(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\game\Game::class, 'game_id', 'id');
    }

    /**
     * 获取轮播图（JSON转数组）
     */
    public function getImagesAttr($value): array
    {
        if (empty($value)) {
            return [];
        }
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode($value, true);
        return $decoded !== null ? $decoded : [];
    }

    /**
     * 设置轮播图（数组转JSON）
     */
    public function setImagesAttr($value): string
    {
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        if (is_string($value) && !empty($value)) {
            json_decode($value);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $value;
            }
        }
        return '';
    }

    /**
     * 获取轮播图数组（追加属性）
     */
    public function getImagesArrayAttr($value, $row): array
    {
        return $this->getImagesAttr($row['images'] ?? '');
    }
}
