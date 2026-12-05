<?php

namespace app\common\service;

use app\admin\model\merchant\Club as ClubModel;
use app\admin\model\merchant\Tag as MerchantTagModel;
use app\admin\model\merchant\TagRelation as TagRelationModel;
use app\admin\model\accompany\Accompany as AccompanyModel;
use app\admin\model\accompany\GameCard as GameCardModel;
use app\common\model\User;
use think\facade\Db;
use Throwable;

/**
 * 首页推荐位服务
 * 负责俱乐部(新店开业/首页俱乐部)、陪玩(热门陪玩)的标记与用户端聚合读取
 */
class HomeFeatureService
{
    /** 新店开业最多可选数量 */
    const MAX_NEW_STORE = 3;

    /** 首页俱乐部最多可选数量 */
    const MAX_HOME_CLUB = 4;

    /** 热门陪玩最多可选数量 */
    const MAX_HOT_ACCOMPANY = 3;

    /**
     * 切换俱乐部标记(新店开业/首页俱乐部)
     * @param int    $id    俱乐部ID
     * @param string $field is_new_store|is_home_club
     * @param int    $value 0=取消,1=开启
     * @throws Throwable
     */
    public function toggleClubFlag(int $id, string $field, int $value): void
    {
        if (!in_array($field, ['is_new_store', 'is_home_club'], true)) {
            throw new \Exception('标记字段错误');
        }
        $value = $value ? 1 : 0;
        $max   = $field === 'is_new_store' ? self::MAX_NEW_STORE : self::MAX_HOME_CLUB;
        $label = $field === 'is_new_store' ? '新店开业' : '首页俱乐部';

        Db::startTrans();
        try {
            /** @var ClubModel|null $row */
            $row = ClubModel::where('id', $id)
                ->where('account_type', 'main')
                ->lock(true)
                ->find();
            if (!$row) {
                throw new \Exception('俱乐部不存在');
            }

            if ($value === 1) {
                if ($row->status !== 'enable' || $row->audit_status !== 'pass') {
                    throw new \Exception('仅启用且审核通过的俱乐部可设置' . $label);
                }
                // 仅在由关变开时校验上限(避免重复开启误报)
                if ((int)$row->$field !== 1) {
                    $count = ClubModel::where('account_type', 'main')
                        ->where($field, 1)
                        ->where('id', '<>', $id)
                        ->lock(true)
                        ->count();
                    if ($count >= $max) {
                        throw new \Exception($label . '最多只能选择' . $max . '个');
                    }
                }
            }

            $row->$field = $value;
            $row->save();
            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 切换热门陪玩标记
     * @param int $id    陪玩ID
     * @param int $value 0=取消,1=开启
     * @throws Throwable
     */
    public function toggleAccompanyHot(int $id, int $value): void
    {
        $value = $value ? 1 : 0;

        Db::startTrans();
        try {
            /** @var AccompanyModel|null $row */
            $row = AccompanyModel::where('id', $id)->lock(true)->find();
            if (!$row) {
                throw new \Exception('陪玩不存在');
            }

            if ($value === 1) {
                if ($row->status !== 'enable' || $row->audit_status !== 'pass') {
                    throw new \Exception('仅启用且审核通过的陪玩可设为热门');
                }
                if ((int)$row->is_hot !== 1) {
                    $count = AccompanyModel::where('is_hot', 1)
                        ->where('id', '<>', $id)
                        ->lock(true)
                        ->count();
                    if ($count >= self::MAX_HOT_ACCOMPANY) {
                        throw new \Exception('热门陪玩最多只能选择' . self::MAX_HOT_ACCOMPANY . '个');
                    }
                }
            }

            $row->is_hot = $value;
            $row->save();
            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 获取首页推荐位聚合数据(用户端)
     * @return array{new_stores: array, home_clubs: array, hot_accompanies: array}
     */
    public function getHomeFeatured(): array
    {
        return [
            'new_stores'      => $this->getFeaturedClubs('is_new_store', self::MAX_NEW_STORE),
            'home_clubs'      => $this->getFeaturedClubs('is_home_club', self::MAX_HOME_CLUB),
            'hot_accompanies' => $this->getHotAccompanies(self::MAX_HOT_ACCOMPANY),
        ];
    }

    /**
     * 获取选中的俱乐部(按标记时间倒序)
     * @param string $field is_new_store|is_home_club
     * @param int    $limit 数量上限
     * @return array
     */
    private function getFeaturedClubs(string $field, int $limit): array
    {
        $list = ClubModel::where('account_type', 'main')
            ->where('audit_status', 'pass')
            ->where('status', 'enable')
            ->where($field, 1)
            ->order('updatetime', 'desc')
            ->order('id', 'desc')
            ->limit($limit)
            ->select();

        $result = [];
        foreach ($list as $item) {
            $result[] = [
                'id'               => $item->id,
                'club_name'        => $item->club_name,
                'logo'             => $item->logo,
                'intro'            => $item->intro,
                'description'      => $item->description,
                'praise_rate'      => floatval($item->praise_rate ?? 0),
                'experience_count' => intval($item->experience_count ?? 0),
                'tags'             => $this->getClubTags((int)$item->id),
            ];
        }

        return $result;
    }

    /**
     * 获取俱乐部标签
     * @param int $merchantId
     * @return array
     */
    private function getClubTags(int $merchantId): array
    {
        $tagIds = TagRelationModel::where('merchant_id', $merchantId)->column('tag_id');
        if (empty($tagIds)) {
            return [];
        }

        $tagList = MerchantTagModel::whereIn('id', $tagIds)
            ->where('status', 'enable')
            ->order('weigh', 'desc')
            ->select();

        $tags = [];
        foreach ($tagList as $tag) {
            $tags[] = [
                'id'   => $tag->id,
                'name' => $tag->name,
            ];
        }

        return $tags;
    }

    /**
     * 获取热门陪玩(按标记时间倒序)
     * @param int $limit 数量上限
     * @return array
     */
    private function getHotAccompanies(int $limit): array
    {
        $list = AccompanyModel::where('status', 'enable')
            ->where('audit_status', 'pass')
            ->where('is_hot', 1)
            ->order('update_time', 'desc')
            ->order('id', 'desc')
            ->limit($limit)
            ->select();

        $result = [];
        foreach ($list as $item) {
            $user = User::where('id', $item->user_id)->field('id,nickname,avatar')->find();
            $result[] = [
                'accompany_id' => $item->id,
                'user_id'      => $item->user_id,
                'nickname'     => $user->nickname ?? '',
                'avatar'       => $user->avatar ?? '',
                'rating'       => floatval($item->rating ?? 0),
                'order_count'  => intval($item->order_count ?? 0),
                'game_card'    => $this->getRepresentativeCard((int)$item->id),
            ];
        }

        return $result;
    }

    /**
     * 获取陪玩的代表性游戏名片(用于用户端跳转展示)
     * @param int $accompanyId
     * @return array|null
     */
    private function getRepresentativeCard(int $accompanyId): ?array
    {
        $card = GameCardModel::with(['game'])
            ->where('accompany_id', $accompanyId)
            ->where('status', 'enable')
            ->where('is_complete', 1)
            ->where('price_audit_status', 'in', ['none', 'pass'])
            ->order('is_priority', 'desc')
            ->order('id', 'desc')
            ->find();

        if (!$card) {
            return null;
        }

        return [
            'id'         => $card->id,
            'game_id'    => $card->game_id,
            'game_name'  => $card->game->name ?? '',
            'game_icon'  => $card->game->icon ?? '',
            'price'      => floatval($card->price),
            'rank_tag'   => $card->rank_tag ?? '',
            'intro'      => $card->intro ?? '',
            'home_image' => $card->home_image ?? '',
        ];
    }
}
