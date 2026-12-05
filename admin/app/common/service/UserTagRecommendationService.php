<?php

namespace app\common\service;

use app\admin\service\UserTagWeightService;
use app\admin\model\accompany\GameCard;
use app\admin\model\accompany\Accompany;
use app\admin\model\User;
use app\admin\model\post\Post as PostModel;
use app\admin\model\gameZone\GameZone as GameZoneModel;
use app\admin\model\merchant\Club as ClubModel;
use app\admin\model\game\Game as GameModel;

class UserTagRecommendationService
{
    /**
     * 获取用户标签关键词及权重映射
     * @param int $userId 用户ID
     * @param int $limit  标签数量上限
     * @return array{keywords: string[], weights: array<string,int>}
     */
    public function getUserTagKeywords(int $userId, int $limit = 10): array
    {
        $weightService = new UserTagWeightService();
        $topTags = $weightService->getTopTags($userId, $limit);
        $keywords = [];
        $weights = [];
        foreach ($topTags as $t) {
            $name = (string)($t['tag']['name'] ?? '');
            if ($name !== '') {
                $keywords[] = mb_strtolower($name);
                $weights[$name] = (int)($t['total_weight'] ?? 0);
            }
        }
        return ['keywords' => $keywords, 'weights' => $weights];
    }
    /**
     * 基于用户标签推荐陪玩内容（游戏名片）
     * @param int $userId 用户ID
     * @param int $limit  返回数量
     * @return array
     */
    public function recommendAccompanyByUserTags(int $userId, int $limit = 10): array
    {
        $weightService = new UserTagWeightService();
        $topTags = $weightService->getTopTags($userId, 10);

        $keywords = [];
        $weights = [];
        foreach ($topTags as $t) {
            $name = (string)($t['tag']['name'] ?? '');
            if ($name !== '') {
                $keywords[] = mb_strtolower($name);
                $weights[$name] = (int)($t['total_weight'] ?? 0);
            }
        }

        // 基础筛选：启用、审核通过、信息完善的游戏名片
        $query = GameCard::with(['accompany', 'user', 'game'])
            ->where('status', 'enable')
            ->where('is_complete', 1)
            ->where('price_audit_status', 'in', ['none', 'pass']);

        // 仅推荐属于启用且审核通过的陪玩
        $accompanyIds = Accompany::where('status', 'enable')
            ->where('audit_status', 'pass')
            ->column('id');
        if (empty($accompanyIds)) {
            return [];
        }
        $query->where('accompany_id', 'in', $accompanyIds);

        // 如果有关键词，根据昵称/游戏名/名片简介/等级标签做模糊匹配
        if (!empty($keywords)) {
            $query->where(function ($q) use ($keywords) {
                foreach ($keywords as $kw) {
                    $like = '%' . $kw . '%';
                    $q->whereOr('intro', 'like', $like)
                      ->whereOr('rank_tag', 'like', $like);
                }
                // 用户昵称与游戏名需通过关联查询列出ID进行过滤
                $userIds = User::where(function ($uq) use ($keywords) {
                    foreach ($keywords as $kw) {
                        $uq->whereOr('nickname', 'like', '%' . $kw . '%');
                    }
                })->column('id');
                if (!empty($userIds)) {
                    $q->whereOr('user_id', 'in', $userIds);
                }
                
                $gameIds = GameModel::where(function ($gq) use ($keywords) {
                    foreach ($keywords as $kw) {
                        $gq->whereOr('name', 'like', '%' . $kw . '%');
                    }
                })->column('id');
                if (!empty($gameIds)) {
                    $q->whereOr('game_id', 'in', $gameIds);
                }
            });
        }

        // 先取一定数量的候选，后续在内存中按匹配得分排序
        $candidates = $query->order('is_priority', 'desc')
            ->order('create_time', 'desc')
            ->order('id', 'desc')
            ->limit($limit * 3)
            ->select();

        // 计算匹配得分：按关键词在字段中的出现加权（使用标签权重）
        $scored = [];
        foreach ($candidates as $item) {
            $fields = [];
            $fields[] = mb_strtolower((string)($item->intro ?? ''));
            $fields[] = mb_strtolower((string)($item->rank_tag ?? ''));
            $nickname = $item->user ? mb_strtolower((string)($item->user->nickname ?? '')) : '';
            $fields[] = $nickname;
            $gameName = $item->game ? mb_strtolower((string)($item->game->name ?? '')) : '';
            $fields[] = $gameName;

            $score = 0;
            foreach ($keywords as $kw) {
                if ($kw === '') {
                    continue;
                }
                $w = (int)($weights[$kw] ?? 1);
                foreach ($fields as $text) {
                    if ($text !== '' && mb_strpos($text, $kw) !== false) {
                        $score += $w;
                        break;
                    }
                }
            }

            $scored[] = [
                'score' => $score,
                'item'  => $item,
            ];
        }

        // 排序：匹配分数降序，其次 is_priority、create_time、id
        usort($scored, function ($a, $b) {
            if ($a['score'] === $b['score']) {
                $ap = (int)($a['item']->is_priority ?? 0);
                $bp = (int)($b['item']->is_priority ?? 0);
                if ($ap === $bp) {
                    $at = (int)($a['item']->create_time ?? 0);
                    $bt = (int)($b['item']->create_time ?? 0);
                    if ($at === $bt) {
                        return ($b['item']->id ?? 0) <=> ($a['item']->id ?? 0);
                    }
                    return $bt <=> $at;
                }
                return $bp <=> $ap;
            }
            return $b['score'] <=> $a['score'];
        });

        $scored = array_slice($scored, 0, $limit);

        // 输出结构与 TeamService::getRelatedAccompany 相近，便于前端复用
        $result = [];
        foreach ($scored as $row) {
            $item = $row['item'];
            $user = $item->user;
            $accompany = $item->accompany;
            $game = $item->game;

            $typeId = 0;
            $typeName = '';
            $gameAuth = \app\admin\model\accompany\GameAuth::where('accompany_id', $item->accompany_id)
                ->where('game_id', $item->game_id)
                ->where('audit_status', 'pass')
                ->find();
            if ($gameAuth && $gameAuth->type_id > 0) {
                $typeId = $gameAuth->type_id;
                $type = \app\admin\model\accompany\Type::find($typeId);
                $typeName = $type ? $type->name : '';
            }

            $gender = $user ? ($user->gender ?? 0) : 0;
            $nickname = $user ? ($user->nickname ?? '') : '';
            $rating = $accompany ? floatval($accompany->rating ?? 0) : 0;
            $gameName = $game ? ($game->name ?? '') : '';
            $gameIcon = $game ? ($game->icon ?? '') : '';
            $priceUnit = $game ? ($game->price_unit ?? 'hour') : 'hour';

            $result[] = [
                'id' => $item->id,
                'accompany_id' => $item->accompany_id,
                'user_id' => $item->user_id,
                'game_id' => $item->game_id,
                'game_name' => $gameName,
                'game_icon' => $gameIcon,
                'price_unit' => $priceUnit,
                'type_id' => $typeId,
                'type_name' => $typeName,
                'intro' => $item->intro ?? '',
                'price' => floatval($item->price ?? 0),
                'gender' => intval($gender),
                'nickname' => $nickname,
                'rating' => $rating,
                'rank_tag' => $item->rank_tag ?? '',
                'voice_intro' => $item->voice_intro ?? '',
                'voice_intro_duration' => intval($item->voice_intro_duration ?? 0),
                'home_image' => $item->home_image ?? '',
                'is_priority' => intval($item->is_priority ?? 0),
            ];
        }

        return $result;
    }

