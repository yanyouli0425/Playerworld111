<?php

namespace app\common\service;

use app\common\model\WithholdOrder;
use app\common\model\WithholdResponse;
use app\common\model\WithholdQualifiedAccompany;
use app\admin\model\accompany\Accompany;
use app\admin\model\accompany\ClubMember;
use app\admin\model\accompany\GameCard;
use app\admin\model\accompany\GameAuth;
use app\admin\model\gameZone\GameZone as GameZoneModel;
use app\common\model\User;
use app\admin\model\game\Game;
use app\admin\model\game\GameAccompanyType;
use app\admin\model\game\GameAccompanyLevel;
use app\admin\model\accompany\Type as AccompanyType;
use app\common\service\GoEasyQueueService;
use think\facade\Db;
use think\facade\Log;
use Throwable;

/**
 * 扣单服务类
 */
class WithholdService
{
    /**
     * 创建扣单（支持 kind=accompany|game_zone）
     * @param int $userId 用户ID
     * @param array $data 扣单数据
     * @return array
     * @throws \Exception
     */
    public function createWithhold(int $userId, array $data): array
    {
        $kind = (string)($data['kind'] ?? 'accompany');
        if (!in_array($kind, ['accompany', 'game_zone'], true)) {
            throw new \Exception('扣单类型错误');
        }

        if ($kind === 'game_zone') {
            return $this->createGameZoneWithhold($userId, $data);
        }

        return $this->createAccompanyWithhold($userId, $data);
    }

