<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\HotSearchService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("搜索")]
class Search extends Frontend
{
    protected array $noNeedLogin = ['getHotSearch'];

    protected HotSearchService $hotSearchService;

    public function initialize(): void
    {
        parent::initialize();
        $this->hotSearchService = new HotSearchService();
    }

    /**
     * 获取热门搜索列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取热门搜索列表"),
        Apidoc\Tag("搜索"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/search/getHotSearch"),
        Apidoc\Query(name:"type",type: "string",require: false,desc: "搜索类型:post=帖子,accompany=陪玩,空值或不传=查询全部"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "数量限制",default:"10",mock:"10"),
        Apidoc\Query(name:"time_range",type: "string",require: false,desc: "时间范围:today=今日,week=本周,month=本月,all=全部",default:"all",mock:"all"),
        Apidoc\Returned(name:"list",type: "array",desc: "热门搜索列表",children:[
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "type", "type" => "string", "desc" => "搜索类型:post=帖子,accompany=陪玩"],
            ["name" => "keyword", "type" => "string", "desc" => "搜索关键词"],
            ["name" => "search_count", "type" => "int", "desc" => "搜索次数"],
            ["name" => "last_search_time", "type" => "string", "desc" => "最后搜索时间,格式:Y-m-d H:i:s"],
        ]),
    ]
    public function getHotSearch(): void
    {
        $type = $this->request->param('type', '');
        $limit = $this->request->param('limit', 10);
        $timeRange = $this->request->param('time_range', 'all');

        // type为空或不传时查询全部，否则验证类型
        if (!empty($type) && !in_array($type, ['post', 'accompany'])) {
            $this->error('搜索类型错误');
        }

        $list = $this->hotSearchService->getHotSearchList($type ?: '', (int)$limit, $timeRange);

        $this->success('', ['list' => $list]);
    }
}
