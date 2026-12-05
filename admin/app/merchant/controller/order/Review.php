<?php

namespace app\merchant\controller\order;

use Throwable;
use app\merchant\controller\Backend;
use app\admin\model\accompany\Review as ReviewModel;

/**
 * 评价管理（商家端，订单管理下）
 */
class Review extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var ReviewModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['content'];

    protected array|string $defaultSortField = 'id,desc';
    protected array $withJoinTable = ['order', 'user', 'accompanyUser', 'gameZone'];

    protected array $relationVisibleFieldList = [
        'order' => ['id', 'order_no'],
        'user' => ['id', 'nickname', 'mobile'],
        'accompanyUser' => ['id', 'nickname', 'mobile'],
        'gameZone' => ['id', 'title'],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new ReviewModel();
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
        $merchantId = (int)$this->auth->id;

        // 只查询当前俱乐部的评价
        $where[] = ['order.merchant_id', '=', $merchantId];
        $where[] = [$alias['ba_site_accompany_review'].'.audit_status', '!=', 'pending'];
        $res = $this->model
            ->field($this->indexField)
            ->withJoin($this->withJoinTable, $this->withJoinType)
            ->alias($alias)
            ->where($where)
            ->order($order)
            ->paginate($limit);

        $items = $res->items();
        foreach ($items as $row) {
            if (intval($row->is_anonymous ?? 0) === 1) {
                if ($row->user) {
                    $row->user->nickname = '匿名用户';
                    $row->user->avatar = '/static/images/avatar1.png';
                }
            }
        }
        $this->success('', [
            'list'   => $res->items(),
            'total'  => $res->total(),
            'remark' => get_route_remark(),
        ]);
    }

    /**
     * 列表（只显示当前俱乐部相关的评价；无审核操作）
     * @throws Throwable
     */
    // public function index(): void
    // {
    //     if ($this->request->param('select')) {
    //         $this->select();
    //     }

    //     // 先获取主表别名，再进行 queryBuilder
    //     // 这里的 $alias 是在 initialize 中可能被设置的，或者在 queryBuilder 内部生成的
    //     // 为了确保 $orderSort 中的字段带有正确的别名，我们需要在 queryBuilder 之前处理
        
    //     // 实际上 queryBuilder 会处理排序字段。
    //     // 如果 $defaultSortField 包含别名，queryBuilder 会直接使用。
    //     // 问题在于，ThinkPHP 的 alias 方法是在 model 上调用的，而 queryBuilder 生成的 orderSort 字符串直接传给了 order 方法。
    //     // 如果我们在 queryBuilder 之前没有给 model 设置 alias，那么 defaultSortField 中的别名可能无法被识别，或者 queryBuilder 内部逻辑有误。
        
    //     // 更稳妥的方式：
    //     // 1. 获取表名
    //     $tableName = $this->model->getTable();
    //     // 2. 定义别名（为了避免特殊字符问题，通常不带前缀，或者在 queryBuilder 返回后处理）
    //     $reviewAlias = 'review'; 
        
    //     // 我们尝试在 index 方法内部手动构建排序，而不完全依赖 defaultSortField 的自动处理，
    //     // 或者，我们修改 defaultSortField 为不带别名的，然后在 order 方法中指定别名。
        
    //     // 但这里我们使用了 $this->queryBuilder()，它会返回 $orderSort。
    //     // 如果 $this->request->param('sort') 为空，它会使用 $this->defaultSortField。
        
    //     // 让我们先看看 queryBuilder 的返回值。
    //     list($where, $alias, $limit, $orderSort) = $this->queryBuilder();

    //     $merchantId = (int)$this->auth->id;

    //     // 主表别名：queryBuilder 可能会根据关联关系自动生成别名，或者我们可以强制指定。
    //     // 在 Backend.php 中，queryBuilder 会处理 withJoinTable。
    //     // 如果我们手动 alias，需要确保与 queryBuilder 中的一致，或者覆盖它。
        
    //     // 这里我们手动指定别名，并在 order 中使用它。
    //     $reviewAlias = 'site_accompany_review'; // 默认情况下，如果没有 alias，ThinkPHP 使用表名作为别名吗？不一定。
        
    //     // 修正：在 queryBuilder 之前，无法确定 alias。
    //     // 但我们可以看到 $alias 数组返回了什么。
        
    //     // 无论如何，最直接的修复方法是：
    //     // 在 model 查询时显式调用 alias($reviewAlias)，并确保 $orderSort 中的字段使用了这个别名。
        
    //     // 如果 $orderSort 是 "site_accompany_review.id desc"，那么我们必须 alias('site_accompany_review')。
    //     // 但表名本身就是 site_accompany_review（带前缀 ba_site_accompany_review，如果不带前缀...）
        
    //     // 让我们使用一个简单的别名 'review'，并替换 defaultSortField。
        
    //     $reviewAlias = 'review';
        
    //     // 重新构建 orderSort，如果它包含默认的表名，替换为我们的别名
    //     if (is_string($orderSort) && strpos($orderSort, 'site_accompany_review.') !== false) {
    //         $orderSort = str_replace('site_accompany_review.', $reviewAlias . '.', $orderSort);
    //     }

    //     // 联表：订单与玩法专区，用于筛选商家
    //     $query = $this->model
    //         ->alias($reviewAlias)
    //         ->with(['user', 'accompanyUser', 'gameZone', 'reviewTags.tag'])
    //         ->leftJoin('site_accompany_order o', 'o.id = ' . $reviewAlias . '.order_id')
    //         ->leftJoin('site_game_zone gz', 'gz.id = ' . $reviewAlias . '.zone_id');

    //     // 只包含与当前商家相关的评价：
    //     $query->where(function ($q) use ($reviewAlias, $merchantId) {
    //         $q->where(function ($q1) use ($reviewAlias, $merchantId) {
    //             $q1->where($reviewAlias . '.review_type', 'accompany')
    //                ->where('o.merchant_id', $merchantId);
    //         })->whereOr(function ($q2) use ($reviewAlias, $merchantId) {
    //             $q2->where($reviewAlias . '.review_type', 'game_zone')
    //                ->where('gz.merchant_id', $merchantId);
    //         });
    //     });

    //     // 其他查询条件
    //     if (!empty($where)) {
    //         // 注意：$where 中的字段可能也需要处理别名，如果它们是自动生成的且不带别名。
    //         // queryBuilder 返回的 $where 通常是数组，包含字段名。
    //         // 如果字段名没有别名，可能会有歧义。
    //         // 这里我们假设 Backend 的 queryBuilder 处理得当，或者我们遍历 $where 添加别名。
    //         // 简单起见，我们先不处理 $where 的别名，看看是否报错。
    //         // 如果报错 ambiguous column，我们需要遍历 $where 给字段加上 $reviewAlias . '.'
            
    //         // 为了安全，我们可以尝试处理 $where
    //         $newWhere = [];
    //         foreach ($where as $k => $v) {
    //             if (is_array($v) && count($v) === 3) {
    //                 $field = $v[0];
    //                 if (strpos($field, '.') === false) {
    //                     $v[0] = $reviewAlias . '.' . $field;
    //                 }
    //             }
    //             $newWhere[] = $v;
    //         }
    //         $query->where($newWhere);
    //     }

    //     $res = $query->order($orderSort)->paginate($limit);

    //     $items = $res->items();
    //     foreach ($items as $row) {
    //         if (intval($row->is_anonymous ?? 0) === 1) {
    //             if ($row->user) {
    //                 $row->user->nickname = '匿名用户';
    //                 $row->user->avatar = '/static/images/avatar1.png';
    //             }
    //         }
    //     }

    //     $this->success('', [
    //         'list'   => $items,
    //         'total'  => $res->total(),
    //         'remark' => get_route_remark(),
    //     ]);
    // }
}