    /**
     * 基于用户标签推荐帖子
     * @param int $userId 用户ID
     * @param int $limit  返回数量
     * @return array
     */
    public function recommendPostsByUserTags(int $userId, int $limit = 10): array
    {
        $weightService = new UserTagWeightService();
        $topTags = $weightService->getTopTags($userId, 10);

        $keywords = [];
        $weights = [];
        foreach ($topTags as $t) {
            $name = (string)($t['tag']['name'] ?? '');
            if ($name !== '') {
                $keywords[] = mb_strtolower($name);
                $weights[$name] = (int)($t['total_weight'] ?? 0);
            }
        }

        $query = PostModel::with(['user'])
            ->where('status', 'enable')
            ->where('audit_status', 'pass');

        if (!empty($keywords)) {
            $query->where(function ($q) use ($keywords) {
                foreach ($keywords as $kw) {
                    $like = '%' . $kw . '%';
                    $q->whereOr('title', 'like', $like)
                      ->whereOr('content', 'like', $like);
                }
            });
        }

        $candidates = $query->order('create_time', 'desc')
            ->order('id', 'desc')
            ->limit($limit * 3)
            ->select();

        $scored = [];
        foreach ($candidates as $item) {
            $fields = [];
            $fields[] = mb_strtolower((string)($item->title ?? ''));
            $fields[] = mb_strtolower((string)($item->content ?? ''));
            $nickname = $item->user ? mb_strtolower((string)($item->user->nickname ?? '')) : '';
            $fields[] = $nickname;

            $score = 0;
            foreach ($keywords as $kw) {
                if ($kw === '') {
                    continue;
                }
                $w = (int)($weights[$kw] ?? 1);
                foreach ($fields as $text) {
                    if ($text !== '' && mb_strpos($text, $kw) !== false) {
                        $score += $w;
                        break;
                    }
                }
            }

            $scored[] = [
                'score' => $score,
                'item'  => $item,
            ];
        }

        usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);
        $scored = array_slice($scored, 0, $limit);