    /**
     * 创建陪玩扣单（kind=accompany,原有逻辑）
     * @throws \Exception
     */
    private function createAccompanyWithhold(int $userId, array $data): array
    {
        // 验证必填字段
        if (empty($data['game_id'])) {
            throw new \Exception('请选择游戏');
        }
        if (empty($data['type_id'])) {
            throw new \Exception('请选择陪玩类型');
        }
        // if (empty($data['min_price']) || empty($data['max_price'])) {
        //     throw new \Exception('请设置价格范围');
        // }
        if ($data['min_price'] > $data['max_price']) {
            throw new \Exception('最低价格不能大于最高价格');
        }
        if (empty($data['duration']) || $data['duration'] <= 0) {
            throw new \Exception('服务时长必须大于0');
        }

        // 验证游戏是否存在
        $game = Game::where('id', $data['game_id'])
            ->where('status', 'enable')
            ->find();
        if (!$game) {
            throw new \Exception('游戏不存在或已禁用');
        }

        Db::startTrans();
        try {
            // 创建扣单记录
            $withholdData = [
                'user_id' => $userId,
                'kind' => 'accompany',
                'game_id' => intval($data['game_id']),
                'gender_requirement' => $data['gender_requirement'] ?? 'none',
                'type_id' => intval($data['type_id']),
                'level_id' => max(0, intval($data['level_id'] ?? 0)),
                // 'min_price' => floatval($data['min_price']),
                // 'max_price' => floatval($data['max_price']),
                'price_unit' => $game->price_unit,
                'duration' => floatval($data['duration']),
                'requirement' => $data['requirement'] ?? '',
                'status' => 'active',
                'accompany_count_required' => 1,
            ];

            $withhold = WithholdOrder::create($withholdData);

            // 查询符合条件的陪玩
            $accompanyList = $this->getQualifiedAccompanyList($withhold);

            // 存储符合条件的陪玩ID到关联表
            if (!empty($accompanyList)) {
                $qualifiedData = [];
                foreach ($accompanyList as $accompany) {
                    $qualifiedData[] = [
                        'withhold_id' => $withhold->id,
                        'kind' => 'accompany',
                        'accompany_id' => $accompany['accompany_id'],
                        'create_time' => time(),
                    ];
                }
                // 批量插入
                if (!empty($qualifiedData)) {
                    WithholdQualifiedAccompany::insertAll($qualifiedData);
                }
            }

            // 先提交事务，确保数据已写入数据库
            Db::commit();

            // 计算过期时间
            $autoCloseTime = (int)get_sys_config('withhold_auto_close_time', '', true);
            $expireTime = $autoCloseTime > 0 ? ($withhold->create_time + $autoCloseTime * 60) : 0;

            // 推送给符合条件的陪玩（加入队列）- 在事务提交后执行
            if (!empty($accompanyList)) {
                try {
                    $queueService = new GoEasyQueueService();
                    $queueService->push(
                        GoEasyQueueService::TYPE_WITHHOLD,
                        [
                            'kind' => 'accompany',
                            'withhold_id' => $withhold->id,
                            'withhold_data' => $withholdData,
                            'accompany_list' => $accompanyList,
                        ]
                    );
                } catch (Throwable $e) {
                    // 入队失败不影响扣单创建，只记录日志
                    \think\facade\Log::error('扣单推送入队失败：' . $e->getMessage());
                }
            }

            return [
                'withhold_id' => $withhold->id,
                'kind' => 'accompany',
                'status' => $withhold->status,
                'expire_time' => $expireTime,
                'auto_close_time' => $autoCloseTime,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 创建玩法扣单（kind=game_zone,扇出俱乐部所有 active 成员）
     * @throws \Exception
     */
    private function createGameZoneWithhold(int $userId, array $data): array
    {
        $zoneId = (int)($data['zone_id'] ?? 0);
        if ($zoneId <= 0) {
            throw new \Exception('请选择玩法专区');
        }

        /** @var GameZoneModel|null $gameZone */
        $gameZone = GameZoneModel::where('id', $zoneId)
            ->where('status', 'enable')
            ->where('audit_status', 'pass')
            ->where('merchant_status', 'online')
            ->with(['game', 'merchant'])
            ->find();
        if (!$gameZone) {
            throw new \Exception('玩法专区不存在或已下架');
        }
        if (!$gameZone->game || $gameZone->game->status !== 'enable') {
            throw new \Exception('关联游戏不存在或已下架');
        }
        if (!$gameZone->merchant) {
            throw new \Exception('俱乐部信息不存在');
        }

        $accompanyCount = max(1, (int)($gameZone->accompany_count ?? 1));
        $merchantId = (int)$gameZone->merchant_id;
        $gameId = (int)$gameZone->game_id;
        $unitPrice = (float)$gameZone->price;
        $duration = (float)($data['duration'] ?? 0);
        if ($duration <= 0) {
            throw new \Exception('服务时长/局数必须大于0');
        }
        $genderRequirement = (string)($data['gender_requirement'] ?? 'none');
        if (!in_array($genderRequirement, ['none', 'male', 'female'], true)) {
            throw new \Exception('性别要求参数错误');
        }

        // 扇出范围:俱乐部 active+pass 成员 + 该游戏 GameAuth.audit=pass + GameCard.status=enable 双重收窄
        $clubMemberUserIds = ClubMember::where('merchant_id', $merchantId)
            ->where('member_status', 'active')
            ->where('apply_status', 'pass')
            ->where('user_id', '<>', $userId) // 不给自己发
            ->column('user_id');
        $clubMemberUserIds = array_values(array_unique(array_filter($clubMemberUserIds)));
        $eligible = $this->filterGameZoneEligibleByAuthAndCard($clubMemberUserIds, $gameId);
        $memberUserIds = $eligible['user_ids'];
        $eligibleAccompanies = $eligible['accompanies'];

        Db::startTrans();
        try {
            $withholdData = [
                'user_id' => $userId,
                'kind' => 'game_zone',
                'zone_id' => $zoneId,
                'merchant_id' => $merchantId,
                'accompany_club_id' => $merchantId,
                'accompany_count_required' => $accompanyCount,
                'game_id' => $gameId,
                'gender_requirement' => $genderRequirement,
                'type_id' => 0,
                'min_price' => $unitPrice,
                'max_price' => $unitPrice,
                'price_unit' => $gameZone->game->price_unit ?? 'hour',
                'duration' => $duration,
                'requirement' => (string)($data['requirement'] ?? ''),
                'status' => 'active',
            ];

            $withhold = WithholdOrder::create($withholdData);

            // 把双重收窄后的陪玩写入合格关联表（兼容陪玩扣单的查询接口）
            if (!empty($eligibleAccompanies)) {
                $qualifiedData = [];
                foreach ($eligibleAccompanies as $row) {
                    $qualifiedData[] = [
                        'withhold_id' => $withhold->id,
                        'kind' => 'game_zone',
                        'accompany_id' => (int)$row['id'],
                        'create_time' => time(),
                    ];
                }
                WithholdQualifiedAccompany::insertAll($qualifiedData);
            }

            Db::commit();

            $autoCloseTime = (int)get_sys_config('withhold_auto_close_time', '', true);
            $expireTime = $autoCloseTime > 0 ? ($withhold->create_time + $autoCloseTime * 60) : 0;

            // fan-out 通知俱乐部全员（玩法扣单）
            if (!empty($memberUserIds)) {
                try {
                    $queueService = new GoEasyQueueService();
                    // 构建 accompany_list：玩法扣单的目标用户列表（user_id 即推送对象）
                    $accompanyList = array_map(static fn(int $uid) => [
                        'accompany_id' => 0,
                        'accompany_user_id' => $uid,
                        'user_id' => $uid,
                    ], $memberUserIds);

                    $queueService->push(
                        GoEasyQueueService::TYPE_WITHHOLD,
                        [
                            'kind' => 'game_zone',
                            'withhold_id' => $withhold->id,
                            'withhold_data' => $withholdData,
                            'accompany_list' => $accompanyList,
                        ]
                    );
                } catch (Throwable $e) {
                    \think\facade\Log::error('玩法扣单推送入队失败：' . $e->getMessage());
                }
            }

            return [
                'withhold_id' => $withhold->id,
                'kind' => 'game_zone',
                'zone_id' => $zoneId,
                'merchant_id' => $merchantId,
                'accompany_count_required' => $accompanyCount,
                'status' => $withhold->status,
                'expire_time' => $expireTime,
                'auto_close_time' => $autoCloseTime,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 玩法扣单:把俱乐部成员 user_id 集合按「GameAuth.audit=pass + GameCard.status=enable」双重收窄
     *
     * @param array<int> $memberUserIds 俱乐部 active+pass 成员的 user_id 列表
     * @param int        $gameId        扣单目标 game_id
     * @return array{
     *   accompanies: array<int, array{id:int,user_id:int}>,
     *   user_ids: array<int>
     * }
     */
    private function filterGameZoneEligibleByAuthAndCard(array $memberUserIds, int $gameId): array
    {
        if (empty($memberUserIds) || $gameId <= 0) {
            return ['accompanies' => [], 'user_ids' => []];
        }
        $accompanies = Accompany::where('user_id', 'in', $memberUserIds)
            ->where('status', 'enable')
            ->where('audit_status', 'pass')
            ->field('id,user_id')
            ->select()
            ->toArray();
        if (empty($accompanies)) {
            return ['accompanies' => [], 'user_ids' => []];
        }
        $accIds = array_column($accompanies, 'id');
        // 第一层:该游戏下 GameAuth 审核通过
        $passedAuthAccIds = GameAuth::where('accompany_id', 'in', $accIds)
            ->where('game_id', $gameId)
            ->where('audit_status', 'pass')
            ->group('accompany_id')
            ->column('accompany_id');
        if (empty($passedAuthAccIds)) {
            return ['accompanies' => [], 'user_ids' => []];
        }
        // 第二层:该游戏下 GameCard 在售
        $enabledCardAccIds = GameCard::where('accompany_id', 'in', array_map('intval', $passedAuthAccIds))
            ->where('game_id', $gameId)
            ->where('status', 'enable')
            ->group('accompany_id')
            ->column('accompany_id');
        if (empty($enabledCardAccIds)) {
            return ['accompanies' => [], 'user_ids' => []];
        }
        $qualifiedSet = array_flip(array_map('intval', $enabledCardAccIds));
        $filtered = array_values(array_filter(
            $accompanies,
            static fn($row) => isset($qualifiedSet[(int)$row['id']])
        ));
        return [
            'accompanies' => $filtered,
            'user_ids'    => array_values(array_unique(array_map(static fn($r) => (int)$r['user_id'], $filtered))),
        ];
    }

    /**
     * 收集扣单状态变更时需要 fan-out 的用户 id 列表（陪玩/玩法分别处理）
     * @param WithholdOrder $withhold
     * @return array<int>
     */
    private function collectFanoutUserIds(WithholdOrder $withhold): array
    {
        $kind = (string)($withhold->kind ?? 'accompany');
        if ($kind === 'game_zone') {
            $clubMemberUserIds = ClubMember::where('merchant_id', (int)$withhold->merchant_id)
                ->where('member_status', 'active')
                ->where('apply_status', 'pass')
                ->where('user_id', '<>', (int)$withhold->user_id)
                ->column('user_id');
            $clubMemberUserIds = array_values(array_unique(array_filter($clubMemberUserIds)));
            return $this->filterGameZoneEligibleByAuthAndCard($clubMemberUserIds, (int)$withhold->game_id)['user_ids'];
        }
        // 陪玩扣单：沿用原有「按条件匹配的陪玩」列表
        $accompanyList = $this->getQualifiedAccompanyList($withhold);
        return array_values(array_unique(array_column($accompanyList, 'accompany_user_id')));
    }

    /**
     * 查询符合条件的陪玩列表（仅 kind=accompany 使用）
     * @param WithholdOrder $withhold 扣单对象
     * @return array
     */
    private function getQualifiedAccompanyList(WithholdOrder $withhold): array
    {
        // 先获取符合条件的陪玩ID列表（基础条件：状态启用且审核通过）
        $accompanyQuery = Accompany::where('status', 'enable')
            ->where('audit_status', 'pass');

        $accompanyIds = $accompanyQuery->column('id');

        if (empty($accompanyIds)) {
            return [];
        }

        // 收紧:该游戏下必须 GameAuth.audit_status=pass(过滤"认证待审核/拒绝"的陪玩)
        $passedAuthAccIds = GameAuth::where('accompany_id', 'in', $accompanyIds)
            ->where('game_id', $withhold->game_id)
            ->where('audit_status', 'pass')
            ->group('accompany_id')
            ->column('accompany_id');
        if (empty($passedAuthAccIds)) {
            return [];
        }
        $accompanyIds = array_map('intval', $passedAuthAccIds);

        $where = [
            ['status', '=', 'enable'],
            ['is_complete', '=', 1], // 只显示信息完善的
            ['price_audit_status', 'in', ['none', 'pass']], // 价格已审核通过或无需审核
            ['accompany_id', 'in', $accompanyIds], // 陪玩审核通过 + 游戏认证通过
            ['game_id', '=', $withhold->game_id], // 游戏ID匹配
        ];

        // 构建查询
        $query = GameCard::with(['accompany', 'user', 'game'])
            ->where($where);

        // 陪玩类型筛选（通过游戏认证的type_id）
        if ($withhold->type_id > 0) {
            // 先获取符合条件的游戏认证ID列表
            $gameAuthIds = GameAuth::where('accompany_id', 'in', $accompanyIds)
                ->where('type_id', '=', $withhold->type_id)
                ->where('audit_status', 'pass')
                ->column('id');

            if (empty($gameAuthIds)) {
                return [];
            }

            // 通过游戏认证获取对应的游戏名片
            $gameCardIds = GameCard::where('accompany_id', 'in', $accompanyIds)
                ->where(function ($query) use ($gameAuthIds) {
                    foreach ($gameAuthIds as $gameAuthId) {
                        $gameAuth = GameAuth::find($gameAuthId);
                        if ($gameAuth) {
                            $query->whereOr(function ($q) use ($gameAuth) {
                                $q->where('accompany_id', $gameAuth->accompany_id)
                                    ->where('game_id', $gameAuth->game_id);
                            });
                        }
                    }
                })
                ->column('id');

            if (empty($gameCardIds)) {
                return [];
            }

            $query->where('id', 'in', $gameCardIds);
        }

        // 性别筛选
        if ($withhold->gender_requirement !== 'none') {
            $genderMap = ['male' => 1, 'female' => 2];
            $gender = $genderMap[$withhold->gender_requirement] ?? 0;
            if ($gender > 0) {
                $userIds = User::where('gender', '=', $gender)->column('id');
                if (empty($userIds)) {
                    return [];
                }
                $query->where('user_id', 'in', $userIds);
            }
        }

        // 陪玩等级筛选(可选, 与价格区间各自独立生效)
        if (!empty($withhold->level_id)) {
            $query->where('level_id', '=', (int)$withhold->level_id);
        }

        // 价格范围筛选
        if ($withhold->min_price > 0) {
            $query->where('price', '>=', $withhold->min_price);
        }
        if ($withhold->max_price > 0) {
            $query->where('price', '<=', $withhold->max_price);
        }

        // 查询符合条件的游戏名片
        $gameCards = $query->select();

        // 构建返回数据
        $result = [];
        foreach ($gameCards as $gameCard) {
            $accompany = $gameCard->accompany;
            $user = $gameCard->user;
            $game = $gameCard->game;

            if (!$accompany || !$user || !$game) {
                continue;
            }

            $result[] = [
                'accompany_id' => $accompany->id,
                'accompany_user_id' => $accompany->user_id,
                'game_card_id' => $gameCard->id,
                'user_id' => $user->id,
            ];
        }

        return $result;
    }

    /**
     * 陪玩响应扣单（kind=accompany|game_zone 自动适配）
     * @param int $withholdId 扣单ID
     * @param int $accompanyId 陪玩ID
     * @return array
     * @throws \Exception
     */
    public function respondWithhold(int $withholdId, int $accompanyId): array
    {
        $withhold = WithholdOrder::find($withholdId);
        if (!$withhold) {
            throw new \Exception('扣单不存在');
        }
        if ($withhold->status !== 'active') {
            throw new \Exception('扣单已关闭或已下单，无法响应');
        }

        $accompany = Accompany::find($accompanyId);
        if (!$accompany || $accompany->status !== 'enable' || $accompany->audit_status !== 'pass') {
            throw new \Exception('陪玩不存在或未审核通过');
        }

        // 不能响应自己发的扣单
        if ((int)$accompany->user_id === (int)$withhold->user_id) {
            throw new \Exception('不能响应自己发起的扣单');
        }

        // 验证是否已经响应过
        $existingResponse = WithholdResponse::where('withhold_id', $withholdId)
            ->where('accompany_id', $accompanyId)
            ->find();
        if ($existingResponse) {
            throw new \Exception('您已经响应过此扣单');
        }

        $kind = (string)($withhold->kind ?? 'accompany');
        $gameCard = null;

        if ($kind === 'game_zone') {
            // 玩法扣单：响应人必须是该俱乐部的 active+pass 成员
            $member = ClubMember::where('merchant_id', (int)$withhold->merchant_id)
                ->where('user_id', (int)$accompany->user_id)
                ->where('member_status', 'active')
                ->where('apply_status', 'pass')
                ->find();
            if (!$member) {
                throw new \Exception('您不是该俱乐部成员，无法响应玩法扣单');
            }
            // 双重守门:GameAuth.audit=pass + GameCard.status=enable(与扇出口径一致)
            $hasPassedAuth = GameAuth::where('accompany_id', $accompanyId)
                ->where('game_id', (int)$withhold->game_id)
                ->where('audit_status', 'pass')
                ->find();
            if (!$hasPassedAuth) {
                throw new \Exception('您该游戏的认证未通过，无法响应');
            }
            $gameCard = GameCard::where('accompany_id', $accompanyId)
                ->where('game_id', (int)$withhold->game_id)
                ->where('status', 'enable')
                ->with(['type', 'level'])
                ->find();
            if (!$gameCard) {
                throw new \Exception('您该游戏的名片已下架，无法响应');
            }
            // 玩法版 game_card_id 仍保持 0(响应表 game_zone 语义不变)
        } else {
            // 陪玩扣单:双重守门,先校验 GameAuth.audit=pass,再校验 GameCard 在售名片
            $hasPassedAuth = GameAuth::where('accompany_id', $accompanyId)
                ->where('game_id', (int)$withhold->game_id)
                ->where('audit_status', 'pass')
                ->find();
            if (!$hasPassedAuth) {
                throw new \Exception('您该游戏的认证未通过，无法响应');
            }
            $gameCard = GameCard::where('accompany_id', $accompanyId)
                ->where('game_id', $withhold->game_id)
                ->where('status', 'enable')
                ->with(['type', 'level'])
                ->find();
            if (!$gameCard) {
                throw new \Exception('未找到对应的游戏名片');
            }
        }

        Db::startTrans();
        try {
            $response = WithholdResponse::create([
                'withhold_id' => $withholdId,
                'kind' => $kind,
                'accompany_id' => $accompanyId,
                'accompany_user_id' => $accompany->user_id,
                'game_card_id' => $gameCard?->id ?? 0,
                'status' => 'responded',
                'respond_time' => time(),
            ]);

            Db::commit();

            // 回推给用户（加入队列）- 在事务提交后执行
            try {
                $queueService = new GoEasyQueueService();
                $type = $gameCard?->type;
                $level = $gameCard?->level;
                $queueService->push(
                    GoEasyQueueService::TYPE_WITHHOLD_RESPONSE,
                    [
                        'kind'              => $kind,
                        'withhold_id'       => $withholdId,
                        'response_id'       => $response->id,
                        'accompany_id'      => $accompanyId,
                        'accompany_user_id' => $accompany->user_id,
                        'game_card_id'      => $gameCard?->id ?? 0,
                        'type_id'           => (int)($gameCard->type_id ?? 0),
                        'type_name'         => $type->name ?? '',
                        'level_id'          => (int)($gameCard->level_id ?? 0),
                        'level_code'        => $level->level_code ?? '',
                        'level_name'        => $level->level_name ?? '',
                    ]
                );
            } catch (Throwable $e) {
                \think\facade\Log::error('扣单响应回推入队失败：' . $e->getMessage());
            }

            return [
                'response_id' => $response->id,
                'kind' => $kind,
                'status' => $response->status,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 关闭扣单
     * @param int $withholdId 扣单ID
     * @param int $userId 用户ID（验证权限）
     * @return array
     * @throws \Exception
     */
    public function closeWithhold(int $withholdId, int $userId): array
    {
        $withhold = WithholdOrder::find($withholdId);
        if (!$withhold) {
            throw new \Exception('扣单不存在');
        }
        if ($withhold->user_id !== $userId) {
            throw new \Exception('无权操作此扣单');
        }
        if ($withhold->status !== 'active') {
            throw new \Exception('扣单已关闭或已下单');
        }

        // 调用内部关闭方法（用户关闭时不发送通知）
        $this->doCloseWithhold($withholdId, false);

        return [
            'withhold_id' => $withhold->id,
            'status' => 'closed',
        ];
    }

    /**
     * 执行关闭扣单操作（内部方法，可复用）
     * @param int $withholdId 扣单ID
     * @param bool $sendNotification 是否发送通知
     * @return void
     * @throws \Exception
     */
    private function doCloseWithhold(int $withholdId, bool $sendNotification = true): void
    {
        $withhold = WithholdOrder::find($withholdId);
        if (!$withhold) {
            throw new \Exception('扣单不存在');
        }
        if ($withhold->status !== 'active') {
            // 如果已经不是进行中状态，直接返回
            return;
        }

        Db::startTrans();
        try {
            // 更新扣单状态
            $withhold->status = 'closed';
            $withhold->close_time = time();
            $withhold->save();

            // 先提交事务，确保数据已写入数据库
            Db::commit();

            // 推送状态更新给所有符合条件的陪玩（加入队列）- 在事务提交后执行
            if ($sendNotification) {
                try {
                    $accompanyUserIds = $this->collectFanoutUserIds($withhold);

                    if (!empty($accompanyUserIds)) {
                        $queueService = new GoEasyQueueService();
                        $queueService->push(
                            GoEasyQueueService::TYPE_WITHHOLD_STATUS_UPDATE,
                            [
                                'kind' => (string)($withhold->kind ?? 'accompany'),
                                'withhold_id' => $withholdId,
                                'status' => 'closed',
                                'accompany_user_ids' => $accompanyUserIds,
                            ]
                        );
                    }
                } catch (Throwable $e) {
                    // 入队失败不影响关闭操作，只记录日志
                    \think\facade\Log::error('扣单状态更新推送入队失败', [
                        'withhold_id' => $withholdId,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                }
            }
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 获取扣单列表（陪玩查看符合自己接单需求的历史扣单列表）
     * @param int $accompanyId 陪玩ID（必须）
     * @param int $page 页码
     * @param int $limit 每页数量
     * @param string|null $status 状态筛选
     * @return array
     * @throws \Exception
     */
    public function getWithholdList(int $accompanyId, int $page = 1, int $limit = 20, ?string $status = null, ?string $kind = null): array
    {
        if ($accompanyId <= 0) {
            throw new \Exception('陪玩ID不能为空');
        }

        // 验证陪玩是否存在
        $accompany = Accompany::find($accompanyId);
        if (!$accompany || $accompany->status !== 'enable' || $accompany->audit_status !== 'pass') {
            throw new \Exception('陪玩不存在或未审核通过');
        }

        // 通过关联表查询符合条件的扣单（已存储符合条件的陪玩ID）
        // 先获取符合条件的扣单ID列表
        $qualifiedQuery = WithholdQualifiedAccompany::where('accompany_id', $accompanyId);
        if (!empty($kind)) {
            $qualifiedQuery->where('kind', $kind);
        }
        $withholdIds = $qualifiedQuery->column('withhold_id');

        if (empty($withholdIds)) {
            return [
                'list' => [],
                'total' => 0,
            ];
        }

        // 查询扣单列表
        $query = WithholdOrder::with(['game', 'type', 'level', 'user', 'gameZone', 'merchant'])
            ->where('id', 'in', $withholdIds);

        // 状态筛选（默认只查询进行中的扣单）
        if (!empty($status)) {
            $query->where('status', $status);
        }
        // 类型筛选
        if (!empty($kind)) {
            $query->where('kind', $kind);
        }

        $list = $query->order('create_time', 'desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ]);

        // 批量查询所有扣单的响应状态
        $respondedWithholdIds = [];
        $withholdIds = array_column($list->items(), 'id');
        if (!empty($withholdIds)) {
            $responses = WithholdResponse::where('accompany_id', $accompanyId)
                ->where('withhold_id', 'in', $withholdIds)
                ->column('withhold_id');
            $respondedWithholdIds = array_flip($responses);
        }

        $result = [];
        foreach ($list->items() as $item) {
            // 获取响应数量
            $responseCount = WithholdResponse::where('withhold_id', $item->id)->count();
            
            // 检查当前陪玩是否已响应
            $isResponded = isset($respondedWithholdIds[$item->id]);
            
            // 计算过期时间
            $autoCloseTime = (int)get_sys_config('withhold_auto_close_time', '', true);
            $expireTime = $autoCloseTime > 0 ? ($item->create_time + $autoCloseTime * 60) : 0;
            
            $result[] = [
                'id' => $item->id,
                'kind' => $item->kind ?? 'accompany',
                'user_id' => $item->user_id,
                'user_nickname' => $item->user->nickname ?? '',
                'user_avatar' => $item->user->avatar ?? '',
                'zone_id' => (int)($item->zone_id ?? 0),
                'zone_title' => $item->gameZone->title ?? '',
                'zone_image' => $item->gameZone->image ?? '',
                'merchant_id' => (int)($item->merchant_id ?? 0),
                'merchant_name' => $item->merchant->club_name ?? '',
                'accompany_count_required' => (int)($item->accompany_count_required ?? 1),
                'game_id' => $item->game_id,
                'game_name' => $item->game->name ?? '',
                'game_icon' => $item->game->icon ?? '',
                'type_id' => $item->type_id,
                'type_name' => $item->type->name ?? '',
                'level_id' => (int)($item->level_id ?? 0),
                'level_name' => $item->level->level_name ?? '',
                'gender_requirement' => $item->gender_requirement,
                'min_price' => floatval($item->min_price),
                'max_price' => floatval($item->max_price),
                'price_unit' => $item->price_unit,
                'duration' => floatval($item->duration),
                'requirement' => $item->requirement,
                'status' => $item->status,
                'order_id' => $item->order_id,
                'response_count' => $responseCount,
                'is_responded' => $isResponded,
                'expire_time' => $expireTime,
                'auto_close_time' => $autoCloseTime,
                'close_time' => $item->close_time,
                'order_time' => $item->order_time,
                'create_time' => $item->create_time,
                'update_time' => $item->update_time,
            ];
        }

        return [
            'list' => $result,
            'total' => $list->total(),
        ];
    }

    /**
     * 构建扣单响应对外展示 payload（HTTP 列表与 GoEasy withhold_response 共用）
     *
     * @param WithholdResponse $response 须预加载 accompany、accompanyUser、gameCard.game/type/level
     * @param WithholdOrder $withhold 须预加载 game、gameZone、merchant
     * @return array<string, mixed>
     */
    public function buildWithholdResponsePublicPayload(WithholdResponse $response, WithholdOrder $withhold): array
    {
        $accompany = $response->accompany;
        $user = $response->accompanyUser;
        $gameCard = $response->gameCard;
        $level = $gameCard?->level;
        $cardType = $gameCard?->type;

        $kind = (string)($response->kind ?? $withhold->kind ?? 'accompany');
        $isGameZone = ($kind === 'game_zone');

        $invalid = (!$accompany || !$user);
        if ($invalid) {
            Log::warning('扣单响应关联缺失,使用占位渲染', [
                'response_id' => (int)$response->id,
                'withhold_id' => (int)$response->withhold_id,
                'accompany_id' => (int)$response->accompany_id,
                'accompany_user_id' => (int)$response->accompany_user_id,
                'has_accompany' => (bool)$accompany,
                'has_user' => (bool)$user,
            ]);
        }

        $age = 0;
        $birthday = $accompany->birthday ?? null;
        if ($birthday) {
            $birthYear = (int)date('Y', (int)$birthday);
            $currentYear = (int)date('Y');
            if ($birthYear > 1900 && $birthYear <= $currentYear) {
                $age = $currentYear - $birthYear;
            }
        }

        $gameCardPrice = $isGameZone
            ? (float)($withhold->min_price ?? 0)
            : (float)($gameCard?->price ?? 0);

        $priceUnit = (string)(($gameCard?->game?->price_unit) ?? ($withhold->price_unit ?? 'hour'));

        $typeName = (string)($cardType->name ?? ($accompany?->type->name ?? ''));

        return [
            'id' => (int)$response->id,
            'response_id' => (int)$response->id,
            'kind' => $kind,
            'withhold_id' => (int)$withhold->id,
            'accompany_id' => (int)$response->accompany_id,
            'accompany_user_id' => (int)$response->accompany_user_id,
            'nickname' => $user->nickname ?? ($invalid ? '已注销陪玩' : ''),
            'avatar' => (string)($user->avatar ?? ''),
            'gender' => (int)($user->gender ?? 0),
            'age' => $age,
            'rating' => (float)($accompany->rating ?? 0),

            'game_card_id' => (int)($gameCard?->id ?? 0),
            'game_card_rank_tag' => (string)($gameCard?->rank_tag ?? ''),
            'game_card_price' => $gameCardPrice,
            'game_card_intro' => (string)($gameCard?->intro ?? ''),
            'game_card_home_image' => (string)($gameCard?->home_image ?? ''),
            'game_card_type_id' => (int)($gameCard?->type_id ?? 0),
            'game_card_type_name' => $typeName,
            'game_card_level_id' => (int)($gameCard?->level_id ?? 0),
            'game_card_level_code' => (string)($level->level_code ?? ''),
            'game_card_level_name' => (string)($level->level_name ?? ''),
            'game_card_voice_intro' => (string)($gameCard?->voice_intro ?? ''),
            'game_card_voice_intro_duration' => (int)($gameCard?->voice_intro_duration ?? 0),

            'price_unit' => $priceUnit,
            'type_id' => (int)($gameCard?->type_id ?? 0),
            'level_id' => (int)($level->id ?? 0),
            'level_code' => (string)($level->level_code ?? ''),
            'level_name' => (string)($level->level_name ?? ''),

            'game_id' => (int)($gameCard?->game_id ?? ($withhold->game_id ?? 0)),
            'game_name' => (string)(($gameCard?->game?->name) ?? ($withhold->game->name ?? '')),
            'game_icon' => (string)(($gameCard?->game?->icon) ?? ($withhold->game->icon ?? '')),

            'zone_id' => (int)($withhold->zone_id ?? 0),
            'zone_title' => (string)($withhold->gameZone->title ?? ''),
            'zone_image' => (string)($withhold->gameZone->image ?? ''),
            'merchant_id' => (int)($withhold->merchant_id ?? 0),
            'merchant_name' => (string)($withhold->merchant->club_name ?? ''),
            'accompany_count_required' => (int)($withhold->accompany_count_required ?? 1),

            'duration' => (float)($withhold->duration ?? 0),
            'requirement' => (string)($withhold->requirement ?? ''),
            'min_price' => (float)($withhold->min_price ?? 0),
            'max_price' => (float)($withhold->max_price ?? 0),

            'status' => (string)$response->status,
            'is_selected' => (int)($response->is_selected ?? 0),
            'selected_at' => (int)($response->selected_at ?? 0),
            'respond_time' => (int)$response->respond_time,
            'is_invalid' => $invalid ? 1 : 0,
        ];
    }

    /**
     * 获取扣单响应列表
     * @param int $withholdId 扣单ID
     * @param int $userId 用户ID（验证权限）
     * @return array
     * @throws \Exception
     */
    public function getWithholdResponseList(int $withholdId, int $userId): array
    {
        $withhold = WithholdOrder::with(['game', 'gameZone', 'merchant'])->find($withholdId);
        if (!$withhold) {
            throw new \Exception('扣单不存在');
        }
        if ($withhold->user_id !== $userId) {
            throw new \Exception('无权查看此扣单的响应');
        }

        $responses = WithholdResponse::with([
            'accompany.type',
            'accompanyUser',
            'gameCard.game',
            'gameCard.type',
            'gameCard.level',
        ])
            ->where('withhold_id', $withholdId)
            ->order('respond_time', 'desc')
            ->select();

        $result = [];
        foreach ($responses as $response) {
            $result[] = $this->buildWithholdResponsePublicPayload($response, $withhold);
        }

        return $result;
    }

    /**
     * 玩法扣单转正式订单（用户从响应里勾选 ≥ N 名陪玩 → 生单+支付）
     *
     * @param int   $withholdId   扣单ID
     * @param int   $userId       买家用户ID(需与扣单 user_id 一致)
     * @param int[] $responseIds  选中的响应ID列表(长度必须 >= withhold.accompany_count_required,可多选不可少选)
     * @param array $params       额外下单参数(coupon_id/remark/pay_type/pay_client 等)
     * @return array 返回 GameZoneService::placeOrderFromWithhold 的结果(含 order_id/order_no)
     * @throws \Exception
     */
    public function createGameZoneOrderFromWithhold(int $withholdId, int $userId, array $responseIds, array $params = []): array
    {
        $responseIds = array_values(array_unique(array_filter(array_map('intval', $responseIds), fn($v) => $v > 0)));
        if (empty($responseIds)) {
            throw new \Exception('请选择陪玩');
        }

        Db::startTrans();
        try {
            /** @var WithholdOrder|null $withhold */
            $withhold = WithholdOrder::lock(true)->find($withholdId);
            if (!$withhold) {
                throw new \Exception('扣单不存在');
            }
            if ((string)$withhold->kind !== 'game_zone') {
                throw new \Exception('该扣单不是玩法扣单');
            }
            if ((int)$withhold->user_id !== $userId) {
                throw new \Exception('无权操作此扣单');
            }
            if ($withhold->status !== 'active') {
                throw new \Exception('扣单已关闭或已下单');
            }

            $required = max(1, (int)$withhold->accompany_count_required);
            if (count($responseIds) < $required) {
                throw new \Exception('至少需选 ' . $required . ' 名陪玩，当前选择 ' . count($responseIds) . ' 名(可多选,不可少选)');
            }

            // 锁定响应并校验
            $responses = WithholdResponse::where('id', 'in', $responseIds)
                ->where('withhold_id', $withholdId)
                ->lock(true)
                ->select()
                ->toArray();
            if (count($responses) !== count($responseIds)) {
                throw new \Exception('部分响应不存在或不属于该扣单');
            }
            $accompanyUserIds = [];
            foreach ($responses as $resp) {
                if ($resp['status'] !== 'responded') {
                    throw new \Exception('部分响应已失效，无法选择');
                }
                if ((int)$resp['is_selected'] === 1) {
                    throw new \Exception('部分响应已被选中');
                }
                $uid = (int)$resp['accompany_user_id'];
                if ($uid <= 0) {
                    throw new \Exception('响应数据异常：陪玩用户ID为空');
                }
                if (in_array($uid, $accompanyUserIds, true)) {
                    throw new \Exception('同一陪玩不能重复选择');
                }
                $accompanyUserIds[] = $uid;
            }

            // 调玩法订单服务生单
            $gameZoneService = new GameZoneService();
            $orderResult = $gameZoneService->placeOrderFromWithhold(
                $userId,
                (int)$withhold->id,
                (int)$withhold->zone_id,
                $accompanyUserIds,
                $params,
                $responses // 透传：用于回写 from_withhold_response_id
            );

            $orderId = (int)($orderResult['order_id'] ?? 0);
            if ($orderId <= 0) {
                throw new \Exception('生单失败');
            }

            // 更新响应状态：is_selected=1, status='selected'
            $now = time();
            WithholdResponse::where('id', 'in', $responseIds)->update([
                'status' => 'selected',
                'is_selected' => 1,
                'selected_at' => $now,
                'update_time' => $now,
            ]);

            // 更新扣单：status=ordered, order_id, order_time
            $withhold->status = 'ordered';
            $withhold->order_id = $orderId;
            $withhold->order_time = $now;
            $withhold->save();

            Db::commit();

            // 注:转单成功(status=ordered)不再向陪玩广播 withhold_status_update。
            //   - 被选中陪玩通过 TeamService::dispatchMultiAccompanyAcceptNotifications 的接单通知获知订单
            //   - 未被选中陪玩的 UI 状态可通过下次拉取 getResponseList 刷新
            // 扣单关闭(status=closed)的推送仍保留(见 collectFanoutUserIds 关闭分支)。

            return array_merge($orderResult, [
                'withhold_id' => $withhold->id,
                'kind' => 'game_zone',
                'selected_response_ids' => $responseIds,
                'selected_user_ids' => $accompanyUserIds,
            ]);
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 按订单ID拉取玩法订单的参与陪玩名单(供商家 finish / 售后弹窗回填)
     *
     * 数据源：accompany_order_participant（玩法订单 placeOrder 时即创建，
     * 俱乐部 finishZoneWithParticipants 后含 ratio）。仅限 order_type='game_zone'；
     * 过滤掉 declined/refunded，按 id 升序输出，保持俱乐部分账名单的顺序稳定。
     *
     * @param int $orderId 订单ID(必须为玩法订单)
     * @return array<int, array{user_id:int,accompany_id:int,ratio:float,nickname:string,avatar:string}>
     */
    public function getSelectedAccompaniesForOrder(int $orderId): array
    {
        if ($orderId <= 0) {
            return [];
        }
        /** @var \app\admin\model\accompany\Order|null $order */
        $order = \app\admin\model\accompany\Order::find($orderId);
        if (!$order || $order->order_type !== 'game_zone') {
            return [];
        }
        $rows = \app\admin\model\accompany\OrderParticipant::with(['accompanyUser'])
            ->where('order_id', $orderId)
            ->whereNotIn('status', ['declined', 'refunded'])
            ->order('id', 'asc')
            ->select();

        $result = [];
        foreach ($rows as $row) {
            $user = $row->accompanyUser;
            $result[] = [
                'user_id' => (int)$row->accompany_user_id,
                'accompany_id' => (int)$row->accompany_id,
                'ratio' => (float)($row->ratio ?? 0),
                'nickname' => $user->nickname ?? '',
                'avatar' => $user->avatar ?? '',
            ];
        }
        return $result;
    }

    /**
     * 自动关闭超时的扣单
     * @return array 返回关闭的扣单数量和ID列表
     * @throws \Exception
     */
    public function autoCloseExpiredWithholds(): array
    {
        // 获取配置的自动关闭时间（分钟）
        $autoCloseTime = (int)get_sys_config('withhold_auto_close_time', '', true);
        
        // 如果配置为0，表示不自动关闭
        if ($autoCloseTime <= 0) {
            return [
                'count' => 0,
                'withhold_ids' => [],
            ];
        }

        // 计算过期时间戳（当前时间 - 配置的分钟数 * 60秒）
        $expireTime = time() - ($autoCloseTime * 60);

        // 查询所有超时的进行中扣单
        $expiredWithholds = WithholdOrder::where('status', 'active')
            ->where('create_time', '<', $expireTime)
            ->select();

        if ($expiredWithholds->isEmpty()) {
            return [
                'count' => 0,
                'withhold_ids' => [],
            ];
        }

        $closedIds = [];
        $closedCount = 0;

        foreach ($expiredWithholds as $withhold) {
            try {
                // 调用关闭扣单方法（自动关闭时也推送通知）
                $this->doCloseWithhold($withhold->id, false);
                $closedIds[] = $withhold->id;
                $closedCount++;
            } catch (Throwable $e) {
                // 记录错误但继续处理其他扣单
                \think\facade\Log::error('自动关闭扣单失败', [
                    'withhold_id' => $withhold->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        return [
            'count' => $closedCount,
            'withhold_ids' => $closedIds,
        ];
    }

    /**
     * 获取扣单可选的陪玩等级列表(根据 game_id + type_id, 服务端由 type_id 读取 type_kind 后定位 game_accompany_type)
     *
     * @return array{list: array<int, array{id:int,level_code:string,level_name:string,min_price:float,max_price:float,weigh:int,type_kind:string}>, type_kind:string}
     * @throws \Exception
     */
    public function getAccompanyLevelList(int $gameId, int $typeId): array
    {
        if ($gameId <= 0) {
            throw new \Exception('请选择游戏');
        }
        if ($typeId <= 0) {
            throw new \Exception('请选择陪玩类型');
        }

        /** @var AccompanyType|null $type */
        $type = AccompanyType::where('id', $typeId)->where('status', 'enable')->find();
        if (!$type) {
            throw new \Exception('陪玩类型不存在或已禁用');
        }
        $typeKind = (string)($type->type_kind ?? '');
        if (!in_array($typeKind, [AccompanyType::KIND_ENTERTAINMENT, AccompanyType::KIND_TECHNICAL], true)) {
            throw new \Exception('陪玩类型未配置 type_kind(entertainment/technical)');
        }

        /** @var GameAccompanyType|null $gameType */
        $gameType = GameAccompanyType::where('game_id', $gameId)
            ->where('type_kind', $typeKind)
            ->where('status', 'enable')
            ->find();
        if (!$gameType) {
            return ['list' => [], 'type_kind' => $typeKind];
        }

        $rows = GameAccompanyLevel::where('game_accompany_type_id', (int)$gameType->id)
            ->order('weigh', 'desc')
            ->select();

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'id' => (int)$row->id,
                'level_code' => (string)$row->level_code,
                'level_name' => (string)$row->level_name,
                'min_price' => (float)$row->min_price,
                'max_price' => (float)$row->max_price,
                'weigh' => (int)$row->weigh,
                'type_kind' => $typeKind,
            ];
        }

        return [
            'list' => $list,
            'type_kind' => $typeKind,
        ];
    }
}
