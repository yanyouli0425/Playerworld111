<?php

namespace app\common\service;

use Throwable;
use app\admin\model\post\Post as PostModel;
use app\admin\model\Ad as AdModel;
use app\admin\model\post\Like as PostLikeModel;
use app\admin\model\post\Collect as PostCollectModel;
use app\admin\model\post\Comment as PostCommentModel;
use app\admin\model\post\Tag as PostTagModel;
use app\admin\model\post\UserTag as PostUserTagModel;
use app\admin\model\post\Block as PostBlockModel;
use app\admin\model\scoreMall\Goods as GoodsModel;
use app\admin\model\merchant\Club as ClubModel;
use app\admin\model\game\Game as GameModel;
use app\admin\model\gameZone\GameZone as GameZoneModel;
use app\common\service\SensitiveWordService;
use app\common\service\ContentModerationService;
use app\common\service\HotSearchService;
use app\common\service\UserFollowService;
use app\common\service\ActivityService;
use app\common\service\InteractionNotificationService;
use app\common\model\InteractionNotification;
use think\facade\Db;
use think\facade\Log;

/**
 * 帖子服务类
 */
class PostService
{
    private const RAND_SCENE_POST_LIST = 'post_list';
    private const RAND_SCENE_POST_USER = 'post_user_list';

    /**
     * 获取全部帖子列表（带广告插入）
     * @param array $params 查询参数
     * @return array
     */
    public function getPostList(array $params = []): array
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $tagId = $params['tag_id'] ?? 0;
        $keyword = $params['keyword'] ?? '';
        $currentUserId = $params['current_user_id'] ?? 0;
        $randToken = trim((string)($params['rand_token'] ?? ''));

        // 如果有关键词搜索，记录到热门搜索
        if (!empty($keyword)) {
            try {
                $hotSearchService = new HotSearchService();
                $hotSearchService->recordSearch('post', $keyword);
            } catch (\Exception $e) {
                // 记录失败不影响搜索功能，只记录日志
                Log::error('记录帖子搜索关键词失败：' . $e->getMessage());
            }
        }

        $where = [
            ['status', '=', 'enable'],
            ['audit_status', '=', 'pass'],
        ];

        $blockedIds = $this->getBlockedPostIds((int)$currentUserId);
        $query = $this->buildPostQuery($where, $tagId, $keyword, $blockedIds);

        // 随机分页（预生成随机队列）
        $randQueue = new RandomQueueService();
        $filters = [
            'tag_id' => (int)$tagId,
            'keyword' => trim((string)$keyword),
            'blocked_hash' => sha1(json_encode(array_values($blockedIds))),
        ];
        $filtersHash = $randQueue->buildFiltersHash($filters);
        $meta = $randQueue->getMeta(self::RAND_SCENE_POST_LIST, $randToken);
        if (!$meta || ($meta['filters_hash'] ?? '') !== $filtersHash) {
            $total = (int)$query->count();
            $maxIds = (int)(config('random_queue.max_ids') ?? 8000);
            $ids = $query->order('create_time', 'desc')
                ->order('id', 'desc')
                ->limit($maxIds > 0 ? $maxIds : 8000)
                ->column('id');
            $randToken = $randQueue->initQueue(self::RAND_SCENE_POST_LIST, $filtersHash, $ids, $total);
        }

        $ids = $randQueue->sliceIds(self::RAND_SCENE_POST_LIST, $randToken, (int)$page, (int)$limit);
        $totalFromMeta = $randQueue->getMeta(self::RAND_SCENE_POST_LIST, $randToken);
        $total = (int)($totalFromMeta['total'] ?? 0);

        $items = [];
        if (!empty($ids)) {
            $rows = PostModel::with(['user'])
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

        $result = $this->formatPostList($items, true, (int)$currentUserId);

        // 注意：此接口要求随机展示，因此跳过“用户标签个性化排序”，避免破坏随机队列顺序

        // 插入广告
        $adCount = (int)get_sys_config('post_ad_count');
        if ($adCount > 0 && !empty($result)) {
            $ads = $this->getRandomAds($adCount);
            if (!empty($ads)) {
                $result = $this->insertAdsIntoPosts($result, $ads);
            }
        }

        $returnData = [
            'list' => $result,
            'total' => $total,
            'page' => (int)$page,
            'limit' => (int)$limit,
            'rand_token' => $randToken,
        ];

        // 如果指定了标签ID，返回标签信息
        if ($tagId > 0) {
            $tag = PostUserTagModel::where('id', $tagId)
                ->where('audit_status', 'pass')
                ->field('id,name,use_count')
                ->find();
            if ($tag) {
                $returnData['tag'] = $tag->toArray();
            }
        }

        return $returnData;
    }