        $result = [];
        foreach ($scored as $row) {
            $item = $row['item'];
            $user = $item->user;
            $result[] = [
                'id' => $item->id,
                'user_id' => $item->user_id,
                'user_nickname' => $user ? ($user->nickname ?? '') : '',
                'user_avatar' => $user ? ($user->avatar ?? '') : '',
                'title' => $item->title ?? '',
                'content' => $item->content ?? '',
                'images' => $item->images ? (is_array($item->images) ? $item->images : json_decode($item->images, true)) : [],
                'view_count' => (int)($item->view_count ?? 0),
                'like_count' => (int)($item->like_count ?? 0),
                'comment_count' => (int)($item->comment_count ?? 0),
                'collect_count' => (int)($item->collect_count ?? 0),
                'create_time' => (int)($item->create_time ?? 0),
            ];
        }

        return $result;
    }

    /**
     * 基于用户标签推荐玩法专区
     * @param int $userId 用户ID
     * @param int $limit  返回数量
     * @return array
     */
    public function recommendGameZonesByUserTags(int $userId, int $limit = 10): array
    {
        $weightService = new UserTagWeightService();
        $topTags = $weightService->getTopTags($userId, 10);

        $keywords = [];
        $weights = [];
        foreach ($topTags as $t) {
            $name = (string)($t['tag']['name'] ?? '');
            if ($name !== '') {
                $keywords[] = mb_strtolower($name);
                $weights[$name] = (int)($t['total_weight'] ?? 0);
            }
        }

        $query = GameZoneModel::where('status', 'enable')
            ->where('audit_status', 'pass')
            ->where('merchant_status', 'online');

        if (!empty($keywords)) {
            $query->where(function ($q) use ($keywords) {
                foreach ($keywords as $kw) {
                    $like = '%' . $kw . '%';
                    $q->whereOr('title', 'like', $like)
                      ->whereOr('description', 'like', $like);
                }
            });
        }

        $candidates = $query->order('is_priority', 'desc')
            ->order('create_time', 'desc')
            ->order('id', 'desc')
            ->limit($limit * 3)
            ->select();

        // 预取商家与游戏名称
        $merchantNames = [];
        $gameInfo = [];
        foreach ($candidates as $item) {
            $mid = (int)($item->merchant_id ?? 0);
            $gid = (int)($item->game_id ?? 0);
            if ($mid > 0 && !isset($merchantNames[$mid])) {
                $club = ClubModel::find($mid);
                $merchantNames[$mid] = $club ? ($club->name ?? $club->club_name ?? '') : '';
            }
            if ($gid > 0 && !isset($gameInfo[$gid])) {
                $game = GameModel::find($gid);
                $gameInfo[$gid] = [
                    'name' => $game ? ($game->name ?? '') : '',
                    'icon' => $game ? ($game->icon ?? '') : '',
                    'price_unit' => $game ? ($game->price_unit ?? 'hour') : 'hour',
                ];
            }
        }

        $scored = [];
        foreach ($candidates as $item) {
            $fields = [];
            $fields[] = mb_strtolower((string)($item->title ?? ''));
            $fields[] = mb_strtolower((string)($item->description ?? ''));
            $merchantName = $merchantNames[(int)($item->merchant_id ?? 0)] ?? '';
            $fields[] = mb_strtolower($merchantName);
            $ginfo = $gameInfo[(int)($item->game_id ?? 0)] ?? ['name' => '', 'icon' => '', 'price_unit' => 'hour'];
            $fields[] = mb_strtolower((string)$ginfo['name']);

            $score = 0;
            foreach ($keywords as $kw) {
                if ($kw === '') {
                    continue;
                }
                $w = (int)($weights[$kw] ?? 1);
                foreach ($fields as $text) {
                    if ($text !== '' && mb_strpos($text, $kw) !== false) {
                        $score += $w;
                        break;
                    }
                }
            }

            $scored[] = [
                'score' => $score,
                'item'  => $item,
            ];
        }

        usort($scored, function ($a, $b) {
            if ($a['score'] === $b['score']) {
                $ap = (int)($a['item']->is_priority ?? 0);
                $bp = (int)($b['item']->is_priority ?? 0);
                if ($ap === $bp) {
                    $at = (int)($a['item']->create_time ?? 0);
                    $bt = (int)($b['item']->create_time ?? 0);
                    if ($at === $bt) {
                        return ($b['item']->id ?? 0) <=> ($a['item']->id ?? 0);
                    }
                    return $bt <=> $at;
                }
                return $bp <=> $ap;
            }
            return $b['score'] <=> $a['score'];
        });
        $scored = array_slice($scored, 0, $limit);

        $result = [];
        foreach ($scored as $row) {
            $item = $row['item'];
            $ginfo = $gameInfo[(int)($item->game_id ?? 0)] ?? ['name' => '', 'icon' => '', 'price_unit' => 'hour'];
            $merchantName = $merchantNames[(int)($item->merchant_id ?? 0)] ?? '';
            $result[] = [
                'id' => $item->id,
                'merchant_id' => (int)($item->merchant_id ?? 0),
                'merchant_name' => $merchantName,
                'category_id' => (int)($item->category_id ?? 0),
                'image' => $item->image ?? '',
                'title' => $item->title ?? '',
                'description' => $item->description ?? '',
                'images' => $item->images ?? [],
                'game_id' => (int)($item->game_id ?? 0),
                'game_name' => $ginfo['name'],
                'game_icon' => $ginfo['icon'],
                'price' => floatval($item->price ?? 0),
                'view_count' => (int)($item->view_count ?? 0),
                'order_count' => (int)($item->order_count ?? 0),
                'is_priority' => (int)($item->is_priority ?? 0),
            ];
        }

        return $result;
    }
}
