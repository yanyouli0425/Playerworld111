<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\UserConsumeLevelService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("消费等级")]
class ConsumeLevel extends Frontend
{
    protected array $noNeedLogin = ['getLevelList'];

    protected UserConsumeLevelService $consumeLevelService;

    public function initialize(): void
    {
        parent::initialize();
        $this->consumeLevelService = new UserConsumeLevelService();
    }

    /**
     * 获取当前用户消费等级概览
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取当前用户消费等级概览"),
        Apidoc\Tag("消费等级"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/consumeLevel/getInfo"),
        Apidoc\Returned(name:"consume_level_id", type: "int", desc: "当前正式消费等级ID(订单完成后同步)"),
        Apidoc\Returned(name:"cumulative_consumed_diamonds", type: "int", desc: "累计消费钻石(实际钻石数)"),
        Apidoc\Returned(name:"consume_level", type: "object", desc: "当前消费等级", children: [
            ["name" => "id", "type" => "int", "desc" => "等级ID"],
            ["name" => "name", "type" => "string", "desc" => "等级名称"],
            ["name" => "min_consumed_diamonds", "type" => "int", "desc" => "累计消费门槛(钻石)"],
        ]),
        Apidoc\Returned(name:"next_level", type: "object", desc: "下一消费等级(已满级为null)", children: [
            ["name" => "id", "type" => "int", "desc" => "等级ID"],
            ["name" => "name", "type" => "string", "desc" => "等级名称"],
            ["name" => "min_consumed_diamonds", "type" => "int", "desc" => "累计消费门槛(钻石)"],
            ["name" => "remaining_diamonds", "type" => "int", "desc" => "距该档还差多少钻石"],
        ]),
        Apidoc\Returned(name:"remaining_diamonds_to_upgrade", type: "int", desc: "距下一档还差多少钻石(已满级为0)"),
        Apidoc\Returned(name:"is_max_level", type: "bool", desc: "是否已达最高启用等级"),
        Apidoc\Returned(name:"progress_percent", type: "int", desc: "当前档到下一档进度0-100(已满级为100)"),
    ]
    public function getInfo(): void
    {
        $userId = (int)$this->auth->id;
        $info = $this->consumeLevelService->getUserConsumeInfo($userId);
        $this->success('', $info);
    }

    /**
     * 获取消费等级阶梯列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取消费等级阶梯列表"),
        Apidoc\Tag("消费等级"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/consumeLevel/getLevelList"),
        Apidoc\Returned(name:"list", type: "array", desc: "等级列表(按门槛升序)", children: [
            ["name" => "id", "type" => "int", "desc" => "等级ID"],
            ["name" => "name", "type" => "string", "desc" => "等级名称"],
            ["name" => "min_consumed_diamonds", "type" => "int", "desc" => "累计消费门槛(钻石)"],
            ["name" => "is_reached", "type" => "bool", "desc" => "是否已达门槛(仅登录时返回)"],
            ["name" => "is_current", "type" => "bool", "desc" => "是否为当前正式等级(仅登录时返回)"],
        ]),
    ]
    public function getLevelList(): void
    {
        $userId = $this->auth->isLogin() ? (int)$this->auth->id : 0;
        $result = $this->consumeLevelService->getEnabledLevelList($userId);
        $this->success('', $result);
    }
}
