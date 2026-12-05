<?php

namespace app\admin\controller\accompany;

use Throwable;
use app\common\controller\Backend;
use app\admin\model\accompany\GameCard as GameCardModel;
use app\admin\model\accompany\Type;
use app\admin\model\game\Game;
use app\admin\model\game\GameAccompanyType;
use app\common\service\AccompanyService;

/**
 * 游戏名片管理
 */
class GameCard extends Backend
{
    /**
     * 模型
     * @var object
     * @phpstan-var GameCardModel
     */
    protected object $model;

    protected array|string $preExcludeFields = ['create_time', 'update_time'];

    protected array|string $quickSearchField = ['intro'];

    protected array|string $defaultSortField = 'id,desc';

    protected array $withJoinTable = ['accompany', 'user', 'game', 'type', 'level'];

    protected array $relationVisibleFieldList = [
        'accompany' => ['id', 'user_id', 'mobile', 'email'],
        'user' => ['id', 'nickname', 'mobile'],
        'game' => ['id', 'name', 'icon'],
        'type' => ['id', 'name'],
        'level' => ['id', 'level_name'],
    ];

    protected AccompanyService $accompanyService;

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new GameCardModel();
        $this->accompanyService = new AccompanyService();
    }

    /**
     * 编辑
     * @throws Throwable
     */
    public function edit(): void
    {
        $pk  = $this->model->getPk();
        $id  = $this->request->param($pk);
        $row = $this->model
            ->with([
                'user',
                'accompany',
                'game' => function ($query) {
                    $query->with([
                        'gameAccompanyTypes' => function ($q) {
                            $q->with(['levels']);
                        },
                    ]);
                },
                'type',
                'level',
            ])
            ->find($id);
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

            $data   = $this->excludeFields($data);
            $result = false;
            $this->model->startTrans();
            try {
                // 模型验证
                if ($this->modelValidate) {
                    $validate = str_replace("\\model\\", "\\validate\\", get_class($this->model));
                    if (class_exists($validate)) {
                        $validate = new $validate();
                        if ($this->modelSceneValidate) $validate->scene('edit');
                        $data[$pk] = $row[$pk];
                        $validate->check($data);
                    }
                }
                $result = $row->save($data);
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

        $rowData = $row->toArray();
        $rowData['game_accompany_types'] = $this->buildGameAccompanyOptionsForGame((int)$row->game_id);

        $this->success('', [
            'row' => $rowData,
        ]);
    }

    /**
     * 根据游戏获取陪玩类型及等级（包含明星级）- 后台表单联动使用
     */
    public function getGameAccompanyOptions(): void
    {
        $gameId = (int)$this->request->param('game_id', 0);
        if ($gameId <= 0) {
            $this->error(__('Parameter %s can not be empty', ['game_id']));
        }

        $list = $this->buildGameAccompanyOptionsForGame($gameId);

        if (!$list) {
            $this->error('游戏不存在或未配置陪玩类型');
        }

        $this->success('', ['list' => $list]);
    }

    /**
     * 构建某个游戏下的陪玩类型及等级（包含明星级）
     * @param int $gameId
     * @return array
     */
    protected function buildGameAccompanyOptionsForGame(int $gameId): array
    {
        if ($gameId <= 0) {
            return [];
        }

        /** @var Game|null $game */
        $game = Game::with([
            'gameAccompanyTypes' => function ($q) {
                $q->with(['levels'])->order('weigh', 'desc');
            },
        ])->find($gameId);

        if (!$game) {
            return [];
        }

        $result = [];
        foreach ($game->gameAccompanyTypes ?? [] as $type) {
            /** @var GameAccompanyType $type */
            $accompanyType = Type::where('type_kind', $type->type_kind)->find();

            $levels = [];
            foreach ($type->levels ?? [] as $level) {
                $levels[] = [
                    'id'         => (int)$level->id,
                    'level_code' => $level->level_code,
                    'level_name' => $level->level_name,
                ];
            }

            $result[] = [
                'type_id'    => $accompanyType ? (int)$accompanyType->id : 0,
                'type_name'  => $accompanyType->name ?? '',
                'type_kind'  => $type->type_kind,
                'type_label' => $type->type_kind === GameAccompanyType::KIND_ENTERTAINMENT ? '娱乐陪' : '技术陪',
                'levels'     => $levels,
            ];
        }

        return $result;
    }

    /**
     * 价格审核通过
     * @throws Throwable
     */
    public function priceAuditPass(): void
    {
        $ids = $this->request->post('ids', '');
        if (!$ids) {
            $this->error(__('Parameter %s can not be empty', ['ids']));
        }

        $ids = explode(',', $ids);
        $this->model->startTrans();
        try {
            foreach ($ids as $id) {
                $row = $this->model->find($id);
                if (!$row) {
                    continue;
                }

                $row->price_audit_status = 'pass';
                $row->price_audit_time = time();
                $row->save();
                
                // 价格审核通过后，检查信息是否完善
                $isComplete = $this->accompanyService->checkGameCardComplete($row);
                $row->is_complete = $isComplete ? 1 : 0;
                $row->save();
            }
            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            $this->error($e->getMessage());
        }

        $this->success(__('Update successful'));
    }

    /**
     * 价格审核拒绝
     * @throws Throwable
     */
    public function priceAuditReject(): void
    {
        $ids = $this->request->post('ids', '');
        $remark = $this->request->post('remark', '');
        
        if (!$ids) {
            $this->error(__('Parameter %s can not be empty', ['ids']));
        }

        $ids = explode(',', $ids);
        $this->model->startTrans();
        try {
            foreach ($ids as $id) {
                $row = $this->model->find($id);
                if (!$row) {
                    continue;
                }

                $row->price_audit_status = 'reject';
                $row->price_audit_remark = $remark;
                $row->price_audit_time = time();
                $row->save();
            }
            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            $this->error($e->getMessage());
        }

        $this->success(__('Update successful'));
    }
}
