<?php

namespace app\api\controller;

use app\common\controller\Frontend;
use app\common\service\HomeFeatureService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("首页")]
class Home extends Frontend
{
    protected array $noNeedLogin = ['featured'];

    protected HomeFeatureService $homeFeatureService;

    public function initialize(): void
    {
        parent::initialize();
        $this->homeFeatureService = new HomeFeatureService();
    }

    /**
     * 首页推荐位聚合数据
     */
    #[
        Apidoc\Title("首页推荐位"),
        Apidoc\Tag("首页"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/home/featured"),
        Apidoc\Returned(name:"new_stores",type: "array",desc: "新店开业(最多3个)", children: [
            ["name" => "id", "type" => "int", "desc" => "俱乐部ID"],
            ["name" => "club_name", "type" => "string", "desc" => "俱乐部名称"],
            ["name" => "logo", "type" => "string", "desc" => "俱乐部Logo"],
            ["name" => "intro", "type" => "string", "desc" => "简介"],
            ["name" => "praise_rate", "type" => "float", "desc" => "好评率"],
            ["name" => "experience_count", "type" => "int", "desc" => "体验人数"],
            ["name" => "tags", "type" => "array", "desc" => "标签"],
        ]),
        Apidoc\Returned(name:"home_clubs",type: "array",desc: "首页俱乐部(最多4个)", children: [
            ["name" => "id", "type" => "int", "desc" => "俱乐部ID"],
            ["name" => "club_name", "type" => "string", "desc" => "俱乐部名称"],
            ["name" => "logo", "type" => "string", "desc" => "俱乐部Logo"],
            ["name" => "intro", "type" => "string", "desc" => "简介"],
            ["name" => "praise_rate", "type" => "float", "desc" => "好评率"],
            ["name" => "experience_count", "type" => "int", "desc" => "体验人数"],
            ["name" => "tags", "type" => "array", "desc" => "标签"],
        ]),
        Apidoc\Returned(name:"hot_accompanies",type: "array",desc: "热门陪玩(最多3个)", children: [
            ["name" => "accompany_id", "type" => "int", "desc" => "陪玩ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "nickname", "type" => "string", "desc" => "昵称"],
            ["name" => "avatar", "type" => "string", "desc" => "头像"],
            ["name" => "rating", "type" => "float", "desc" => "评分"],
            ["name" => "order_count", "type" => "int", "desc" => "接单数"],
            ["name" => "game_card", "type" => "object", "desc" => "代表性游戏名片"],
        ]),
    ]
    public function featured(): void
    {
        $data = $this->homeFeatureService->getHomeFeatured();
        $this->success('', $data);
    }
}
