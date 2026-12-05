<?php

namespace app\merchant\controller\game;

use Throwable;
use app\merchant\controller\Backend;
use app\admin\model\game\Game as GameModel;

/**
 * 游戏管理（商家端，只读，用于remoteSelect）
 */
class Game extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var GameModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['name'];

    protected array|string $defaultSortField = 'weigh,desc';

    protected array $withJoinTable = ['category'];

    protected array $relationVisibleFieldList = [
        'category' => ['id', 'name'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new GameModel();
    }

    /**
     * 查看（用于remoteSelect）
     * @throws Throwable
     */
    public function index(): void
    {
        if ($this->request->param('select')) {
            $this->select();
        }

        list($where, $alias, $limit, $order) = $this->queryBuilder();
        
        // 获取主表别名
        $modelTable = strtolower($this->model->getTable());
        $mainTableAlias = $alias[$modelTable] . '.';
        
        // 支持按游戏分类筛选（用于remoteSelect联动）
        $gameCategoryId = $this->request->param('game_category_id', 0);
        $initValue = $this->request->param('initValue', 0);
        
        // 修复initValue的where条件，确保使用表别名（避免JOIN查询时的字段歧义）
        // queryBuilder已经添加了initValue条件，但字段名可能没有表别名
        foreach ($where as $key => $condition) {
            if (is_array($condition) && count($condition) >= 3) {
                $field = $condition[0];
                $operator = $condition[1];
                $value = $condition[2];
                
                // 如果是initValue相关的条件，且字段名没有表别名，则加上
                if ($value == $initValue && !str_contains($field, '.')) {
                    $where[$key] = [$mainTableAlias . $field, $operator, $value];
                    break;
                }
            }
        }
        
        if ($gameCategoryId > 0) {
            // 如果同时有 game_category_id 和 initValue，使用 OR 条件确保 initValue 的游戏总是被包含
            if ($initValue > 0) {
                // 移除之前queryBuilder添加的initValue条件（已经修复过别名了）
                $initValueRemoved = false;
                foreach ($where as $key => $condition) {
                    if (is_array($condition) && count($condition) >= 3) {
                        $field = $condition[0];
                        $value = $condition[2];
                        // 找到initValue条件（已经修复过别名，所以字段名包含表别名）
                        if ($value == $initValue && str_contains($field, $mainTableAlias . 'id')) {
                            unset($where[$key]);
                            $initValueRemoved = true;
                            break;
                        }
                    }
                }
                $where = array_values($where); // 重新索引数组
                
                // 使用闭包函数构建 OR 条件
                $where[] = function ($query) use ($mainTableAlias, $gameCategoryId, $initValue) {
                    $query->where($mainTableAlias . 'category_id', '=', intval($gameCategoryId))
                          ->whereOr($mainTableAlias . 'id', '=', intval($initValue));
                };
            } else {
                $where[] = [$mainTableAlias . 'category_id', '=', intval($gameCategoryId)];
            }
        }
        
        $res = $this->model
            ->field($this->indexField)
            ->withJoin($this->withJoinTable, $this->withJoinType)
            ->alias($alias)
            ->where($where)
            ->order($order)
            ->visible($this->relationVisibleFieldList)
            ->paginate($limit);

        $this->success('', [
            'list'   => $res->items(),
            'total'  => $res->total(),
            'remark' => get_route_remark(),
        ]);
    }
}
