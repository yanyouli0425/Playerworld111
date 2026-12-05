<?php

namespace app\admin\controller\game;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\game\Game as GameModel;
use app\admin\model\game\GameAccompanyType;
use app\admin\model\game\GameAccompanyLevel;

/**
 * 游戏管理（含娱乐陪/技术陪配置及等级价格区间）
 */
class Game extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var GameModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time', 'accompany_types'];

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
            $accompanyTypes = $data['accompany_types'] ?? null;
            $data = $this->excludeFields($data);
            if ($this->dataLimit && $this->dataLimitFieldAutoFill) {
                $data[$this->dataLimitField] = $this->auth->id;
            }

            $result = false;
            $this->model->startTrans();
            try {
                if ($this->modelValidate) {
                    $validate = str_replace("\\model\\", "\\validate\\", get_class($this->model));
                    if (class_exists($validate)) {
                        $validate = new $validate();
                        if ($this->modelSceneValidate) {
                            $validate->scene('add');
                        }
                        $validate->check($data);
                    }
                }
                $result = $this->model->save($data);
                if ($result !== false) {
                    $this->saveGameAccompanyTypes($this->model->id, $accompanyTypes, 0.0, 0.0);
                }
                $this->model->commit();
            } catch (Throwable $e) {
                $this->model->rollback();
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
        $id  = (int)$this->request->param($pk);
        $row = $this->model->with(['gameAccompanyTypes' => fn($q) => $q->with('levels')->order('weigh', 'desc')])->find($id);
        if (!$row) {
            $this->error(__('Record not found'));
        }

        $dataLimitAdminIds = $this->getDataLimitAdminIds();
        if ($dataLimitAdminIds && !in_array($row[$this->dataLimitField], $dataLimitAdminIds)) {
            $this->error(__('You have no permission'));
        }

        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }
            $accompanyTypes = $data['accompany_types'] ?? null;
            $data = $this->excludeFields($data);

            $result = false;
            $this->model->startTrans();
            try {
                if ($this->modelValidate) {
                    $validate = str_replace("\\model\\", "\\validate\\", get_class($this->model));
                    if (class_exists($validate)) {
                        $validate = new $validate();
                        if ($this->modelSceneValidate) {
                            $validate->scene('edit');
                        }
                        $data[$pk] = $row[$pk];
                        $validate->check($data);
                    }
                }
                $result = $row->save($data);
                if ($result !== false && $id > 0) {
                    $this->saveGameAccompanyTypes($id, $accompanyTypes, null, null);
                }
                $this->model->commit();
            } catch (Throwable $e) {
                $this->model->rollback();
                $this->error($e->getMessage());
            }
            if ($result !== false) {
                $this->success(__('Update successful'));
            } else {
                $this->error(__('No rows updated'));
            }
        }

        // 转为数组并包含关联，便于前端编辑回显娱乐陪/技术陪配置
        $this->success('', [
            'row' => $row->toArray(),
        ]);
    }

    /**
     * 保存游戏陪玩类型及等级（娱乐陪/技术陪的表单配置与等级价格）
     * @param int         $gameId    游戏ID
     * @param array|null  $types     前端提交的 accompany_types，每项含 type_kind, form_config, levels
     * @param float|null  $defaultMin 新增时默认最低价（未传 types 时用）
     * @param float|null  $defaultMax 新增时默认最高价
     */
    protected function saveGameAccompanyTypes(int $gameId, ?array $types, ?float $defaultMin = null, ?float $defaultMax = null): void
    {
        $entertainmentLevels = [
            ['level_code' => 'normal', 'level_name' => '普通', 'weigh' => 2],
            ['level_code' => 'star', 'level_name' => '明星级', 'weigh' => 1],
        ];
        $technicalLevels = [
            ['level_code' => 'level1', 'level_name' => '一级', 'weigh' => 4],
            ['level_code' => 'level2', 'level_name' => '二级', 'weigh' => 3],
            ['level_code' => 'level3', 'level_name' => '三级', 'weigh' => 2],
            ['level_code' => 'star', 'level_name' => '明星级', 'weigh' => 1],
        ];

        foreach (['entertainment' => $entertainmentLevels, 'technical' => $technicalLevels] as $typeKind => $defaultLevels) {
            $typeRow = GameAccompanyType::where('game_id', $gameId)->where('type_kind', $typeKind)->find();
            $formConfig = null;
            $levelsInput = [];
            if (is_array($types)) {
                foreach ($types as $t) {
                    if (($t['type_kind'] ?? '') === $typeKind) {
                        $formConfig = $t['form_config'] ?? null;
                        $levelsInput = $t['levels'] ?? [];
                        break;
                    }
                }
            }

            if (!$typeRow) {
                $typeRow = new GameAccompanyType();
                $typeRow->game_id = $gameId;
                $typeRow->type_kind = $typeKind;
                $typeRow->weigh = $typeKind === 'entertainment' ? 2 : 1;
                $typeRow->status = 'enable';
            }
            $typeRow->form_config = is_array($formConfig) ? $formConfig : ($typeRow->form_config ?? []);
            $typeRow->save();

            $typeId = (int)$typeRow->id;
            $levelRows = GameAccompanyLevel::where('game_accompany_type_id', $typeId)->select();
            $levelMap = [];
            foreach ($levelRows as $lr) {
                $levelMap[$lr->level_code] = $lr;
            }

            $levelsByCode = [];
            foreach ($levelsInput as $lev) {
                $code = $lev['level_code'] ?? '';
                if ($code !== '') {
                    $levelsByCode[$code] = $lev;
                }
            }

            foreach ($defaultLevels as $def) {
                $code = $def['level_code'];
                $minPrice = $defaultMin ?? 0;
                $maxPrice = $defaultMax ?? 0;
                if (isset($levelsByCode[$code])) {
                    $minPrice = (float)($levelsByCode[$code]['min_price'] ?? $minPrice);
                    $maxPrice = (float)($levelsByCode[$code]['max_price'] ?? $maxPrice);
                }
                if ($maxPrice < $minPrice) {
                    $maxPrice = $minPrice;
                }
                // 编辑时：若前端传入的等级价格为 0，保留库中原值，避免误覆盖为 0
                if (isset($levelMap[$code]) && $minPrice == 0 && $maxPrice == 0) {
                    $minPrice = (float)$levelMap[$code]->min_price;
                    $maxPrice = (float)$levelMap[$code]->max_price;
                }

                if (isset($levelMap[$code])) {
                    $levelMap[$code]->min_price = $minPrice;
                    $levelMap[$code]->max_price = $maxPrice;
                    $levelMap[$code]->save();
                } else {
                    $level = new GameAccompanyLevel();
                    $level->game_accompany_type_id = $typeId;
                    $level->level_code = $code;
                    $level->level_name = $def['level_name'];
                    $level->min_price = $minPrice;
                    $level->max_price = $maxPrice;
                    $level->weigh = $def['weigh'];
                    $level->save();
                }
            }
        }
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
        
        // 支持按游戏分类筛选（用于remoteSelect联动）
        $gameCategoryId = $this->request->param('game_category_id', 0);
        if ($gameCategoryId > 0) {
            $mainTableAlias = $alias[strtolower($this->model->getTable())] . '.';
            $where[] = [$mainTableAlias . 'category_id', '=', intval($gameCategoryId)];
        }
        
        $res = $this->model
            ->field($this->indexField)
            ->withJoin($this->withJoinTable, $this->withJoinType)
            ->alias($alias)
            ->where($where)
            ->order($order)
            ->paginate($limit);

        $this->success('', [
            'list'   => $res->items(),
            'total'  => $res->total(),
            'remark' => get_route_remark(),
        ]);
    }
}