    /**
     * 获取指定用户的帖子列表（不带广告）
     * @param array $params 查询参数
     * @return array
     */
    public function getUserPostList(array $params = []): array
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $userId = $params['user_id'] ?? 0;
        $currentUserId = $params['current_user_id'] ?? 0;
        $randToken = trim((string)($params['rand_token'] ?? ''));

        if ($userId <= 0) {
            return [
                'list' => [],
                'total' => 0,
                'page' => (int)$page,
                'limit' => (int)$limit,
                'rand_token' => '',
            ];
        }

        $where = [
            ['status', '=', 'enable'],
            ['audit_status', '=', 'pass'],
            ['user_id', '=', $userId],
        ];

        $blockedIds = $this->getBlockedPostIds((int)$currentUserId);
        $query = $this->buildPostQuery($where, 0, '', $blockedIds);

        $randQueue = new RandomQueueService();
        $filters = [
            'user_id' => (int)$userId,
            'blocked_hash' => sha1(json_encode(array_values($blockedIds))),
        ];
        $filtersHash = $randQueue->buildFiltersHash($filters);
        $meta = $randQueue->getMeta(self::RAND_SCENE_POST_USER, $randToken);
        if (!$meta || ($meta['filters_hash'] ?? '') !== $filtersHash) {
            $total = (int)$query->count();
            $maxIds = (int)(config('random_queue.max_ids') ?? 8000);
            $ids = $query->order('create_time', 'desc')
                ->order('id', 'desc')
                ->limit($maxIds > 0 ? $maxIds : 8000)
                ->column('id');
            $randToken = $randQueue->initQueue(self::RAND_SCENE_POST_USER, $filtersHash, $ids, $total);
        }

        $ids = $randQueue->sliceIds(self::RAND_SCENE_POST_USER, $randToken, (int)$page, (int)$limit);
        $totalFromMeta = $randQueue->getMeta(self::RAND_SCENE_POST_USER, $randToken);
        $total = (int)($totalFromMeta['total'] ?? 0);

        $items = [];
        if (!empty($ids)) {
            $rows = PostModel::with(['user'])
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

        $result = $this->formatPostList($items, false, (int)$currentUserId);

        return [
            'list' => $result,
            'total' => $total,
            'page' => (int)$page,
            'limit' => (int)$limit,
            'rand_token' => $randToken,
        ];
    }

    /**
     * 构建帖子基础查询（不分页）
     */
    private function buildPostQuery(array $where, int $tagId = 0, string $keyword = '', array $blockedIds = [])
    {
        $query = PostModel::where($where);

        if (!empty($blockedIds)) {
            $query->whereNotIn('id', $blockedIds);
        }

        if ($tagId > 0) {
            $postIds = PostTagModel::where('tag_id', $tagId)->column('post_id');
            if (empty($postIds)) {
                $postIds = [0];
            }
            $query->whereIn('id', $postIds);
        }

        if (!empty($keyword)) {
            $query->where(function ($query) use ($keyword) {
                $query->where('title', 'like', '%' . $keyword . '%')
                    ->whereOr('content', 'like', '%' . $keyword . '%');
            });
        }

        return $query;
    }

