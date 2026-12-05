<?php

namespace app\common\service;

use app\admin\model\accompany\Accompany;
use app\admin\model\accompany\GameAuth;
use app\admin\model\accompany\GameCard;
use app\admin\model\accompany\Type;
use app\admin\model\accompany\Review;
use app\admin\model\accompany\ReviewTag;
use app\admin\model\accompany\ReviewTagRelation;
use app\admin\model\game\Game;
use app\admin\model\game\Category;
use app\admin\model\game\GameAccompanyLevel;
use app\admin\model\game\GameAccompanyType;
use app\common\service\HotSearchService;
use app\common\model\UserInvite;
use think\facade\Db;

/**
 * 陪玩服务类
 */
class AccompanyService
{
    /**
     * 陪玩入驻
     * @param int $userId 用户ID
     * @param array $data 入驻数据
     * @return int 陪玩ID
     * @throws \Exception
     */
    public function apply(int $userId, array $data): int
    {
        // 验证必填字段
        if (empty($data['game_id'])) {
            throw new \Exception('请先选择游戏');
        }
        if (empty($data['type_id'])) {
            throw new \Exception('陪玩类型不能为空');
        }
        if (empty($data['level_id'])) {
            throw new \Exception('陪玩类型等级不能为空');
        }
        if (empty($data['mobile'])) {
            throw new \Exception('手机号不能为空');
        }
        if (empty($data['email'])) {
            throw new \Exception('邮箱不能为空');
        }
        if (empty($data['voice_auth'])) {
            throw new \Exception('语音认证不能为空');
        }
        if (empty($data['real_photo'])) {
            throw new \Exception('真人照片不能为空');
        }

        // 验证手机号格式
        if (!preg_match('/^1[3-9]\d{9}$/', $data['mobile'])) {
            throw new \Exception('手机号格式错误');
        }

        // 验证邮箱格式
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new \Exception('邮箱格式错误');
        }

        // 验证游戏是否存在
        $game = Game::where('id', $data['game_id'])
            ->where('status', 'enable')
            ->find();
        if (!$game) {
            throw new \Exception('游戏不存在或已禁用');
        }

        // 验证陪玩类型是否存在
        $type = Type::where('id', $data['type_id'])
            ->where('status', 'enable')
            ->find();
        if (!$type) {
            throw new \Exception('陪玩类型不存在或已禁用');
        }

        // 验证默认等级是否存在且属于当前游戏
        $defaultLevel = GameAccompanyLevel::find($data['level_id']);
        if (!$defaultLevel) {
            throw new \Exception('陪玩等级不存在');
        }
        $defaultLevelType = GameAccompanyType::find($defaultLevel->game_accompany_type_id);
        if (!$defaultLevelType || (int)$defaultLevelType->game_id !== (int)$data['game_id']) {
            throw new \Exception('陪玩等级与游戏不匹配');
        }

        // 机审（真人照同步、语音异步）：违规拦截，疑似转人工
        $moderation = new ContentModerationService();
        $moderationEnabled = $moderation->isEnabled();
        $voiceBase = 'pass';
        if ($moderationEnabled) {
            $voiceBase = $moderation->auditStatusOrThrow([], [$data['real_photo']]);
        }

