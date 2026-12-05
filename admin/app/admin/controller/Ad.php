<?php

namespace app\admin\controller;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\Ad as AdModel;
use app\admin\model\scoreMall\Goods as GoodsModel;
use app\admin\model\post\Post as PostModel;
use app\admin\model\merchant\Club as ClubModel;
use app\admin\model\game\Game as GameModel;
use app\admin\model\gameZone\GameZone as GameZoneModel;

/**
 * 广告管理
 */
class Ad extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var AdModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['title'];

    protected array|string $defaultSortField = 'weigh,desc';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new AdModel();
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

    /**
     * 添加
     * @throws Throwable
     */
    public function add(): void
    {
        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            $data = $this->excludeFields($data);

            // 富文本字段不过滤HTML
            $data['content'] = $this->request->post('content', '', null);

            try {
                $result = $this->model->save($data);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
            }

            if ($result !== false) {
                $this->success(__('Added successfully'));
            } else {
                $this->error(__('No rows were added'));
            }
        }

        $this->error(__('Parameter error'));
    }

    /**
     * 编辑
     * @throws Throwable
     */
    public function edit(): void
    {
        $pk  = $this->model->getPk();
        $id  = $this->request->param($pk);
        $row = $this->model->find($id);
        if (!$row) {
            $this->error(__('Record not found'));
        }

        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            $data = $this->excludeFields($data);

            // 富文本字段不过滤HTML
            $data['content'] = $this->request->post('content', '', null);

            try {
                $result = $row->save($data);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
            }

            if ($result !== false) {
                $this->success(__('Update successful'));
            } else {
                $this->error(__('No rows were updated'));
            }
        }

        $this->success('', ['row' => $row]);
    }
}
