<?php

namespace app\admin\model\game;

use think\Model;
use think\model\relation\BelongsTo;
use think\model\relation\HasMany;
use think\facade\Db;

/**
 * 游戏模型
 * @property int    $id           ID
 * @property int    $category_id  分类ID
 * @property string $name         游戏名称
 * @property string $icon         游戏图标
 * @property string $price_unit   价格单位:hour=小时,round=局数
 * @property int    $is_hot       是否热门:0=否,1=是
 * @property string $status       状态:enable=启用,disable=禁用
 * @property int    $weigh        权重(排序)
 * 注：min_price、max_price、form_config 已移除，价格与表单配置见 game_accompany_type / game_accompany_level
 */
class Game extends Model
{
    protected $name = 'site_game';
    protected $autoWriteTimestamp = true;

    /**
     * 删除前钩子：删除与该游戏相关的陪玩游戏认证、游戏名片等，并将关联表的 game_id 置 0
     * @param $model
     * @return void
     */
    protected static function onBeforeDelete($model): void
    {
        $gameId = (int) $model->id;
        if ($gameId <= 0) {
            return;
        }
        try {
            // 1. 删除游戏陪玩类型及等级
            $typeIds = Db::name('site_game_accompany_type')->where('game_id', $gameId)->column('id');
            if ($typeIds) {
                Db::name('site_game_accompany_level')->whereIn('game_accompany_type_id', $typeIds)->delete();
                Db::name('site_game_accompany_type')->where('game_id', $gameId)->delete();
            }
            // 2. 删除陪玩游戏认证（site_game_auth）
            Db::name('site_game_auth')->where('game_id', $gameId)->delete();
            // 3. 删除陪玩游戏名片（site_game_card）
            Db::name('site_game_card')->where('game_id', $gameId)->delete();
            // 4. 下架与该游戏相关的玩法专区，避免继续在前端展示或被下单
            Db::name('site_game_zone')
                ->where('game_id', $gameId)
                ->update([
                    'status' => 'disable',
                    'merchant_status' => 'offline',
                ]);
        } catch (\Throwable $e) {
            \think\facade\Log::error('删除游戏时清理关联数据失败：' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 插入后自动设置权重
     * @param $model
     * @return void
     */
    protected static function onAfterInsert($model): void
    {
        $pk = $model->getPk();
        $model->where($pk, $model[$pk])->update(['weigh' => $model[$pk]]);
    }

    /**
     * 关联游戏分类（一对一）
     * @return BelongsTo
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    /**
     * 关联游戏陪玩类型（娱乐陪/技术陪，各含等级与表单配置）
     * @return HasMany
     */
    public function gameAccompanyTypes(): HasMany
    {
        return $this->hasMany(GameAccompanyType::class, 'game_id', 'id')->with(['levels'])->order('weigh', 'desc');
    }
}