    /**
     * 根据条件获取帖子列表（分页）
     * @param array $where 查询条件
     * @param int $page 页码
     * @param int $limit 每页数量
     * @param int $tagId 标签ID（可选）
     * @param string $keyword 关键词（可选）
     * @return \think\Paginator
     */
    private function getPostListByWhere(array $where, int $page, int $limit, int $tagId = 0, string $keyword = '', array $blockedIds = [])
    {
        $query = PostModel::with(['user'])->where($where);

        if (!empty($blockedIds)) {
            $query->whereNotIn('id', $blockedIds);
        }

        // 如果指定了标签ID，通过关联表筛选
        if ($tagId > 0) {
            $postIds = PostTagModel::where('tag_id', $tagId)->column('post_id');
            if (empty($postIds)) {
                // 如果没有找到关联的帖子，返回空结果
                $postIds = [0];
            }
            $query->whereIn('id', $postIds);
        }

        // 如果有关键词，模糊搜索标题和内容
        if (!empty($keyword)) {
            $query->where(function ($query) use ($keyword) {
                $query->where('title', 'like', '%' . $keyword . '%')
                    ->whereOr('content', 'like', '%' . $keyword . '%');
            });
        }

        return $query->order('create_time desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ]);
    }

    /**
     * 格式化帖子列表数据
     * @param array $items 帖子模型列表
     * @param bool $includeType 是否包含type字段
     * @param int $currentUserId 当前用户ID（用于判断是否点赞）
     * @return array
     */
    private function formatPostList(array $items, bool $includeType = false, int $currentUserId = 0): array
    {
        $result = [];
        $postIds = [];

        // 收集所有帖子ID，用于批量查询点赞状态
        foreach ($items as $item) {
            $postIds[] = $item->id;
        }

        // 批量查询点赞状态
        $likedPostIds = [];
        if ($currentUserId > 0 && !empty($postIds)) {
            $likes = PostLikeModel::where('type', 'post')
                ->where('user_id', $currentUserId)
                ->whereIn('relation_id', $postIds)
                ->column('relation_id');
            $likedPostIds = array_flip($likes);
        }

        foreach ($items as $item) {
            $postData = [
                'id' => $item->id,
                'user_id' => $item->user_id,
                'title' => $item->title,
                'content' => $item->content,
                'media_type' => $item->media_type ?: 'image',
                'images' => $item->images ? (is_array($item->images) ? $item->images : json_decode($item->images, true)) : [],
                'video' => $item->video ?? '',
                'video_cover' => $item->video_cover ?? '',
                'view_count' => $item->view_count,
                'like_count' => $item->like_count,
                'comment_count' => $item->comment_count,
                'collect_count' => $item->collect_count,
                'create_time' => $item->create_time,
            ];

            // 添加用户信息
            if ($item->user) {
                $postData['user_nickname'] = $item->user->nickname ?? '';
                $postData['user_avatar'] = $item->user->avatar ?? '';
            } else {
                $postData['user_nickname'] = '';
                $postData['user_avatar'] = '';
            }

            // 添加是否点赞
            $postData['is_liked'] = isset($likedPostIds[$item->id]);

            if ($includeType) {
                $postData['type'] = 'post';
            }

            $result[] = $postData;
        }

        return $result;
    }

    /**
     * 单条广告转为 C 端列表/详情结构（与信息流中广告字段一致）
     */
    private function buildAdApiItem(AdModel $ad): array
    {
        $linkValue = $ad->link_value;
        $linkName = '';

        if (!empty($linkValue) && in_array($ad->link_type, ['product', 'post', 'merchant', 'game', 'game_zone'], true)) {
            try {
                switch ($ad->link_type) {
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
                $linkName = '';
            }
        }

        return [
            'id' => $ad->id,
            'type' => 'ad',
            'title' => $ad->title,
            'content' => $ad->content ?? '',
            'images' => $ad->image ? [$ad->image] : [],
            'link_type' => $ad->link_type,
            'link_value' => $linkValue,
            'link_name' => $linkName,
            'create_time' => $ad->create_time,
        ];
    }

    /**
     * 广告详情（仅返回启用中的广告）
     */
    public function getAdDetail(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $ad = AdModel::where('id', $id)->where('status', 'enable')->find();
        if (!$ad) {
            return null;
        }

        return $this->buildAdApiItem($ad);
    }

    /**
     * 获取随机广告
     * @param int $count 数量
     * @return array
     */
    private function getRandomAds(int $count): array
    {
        $ads = AdModel::where('status', 'enable')
            ->order('weigh desc')
            ->orderRaw('RAND()')
            ->limit($count)
            ->select();

        $result = [];
        foreach ($ads as $ad) {
            $result[] = $this->buildAdApiItem($ad);
        }

        return $result;
    }

    /**
     * 将广告插入到帖子列表中
     * @param array $posts 帖子列表
     * @param array $ads 广告列表
     * @return array
     */
    private function insertAdsIntoPosts(array $posts, array $ads): array
    {
        if (empty($ads)) {
            return $posts;
        }

        $result = [];
        $adIndex = 0;
        $insertInterval = max(3, (int)ceil(count($posts) / (count($ads) + 1)));

        foreach ($posts as $index => $post) {
            $result[] = $post;

            // 每隔一定数量的帖子插入一条广告
            if (($index + 1) % $insertInterval === 0 && $adIndex < count($ads)) {
                $result[] = $ads[$adIndex];
                $adIndex++;
            }
        }

        // 如果还有剩余的广告，在末尾插入
        while ($adIndex < count($ads)) {
            $result[] = $ads[$adIndex];
            $adIndex++;
        }

        return $result;
    }

    /**
     * 获取帖子详情
     * @param int $id
     * @param int $userId 当前用户ID（用于判断是否点赞、收藏）
     * @return array|null
     */
    public function getPostDetail(int $id, int $userId = 0): ?array
    {
        if ($userId > 0 && $this->isPostBlocked($id, $userId)) {
            return null;
        }

        $post = PostModel::where('id', $id)
            ->where('status', 'enable')
            ->where('audit_status', 'pass')
            ->with(['user']) // 关联用户信息
            ->find();

        if (!$post) {
            return null;
        }

        // 增加浏览量
        $post->view_count++;
        $post->save();

        // 浏览量达标时触发活动自动报名（仅已通过审核的帖子）
        if ($post->audit_status === 'pass') {
            $activityService = new ActivityService();
            $activityService->autoRegisterByPostView($post->user_id, $post->view_count);
        }

        // 获取用户信息
        $user = $post->user;
        $userInfo = [];
        if ($user) {
            // 检查是否关注此用户（使用UserFollowService）
            $userFollowService = new UserFollowService();
            $isFollowed = $userFollowService->checkFollowStatus($userId, $user->id);

            $userInfo = [
                'user_id' => $user->id,
                'nickname' => $user->nickname,
                'avatar' => $user->avatar,
                'gender' => intval($user->gender ?? 0),
                'gender_text' => $this->getGenderText($user->gender ?? 0),
                'age' => $this->calculateAge($user->birthday ?? null),
                'is_followed' => $isFollowed,
            ];
        }

        $result = [
            'id' => $post->id,
            'user_id' => $post->user_id,
            'user' => $userInfo, // 添加用户信息
            'title' => $post->title,
            'content' => $post->content,
            'media_type' => $post->media_type ?: 'image',
            'images' => $post->images ? (is_array($post->images) ? $post->images : json_decode($post->images, true)) : [],
            'video' => $post->video ?? '',
            'video_cover' => $post->video_cover ?? '',
            'view_count' => $post->view_count,
            'like_count' => $post->like_count,
            'comment_count' => $post->comment_count,
            'collect_count' => $post->collect_count,
            'create_time' => $post->create_time,
        ];

        // 获取标签
        $tags = \think\facade\Db::name('site_post_tag')
            ->alias('pt')
            ->join('site_post_user_tag ut', 'pt.tag_id = ut.id')
            ->where('pt.post_id', $id)
            ->where('ut.audit_status', 'pass')
            ->field('ut.id,ut.name')
            ->select();

        $result['tags'] = $tags->toArray();

        // 判断是否点赞、收藏
        if ($userId > 0) {
            $result['is_liked'] = \think\facade\Db::name('site_user_like')
                ->where('type', 'post')
                ->where('relation_id', $id)
                ->where('user_id', $userId)
                ->count() > 0;

            $result['is_collected'] = \think\facade\Db::name('site_user_collect')
                ->where('type', 'post')
                ->where('relation_id', $id)
                ->where('user_id', $userId)
                ->count() > 0;
        } else {
            $result['is_liked'] = false;
            $result['is_collected'] = false;
        }

        return $result;
    }

    /**
     * 屏蔽帖子（仅当前用户）
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @return array
     */
    public function blockPost(int $postId, int $userId): array
    {
        $post = PostModel::where('id', $postId)
            ->where('status', 'enable')
            ->find();
        if (!$post) {
            throw new \Exception('帖子不存在或已禁用');
        }
        if ((int)$post->user_id === $userId) {
            throw new \Exception('不能屏蔽自己的帖子');
        }

        $exists = PostBlockModel::where('user_id', $userId)
            ->where('post_id', $postId)
            ->find();
        if (!$exists) {
            PostBlockModel::create([
                'user_id' => $userId,
                'post_id' => $postId,
            ]);
        }

        return ['post_id' => $postId];
    }

    /**
     * 获取用户已屏蔽帖子ID
     * @param int $userId
     * @return array
     */
    private function getBlockedPostIds(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        return PostBlockModel::where('user_id', $userId)->column('post_id');
    }

    /**
     * 判断帖子是否被当前用户屏蔽
     * @param int $postId
     * @param int $userId
     * @return bool
     */
    private function isPostBlocked(int $postId, int $userId): bool
    {
        return PostBlockModel::where('user_id', $userId)
            ->where('post_id', $postId)
            ->count() > 0;
    }

    /**
     * 获取性别文本
     * @param int $gender 性别值
     * @return string
     */
    private function getGenderText(int $gender): string
    {
        $genderMap = [
            0 => '未知',
            1 => '男',
            2 => '女',
        ];
        return $genderMap[$gender] ?? '未知';
    }

    /**
     * 计算年龄
     * @param string|null $birthday 生日日期
     * @return int
     */
    private function calculateAge(?string $birthday): int
    {
        if (!$birthday) {
            return 0;
        }

        try {
            $birthDate = new \DateTime($birthday);
            $today = new \DateTime();
            return $birthDate->diff($today)->y;
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * 发布帖子
     * @param int $userId 用户ID
     * @param array $data 帖子数据
     * @return array
     * @throws Throwable
     */
    public function publishPost(int $userId, array $data): array
    {
        Db::startTrans();
        try {
            // 媒体类型:image=图文,video=视频(二者互斥)
            $mediaType = ($data['media_type'] ?? 'image') === 'video' ? 'video' : 'image';

            $images = [];
            $video = '';
            $videoCover = '';
            if ($mediaType === 'video') {
                // 视频帖:仅保留视频与封面,清空图片
                $video = trim((string)($data['video'] ?? ''));
                $videoCover = trim((string)($data['video_cover'] ?? ''));
            } else {
                // 图文帖:处理图片(最多3张),清空视频
                if (!is_array($data['images'] ?? null)) {
                    throw new \Exception('图片必须是数组');
                }
                if (!empty($data['images'])) {
                    $images = array_slice($data['images'], 0, 3);
                }
            }

            // 敏感词过滤
            $sensitiveWordService = new SensitiveWordService();
            
            // 过滤标题
            $titleFiltered = $sensitiveWordService->filter($data['title']);
            $title = $titleFiltered['text'];
            
            // 过滤内容
            $content = $data['content'] ?? '';
            if (!empty($content)) {
                $contentFiltered = $sensitiveWordService->filter($content);
                $content = $contentFiltered['text'];
            }

            // 机审判定（开关开启时）：违规抛异常拦截，疑似转人工，含视频走异步
            $moderation = new ContentModerationService();
            $moderationEnabled = $moderation->isEnabled();
            $auditStatus = 'pending';
            $baseStatus = 'pass';
            $needAsyncVideo = false;
            $tip = '发布成功，等待审核';
            if ($moderationEnabled) {
                if ($mediaType === 'video') {
                    // 视频帖：同步审标题/内容/封面，视频走异步
                    $baseStatus = $moderation->auditStatusOrThrow([$title, $content], $videoCover !== '' ? [$videoCover] : []);
                    $auditStatus = 'pending';
                    $needAsyncVideo = $video !== '';
                    $tip = $needAsyncVideo ? '发布成功，审核中' : ($baseStatus === 'pending' ? '发布成功，等待审核' : '发布成功');
                    if (!$needAsyncVideo) {
                        $auditStatus = $baseStatus;
                    }
                } else {
                    // 图文帖：同步审标题/内容/图片
                    $auditStatus = $moderation->auditStatusOrThrow([$title, $content], $images);
                    $tip = $auditStatus === 'pending' ? '发布成功，等待审核' : '发布成功';
                }
            }

            // 创建帖子（Post模型已设置json属性，会自动处理数组转JSON）
            $post = PostModel::create([
                'user_id' => $userId,
                'title' => $title,
                'content' => $content,
                'media_type' => $mediaType,
                'images' => $images,
                'video' => $video,
                'video_cover' => $videoCover,
                'audit_status' => $auditStatus,
                'status' => 'enable',
                'view_count' => 0,
                'like_count' => 0,
                'comment_count' => 0,
                'collect_count' => 0,
            ]);

            // 处理标签
            if (!empty($data['tag_ids']) && is_array($data['tag_ids'])) {
                $tagData = [];
                foreach ($data['tag_ids'] as $tagId) {
                    $tagData[] = [
                        'post_id' => $post->id,
                        'tag_id' => (int)$tagId,
                        'create_time' => time(),
                    ];
                }
                if (!empty($tagData)) {
                    PostTagModel::insertAll($tagData);
                }
            }

            Db::commit();

            // 视频异步机审任务（提交失败则保持 pending 由人工兜底）
            if ($moderationEnabled && $needAsyncVideo) {
                $moderation->submitAsync(ContentModerationService::BIZ_POST, (int)$post->id, 'video', $video, $baseStatus);
            }

            return [
                'id' => $post->id,
                'title' => $post->title,
                'content' => $post->content,
                'media_type' => $mediaType,
                'images' => $images,
                'video' => $video,
                'video_cover' => $videoCover,
                'audit_status' => $post->audit_status,
                'tip' => $tip,
                'create_time' => $post->create_time,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 点赞/取消点赞 
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @return array
     * @throws Throwable
     */
    public function toggleLike(int $postId, int $userId): array
    {
        $post = PostModel::where('id', $postId)
            ->where('status', 'enable')
            ->lock(true)
            ->find();

        if (!$post) {
            throw new \Exception('帖子不存在或已禁用');
        }

        Db::startTrans();
        try {
            $like = PostLikeModel::where('type', 'post')
                ->where('relation_id', $postId)
                ->where('user_id', $userId)
                ->find();

            if ($like) {
                // 取消点赞
                $like->delete();
                $post->like_count = max(0, $post->like_count - 1);
                $isLiked = false;
            } else {
                // 点赞
                PostLikeModel::create([
                    'type' => 'post',
                    'relation_id' => $postId,
                    'user_id' => $userId,
                ]);
                $post->like_count++;
                $isLiked = true;
            }

            $post->save();
            Db::commit();

            // 点赞时创建互动通知
            if ($isLiked && $post->user_id != $userId) {
                try {
                    $notificationService = new InteractionNotificationService();
                    $actor = \app\common\model\User::find($userId);
                    $actorName = $actor ? ($actor->nickname ?: '用户') : '用户';
                    $notificationService->createNotification(
                        $userId,
                        $post->user_id,
                        InteractionNotification::ACTION_LIKE,
                        InteractionNotification::RELATION_POST,
                        $postId,
                        $actorName . '赞了你的帖子'
                    );
                } catch (Throwable $e) {
                    // 通知创建失败不影响点赞操作，只记录日志
                    Log::error('点赞通知创建失败：' . $e->getMessage());
                }
            }

            return [
                'is_liked' => $isLiked,
                'like_count' => $post->like_count,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 收藏/取消收藏
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @return array
     * @throws Throwable
     */
    public function toggleCollect(int $postId, int $userId): array
    {
        $post = PostModel::where('id', $postId)
            ->where('status', 'enable')
            ->lock(true)
            ->find();

        if (!$post) {
            throw new \Exception('帖子不存在或已禁用');
        }

        Db::startTrans();
        try {
            $collect = PostCollectModel::where('type', 'post')
                ->where('relation_id', $postId)
                ->where('user_id', $userId)
                ->find();

            if ($collect) {
                // 取消收藏
                $collect->delete();
                $post->collect_count = max(0, $post->collect_count - 1);
                $isCollected = false;
            } else {
                // 收藏
                PostCollectModel::create([
                    'type' => 'post',
                    'relation_id' => $postId,
                    'user_id' => $userId,
                ]);
                $post->collect_count++;
                $isCollected = true;
            }

            $post->save();
            Db::commit();

            // 收藏时创建互动通知
            if ($isCollected && $post->user_id != $userId) {
                try {
                    $notificationService = new InteractionNotificationService();
                    $actor = \app\common\model\User::find($userId);
                    $actorName = $actor ? ($actor->nickname ?: '用户') : '用户';
                    $notificationService->createNotification(
                        $userId,
                        $post->user_id,
                        InteractionNotification::ACTION_COLLECT,
                        InteractionNotification::RELATION_POST,
                        $postId,
                        $actorName . '收藏了你的帖子'
                    );
                } catch (Throwable $e) {
                    // 通知创建失败不影响收藏操作，只记录日志
                    Log::error('收藏通知创建失败：' . $e->getMessage());
                }
            }

            return [
                'is_collected' => $isCollected,
                'collect_count' => $post->collect_count,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 发布评论
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @param array $data 评论数据
     * @return array
     * @throws Throwable
     */
    public function publishComment(int $postId, int $userId, array $data): array
    {
        $post = PostModel::where('id', $postId)
            ->where('status', 'enable')
            ->lock(true)
            ->find();

        if (!$post) {
            throw new \Exception('帖子不存在或已禁用');
        }

        // 验证父评论是否存在
        $pid = $data['pid'] ?? 0;
        if ($pid > 0) {
            $parentComment = PostCommentModel::where('id', $pid)
                ->where('post_id', $postId)
                ->find();
            if (!$parentComment) {
                throw new \Exception('父评论不存在');
            }
        }

        Db::startTrans();
        try {
            // 敏感词过滤
            $sensitiveWordService = new SensitiveWordService();
            $contentFiltered = $sensitiveWordService->filter($data['content']);
            $content = $contentFiltered['text'];

            // 机审判定（开关开启时）：违规抛异常拦截，疑似转人工
            $moderation = new ContentModerationService();
            $auditStatus = 'pending';
            if ($moderation->isEnabled()) {
                $auditStatus = $moderation->auditStatusOrThrow([$content]);
            }

            // 创建评论
            $comment = PostCommentModel::create([
                'post_id' => $postId,
                'user_id' => $userId,
                'pid' => $pid,
                'content' => $content,
                'audit_status' => $auditStatus,
                'status' => 'enable',
            ]);

            // 更新帖子评论数
            $post->comment_count++;
            $post->save();

            Db::commit();

            return [
                'id' => $comment->id,
                'post_id' => $comment->post_id,
                'user_id' => $comment->user_id,
                'pid' => $comment->pid,
                'content' => $comment->content,
                'audit_status' => $comment->audit_status,
                'comment_count' => $post->comment_count,
                'tip' => $comment->audit_status === 'pass' ? '评论成功' : '评论成功，等待审核',
                'create_time' => $comment->create_time,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 获取帖子评论列表（树形结构）
     * @param int $postId 帖子ID
     * @param array $params 查询参数
     * @return array
     */
    public function getCommentList(int $postId, array $params = []): array
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 20;

        // 只获取一级评论（pid=0）且已审核通过的
        $where = [
            ['post_id', '=', $postId],
            ['pid', '=', 0],
            ['status', '=', 'enable'],
            ['audit_status', '=', 'pass'],
        ];

        $query = PostCommentModel::with(['user'])
            ->where($where)
            ->order('create_time', 'desc');

        $list = $query->paginate([
            'list_rows' => (int)$limit,
            'page' => (int)$page,
        ]);

        // 获取所有一级评论的ID
        $parentIds = [];
        foreach ($list->items() as $item) {
            $parentIds[] = $item->id;
        }

        // 批量获取所有回复（二级评论）
        $replies = [];
        if (!empty($parentIds)) {
            $replyList = PostCommentModel::with(['user'])
                ->where('post_id', $postId)
                ->where('pid', 'in', $parentIds)
                ->where('status', 'enable')
                ->where('audit_status', 'pass')
                ->order('create_time', 'asc')
                ->select();

            // 按父评论ID分组
            foreach ($replyList as $reply) {
                if (!isset($replies[$reply->pid])) {
                    $replies[$reply->pid] = [];
                }
                $replies[$reply->pid][] = $this->formatComment($reply);
            }
        }

        // 格式化一级评论，并附加回复
        $result = [];
        foreach ($list->items() as $item) {
            $commentData = $this->formatComment($item);
            $commentData['replies'] = $replies[$item->id] ?? [];
            $result[] = $commentData;
        }

        // 获取总评论数（包括所有已审核通过的评论，不分页）
        $totalCount = PostCommentModel::where('post_id', $postId)
            ->where('status', 'enable')
            ->where('audit_status', 'pass')
            ->count();

        return [
            'list' => $result,
            'total' => $list->total(),
            'total_count' => $totalCount, // 总评论数量
        ];
    }

    /**
     * 格式化评论数据
     * @param PostCommentModel $comment 评论模型
     * @return array
     */
    private function formatComment(PostCommentModel $comment): array
    {
        $data = [
            'id' => $comment->id,
            'post_id' => $comment->post_id,
            'user_id' => $comment->user_id,
            'pid' => $comment->pid,
            'content' => $comment->content,
            'create_time' => $comment->create_time,
        ];

        // 添加用户信息
        if ($comment->user) {
            $data['user_nickname'] = $comment->user->nickname ?? '';
            $data['user_avatar'] = $comment->user->avatar ?? '';
        } else {
            $data['user_nickname'] = '';
            $data['user_avatar'] = '';
        }

        // 如果是回复，添加父评论用户信息
        if ($comment->pid > 0) {
            $parentComment = PostCommentModel::with(['user'])
                ->where('id', $comment->pid)
                ->find();
            if ($parentComment && $parentComment->user) {
                $data['parent_user_nickname'] = $parentComment->user->nickname ?? '';
            } else {
                $data['parent_user_nickname'] = '';
            }
        }

        return $data;
    }

    /**
     * 获取帖子标签列表（已审核通过的）
     * @param string $keyword 关键词搜索
     * @return array
     */
    public function getTagList(string $keyword = ''): array
    {
        $where = [
            ['audit_status', '=', 'pass'],
        ];

        if (!empty($keyword)) {
            $where[] = ['name', 'like', '%' . $keyword . '%'];
        }

        $tags = PostUserTagModel::where($where)
            ->order('use_count desc,id desc')
            ->field('id,name,use_count')
            ->select();

        return $tags->toArray();
    }

    /**
     * 添加用户自定义标签
     * @param int $userId 用户ID
     * @param string $name 标签名称
     * @return array
     * @throws Throwable
     */
    public function addUserTag(int $userId, string $name): array
    {
        $name = trim($name);
        if (empty($name)) {
            throw new \Exception('标签名称不能为空');
        }

        if (mb_strlen($name) > 50) {
            throw new \Exception('标签名称长度不能超过50个字符');
        }

        // 敏感词过滤（开发环境暂时注释，避免浪费接口调用）
        // $sensitiveWordService = new SensitiveWordService();
        // $nameFiltered = $sensitiveWordService->filter($name);
        // $name = $nameFiltered['text'];
        
        // 临时使用原始数据（生产环境请启用上面的过滤代码）
        // $name 保持原值

        // 机审判定（开关开启时）：违规抛异常拦截，疑似转人工
        $moderation = new ContentModerationService();
        $tagAuditStatus = 'pending';
        if ($moderation->isEnabled()) {
            $tagAuditStatus = $moderation->auditStatusOrThrow([$name]);
        }

        // 检查是否已存在相同名称的标签（不区分用户）
        $existTag = PostUserTagModel::where('name', $name)->find();
        if ($existTag) {
            // 如果已存在且已审核通过，返回已存在的标签
            if ($existTag->audit_status === 'pass') {
                return [
                    'id' => $existTag->id,
                    'name' => $existTag->name,
                    'audit_status' => $existTag->audit_status,
                    'create_time' => $existTag->create_time,
                ];
            }
            // 如果已存在但未审核通过，检查是否是当前用户创建的
            if ($existTag->user_id === $userId) {
                throw new \Exception('您已提交过该标签，等待审核中');
            }
            throw new \Exception('该标签已存在，等待审核中');
        }

        // 创建新标签
        $tag = PostUserTagModel::create([
            'user_id' => $userId,
            'name' => $name,
            'audit_status' => $tagAuditStatus,
            'use_count' => 0,
        ]);

        return [
            'id' => $tag->id,
            'name' => $tag->name,
            'audit_status' => $tag->audit_status,
            'create_time' => $tag->create_time,
        ];
    }

    /**
     * 获取我的帖子列表
     * @param array $params 查询参数
     * @return array
     */
    public function getMyPostList(array $params = []): array
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $userId = $params['user_id'] ?? 0;
        $currentUserId = $params['current_user_id'] ?? 0;

        if ($userId <= 0) {
            return [
                'list' => [],
                'total' => 0,
            ];
        }

        $where = [
            ['user_id', '=', $userId],
            ['status', '=', 'enable'],
            ['audit_status', '=', 'pass'],
        ];

        $list = $this->getPostListByWhere($where, $page, $limit);
        $result = $this->formatPostList($list->items(), false, $currentUserId);

        return [
            'list' => $result,
            'total' => $list->total(),
        ];
    }

    /**
     * 获取我点赞的帖子列表
     * @param array $params 查询参数
     * @return array
     */
    public function getMyLikedPostList(array $params = []): array
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $userId = $params['user_id'] ?? 0;
        $currentUserId = $params['current_user_id'] ?? 0;

        if ($userId <= 0) {
            return [
                'list' => [],
                'total' => 0,
            ];
        }

        try {
            // 获取点赞的帖子ID列表
            $likedPostIds = PostLikeModel::where('type', 'post')
                ->where('user_id', $userId)
                ->order('create_time', 'desc')
                ->column('relation_id');

            if (empty($likedPostIds)) {
                return [
                    'list' => [],
                    'total' => 0,
                ];
            }

            // 查询帖子列表
            $where = [
                ['id', 'in', $likedPostIds],
                ['status', '=', 'enable'],
                ['audit_status', '=', 'pass'],
            ];

            $query = PostModel::with(['user'])->where($where);

            // 保持点赞顺序
            $orderBy = 'FIELD(id,' . implode(',', $likedPostIds) . ')';
            $query->orderRaw($orderBy);

            $list = $query->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ]);

            $result = $this->formatPostList($list->items(), false, $currentUserId);

            return [
                'list' => $result,
                'total' => $list->total(),
            ];
        } catch (Throwable $e) {
            Log::error('获取我点赞的帖子列表失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            return [
                'list' => [],
                'total' => 0,
            ];
        }
    }

    /**
     * 获取我收藏的帖子列表
     * @param array $params 查询参数
     * @return array
     */
    public function getMyCollectedPostList(array $params = []): array
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $userId = $params['user_id'] ?? 0;
        $currentUserId = $params['current_user_id'] ?? 0;

        if ($userId <= 0) {
            return [
                'list' => [],
                'total' => 0,
            ];
        }

        try {
            // 获取收藏的帖子ID列表
            $collectedPostIds = PostCollectModel::where('type', 'post')
                ->where('user_id', $userId)
                ->order('create_time', 'desc')
                ->column('relation_id');

            if (empty($collectedPostIds)) {
                return [
                    'list' => [],
                    'total' => 0,
                ];
            }

            // 查询帖子列表
            $where = [
                ['id', 'in', $collectedPostIds],
                ['status', '=', 'enable'],
                ['audit_status', '=', 'pass'],
            ];

            $query = PostModel::with(['user'])->where($where);

            // 保持收藏顺序
            $orderBy = 'FIELD(id,' . implode(',', $collectedPostIds) . ')';
            $query->orderRaw($orderBy);

            $list = $query->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ]);

            $result = $this->formatPostList($list->items(), false, $currentUserId);

            return [
                'list' => $result,
                'total' => $list->total(),
            ];
        } catch (Throwable $e) {
            Log::error('获取我收藏的帖子列表失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            return [
                'list' => [],
                'total' => 0,
            ];
        }
    }

    /**
     * 删除我的帖子
     * @param int $postId 帖子ID
     * @param int $userId 用户ID
     * @return bool
     * @throws \Exception
     */
    public function deleteMyPost(int $postId, int $userId): bool
    {
        if ($postId <= 0 || $userId <= 0) {
            throw new \Exception('参数错误');
        }

        // 开启事务
        Db::startTrans();
        try {
            // 锁定帖子，验证是否属于当前用户
            $post = PostModel::where('id', $postId)
                ->where('user_id', $userId)
                ->lock(true)
                ->find();

            if (!$post) {
                throw new \Exception('帖子不存在或无权删除');
            }

            // 删除关联数据：点赞记录
            PostLikeModel::where('type', 'post')
                ->where('relation_id', $postId)
                ->delete();

            // 删除关联数据：收藏记录
            PostCollectModel::where('type', 'post')
                ->where('relation_id', $postId)
                ->delete();

            // 删除关联数据：评论记录
            PostCommentModel::where('post_id', $postId)->delete();

            // 删除关联数据：标签关联
            PostTagModel::where('post_id', $postId)->delete();

            // 删除帖子
            $post->delete();

            Db::commit();
            return true;
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('删除帖子失败：' . $e->getMessage(), [
                'post_id' => $postId,
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
