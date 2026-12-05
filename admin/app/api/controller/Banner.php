<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\BannerService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("轮播图")]
class Banner extends Frontend
{
    protected array $noNeedLogin = ['getList', 'getDetail'];

    protected BannerService $bannerService;

    public function initialize(): void
    {
        parent::initialize();
        $this->bannerService = new BannerService();
    }

    /**
     * 获取轮播图列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取轮播图列表"),
        Apidoc\Tag("轮播图"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/banner/getList"),
        Apidoc\Query(name:"position",type: "string",require: false,desc: "位置:home=首页轮播,product=商品轮播,game_zone=玩法专区轮播,team=组队轮播"),
        Apidoc\Returned(name:"list",type: "array",desc: "轮播图列表",children:[
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "position", "type" => "string", "desc" => "位置"],
            ["name" => "title", "type" => "string", "desc" => "标题"],
            ["name" => "image", "type" => "string", "desc" => "图片URL"],
            ["name" => "content", "type" => "string", "desc" => "详情"],
            ["name" => "link_type", "type" => "string", "desc" => "链接类型:none=无链接,product=商品,post=帖子,merchant=商家,game=游戏,page=内部页面,game_zone=玩法专区"],
            ["name" => "link_value", "type" => "string", "desc" => "链接值:商品ID,帖子ID,商家ID,游戏ID,玩法专区ID,内部页面路径"],
            ["name" => "link_name", "type" => "string", "desc" => "链接名称:商品名称,帖子标题,商家名称,游戏名称,玩法专区标题(仅当link_type为product/post/merchant/game/game_zone时返回)"],
        ]),
    ]
    public function getList(): void
    {
        $position = $this->request->param('position', '');
        
        $list = $this->bannerService->getBannerList($position);
        
        $this->success('', [
            'list' => $list,
        ]);
    }

    /**
     * 获取轮播图详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取轮播图详情"),
        Apidoc\Tag("轮播图"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/banner/getDetail"),
        Apidoc\Query(name:"id",type: "int",require: true,desc: "轮播图ID"),
        Apidoc\Returned(name:"detail",type: "object",desc: "轮播图详情",children:[
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "position", "type" => "string", "desc" => "位置"],
            ["name" => "title", "type" => "string", "desc" => "标题"],
            ["name" => "image", "type" => "string", "desc" => "图片URL"],
            ["name" => "content", "type" => "string", "desc" => "详情"],
            ["name" => "link_type", "type" => "string", "desc" => "链接类型:none=无链接,product=商品,post=帖子,merchant=商家,game=游戏,page=内部页面,game_zone=玩法专区"],
            ["name" => "link_value", "type" => "string", "desc" => "链接值:商品ID,帖子ID,商家ID,游戏ID,玩法专区ID,内部页面路径"],
            ["name" => "link_name", "type" => "string", "desc" => "链接名称:商品名称,帖子标题,商家名称,游戏名称,玩法专区标题(仅当link_type为product/post/merchant/game/game_zone时返回)"],
        ]),
    ]
    public function getDetail(): void
    {
        $id = $this->request->param('id', 0);
        
        if (empty($id)) {
            $this->error('轮播图ID不能为空');
        }
        
        $detail = $this->bannerService->getBannerDetail($id);
        
        if (empty($detail)) {
            $this->error('轮播图不存在');
        }
        
        $this->success('', [
            'detail' => $detail,
        ]);
    }
}
