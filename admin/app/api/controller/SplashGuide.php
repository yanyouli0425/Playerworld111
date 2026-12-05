<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\SplashGuideService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("启动页/引导页")]
class SplashGuide extends Frontend
{
    protected array $noNeedLogin = ['getSplash', 'getGuide'];

    protected SplashGuideService $splashGuideService;

    public function initialize(): void
    {
        parent::initialize();
        $this->splashGuideService = new SplashGuideService();
    }

    /**
     * 获取启动页
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取启动页"),
        Apidoc\Tag("启动页,引导页"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/splashGuide/getSplash"),
        Apidoc\Query(name:"platform",type: "string",require: false,desc: "平台:ios=iOS,android=Android(不传返回所有平台,传入ios或android时会自动包含all平台的数据)"),
        Apidoc\Returned(name:"id",type: "int",desc: "ID"),
        Apidoc\Returned(name:"type",type: "string",desc: "类型"),
        Apidoc\Returned(name:"title",type: "string",desc: "标题"),
        Apidoc\Returned(name:"image",type: "string",desc: "图片URL"),
        Apidoc\Returned(name:"duration",type: "int",desc: "显示时长(秒)"),
        Apidoc\Returned(name:"platform",type: "string",desc: "平台"),
    ]
    public function getSplash(): void
    {
        $platform = $this->request->param('platform', '');
        
        $splash = $this->splashGuideService->getSplash($platform);
        
        $this->success('', $splash);
    }

    /**
     * 获取引导页列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取引导页列表"),
        Apidoc\Tag("启动页,引导页"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/splashGuide/getGuide"),
        Apidoc\Query(name:"platform",type: "string",require: false,desc: "平台:ios=iOS,android=Android(不传返回所有平台,传入ios或android时会自动包含all平台的数据)"),
        Apidoc\Returned(name:"list",type: "array",desc: "引导页列表",children:[
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "type", "type" => "string", "desc" => "类型"],
            ["name" => "title", "type" => "string", "desc" => "标题"],
            ["name" => "image", "type" => "string", "desc" => "图片URL"],
            ["name" => "platform", "type" => "string", "desc" => "平台"],
        ]),
    ]
    public function getGuide(): void
    {
        $platform = $this->request->param('platform', '');
        
        $list = $this->splashGuideService->getGuideList($platform);
        
        $this->success('', [
            'list' => $list,
        ]);
    }
}
