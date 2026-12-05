<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\PostService;
use app\api\validate\Post as PostValidate;
use app\admin\service\UserBehaviorService;
use app\admin\model\UserBehaviorType;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("帖子")]
class Post extends Frontend
{
    protected array $noNeedLogin = ['getList', 'getDetail', 'getTagList', 'getUserPosts', 'getCommentList'];

    protected PostService $postService;
    protected UserBehaviorService $userBehaviorService;

    public function initialize(): void
    {
        parent::initialize();
        $this->postService = new PostService();
        $this->userBehaviorService = new UserBehaviorService();
    }

    /**
     * 获取全部帖子列表（带广告插入）
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取全部帖子列表（带广告插入）"),
        Apidoc\Tag("帖子"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/post/getList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Query(name:"rand_token",type: "string",require: false,desc: "随机分页token(首次不传/为空，翻页必须带上次返回值)"),
        Apidoc\Query(name:"tag_id",type: "int",require: false,desc: "标签ID(根据标签筛选)"),
        Apidoc\Query(name:"keyword",type: "string",require: false,desc: "搜索关键词(模糊搜索标题和内容)"),
        Apidoc\Returned(name:"list",type: "array",desc: "帖子列表(包含随机插入的广告)",children:[
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "type", "type" => "string", "desc" => "类型(post=帖子,ad=广告)"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID(仅帖子)"],
            ["name" => "user_nickname", "type" => "string", "desc" => "发布人昵称(仅帖子)"],
            ["name" => "user_avatar", "type" => "string", "desc" => "发布人头像(仅帖子)"],
            ["name" => "title", "type" => "string", "desc" => "标题"],
            ["name" => "content", "type" => "string", "desc" => "内容"],
            ["name" => "media_type", "type" => "string", "desc" => "媒体类型:image=图文,video=视频"],
            ["name" => "images", "type" => "array", "desc" => "图片数组(图文帖)"],
            ["name" => "video", "type" => "string", "desc" => "视频地址(视频帖)"],
            ["name" => "video_cover", "type" => "string", "desc" => "视频封面(视频帖)"],
            ["name" => "link_type", "type" => "string", "desc" => "链接类型(仅广告):none=无链接,product=商品,post=帖子,merchant=商家,game=游戏,page=内部页面,game_zone=玩法专区"],
            ["name" => "link_value", "type" => "string", "desc" => "链接值(仅广告):商品ID,帖子ID,商家ID,游戏ID,玩法专区ID,内部页面路径"],
            ["name" => "link_name", "type" => "string", "desc" => "链接名称(仅广告):商品名称,帖子标题,商家名称,游戏名称,玩法专区标题(仅当link_type为product/post/merchant/game/game_zone时返回)"],
            ["name" => "view_count", "type" => "int", "desc" => "浏览量(仅帖子)"],
            ["name" => "like_count", "type" => "int", "desc" => "点赞数(仅帖子)"],
            ["name" => "is_liked", "type" => "bool", "desc" => "是否已点赞(仅帖子)"],
            ["name" => "comment_count", "type" => "int", "desc" => "评论数(仅帖子)"],
            ["name" => "collect_count", "type" => "int", "desc" => "收藏数(仅帖子)"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间"],
        ]),
        Apidoc\Returned(name:"page",type: "int",desc: "当前页码"),
        Apidoc\Returned(name:"limit",type: "int",desc: "每页数量"),
        Apidoc\Returned(name:"rand_token",type: "string",desc: "随机分页token(翻页请携带)"),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
        Apidoc\Returned(name:"tag",type: "object",desc: "当前标签信息(仅当tag_id存在时返回)",children:[
            ["name" => "id", "type" => "int", "desc" => "标签ID"],
            ["name" => "name", "type" => "string", "desc" => "标签名称"],
            ["name" => "use_count", "type" => "int", "desc" => "使用次数"],
        ]),
    ]
    public function getList(): void
    {
        $page = $this->request->param('page', 1);
        $limit = $this->request->param('limit', 10);
        $tagId = $this->request->param('tag_id', 0);
        $keyword = $this->request->param('keyword', '');
        $randToken = $this->request->param('rand_token', '');
        $currentUserId = $this->auth->id ?? 0;

        $result = $this->postService->getPostList([
            'page' => (int)$page,
            'limit' => (int)$limit,
            'tag_id' => (int)$tagId,
            'keyword' => trim($keyword),
            'rand_token' => trim((string)$randToken),
            'current_user_id' => (int)$currentUserId,
        ]);

        $trimmedKeyword = trim((string)$keyword);
        if ($currentUserId > 0 && $trimmedKeyword !== '') {
            try {
                $this->userBehaviorService->recordBehavior(
                    (int)$currentUserId,
                    UserBehaviorType::TYPE_SEARCH_CONTENT,
                    [
                        'content_type' => 1,
                        'content_id' => 0,
                        'keyword' => $trimmedKeyword,
                    ],
                    true
                );
            } catch (Throwable $e) {
            }
        }

        $this->success('', $result);
    }

    /**
     * 获取指定用户的帖子列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取指定用户的帖子列表"),
        Apidoc\Tag("帖子"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/post/getUserPosts"),
        Apidoc\Query(name:"user_id",type: "int",require: true,desc: "用户ID"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Query(name:"rand_token",type: "string",require: false,desc: "随机分页token(首次不传/为空，翻页必须带上次返回值)"),
        Apidoc\Returned(name:"list",type: "array",desc: "帖子列表",children:[
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "user_nickname", "type" => "string", "desc" => "发布人昵称"],
            ["name" => "user_avatar", "type" => "string", "desc" => "发布人头像"],
            ["name" => "title", "type" => "string", "desc" => "标题"],
            ["name" => "content", "type" => "string", "desc" => "内容"],
            ["name" => "media_type", "type" => "string", "desc" => "媒体类型:image=图文,video=视频"],
            ["name" => "images", "type" => "array", "desc" => "图片数组(图文帖)"],
            ["name" => "video", "type" => "string", "desc" => "视频地址(视频帖)"],
            ["name" => "video_cover", "type" => "string", "desc" => "视频封面(视频帖)"],
            ["name" => "view_count", "type" => "int", "desc" => "浏览量"],
            ["name" => "like_count", "type" => "int", "desc" => "点赞数"],
            ["name" => "is_liked", "type" => "bool", "desc" => "是否已点赞"],
            ["name" => "comment_count", "type" => "int", "desc" => "评论数"],
            ["name" => "collect_count", "type" => "int", "desc" => "收藏数"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间"],
        ]),
        Apidoc\Returned(name:"page",type: "int",desc: "当前页码"),
        Apidoc\Returned(name:"limit",type: "int",desc: "每页数量"),
        Apidoc\Returned(name:"rand_token",type: "string",desc: "随机分页token(翻页请携带)"),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getUserPosts(): void
    {
        $page = $this->request->param('page', 1);
        $limit = $this->request->param('limit', 10);
        $userId = $this->request->param('user_id', 0);
        $randToken = $this->request->param('rand_token', '');
        $currentUserId = $this->auth->id ?? 0;

        if (!$userId) {
            $this->error('用户ID不能为空');
            return;
        }

        $result = $this->postService->getUserPostList([
            'page' => (int)$page,
            'limit' => (int)$limit,
            'user_id' => (int)$userId,
            'rand_token' => trim((string)$randToken),
            'current_user_id' => (int)$currentUserId,
        ]);

        $this->success('', $result);
    }

    /**
     * 获取帖子详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取帖子详情"),
        Apidoc\Tag("帖子"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/post/getDetail"),
        Apidoc\Query(name:"id",type: "int",require: true,desc: "帖子ID"),
        Apidoc\Returned(name:"id",type: "int",desc: "ID"),
        Apidoc\Returned(name:"user_id",type: "int",desc: "用户ID"),
        Apidoc\Returned(name:"user",type: "object",desc: "用户信息",children: [
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "nickname", "type" => "string", "desc" => "昵称"],
            ["name" => "avatar", "type" => "string", "desc" => "头像URL"],
            ["name" => "gender", "type" => "int", "desc" => "性别:0=未知,1=男,2=女"],
            ["name" => "gender_text", "type" => "string", "desc" => "性别文本"],
            ["name" => "age", "type" => "int", "desc" => "年龄"],
            ["name" => "is_followed", "type" => "bool", "desc" => "是否已关注此用户"],
        ]),
        Apidoc\Returned(name:"title",type: "string",desc: "标题"),
        Apidoc\Returned(name:"content",type: "string",desc: "内容"),
        Apidoc\Returned(name:"media_type",type: "string",desc: "媒体类型:image=图文,video=视频"),
        Apidoc\Returned(name:"images",type: "array",desc: "图片数组(图文帖)"),
        Apidoc\Returned(name:"video",type: "string",desc: "视频地址(视频帖)"),
        Apidoc\Returned(name:"video_cover",type: "string",desc: "视频封面(视频帖)"),
        Apidoc\Returned(name:"tags",type: "array",desc: "标签列表",children:[
            ["name" => "id", "type" => "int", "desc" => "标签ID"],
            ["name" => "name", "type" => "string", "desc" => "标签名称"],
        ]),
        Apidoc\Returned(name:"view_count",type: "int",desc: "浏览量"),
        Apidoc\Returned(name:"like_count",type: "int",desc: "点赞数"),
        Apidoc\Returned(name:"comment_count",type: "int",desc: "评论数"),
        Apidoc\Returned(name:"collect_count",type: "int",desc: "收藏数"),
        Apidoc\Returned(name:"is_liked",type: "bool",desc: "是否已点赞"),
        Apidoc\Returned(name:"is_collected",type: "bool",desc: "是否已收藏"),
        Apidoc\Returned(name:"create_time",type: "int",desc: "创建时间"),
    ]
    public function getDetail(): void
    {
        $id = $this->request->param('id', 0);
        $userId = $this->auth->id ?? 0;

        if (!$id) {
            $this->error('参数错误');
            return;
        }

        $post = $this->postService->getPostDetail((int)$id, (int)$userId);

        if (!$post) {
            $this->error('帖子不存在或已禁用');
            return;
        }

        if ($userId > 0) {
            try {
                $this->userBehaviorService->recordBehavior(
                    (int)$userId,
                    UserBehaviorType::TYPE_VIEW_POST,
                    [
                        'content_type' => 1,
                        'content_id' => (int)$id,
                    ],
                    true
                );
            } catch (Throwable $e) {
            }
        }

        $this->success('', $post);
    }

    /**
     * 发布帖子
     * @throws Throwable
     */
    #[
        Apidoc\Title("发布帖子"),
        Apidoc\Tag("帖子"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/post/publish"),
        Apidoc\Param(name:"title",type: "string",require: true,desc: "标题",mock:"@ctitle(10,20)"),
        Apidoc\Param(name:"content",type: "string",require: false,desc: "内容",mock:"@cparagraph"),
        Apidoc\Param(name:"media_type",type: "string",require: true,desc: "媒体类型:image=图文,video=视频",mock:"image"),
        Apidoc\Param(name:"images",type: "array",require: false,desc: "图片URL数组(图文帖必填,最多3张)"),
        Apidoc\Param(name:"video",type: "string",require: false,desc: "视频地址(视频帖必填)"),
        Apidoc\Param(name:"video_cover",type: "string",require: false,desc: "视频封面(视频帖必填)"),
        Apidoc\Param(name:"tag_ids",type: "array",require: false,desc: "标签ID数组(用户自定义标签)"),
        Apidoc\Returned(name:"id",type: "int",desc: "帖子ID"),
        Apidoc\Returned(name:"title",type: "string",desc: "标题"),
        Apidoc\Returned(name:"content",type: "string",desc: "内容"),
        Apidoc\Returned(name:"media_type",type: "string",desc: "媒体类型:image=图文,video=视频"),
        Apidoc\Returned(name:"images",type: "array",desc: "图片数组(图文帖)"),
        Apidoc\Returned(name:"video",type: "string",desc: "视频地址(视频帖)"),
        Apidoc\Returned(name:"video_cover",type: "string",desc: "视频封面(视频帖)"),
        Apidoc\Returned(name:"audit_status",type: "string",desc: "审核状态:pending=待审核"),
        Apidoc\Returned(name:"create_time",type: "int",desc: "创建时间"),
    ]
    public function publish(): void
    {
        $data = $this->request->post(['title', 'content', 'media_type', 'images', 'video', 'video_cover', 'tag_ids']);
        
        $this->validate($data, PostValidate::class . '.publish');

        $userId = $this->auth->id;

        try {
            $result = $this->postService->publishPost($userId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }

        try {
            $this->userBehaviorService->recordBehavior(
                (int)$userId,
                UserBehaviorType::TYPE_PUBLISH_POST,
                [
                    'content_type' => 1,
                    'content_id' => (int)($result['id'] ?? 0),
                ],
                true
            );
        } catch (Throwable $e) {
        }

        $this->success($result['tip'] ?? '发布成功，等待审核', $result);
    }

    /**
     * 点赞/取消点赞
     * @throws Throwable
     */
    #[
        Apidoc\Title("点赞/取消点赞"),
        Apidoc\Tag("帖子"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/post/like"),
        Apidoc\Param(name:"post_id",type: "int",require: true,desc: "帖子ID",mock:"1"),
        Apidoc\Returned(name:"is_liked",type: "bool",desc: "是否已点赞"),
        Apidoc\Returned(name:"like_count",type: "int",desc: "点赞数"),
    ]
    public function like(): void
    {
        $postId = $this->request->post('post_id', 0);
        
        if (!$postId) {
            $this->error('帖子ID不能为空');
            return;
        }

        $userId = $this->auth->id;

        try {
            $result = $this->postService->toggleLike((int)$postId, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }

        if (!empty($result['is_liked'])) {
            try {
                $this->userBehaviorService->recordBehavior(
                    (int)$userId,
                    UserBehaviorType::TYPE_LIKE_POST,
                    [
                        'content_type' => 1,
                        'content_id' => (int)$postId,
                    ],
                    true
                );
            } catch (Throwable $e) {
                halt($e->getMessage());
            }
        }

        $this->success('操作成功', $result);
    }

    /**
     * 收藏/取消收藏
     * @throws Throwable
     */
    #[
        Apidoc\Title("收藏/取消收藏"),
        Apidoc\Tag("帖子"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/post/collect"),
        Apidoc\Param(name:"post_id",type: "int",require: true,desc: "帖子ID",mock:"1"),
        Apidoc\Returned(name:"is_collected",type: "bool",desc: "是否已收藏"),
        Apidoc\Returned(name:"collect_count",type: "int",desc: "收藏数"),
    ]
    public function collect(): void
    {
        $postId = $this->request->post('post_id', 0);
        
        if (!$postId) {
            $this->error('帖子ID不能为空');
            return;
        }

        $userId = $this->auth->id;

        try {
            $result = $this->postService->toggleCollect((int)$postId, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }

        if (!empty($result['is_collected'])) {
            try {
                $this->userBehaviorService->recordBehavior(
                    (int)$userId,
                    UserBehaviorType::TYPE_COLLECT_POST,
                    [
                        'content_type' => 1,
                        'content_id' => (int)$postId,
                    ],
                    true
                );
            } catch (Throwable $e) {
            }
        }

        $this->success('操作成功', $result);
    }

    /**
     * 发布评论
     * @throws Throwable
     */
    #[
        Apidoc\Title("发布评论"),
        Apidoc\Tag("帖子"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/post/comment"),
        Apidoc\Param(name:"post_id",type: "int",require: true,desc: "帖子ID",mock:"1"),
        Apidoc\Param(name:"content",type: "string",require: true,desc: "评论内容",mock:"@cparagraph"),
        Apidoc\Param(name:"pid",type: "int",require: false,desc: "父评论ID(0或不传=一级评论)",default:"0",mock:"0"),
        Apidoc\Returned(name:"id",type: "int",desc: "评论ID"),
        Apidoc\Returned(name:"post_id",type: "int",desc: "帖子ID"),
        Apidoc\Returned(name:"user_id",type: "int",desc: "用户ID"),
        Apidoc\Returned(name:"pid",type: "int",desc: "父评论ID"),
        Apidoc\Returned(name:"content",type: "string",desc: "评论内容"),
        Apidoc\Returned(name:"audit_status",type: "string",desc: "审核状态:pending=待审核"),
        Apidoc\Returned(name:"comment_count",type: "int",desc: "帖子评论数"),
        Apidoc\Returned(name:"create_time",type: "int",desc: "创建时间"),
    ]
    public function comment(): void
    {
        $data = $this->request->post(['post_id', 'content', 'pid']);
        
        $this->validate($data, PostValidate::class . '.comment');

        $userId = $this->auth->id;

        try {
            $result = $this->postService->publishComment((int)$data['post_id'], $userId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }

        $this->success($result['tip'] ?? '评论成功，等待审核', $result);
    }

    /**
     * 获取帖子评论列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取帖子评论列表"),
        Apidoc\Tag("帖子"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/post/getCommentList"),
        Apidoc\Query(name:"post_id",type: "int",require: true,desc: "帖子ID",mock:"1"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"20"),
        Apidoc\Returned(name:"list",type: "array",desc: "评论列表(树形结构)",children:[
            ["name" => "id", "type" => "int", "desc" => "评论ID"],
            ["name" => "post_id", "type" => "int", "desc" => "帖子ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "user_nickname", "type" => "string", "desc" => "用户昵称"],
            ["name" => "user_avatar", "type" => "string", "desc" => "用户头像"],
            ["name" => "pid", "type" => "int", "desc" => "父评论ID(0=一级评论)"],
            ["name" => "content", "type" => "string", "desc" => "评论内容"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间"],
            ["name" => "replies", "type" => "array", "desc" => "回复列表(二级评论)", "children" => [
                ["name" => "id", "type" => "int", "desc" => "评论ID"],
                ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
                ["name" => "user_nickname", "type" => "string", "desc" => "用户昵称"],
                ["name" => "user_avatar", "type" => "string", "desc" => "用户头像"],
                ["name" => "parent_user_nickname", "type" => "string", "desc" => "父评论用户昵称"],
                ["name" => "content", "type" => "string", "desc" => "评论内容"],
                ["name" => "create_time", "type" => "int", "desc" => "创建时间"],
            ]],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "当前页一级评论数量"),
        Apidoc\Returned(name:"total_count",type: "int",desc: "总评论数量(包括所有回复)"),
    ]
    public function getCommentList(): void
    {
        $postId = $this->request->param('post_id', 0);
        $page = $this->request->param('page', 1);
        $limit = $this->request->param('limit', 20);

        if (!$postId) {
            $this->error('帖子ID不能为空');
            return;
        }

        $result = $this->postService->getCommentList((int)$postId, [
            'page' => (int)$page,
            'limit' => (int)$limit,
        ]);

        $this->success('', $result);
    }

    /**
     * 屏蔽帖子（仅自己不可见）
     * @throws Throwable
     */
    #[
        Apidoc\Title("屏蔽帖子"),
        Apidoc\Tag("帖子"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/post/block"),
        Apidoc\Param(name:"post_id",type: "int",require: true,desc: "帖子ID",mock:"1"),
    ]
    public function block(): void
    {
        $data = $this->request->post(['post_id']);
        $this->validate($data, PostValidate::class . '.block');

        $userId = $this->auth->id;
        try {
            $this->postService->blockPost((int)$data['post_id'], (int)$userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }

        $this->success('操作成功');
    }

    /**
     * 获取帖子标签列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取帖子标签列表"),
        Apidoc\Tag("帖子"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/post/getTagList"),
        Apidoc\Query(name:"keyword",type: "string",require: false,desc: "关键词搜索(标签名称)"),
        Apidoc\Returned(name:"list",type: "array",desc: "标签列表",children:[
            ["name" => "id", "type" => "int", "desc" => "标签ID"],
            ["name" => "name", "type" => "string", "desc" => "标签名称"],
            ["name" => "use_count", "type" => "int", "desc" => "使用次数"],
        ]),
    ]
    public function getTagList(): void
    {
        $keyword = $this->request->param('keyword', '');

        $list = $this->postService->getTagList($keyword);

        $this->success('', ['list' => $list]);
    }

    /**
     * 我的帖子列表
     * @return void
     */
    #[
        Apidoc\Title("我的帖子列表"),
        Apidoc\Tag("帖子"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/post/getMyPostList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Returned(name:"list",type: "array",desc: "帖子列表",children:[
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "user_nickname", "type" => "string", "desc" => "发布人昵称"],
            ["name" => "user_avatar", "type" => "string", "desc" => "发布人头像"],
            ["name" => "title", "type" => "string", "desc" => "标题"],
            ["name" => "content", "type" => "string", "desc" => "内容"],
            ["name" => "media_type", "type" => "string", "desc" => "媒体类型:image=图文,video=视频"],
            ["name" => "images", "type" => "array", "desc" => "图片数组(图文帖)"],
            ["name" => "video", "type" => "string", "desc" => "视频地址(视频帖)"],
            ["name" => "video_cover", "type" => "string", "desc" => "视频封面(视频帖)"],
            ["name" => "view_count", "type" => "int", "desc" => "浏览量"],
            ["name" => "like_count", "type" => "int", "desc" => "点赞数"],
            ["name" => "is_liked", "type" => "bool", "desc" => "是否已点赞"],
            ["name" => "comment_count", "type" => "int", "desc" => "评论数"],
            ["name" => "collect_count", "type" => "int", "desc" => "收藏数"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getMyPostList(): void
    {
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);
        $userId = $this->auth->id;
        $currentUserId = $this->auth->id;

        try {
            $result = $this->postService->getMyPostList([
                'page' => $page,
                'limit' => $limit,
                'user_id' => $userId,
                'current_user_id' => $currentUserId,
            ]);
        } catch (Throwable $e) {
            $this->error('获取我的帖子列表失败');
        }
        $this->success('', $result);
    }

    /**
     * 我点赞的帖子列表
     * @return void
     */
    #[
        Apidoc\Title("我点赞的帖子列表"),
        Apidoc\Tag("帖子"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/post/getMyLikedPostList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Returned(name:"list",type: "array",desc: "帖子列表",children:[
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "user_nickname", "type" => "string", "desc" => "发布人昵称"],
            ["name" => "user_avatar", "type" => "string", "desc" => "发布人头像"],
            ["name" => "title", "type" => "string", "desc" => "标题"],
            ["name" => "content", "type" => "string", "desc" => "内容"],
            ["name" => "media_type", "type" => "string", "desc" => "媒体类型:image=图文,video=视频"],
            ["name" => "images", "type" => "array", "desc" => "图片数组(图文帖)"],
            ["name" => "video", "type" => "string", "desc" => "视频地址(视频帖)"],
            ["name" => "video_cover", "type" => "string", "desc" => "视频封面(视频帖)"],
            ["name" => "view_count", "type" => "int", "desc" => "浏览量"],
            ["name" => "like_count", "type" => "int", "desc" => "点赞数"],
            ["name" => "is_liked", "type" => "bool", "desc" => "是否已点赞"],
            ["name" => "comment_count", "type" => "int", "desc" => "评论数"],
            ["name" => "collect_count", "type" => "int", "desc" => "收藏数"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getMyLikedPostList(): void
    {
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);
        $userId = $this->auth->id;
        $currentUserId = $this->auth->id;

        try {
            $result = $this->postService->getMyLikedPostList([
                'page' => $page,
                'limit' => $limit,
                'user_id' => $userId,
                'current_user_id' => $currentUserId,
            ]);
        } catch (Throwable $e) {
            $this->error('获取我点赞的帖子列表失败');
        }
        $this->success('', $result);
    }

    /**
     * 我收藏的帖子列表
     * @return void
     */
    #[
        Apidoc\Title("我收藏的帖子列表"),
        Apidoc\Tag("帖子"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/post/getMyCollectedPostList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Returned(name:"list",type: "array",desc: "帖子列表",children:[
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "user_nickname", "type" => "string", "desc" => "发布人昵称"],
            ["name" => "user_avatar", "type" => "string", "desc" => "发布人头像"],
            ["name" => "title", "type" => "string", "desc" => "标题"],
            ["name" => "content", "type" => "string", "desc" => "内容"],
            ["name" => "media_type", "type" => "string", "desc" => "媒体类型:image=图文,video=视频"],
            ["name" => "images", "type" => "array", "desc" => "图片数组(图文帖)"],
            ["name" => "video", "type" => "string", "desc" => "视频地址(视频帖)"],
            ["name" => "video_cover", "type" => "string", "desc" => "视频封面(视频帖)"],
            ["name" => "view_count", "type" => "int", "desc" => "浏览量"],
            ["name" => "like_count", "type" => "int", "desc" => "点赞数"],
            ["name" => "is_liked", "type" => "bool", "desc" => "是否已点赞"],
            ["name" => "comment_count", "type" => "int", "desc" => "评论数"],
            ["name" => "collect_count", "type" => "int", "desc" => "收藏数"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getMyCollectedPostList(): void
    {
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);
        $userId = $this->auth->id;
        $currentUserId = $this->auth->id;

        try {
            $result = $this->postService->getMyCollectedPostList([
                'page' => $page,
                'limit' => $limit,
                'user_id' => $userId,
                'current_user_id' => $currentUserId,
            ]);
        } catch (Throwable $e) {
            $this->error('获取我收藏的帖子列表失败');
        }
        $this->success('', $result);
    }

    /**
     * 删除我的帖子
     * @return void
     */
    #[
        Apidoc\Title("删除我的帖子"),
        Apidoc\Tag("帖子"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/post/deleteMyPost"),
        Apidoc\Param(name:"post_id",type: "int",require: true,desc: "帖子ID",mock:"1"),
        Apidoc\Returned(name:"success",type: "bool",desc: "是否成功"),
    ]
    public function deleteMyPost(): void
    {
        $postId = (int)$this->request->param('post_id', 0);
        $userId = $this->auth->id;

        // 参数验证
        if ($postId <= 0) {
            $this->error('帖子ID不能为空');
            return;
        }

        try {
            $this->postService->deleteMyPost($postId, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('删除成功');
    }

    /**
     * 添加自定义标签
     * @throws Throwable
     */
    #[
        Apidoc\Title("添加自定义标签"),
        Apidoc\Tag("帖子"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/post/addTag"),
        Apidoc\Param(name:"name",type: "string",require: true,desc: "标签名称",mock:"@ctitle(2,10)"),
        Apidoc\Returned(name:"id",type: "int",desc: "标签ID"),
        Apidoc\Returned(name:"name",type: "string",desc: "标签名称"),
        Apidoc\Returned(name:"audit_status",type: "string",desc: "审核状态:pending=待审核"),
        Apidoc\Returned(name:"create_time",type: "int",desc: "创建时间"),
    ]
    public function addTag(): void
    {
        $data = $this->request->post(['name']);

        $this->validate($data, PostValidate::class . '.addTag');

        $userId = $this->auth->id;

        try {
            $result = $this->postService->addUserTag($userId, $data['name']);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }

        $this->success('标签添加成功，等待审核', $result);
    }
}
