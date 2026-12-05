<?php

namespace app\common\service;

use Throwable;
use app\admin\model\Banner as BannerModel;
use app\admin\model\scoreMall\Goods as GoodsModel;
use app\admin\model\post\Post as PostModel;
use app\admin\model\merchant\Club as ClubModel;
use app\admin\model\game\Game as GameModel;
use app\admin\model\gameZone\GameZone as GameZoneModel;

/**
 * 轮播图服务类
 */
class BannerService
{
    /**
     * 获取轮播图列表
     * @param string $position 位置:home=首页轮播,product=商品轮播,game_zone=玩法专区轮播,team=组队轮播
     * @return array
     */
    public function getBannerList(string $position = ''): array
    {
        $where = [
            ['status', '=', 'enable'],
        ];

        if ($position) {
            $where[] = ['position', '=', $position];
        }

        $list = BannerModel::where($where)
            ->order('weigh desc,id desc')
            ->select();

        $result = [];
        foreach ($list as $item) {
            $linkValue = $item->link_value;
            $linkName = '';
            
            // 根据链接类型查询对应的名称
            if (!empty($linkValue) && in_array($item->link_type, ['product', 'post', 'merchant', 'game', 'game_zone'])) {
                try {
                    switch ($item->link_type) {
                        case 'product':
                            $goods = GoodsModel::where('id', $linkValue)->find();
                            $linkName = $goods ? $goods->name : '';
                            break;
                        case 'post':
                            $post = PostModel::where('id', $linkValue)->find();
                            $linkName = $post ? $post->title : '';
                            break;
                        case 'merchant':
                            $club = ClubModel::where('id', $linkValue)->find();
                            $linkName = $club ? $club->club_name : '';
                            break;
                        case 'game':
                            $game = GameModel::where('id', $linkValue)->find();
                            $linkName = $game ? $game->name : '';
                            break;
                        case 'game_zone':
                            $gameZone = GameZoneModel::where('id', $linkValue)->find();
                            $linkName = $gameZone ? $gameZone->title : '';
                            break;
                    }
                } catch (Throwable $e) {
                    // 查询失败时保持空值
                    $linkName = '';
                }
            }

            $result[] = [
                'id' => $item->id,
                'position' => $item->position,
                'title' => $item->title,
                'image' => $item->image,
                'content' => $item->content ?? '',
                'link_type' => $item->link_type,
                'link_value' => $linkValue,
                'link_name' => $linkName,
            ];
        }

        return $result;
    }

    /**
     * 获取轮播图详情
     * @param int $id 轮播图ID
     * @return array|null
     */
    public function getBannerDetail(int $id): ?array
    {
        $item = BannerModel::where('id', $id)
            ->where('status', 'enable')
            ->find();

        if (!$item) {
            return [];
        }

        $linkValue = $item->link_value;
        $linkName = '';
        
        // 根据链接类型查询对应的名称
        if (!empty($linkValue) && in_array($item->link_type, ['product', 'post', 'merchant', 'game', 'game_zone'])) {
            try {
                switch ($item->link_type) {
                    case 'product':
                        $goods = GoodsModel::where('id', $linkValue)->find();
                        $linkName = $goods ? $goods->name : '';
                        break;
                    case 'post':
                        $post = PostModel::where('id', $linkValue)->find();
                        $linkName = $post ? $post->title : '';
                        break;
                    case 'merchant':
                        $club = ClubModel::where('id', $linkValue)->find();
                        $linkName = $club ? $club->club_name : '';
                        break;
                    case 'game':
                        $game = GameModel::where('id', $linkValue)->find();
                        $linkName = $game ? $game->name : '';
                        break;
                    case 'game_zone':
                        $gameZone = GameZoneModel::where('id', $linkValue)->find();
                        $linkName = $gameZone ? $gameZone->title : '';
                        break;
                }
            } catch (Throwable $e) {
                // 查询失败时保持空值
                $linkName = '';
            }
        }

        return [
            'id' => $item->id,
            'position' => $item->position,
            'title' => $item->title,
            'image' => $item->image,
            'content' => $item->content ?? '',
            'link_type' => $item->link_type,
            'link_value' => $linkValue,
            'link_name' => $linkName,
        ];
    }
}
