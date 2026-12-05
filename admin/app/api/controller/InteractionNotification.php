<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\InteractionNotificationService;
use hg\apidoc\annotation as Apidoc;

/**
 * 互动通知控制器
 */
#[Apidoc\Title("互动通知")]
class InteractionNotification extends Frontend
{
    /**
     * 互动通知服务
     * @var InteractionNotificationService
     */
    protected InteractionNotificationService $notificationService;

    /**
     * 初始化
     */
    public function initialize(): void
    {
        parent::initialize();
        $this->notificationService = new InteractionNotificationService();
    }

    /**
     * 获取通知列表（自动标记所有为已读）
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取互动通知列表"),
        Apidoc\Tag("互动通知"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/interactionNotification/getList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"20"),
        Apidoc\Returned(name:"list",type: "array",desc: "通知列表",children: [
            ["name" => "id", "type" => "int", "desc" => "通知ID"],
            ["name" => "actor_id", "type" => "int", "desc" => "操作人ID"],
            ["name" => "actor_name", "type" => "string", "desc" => "操作人昵称"],
            ["name" => "actor_avatar", "type" => "string", "desc" => "操作人头像"],
            ["name" => "action_type", "type" => "string", "desc" => "操作类型:like=点赞,collect=收藏,follow=关注"],
            ["name" => "relation_type", "type" => "string", "desc" => "关联类型:post=帖子"],
            ["name" => "relation_id", "type" => "int", "desc" => "关联ID"],
            ["name" => "description", "type" => "string", "desc" => "描述"],
            ["name" => "is_read", "type" => "int", "desc" => "是否已读:0=未读,1=已读"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getList(): void
    {
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 20);

        $userId = $this->auth->id;

        try {
            // 获取通知列表
            $result = $this->notificationService->getNotificationList($userId, $page, $limit, null);
            
            // 自动标记所有通知为已读
            $this->notificationService->markAllAsRead($userId, []);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', $result);
    }
}