        Db::startTrans();
        try {
            // 检查用户是否已经入驻
            $accompany = Accompany::where('user_id', $userId)->find();
            if ($accompany) {
                throw new \Exception('您已经申请过陪玩入驻，请勿重复申请');
            }

            // 创建陪玩记录（不创建游戏认证，等审核通过后再创建）
            $accompanyData = [
                'user_id' => $userId,
                'type_id' => $data['type_id'],
                'game_id' => intval($data['game_id']),
                'default_level_id' => (int)$data['level_id'],
                'mobile' => $data['mobile'],
                'email' => $data['email'],
                'birthday' => !empty($data['birthday']) ? strtotime($data['birthday']) : null,
                'voice_auth' => $data['voice_auth'],
                'voice_auth_duration' => isset($data['voice_auth_duration']) ? intval($data['voice_auth_duration']) : 0,
                'real_photo' => $data['real_photo'],
                'rating' => 5.0,
                'order_count' => 0,
                'online_status' => 'offline',
                'audit_status' => 'pending',
                'status' => 'enable',
            ];
            $accompany = Accompany::create($accompanyData);

            Db::commit();

            // 语音认证异步机审任务
            if ($moderationEnabled && !empty($data['voice_auth'])) {
                $moderation->submitAsync(ContentModerationService::BIZ_ACCOMPANY, (int)$accompany->id, 'voice', $data['voice_auth'], $voiceBase);
            }

            return $accompany->id;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 重新申请陪玩入驻（驳回后重新提交）
     * 支持部分字段更新，未传的字段将保留原值
     * @param int $userId 用户ID
     * @param array $data 入驻数据（所有字段可选）
     * @return int 陪玩ID
     * @throws \Exception
     */
    public function reapply(int $userId, array $data): int
    {
        Db::startTrans();
        try {
            // 检查用户是否已经申请过陪玩入驻
            $accompany = Accompany::where('user_id', $userId)->find();
            if (!$accompany) {
                throw new \Exception('您还没有申请过陪玩入驻，请使用申请接口');
            }

            // 检查当前状态是否为驳回状态
            if ($accompany->audit_status !== 'reject') {
                throw new \Exception('当前状态不允许重新申请，只有被驳回的申请才能重新提交');
            }

            // 验证并更新字段（只更新传入的字段）
            if (isset($data['game_id']) && !empty($data['game_id'])) {
                $game = Game::where('id', $data['game_id'])
                    ->where('status', 'enable')
                    ->find();
                if (!$game) {
                    throw new \Exception('游戏不存在或已禁用');
                }
                $accompany->game_id = intval($data['game_id']);
            }

            if (isset($data['level_id']) && !empty($data['level_id'])) {
                $defaultLevel = GameAccompanyLevel::find($data['level_id']);
                if (!$defaultLevel) {
                    throw new \Exception('陪玩等级不存在');
                }
                // 如果同时传了 game_id，则已经在上面校验了新游戏；否则用当前 accompany 的 game_id 校验
                $checkGameId = isset($data['game_id']) && !empty($data['game_id']) ? (int)$data['game_id'] : (int)$accompany->game_id;
                $defaultLevelType = GameAccompanyType::find($defaultLevel->game_accompany_type_id);
                if (!$defaultLevelType || (int)$defaultLevelType->game_id !== $checkGameId) {
                    throw new \Exception('陪玩等级与游戏不匹配');
                }
                $accompany->default_level_id = (int)$data['level_id'];
            }

            if (isset($data['type_id']) && !empty($data['type_id'])) {
                $type = Type::where('id', $data['type_id'])
                    ->where('status', 'enable')
                    ->find();
                if (!$type) {
                    throw new \Exception('陪玩类型不存在或已禁用');
                }
                $accompany->type_id = $data['type_id'];
            }

            if (isset($data['mobile']) && !empty($data['mobile'])) {
                // 验证手机号格式
                if (!preg_match('/^1[3-9]\d{9}$/', $data['mobile'])) {
                    throw new \Exception('手机号格式错误');
                }
                $accompany->mobile = $data['mobile'];
            }

            if (isset($data['email']) && !empty($data['email'])) {
                // 验证邮箱格式
                if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                    throw new \Exception('邮箱格式错误');
                }
                $accompany->email = $data['email'];
            }

            if (isset($data['birthday'])) {
                $accompany->birthday = !empty($data['birthday']) ? strtotime($data['birthday']) : null;
            }

            if (isset($data['voice_auth']) && !empty($data['voice_auth'])) {
                $accompany->voice_auth = $data['voice_auth'];
            }

            if (isset($data['voice_auth_duration'])) {
                $accompany->voice_auth_duration = intval($data['voice_auth_duration'] ?? 0);
            }

            if (isset($data['real_photo']) && !empty($data['real_photo'])) {
                $accompany->real_photo = $data['real_photo'];
            }

            // 机审（真人照同步、语音异步）：违规拦截，疑似转人工
            $moderation = new ContentModerationService();
            $moderationEnabled = $moderation->isEnabled();
            $voiceBase = 'pass';
            if ($moderationEnabled) {
                $voiceBase = $moderation->auditStatusOrThrow([], $accompany->real_photo ? [$accompany->real_photo] : []);
            }

            // 重置审核状态
            $accompany->audit_status = 'pending';
            $accompany->audit_remark = '';
            $accompany->audit_time = null;
            $accompany->save();

            Db::commit();

            // 语音认证异步机审任务
            if ($moderationEnabled && !empty($accompany->voice_auth)) {
                $moderation->submitAsync(ContentModerationService::BIZ_ACCOMPANY, (int)$accompany->id, 'voice', $accompany->voice_auth, $voiceBase);
            }

            return $accompany->id;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 申请游戏认证
     * @param int $userId 用户ID
     * @param array $data 认证数据
     * @return int 游戏认证ID
     * @throws \Exception
     */
    public function applyGameAuth(int $userId, array $data): int
    {
        // 验证必填字段
        if (empty($data['game_id'])) {
            throw new \Exception('游戏ID不能为空');
        }
        if (empty($data['type_id'])) {
            throw new \Exception('陪玩类型ID不能为空');
        }
        if (empty($data['level_id'])) {
            throw new \Exception('陪玩等级ID不能为空');
        }

        // 机审（技能介绍文本 + 表单内图片）：违规拦截，疑似转人工
        $moderation = new ContentModerationService();
        $gameAuthStatus = 'pending';
        if ($moderation->isEnabled()) {
            [$mTexts, $mImages] = $this->collectFormModeration(
                $data['form_data'] ?? [],
                [(string)($data['skill_intro'] ?? '')]
            );
            $gameAuthStatus = $moderation->auditStatusOrThrow($mTexts, $mImages);
        }

        Db::startTrans();
        try {
            // 检查陪玩是否已入驻且审核通过
            $accompany = Accompany::where('user_id', $userId)->find();
            if (!$accompany) {
                throw new \Exception('请先完成陪玩入驻');
            }
            if ($accompany->audit_status !== 'pass') {
                throw new \Exception('陪玩入驻审核未通过，无法申请游戏认证');
            }

            // 验证游戏是否存在
            $game = Game::where('id', $data['game_id'])
                ->where('status', 'enable')
                ->find();
            if (!$game) {
                throw new \Exception('游戏不存在或已禁用');
            }

            // 验证陪玩类型是否存在
            $type = Type::where('id', $data['type_id'])
                ->where('status', 'enable')
                ->find();
            if (!$type) {
                throw new \Exception('陪玩类型不存在或已禁用');
            }

            // 验证陪玩等级是否存在且属于当前游戏
            $level = GameAccompanyLevel::find($data['level_id']);
            if (!$level) {
                throw new \Exception('陪玩等级不存在');
            }
            $levelType = GameAccompanyType::find($level->game_accompany_type_id);
            if (!$levelType || (int)$levelType->game_id !== (int)$data['game_id']) {
                throw new \Exception('陪玩等级与游戏不匹配');
            }

            $gameAuthData = [
                'accompany_id' => $accompany->id,
                'user_id' => $accompany->user_id,
                'game_id' => $data['game_id'],
                'type_id' => $data['type_id'],
                'level_id' => $data['level_id'],
                'skill_intro' => $data['skill_intro'] ?? '',
                'form_data' => !empty($data['form_data']) ? $data['form_data'] : [],
                'audit_status' => $gameAuthStatus,
            ];

            // 每次申请都生成一条新的认证记录
            $gameAuth = GameAuth::create($gameAuthData);
            $gameAuthId = $gameAuth->id;

            Db::commit();
            return $gameAuthId;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 编辑游戏名片
     * @param int $userId 用户ID
     * @param array $data 名片数据
     * @return int 游戏名片ID
     * @throws \Exception
     */
    public function editGameCard(int $userId, array $data): int
    {
        // 验证必填字段
        if (empty($data['game_id'])) {
            throw new \Exception('游戏ID不能为空');
        }
        if (empty($data['price'])) {
            throw new \Exception('接单价格不能为空');
        }

        // 验证价格
        $price = floatval($data['price']);
        if ($price <= 0) {
            throw new \Exception('接单价格必须大于0');
        }

        // 验证主页照片数量
        if (!empty($data['home_photos']) && is_array($data['home_photos']) && count($data['home_photos']) > 3) {
            throw new \Exception('主页照片最多只能上传3张');
        }

        // 机审（介绍/段位文本 + 主页图片同步，语音介绍异步）：违规拦截，疑似拦截
        $moderation = new ContentModerationService();
        $cardModerationEnabled = $moderation->isEnabled();
        if ($cardModerationEnabled) {
            $cardImages = [];
            if (!empty($data['home_image'])) {
                $cardImages[] = $data['home_image'];
            }
            if (!empty($data['home_photos']) && is_array($data['home_photos'])) {
                $cardImages = array_merge($cardImages, $data['home_photos']);
            }
            $moderation->assertPassOrThrow(
                array_filter([(string)($data['intro'] ?? ''), (string)($data['rank_tag'] ?? '')]),
                array_values(array_filter($cardImages))
            );
        }

        Db::startTrans();
        try {
            // 检查陪玩是否已入驻且审核通过
            $accompany = Accompany::where('user_id', $userId)->find();
            if (!$accompany) {
                throw new \Exception('请先完成陪玩入驻');
            }
            if ($accompany->audit_status !== 'pass') {
                throw new \Exception('陪玩入驻审核未通过，无法编辑游戏名片');
            }

            // 验证游戏是否存在
            $game = Game::where('id', $data['game_id'])
                ->where('status', 'enable')
                ->find();
            if (!$game) {
                throw new \Exception('游戏不存在或已禁用');
            }

            // 检查游戏认证是否已通过
            $gameAuth = GameAuth::where('accompany_id', $accompany->id)
                ->where('game_id', $data['game_id'])
                ->where('audit_status', 'pass')
                ->find();

            if (!$gameAuth) {
                throw new \Exception('该游戏认证未通过，无法编辑游戏名片');
            }

            // 价格区间来自认证等级（game_accompany_level），无等级时取该游戏下所有等级的最小/最大
            $minPrice = 0.0;
            $maxPrice = 0.0;
            if (!empty($gameAuth->level_id)) {
                $level = GameAccompanyLevel::find($gameAuth->level_id);
                if ($level) {
                    $minPrice = (float)$level->min_price;
                    $maxPrice = (float)$level->max_price;
                }
            }
            if ($minPrice == 0.0 && $maxPrice == 0.0) {
                $typeIds = GameAccompanyType::where('game_id', $game->id)->column('id');
                if ($typeIds) {
                    $levels = GameAccompanyLevel::whereIn('game_accompany_type_id', $typeIds)->select();
                    foreach ($levels as $l) {
                        $minPrice = $minPrice === 0.0 ? (float)$l->min_price : min($minPrice, (float)$l->min_price);
                        $maxPrice = max($maxPrice, (float)$l->max_price);
                    }
                }
            }
            $priceAuditStatus = 'none';
            if ($price < $minPrice) {
                throw new \Exception('接单价格不能低于最低价格：' . $minPrice . '元/小时');
            }
            if ($maxPrice > 0 && $price > $maxPrice) {
                $priceAuditStatus = 'pending';
            }

            // 检查游戏名片是否已存在
            $gameCard = GameCard::where('accompany_id', $accompany->id)
                ->where('game_id', $data['game_id'])
                ->find();

            $gameCardData = [
                'accompany_id' => $accompany->id,
                'user_id' => $accompany->user_id,
                'game_id' => $data['game_id'],
                'type_id' => (int)$accompany->type_id,
                'level_id' => (int)($gameAuth->level_id ?? 0),
                'price' => $price,
                'rank_tag' => $data['rank_tag'] ?? '',
                'intro' => $data['intro'] ?? '',
                'home_image' => $data['home_image'] ?? '',
                'voice_intro' => $data['voice_intro'] ?? '',
                'voice_intro_duration' => isset($data['voice_intro_duration']) ? intval($data['voice_intro_duration']) : 0,
                'home_photos' => !empty($data['home_photos']) && is_array($data['home_photos']) ? $data['home_photos'] : [],
                'price_audit_status' => $priceAuditStatus,
                'is_priority' => isset($data['is_priority']) ? intval($data['is_priority']) : 1,
                'status' => 'enable',
            ];

            // 仅在机审开启时维护内容审核状态字段（关闭时完全不触碰该新增列）
            if ($cardModerationEnabled) {
                $gameCardData['content_audit_status'] = !empty($data['voice_intro']) ? 'pending' : 'pass';
            }

            if ($gameCard) {
                // 如果价格审核状态改变，重置审核时间
                if ($gameCard->price_audit_status !== $priceAuditStatus) {
                    $gameCardData['price_audit_time'] = null;
                    $gameCardData['price_audit_remark'] = '';
                }
                // 更新现有记录
                $gameCard->save($gameCardData);
                // 重新加载数据以获取最新状态
                $gameCard->refresh();
                $gameCardId = $gameCard->id;
            } else {
                // 创建新记录
                $gameCard = GameCard::create($gameCardData);
                $gameCardId = $gameCard->id;
            }

            // 检查信息是否完善
            $isComplete = $this->checkGameCardComplete($gameCard);
            $gameCard->is_complete = $isComplete ? 1 : 0;
            $gameCard->save();

            Db::commit();

            // 语音介绍异步机审任务（同步内容已通过，基线为 pass）
            if ($cardModerationEnabled && !empty($data['voice_intro'])) {
                $moderation->submitAsync(ContentModerationService::BIZ_GAME_CARD, (int)$gameCardId, 'voice', $data['voice_intro'], 'pass');
            }

            return $gameCardId;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 从动态表单数据中收集待机审的文本与图片URL
     * @param mixed $formData  动态表单数据(数组/JSON字符串)
     * @param array $baseTexts 额外文本(如技能介绍)
     * @return array [texts[], imageUrls[]]
     */
    private function collectFormModeration($formData, array $baseTexts = []): array
    {
        $texts  = array_values(array_filter(array_map('strval', $baseTexts), fn($v) => trim($v) !== ''));
        $images = [];

        if (is_string($formData)) {
            $decoded  = json_decode($formData, true);
            $formData = json_last_error() === JSON_ERROR_NONE ? $decoded : [];
        }
        if (!is_array($formData)) {
            return [$texts, $images];
        }

        $flatten = function ($node) use (&$flatten, &$texts, &$images) {
            if (is_array($node)) {
                foreach ($node as $item) {
                    $flatten($item);
                }
                return;
            }
            if (!is_string($node)) {
                return;
            }
            $val = trim($node);
            if ($val === '') {
                return;
            }
            // 识别图片URL(本地存储或带图片后缀)
            if (preg_match('/\.(jpe?g|png|gif|bmp|webp)(\?.*)?$/i', $val) || str_starts_with($val, '/storage/')) {
                $images[] = $val;
            } else {
                $texts[] = $val;
            }
        };
        $flatten($formData);

        return [array_values(array_unique($texts)), array_values(array_unique($images))];
    }

    /**
     * 获取陪玩入驻详情
     * @param int $userId 用户ID
     * @return array|null
     */
    public function getApplyDetail(int $userId): ?array
    {
        $accompany = Accompany::where('user_id', $userId)
            ->with(['type', 'game', 'defaultLevel'])
            ->find();

        if (!$accompany) {
            return null;
        }

        return [
            'id' => $accompany->id,
            'type_id' => $accompany->type_id,
            'type_name' => $accompany->type->name ?? '',
            'game_id' => $accompany->game_id,
            'game_name' => $accompany->game->name ?? '',
            'level_id' => $accompany->default_level_id ?? 0,
            'level_code' => $accompany->defaultLevel->level_code ?? '',
            'level_name' => $accompany->defaultLevel->level_name ?? '',
            'mobile' => $accompany->mobile,
            'email' => $accompany->email,
            'birthday' => $accompany->birthday ? date('Y-m-d', $accompany->birthday) : '',
            'voice_auth' => $accompany->voice_auth ?? '',
            'voice_auth_duration' => intval($accompany->voice_auth_duration ?? 0),
            'real_photo' => $accompany->real_photo ?? '',
            'audit_status' => $accompany->audit_status,
            'audit_remark' => $accompany->audit_remark ?? '',
            'audit_time' => $accompany->audit_time ? date('Y-m-d H:i:s', $accompany->audit_time) : '',
            'status' => $accompany->status,
            'create_time' => $accompany->create_time ? date('Y-m-d H:i:s', $accompany->create_time) : '',
        ];
    }

    /**
     * 获取我的陪玩信息
     * @param int $userId 用户ID
     * @return array|null
     */
    public function getMyInfo(int $userId): ?array
    {
        $accompany = Accompany::where('user_id', $userId)
            ->with(['type', 'user'])
            ->find();

        if (!$accompany) {
            return null;
        }

        $pst = (new PresenceService())->getOnlineState($userId);

        return [
            'id' => $accompany->id,
            'type_id' => $accompany->type_id,
            'type_name' => $accompany->type->name ?? '',
            'invite_code' => $accompany->user->invite_code ?? '',
            'mobile' => $accompany->mobile,
            'email' => $accompany->email,
            'birthday' => $accompany->birthday ? date('Y-m-d', $accompany->birthday) : '',
            'voice_auth' => $accompany->voice_auth,
            'real_photo' => $accompany->real_photo,
            'rating' => floatval($accompany->rating ?? 0),
            'order_count' => intval($accompany->order_count ?? 0),
            'presence_status' => $pst['presence_status'],
            'work_status' => $pst['work_status'],
            'online_state' => $pst['online_state'],
            'last_seen' => $pst['last_seen'],
            'online_status' => ($pst['online_state'] === 'offline') ? 'offline' : 'online',
            'audit_status' => $accompany->audit_status,
            'audit_remark' => $accompany->audit_remark,
            'audit_time' => $accompany->audit_time ? date('Y-m-d H:i:s', $accompany->audit_time) : '',
            'status' => $accompany->status,
            'create_time' => $accompany->create_time ? date('Y-m-d H:i:s', $accompany->create_time) : '',
        ];
    }

    /**
     * 获取游戏详情
     * @param int $id 游戏ID
     * @return array|null
     */
    public function getGameDetail(int $id): ?array
    {
        $game = Game::with(['category', 'gameAccompanyTypes' => fn($q) => $q->with('levels')])->find($id);
        if (!$game) {
            return null;
        }
        // 陪玩类型及等级（不包含明星级），包含各自的表单配置
        $accompanyTypes = $this->getGameAccompanyTypes($id) ?? [];

        return [
            'id' => $game->id,
            'category_id' => $game->category_id,
            'category_name' => $game->category->name ?? '',
            'name' => $game->name,
            'icon' => $game->icon,
            'price_unit' => $game->price_unit ?? 'hour',
            'accompany_types' => $accompanyTypes,
            'is_hot' => $game->is_hot,
            'status' => $game->status,
            'weigh' => $game->weigh,
            'create_time' => $game->create_time ? date('Y-m-d H:i:s', $game->create_time) : '',
            'update_time' => $game->update_time ? date('Y-m-d H:i:s', $game->update_time) : '',
        ];
    }

    /**
     * 根据游戏ID获取陪玩类型及对应等级（不包含明星级）
     * 说明：
     * - type_id          为“原陪玩类型表”的ID（site_accompany_type.id）
     * - game_type_id     为“游戏维度陪玩类型表”的ID（site_game_accompany_type.id）
     * 前端在调用 /api/accompany/apply 时使用 type_id；调用游戏相关接口时，如需用到游戏维度配置，可使用 game_type_id。
     * @param int $gameId
     * @return array|null 返回null表示游戏不存在或已禁用
     */
    public function getGameAccompanyTypes(int $gameId): ?array
    {
        $game = Game::where('status', 'enable')
            ->with([
                'gameAccompanyTypes' => function ($q) {
                    $q->where('status', 'enable')
                        ->with(['levels' => function ($lq) {
                            $lq->where('level_code', '<>', 'star');
                        }])
                        ->order('weigh', 'desc');
                },
            ])
            ->find($gameId);

        if (!$game) {
            return null;
        }

        $result = [];
        foreach ($game->gameAccompanyTypes ?? [] as $type) {
            $levels = [];
            foreach ($type->levels ?? [] as $level) {
                $levels[] = [
                    'id'         => $level->id,
                    'level_code' => $level->level_code,
                    'level_name' => $level->level_name,
                    'min_price'  => (float)$level->min_price,
                    'max_price'  => (float)$level->max_price,
                    'weigh'      => (int)$level->weigh,
                ];
            }

            // 通过 type_kind 找到原陪玩类型表中的对应记录
            $accompanyType = Type::where('type_kind', $type->type_kind)->find();

            $result[] = [
                'type_id'       => $accompanyType ? (int)$accompanyType->id : 0,            // 原陪玩类型表ID
                'type_name'     => $accompanyType->name ?? '',                             // 原陪玩类型名称
                'game_type_id'  => (int)$type->id,                                         // 游戏维度陪玩类型ID
                'type_kind'     => $type->type_kind,
                'type_label'    => $type->type_kind === GameAccompanyType::KIND_ENTERTAINMENT ? '娱乐陪' : '技术陪',
                'form_config'   => $type->form_config ?? [],
                'levels'        => $levels,
            ];
        }

        return $result;
    }

    /**
     * 获取游戏列表（树状结构：分类->游戏）
     * @param int|null $userId 用户ID（可选，如果提供且isForAuth为true，则排除已提交认证的游戏）
     * @param bool $isForAuth 是否用于游戏认证场景（如果是，则排除已提交认证的游戏）
     * @return array
     */
    public function getGameList(?int $userId = null, bool $isForAuth = false): array
    {
        // 获取所有启用的游戏分类
        $categories = Category::where('status', 'enable')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->select();

        // 获取所有启用的游戏
        $games = Game::where('status', 'enable')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->select();

        // 如果用于游戏认证场景，排除已提交认证的游戏
        $excludedGameIds = [];
        if ($isForAuth && $userId) {
            $accompany = Accompany::where('user_id', $userId)->find();
            if ($accompany) {
                // 获取已提交认证的游戏ID列表（包括所有状态的认证，不仅仅是pending）
                $authGameIds = GameAuth::where('accompany_id', $accompany->id)
                    ->column('game_id');
                $excludedGameIds = array_unique($authGameIds);
            }
        }

        // 按分类ID分组游戏
        $gamesByCategory = [];
        foreach ($games as $game) {
            // 如果用于游戏认证场景，跳过已提交认证的游戏
            if ($isForAuth && in_array($game->id, $excludedGameIds)) {
                continue;
            }

            $categoryId = $game->category_id ?: 0; // 如果没有分类，归到0
            if (!isset($gamesByCategory[$categoryId])) {
                $gamesByCategory[$categoryId] = [];
            }
            $gamesByCategory[$categoryId][] = [
                'id' => $game->id,
                'name' => $game->name,
                'icon' => $game->icon,
                'category_id' => $game->category_id,
                'is_hot' => $game->is_hot,
            ];
        }

        // 构建树状结构
        $result = [];
        foreach ($categories as $category) {
            $categoryId = $category->id;
            $children = $gamesByCategory[$categoryId] ?? [];
            
            // 只返回有游戏的分类
            if (!empty($children)) {
                $result[] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'children' => $children,
                ];
            }
        }

        // 如果有未分类的游戏（category_id为0或null），也添加到结果中
        if (isset($gamesByCategory[0]) && !empty($gamesByCategory[0])) {
            array_unshift($result, [
                'id' => 0,
                'name' => '未分类',
                'children' => $gamesByCategory[0],
            ]);
        }

        return $result;
    }

    /**
     * 获取游戏认证详情
     * @param int $gameAuthId 游戏认证ID
     * @param int $userId 用户ID（用于验证权限）
     * @return array|null
     */
    public function getGameAuthDetail(int $gameAuthId, int $userId): ?array
    {
        $accompany = Accompany::where('user_id', $userId)->find();
        if (!$accompany) {
            return null;
        }

        $gameAuth = GameAuth::where('id', $gameAuthId)
            ->where('accompany_id', $accompany->id)
            ->with(['game', 'type', 'level'])
            ->find();

        if (!$gameAuth) {
            return null;
        }

        return [
            'id' => $gameAuth->id,
            'accompany_id' => $gameAuth->accompany_id,
            'user_id' => $gameAuth->user_id,
            'game_id' => $gameAuth->game_id,
            'game_name' => $gameAuth->game->name ?? '',
            'game_icon' => $gameAuth->game->icon ?? '',
            'type_id' => $gameAuth->type_id,
            'type_name' => $gameAuth->type->name ?? '',
            'level_id' => $gameAuth->level_id,
            'level_code' => $gameAuth->level->level_code ?? '',
            'level_name' => $gameAuth->level->level_name ?? '',
            'skill_intro' => $gameAuth->skill_intro,
            'form_data' => $gameAuth->form_data ?? [],
            'audit_status' => $gameAuth->audit_status,
            'audit_remark' => $gameAuth->audit_remark,
            'audit_time' => $gameAuth->audit_time ? date('Y-m-d H:i:s', $gameAuth->audit_time) : '',
            'create_time' => $gameAuth->create_time ? date('Y-m-d H:i:s', $gameAuth->create_time) : '',
            'update_time' => $gameAuth->update_time ? date('Y-m-d H:i:s', $gameAuth->update_time) : '',
        ];
    }

    /**
     * 获取我的游戏认证列表
     * @param int $userId 用户ID
     * @return array
     */
    public function getMyGameAuthList(int $userId): array
    {
        $accompany = Accompany::where('user_id', $userId)->find();
        if (!$accompany) {
            return [];
        }

        $list = GameAuth::where('accompany_id', $accompany->id)
            ->with(['game'])
            ->where('audit_status','<>','pass')
            ->order('id', 'desc')
            ->select();

        $result = [];
        foreach ($list as $item) {
            $result[] = [
                'id' => $item->id,
                'game_id' => $item->game_id,
                'game_name' => $item->game->name ?? '',
                'game_icon' => $item->game->icon ?? '',
                'skill_intro' => $item->skill_intro,
                'form_data' => $item->form_data,
                'audit_status' => $item->audit_status,
                'audit_remark' => $item->audit_remark,
                'audit_time' => $item->audit_time ? date('Y-m-d H:i:s', $item->audit_time) : '',
                'create_time' => $item->create_time ? date('Y-m-d H:i:s', $item->create_time) : '',
            ];
        }

        return $result;
    }

    /**
     * 游戏认证审核通过后，创建游戏名片
     * @param int $gameAuthId 游戏认证ID
     * @return int 游戏名片ID
     * @throws \Exception
     */
    public function createGameCardAfterGameAuthPass(int $gameAuthId): int
    {
        $gameAuth = GameAuth::find($gameAuthId);
        if (!$gameAuth) {
            throw new \Exception('游戏认证记录不存在');
        }

        return $this->createGameCardAfterGameAuthPassByGameAuth($gameAuth);
    }

    /**
     * 游戏认证审核通过后，创建游戏名片（使用已加载的 GameAuth，避免事务内重复查询导致读不到最新状态）
     * @param GameAuth $gameAuth 游戏认证模型
     * @return int 游戏名片ID
     * @throws \Exception
     */
    public function createGameCardAfterGameAuthPassByGameAuth(GameAuth $gameAuth): int
    {
        if ($gameAuth->audit_status !== 'pass') {
            throw new \Exception('游戏认证未通过，无法创建游戏名片');
        }

        // 检查游戏名片是否已存在
        $gameCard = GameCard::where('accompany_id', $gameAuth->accompany_id)
            ->where('game_id', $gameAuth->game_id)
            ->find();

        // 计算名片对应的等级（来自游戏认证的 level_id -> game_accompany_level）
        $cardLevelId = (int)($gameAuth->level_id ?? 0);

        if (!$gameCard) {
            // 获取陪玩信息以获取user_id
            $accompany = Accompany::find($gameAuth->accompany_id);
            $userId = $accompany ? $accompany->user_id : ($gameAuth->user_id ?? 0);

            // 创建游戏名片（未完善状态）
            try {
                $gameCard = GameCard::create([
                    'accompany_id' => $gameAuth->accompany_id,
                    'user_id' => $userId,
                    'game_id' => $gameAuth->game_id,
                    'type_id' => (int)($gameAuth->type_id ?? 0),
                    'level_id' => $cardLevelId,
                    'price' => 0,
                    'rank_tag' => '',
                    'intro' => '',
                    'home_image' => '',
                    'voice_intro' => '',
                    'voice_intro_duration' => 0,
                    'home_photos' => [],
                    'price_audit_status' => 'none',
                    'is_complete' => 0,
                    'is_priority' => 1,
                    'status' => 'enable',
                ]);
            } catch (\Throwable $e) {
                // 兼容并发/重复创建导致的唯一索引冲突：直接返回已存在的记录
                $exists = GameCard::where('accompany_id', $gameAuth->accompany_id)
                    ->where('game_id', $gameAuth->game_id)
                    ->find();
                if ($exists) {
                    $gameCard = $exists;
                } else {
                    throw $e;
                }
            }
        } else {
            // 如果已存在：确保 user_id 设置，并用最新认证的类型与等级覆盖名片上的类型与等级
            $needSave = false;
            if (!$gameCard->user_id) {
                $accompany = Accompany::find($gameAuth->accompany_id);
                if ($accompany) {
                    $gameCard->user_id = $accompany->user_id;
                    $needSave = true;
                }
            }
            if ($cardLevelId > 0 && $gameCard->level_id !== $cardLevelId) {
                $gameCard->level_id = $cardLevelId;
                $needSave = true;
            }
            if ($gameAuth->type_id && $gameCard->type_id !== (int)$gameAuth->type_id) {
                $gameCard->type_id = (int)$gameAuth->type_id;
                $needSave = true;
            }
            if ($needSave) {
                $gameCard->save();
            }
        }

        return $gameCard->id;
    }

    /**
     * 检查游戏名片信息是否完善
     * @param GameCard $gameCard 游戏名片对象
     * @return bool
     */
    public function checkGameCardComplete(GameCard $gameCard): bool
    {
        // 必填字段检查
        if (empty($gameCard->price) || $gameCard->price <= 0) {
            return false;
        }
        if (empty($gameCard->intro) || trim($gameCard->intro) === '') {
            return false;
        }
        // if (empty($gameCard->home_image) || trim($gameCard->home_image) === '') {
        //     return false;
        // }

        // 价格审核状态检查（价格必须没问题）
        if ($gameCard->price_audit_status !== 'none' && $gameCard->price_audit_status !== 'pass') {
            return false;
        }

        return true;
    }

    /**
     * 陪玩审核通过后，创建游戏认证记录
     * @param int $accompanyId 陪玩ID
     * @return bool
     * @throws \Exception
     */
    public function createGameAuthAfterAuditPass(int $accompanyId): bool
    {
        $accompany = Accompany::find($accompanyId);
        if (!$accompany) {
            throw new \Exception('陪玩记录不存在');
        }

        // 获取申请时选择的游戏ID
        $gameId = $accompany->game_id ?? 0;
        if (!$gameId) {
            // 如果没有game_id，说明申请时没有选择游戏，不需要创建游戏认证
            return true;
        }

        // 验证游戏是否存在
        $game = Game::where('id', $gameId)
            ->where('status', 'enable')
            ->find();
        if (!$game) {
            // 游戏不存在或已禁用，不创建游戏认证
            return true;
        }

        // 根据陪玩类型自动匹配游戏下的陪玩大类（娱乐陪/技术陪），并为游戏认证设置一个默认等级（非明星级，取权重最高的等级）
        $defaultLevelId = 0;
        if ($accompany->type_id) {
            $accompanyType = Type::find($accompany->type_id);
            if ($accompanyType) {
                // 优先使用陪玩类型表上的 type_kind 字段，与游戏陪玩类型表的 type_kind 一致
                $typeKind = $accompanyType->type_kind ?? null;
                // 兼容旧数据：如果没有配置 type_kind，则继续按名称匹配
                if (!$typeKind) {
                    $typeName = $accompanyType->name;
                    if ($typeName === '娱乐陪') {
                        $typeKind = GameAccompanyType::KIND_ENTERTAINMENT;
                    } elseif ($typeName === '技术陪') {
                        $typeKind = GameAccompanyType::KIND_TECHNICAL;
                    }
                }
                if ($typeKind !== null) {
                    $gameType = GameAccompanyType::where('game_id', $gameId)
                        ->where('type_kind', $typeKind)
                        ->where('status', 'enable')
                        ->order('weigh', 'desc')
                        ->find();
                    if ($gameType) {
                        // 如果入驻时已经选择了默认等级，并且该等级属于当前游戏+当前类型，则优先使用该等级
                        if ($accompany->default_level_id) {
                            $level = GameAccompanyLevel::where('id', $accompany->default_level_id)
                                ->where('game_accompany_type_id', $gameType->id)
                                ->where('level_code', '<>', 'star')
                                ->find();
                        } else {
                            $level = null;
                        }
                        // 否则 fallback 为该类型下权重最高的等级（非明星级）
                        if (!$level) {
                            $level = GameAccompanyLevel::where('game_accompany_type_id', $gameType->id)
                                ->where('level_code', '<>', 'star')
                                ->order('weigh', 'desc')
                                ->find();
                        }
                        if ($level) {
                            $defaultLevelId = (int)$level->id;
                        }
                    }
                }
            }
        }

        // 注意：这里不使用事务，因为调用方（控制器）已经开启了事务
        // 检查游戏认证是否已存在
        $gameAuth = GameAuth::where('accompany_id', $accompanyId)
            ->where('game_id', $gameId)
            ->find();

        if (!$gameAuth) {
            // 创建游戏认证记录，状态直接为pass（审核通过）
            $gameAuth = GameAuth::create([
                'accompany_id' => $accompanyId,
                'user_id' => $accompany->user_id,
                'game_id' => $gameId,
                'type_id' => $accompany->type_id,
                'level_id' => $defaultLevelId,
                'audit_status' => 'pass',
                'audit_time' => time(),
            ]);
        } else {
            // 如果已存在，更新状态为pass、user_id、type_id和默认等级（仅当原来没有等级时）
            $gameAuth->audit_status = 'pass';
            $gameAuth->audit_time = time();
            if (!$gameAuth->user_id) {
                $gameAuth->user_id = $accompany->user_id;
            }
            // 同步陪玩类型到游戏认证
            $gameAuth->type_id = $accompany->type_id;
            if (!$gameAuth->level_id && $defaultLevelId) {
                $gameAuth->level_id = $defaultLevelId;
            }
            $gameAuth->save();
        }

        // 游戏认证创建/更新后，自动创建游戏名片（未完善状态）
        $this->createGameCardAfterGameAuthPassByGameAuth($gameAuth);

        return true;
    }

    /**
     * 搜索陪玩（游戏名片）
     * @param array $params 查询参数
     * @return array
     */
    public function searchAccompany(array $params = []): array
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $keyword = $params['keyword'] ?? '';
        $gameId = $params['game_id'] ?? 0;
        $randToken = trim((string)($params['rand_token'] ?? ''));

        // 如果有关键词搜索，记录到热门搜索
        if (!empty($keyword)) {
            try {
                $hotSearchService = new HotSearchService();
                $hotSearchService->recordSearch('accompany', $keyword);
            } catch (\Exception $e) {
                // 记录失败不影响搜索功能，只记录日志
                \think\facade\Log::error('记录陪玩搜索关键词失败：' . $e->getMessage());
            }
        }

        $where = [
            ['status', '=', 'enable'],
            ['is_complete', '=', 1], // 只显示信息完善的
            ['price_audit_status', 'in', ['none', 'pass']], // 价格已审核通过或无需审核
        ];

        // 排除已被后台禁用的陪玩名下的所有名片（陪玩禁用后卡片不再展示）
        $disabledAccompanyIds = Accompany::where('status', 'disable')->column('id');
        if (!empty($disabledAccompanyIds)) {
            $where[] = ['accompany_id', 'not in', $disabledAccompanyIds];
        }

        $query = GameCard::with(['game', 'user', 'accompany'])
            ->where($where);

        // 如果指定了游戏ID
        if ($gameId > 0) {
            $query->where('game_id', $gameId);
        }

        // 如果有关键词，搜索游戏名称、名片介绍、用户昵称、邀请码（模糊匹配对应用户）
        if (!empty($keyword)) {
            // 先通过关联查询获取匹配的游戏ID和用户ID
            $gameIds = Game::where('name', 'like', '%' . $keyword . '%')
                ->where('status', 'enable')
                ->column('id');
            
            $userIds = \app\common\model\User::where('nickname', 'like', '%' . $keyword . '%')
                ->column('id');

            $inviteUserIds = UserInvite::where('invite_code', 'like', '%' . $keyword . '%')
                ->column('user_id');
            
            $query->where(function ($query) use ($keyword, $gameIds, $userIds, $inviteUserIds) {
                $query->where('intro', 'like', '%' . $keyword . '%');
                if (!empty($gameIds)) {
                    $query->whereOr('game_id', 'in', $gameIds);
                }
                if (!empty($userIds)) {
                    $query->whereOr('user_id', 'in', $userIds);
                }
                if (!empty($inviteUserIds)) {
                    $query->whereOr('user_id', 'in', $inviteUserIds);
                }
            });
        }

        // 随机分页（预生成随机队列）
        $randQueue = new RandomQueueService();
        $filters = [
            'keyword' => trim((string)$keyword),
            'game_id' => (int)$gameId,
        ];
        $filtersHash = $randQueue->buildFiltersHash($filters);
        $meta = $randQueue->getMeta('accompany_search', $randToken);
        if (!$meta || ($meta['filters_hash'] ?? '') !== $filtersHash) {
            $total = (int)$query->count();
            $maxIds = (int)(config('random_queue.max_ids') ?? 8000);
            $ids = $query->order('weigh', 'desc')
                ->order('id', 'desc')
                ->limit($maxIds > 0 ? $maxIds : 8000)
                ->column('id');
            $randToken = $randQueue->initQueue('accompany_search', $filtersHash, $ids, $total);
        }

        $ids = $randQueue->sliceIds('accompany_search', $randToken, (int)$page, (int)$limit);
        $meta2 = $randQueue->getMeta('accompany_search', $randToken);
        $total = (int)($meta2['total'] ?? 0);

        $items = [];
        if (!empty($ids)) {
            $rows = GameCard::with(['game', 'user', 'accompany'])
                ->where($where)
                ->whereIn('id', $ids)
                ->select();
            $map = [];
            foreach ($rows as $r) {
                $map[(int)$r->id] = $r;
            }
            foreach ($ids as $id) {
                if (isset($map[$id])) {
                    $items[] = $map[$id];
                }
            }
        }

        $result = [];
        foreach ($items as $item) {
            $result[] = [
                'id' => $item->id,
                'user_id' => $item->user_id,
                'user_nickname' => $item->user->nickname ?? '',
                'user_avatar' => $item->user->avatar ?? '',
                'invite_code' => $item->user->invite_code ?? '',
                'game_id' => $item->game_id,
                'game_name' => $item->game->name ?? '',
                'game_icon' => $item->game->icon ?? '',
                'price' => floatval($item->price),
                'rank_tag' => $item->rank_tag ?? '',
                'intro' => $item->intro,
                'home_image' => $item->home_image,
                'voice_intro' => $item->voice_intro,
                'voice_intro_duration' => intval($item->voice_intro_duration ?? 0),
                'home_photos' => $item->home_photos,
                'is_complete' => $item->is_complete ?? 0,
                'is_priority' => $item->is_priority ?? 1,
                'create_time' => $item->create_time ? date('Y-m-d H:i:s', $item->create_time) : '',
            ];
        }

        return [
            'list' => $result,
            'total' => $total,
            'page' => (int)$page,
            'limit' => (int)$limit,
            'rand_token' => $randToken,
        ];
    }

    /**
     * 获取我的游戏名片列表
     * @param int $userId 用户ID
     * @return array
     */
    public function getMyGameCardList(int $userId): array
    {
        $accompany = Accompany::where('user_id', $userId)->find();
        if (!$accompany) {
            return [];
        }

        $list = GameCard::where('accompany_id', $accompany->id)
            ->with(['game', 'level.gameAccompanyType', 'type'])
            ->order('id', 'desc')
            ->select();

        $result = [];
        foreach ($list as $item) {
            $level = $item->level;
            $levelType = $level ? $level->gameAccompanyType : null;
            $typeKind = $levelType->type_kind ?? ($item->type->type_kind ?? '');
            $typeLabel = $typeKind === GameAccompanyType::KIND_TECHNICAL ? '技术陪' : ($typeKind === GameAccompanyType::KIND_ENTERTAINMENT ? '娱乐陪' : '');

            $result[] = [
                'id' => $item->id,
                'game_id' => $item->game_id,
                'game_name' => $item->game->name ?? '',
                'game_icon' => $item->game->icon ?? '',
                'price_unit' => $item->game->price_unit ?? 'hour',
                'price' => floatval($item->price),
                'type_id' => (int)($item->type_id ?? 0),
                'type_kind' => $typeKind,
                'type_label' => $typeLabel,
                'level_id' => $level->id ?? 0,
                'level_code' => $level->level_code ?? '',
                'level_name' => $level->level_name ?? '',
                'level_min_price' => $level ? (float)$level->min_price : 0.0,
                'level_max_price' => $level ? (float)$level->max_price : 0.0,
                'rank_tag' => $item->rank_tag ?? '',
                'intro' => $item->intro,
                'home_image' => $item->home_image,
                'voice_intro' => $item->voice_intro,
                'voice_intro_duration' => intval($item->voice_intro_duration ?? 0),
                'home_photos' => $item->home_photos,
                'price_audit_status' => $item->price_audit_status,
                'price_audit_remark' => $item->price_audit_remark,
                'price_audit_time' => $item->price_audit_time ? date('Y-m-d H:i:s', $item->price_audit_time) : '',
                'is_complete' => $item->is_complete ?? 0,
                'is_priority' => $item->is_priority ?? 1,
                'status' => $item->status,
                'create_time' => $item->create_time ? date('Y-m-d H:i:s', $item->create_time) : '',
            ];
        }

        return $result;
    }

    /**
     * 获取陪玩类型列表
     * @return array
     */
    public function getTypeList(): array
    {
        $list = Type::where('status', 'enable')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->select();

        $result = [];
        foreach ($list as $item) {
            $result[] = [
                'id' => $item->id,
                'name' => $item->name,
            ];
        }

        return $result;
    }

    /**
     * 获取陪玩用户评价列表
     * @param array $params 查询参数
     * @return array
     */
    public function getReviewList(array $params): array
    {
        $accompanyUserId = $params['accompany_user_id'] ?? 0;
        $tagId = $params['tag_id'] ?? 0;
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;

        if (!$accompanyUserId) {
            throw new \Exception('陪玩用户ID不能为空');
        }

        // 基础查询条件：审核通过且启用的评价
        $baseWhere = [
            ['accompany_user_id', '=', $accompanyUserId],
            ['audit_status', '=', 'pass'],
            ['status', '=', 'enable'],
        ];

        // 如果指定了标签ID，需要先获取包含该标签的评价ID列表
        $reviewIds = [];
        if ($tagId > 0) {
            $reviewIds = ReviewTagRelation::where('tag_id', $tagId)
                ->column('review_id');
            if (empty($reviewIds)) {
                // 如果没有找到匹配的评价，返回空结果
                return [
                    'total' => 0,
                    'tags' => [],
                    'list' => [],
                ];
            }
        }

        // 构建查询
        $query = Review::with(['user', 'reviewTags.tag'])
            ->where($baseWhere);

        // 如果指定了标签ID，添加评价ID筛选
        if (!empty($reviewIds)) {
            $query->where('id', 'in', $reviewIds);
        }

        // 获取总数量
        $total = $query->count();

        // 获取评价列表
        $list = $query->order('create_time', 'desc')
            ->order('id', 'desc')
            ->paginate([
                'list_rows' => (int)$limit,
                'page' => (int)$page,
            ]);

        // 格式化评价列表
        $reviewList = [];
        foreach ($list->items() as $review) {
            // 获取评价标签
            $tags = [];
            if ($review->reviewTags) {
                foreach ($review->reviewTags as $relation) {
                    if ($relation->tag) {
                        $tags[] = [
                            'id' => $relation->tag->id,
                            'name' => $relation->tag->name,
                        ];
                    }
                }
            }
            $nickname = $review->user->nickname ?? '';
            $avatar = $review->user->avatar ?? '';
            if (intval($review->is_anonymous ?? 0) === 1) {
                $nickname = '匿名用户';
                $avatar = '/static/images/avatar1.png';
            }
            $reviewList[] = [
                'id' => $review->id,
                'user_id' => $review->user_id,
                'user_nickname' => $nickname,
                'user_avatar' => $avatar,
                'rating' => floatval($review->rating ?? 0),
                'content' => $review->content ?? '',
                'images' => $review->images ?? [],
                'tags' => $tags,
                'create_time' => $review->create_time ? date('Y-m-d H:i:s', $review->create_time) : '',
            ];
        }

        // 获取所有标签及其评价数量
        $allTags = ReviewTag::where('status', 'enable')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->select();

        $tagList = [];
        foreach ($allTags as $tag) {
            // 统计该标签在该陪玩用户下的评价数量
            $tagReviewIds = ReviewTagRelation::where('tag_id', $tag->id)
                ->column('review_id');
            
            $tagCount = 0;
            if (!empty($tagReviewIds)) {
                $tagCount = Review::where($baseWhere)
                    ->where('id', 'in', $tagReviewIds)
                    ->count();
            }

            $tagList[] = [
                'id' => $tag->id,
                'name' => $tag->name,
                'count' => $tagCount,
            ];
        }

        return [
            'total' => $total,
            'tags' => $tagList,
            'list' => $reviewList,
        ];
    }

    /**
     * 获取游戏名片详情
     * @param int $id 游戏名片ID
     * @return array|null
     */
    public function getGameCardDetail(int $id): ?array
    {
        // 获取游戏名片信息，关联游戏
        $gameCard = GameCard::with(['game', 'user', 'type', 'level.gameAccompanyType', 'accompany'])
            ->where('id', $id)
            ->where('status', 'enable')
            ->find();

        if (!$gameCard) {
            return null;
        }

        // 陪玩被后台禁用后，名片详情不再展示
        if (!$gameCard->accompany || $gameCard->accompany->status !== 'enable') {
            return null;
        }

        $game = $gameCard->game;
        if (!$game) {
            return null;
        }

        $level = $gameCard->level;
        $levelType = $level ? $level->gameAccompanyType : null;
        $typeKind = $levelType->type_kind ?? ($gameCard->type->type_kind ?? '');
        $typeLabel = $typeKind === GameAccompanyType::KIND_TECHNICAL ? '技术陪' : ($typeKind === GameAccompanyType::KIND_ENTERTAINMENT ? '娱乐陪' : '');

        return [
            'id' => $gameCard->id,
            'accompany_id' => $gameCard->accompany_id,
            'user_id' => $gameCard->user_id,
            'invite_code' => $gameCard->user->invite_code ?? '',
            'game_id' => $gameCard->game_id,
            'game_name' => $game->name ?? '',
            'game_icon' => $game->icon ?? '',
            'price_unit' => $game->price_unit ?? 'hour',
            'price' => floatval($gameCard->price ?? 0),
            'type_id' => (int)($gameCard->type_id ?? 0),
            'type_kind' => $typeKind,
            'type_label' => $typeLabel,
            'level_id' => $level->id ?? 0,
            'level_code' => $level->level_code ?? '',
            'level_name' => $level->level_name ?? '',
            'level_min_price' => $level ? (float)$level->min_price : 0.0,
            'level_max_price' => $level ? (float)$level->max_price : 0.0,
            'rank_tag' => $gameCard->rank_tag ?? '',
            'intro' => $gameCard->intro ?? '',
            'home_image' => $gameCard->home_image ?? '',
            'voice_intro' => $gameCard->voice_intro ?? '',
            'voice_intro_duration' => intval($gameCard->voice_intro_duration ?? 0),
            'home_photos' => $gameCard->home_photos ?? [],
            'is_priority' => intval($gameCard->is_priority ?? 0),
            'create_time' => $gameCard->create_time ? date('Y-m-d H:i:s', $gameCard->create_time) : '',
        ];
    }

    /**
     * 设置陪玩上线状态（已废弃：在线由心跳维护，接单中由订单同步）
     * @param int $userId 用户ID
     * @param string $status 状态：online=上线,offline=下线
     * @throws \Exception
     */
    public function setOnlineStatus(int $userId, string $status): void
    {
        $accompany = Accompany::where('user_id', $userId)->find();
        if (!$accompany) {
            throw new \Exception('陪玩信息不存在');
        }

        if ($accompany->audit_status !== 'pass') {
            throw new \Exception('陪玩入驻审核未通过');
        }

        if ($accompany->status !== 'enable') {
            throw new \Exception('陪玩状态异常');
        }

        if ($status !== 'online' && $status !== 'offline') {
            throw new \Exception('状态参数错误，只支持online或offline');
        }

        throw new \Exception('在线状态已改为自动识别，无需手动设置。请保持 App 心跳；接单中由订单状态自动同步。');
    }
}
