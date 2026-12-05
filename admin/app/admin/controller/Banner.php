<?php

namespace app\admin\controller;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\Banner as BannerModel;
use app\admin\model\scoreMall\Goods as GoodsModel;
use app\admin\model\post\Post as PostModel;
use app\admin\model\merchant\Club as ClubModel;
use app\admin\model\game\Game as GameModel;
use app\admin\model\gameZone\GameZone as GameZoneModel;

/**
 * 轮播图管理
 */
class Banner extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var BannerModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['title'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new BannerModel();
    }

    /**
     * 查看
     * @throws Throwable
     */
    public function index(): void
    {
        if ($this->request->param('select')) {
            $this->select();
        }

        list($where, $alias, $limit, $order) = $this->queryBuilder();
        $res = $this->model
            ->field($this->indexField)
            ->withJoin($this->withJoinTable, $this->withJoinType)
            ->alias($alias)
            ->where($where)
            ->order($order)
            ->paginate($limit);

        // 格式化 link_value，显示关联名称
        $list = [];
        foreach ($res->items() as $item) {
            $row = $item->toArray();
            $linkType = $row['link_type'] ?? '';
            $linkValue = $row['link_value'] ?? '';

            // 根据链接类型查询对应的名称
            if (!empty($linkValue) && in_array($linkType, ['product', 'post', 'merchant', 'game', 'game_zone'])) {
                $name = '';
                try {
                    switch ($linkType) {
                        case 'product':
                            $goods = GoodsModel::where('id', $linkValue)->find();
                            $name = $goods ? $goods->name : '';
                            break;
                        case 'post':
                            $post = PostModel::where('id', $linkValue)->find();
                            $name = $post ? $post->title : '';
                            break;
                        case 'merchant':
                            $club = ClubModel::where('id', $linkValue)->find();
                            $name = $club ? $club->club_name : '';
                            break;
                        case 'game':
                            $game = GameModel::where('id', $linkValue)->find();
                            $name = $game ? $game->name : '';
                            break;
                        case 'game_zone':
                            $gameZone = GameZoneModel::where('id', $linkValue)->find();
                            $name = $gameZone ? $gameZone->title : '';
                            break;
                    }
                } catch (Throwable $e) {
                    // 查询失败时保持原值
                    $name = '';
                }

                // 如果查询到名称，则显示名称，否则显示ID
                if (!empty($name)) {
                    $row['link_value'] = $name;
                }
            }

            $list[] = $row;
        }

        $this->success('', [
            'list'   => $list,
            'total'  => $res->total(),
            'remark' => get_route_remark(),
        ]);
    }
}
