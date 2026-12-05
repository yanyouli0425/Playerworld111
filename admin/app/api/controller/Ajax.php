<?php

namespace app\api\controller;

use Throwable;
use think\Response;
use app\common\library\Upload;
use app\common\controller\Frontend;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("Ajax接口")]
class Ajax extends Frontend
{
    protected array $noNeedLogin = ['area', 'buildSuffixSvg'];

    protected array $noNeedPermission = ['upload'];

    public function initialize(): void
    {
        parent::initialize();
    }

    /**
     * 文件上传
     * @throws Throwable
     */
    #[
        Apidoc\Title("文件上传"),
        Apidoc\Tag("文件,上传"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/ajax/upload"),
        Apidoc\Param(name:"file",type: "file",require: true,desc: "上传的文件"),
        Apidoc\Param(name:"driver",type: "string",require: false,desc: "上传驱动:local=本地存储,alioss=阿里云OSS",default:"local"),
        Apidoc\Param(name:"topic",type: "string",require: false,desc: "存储子目录",default:"default"),
        Apidoc\Returned(name:"file",type: "object",desc: "文件信息",children:[
            ["name" => "id", "type" => "int", "desc" => "附件ID"],
            ["name" => "url", "type" => "string", "desc" => "文件URL"],
            ["name" => "name", "type" => "string", "desc" => "文件名"],
            ["name" => "size", "type" => "int", "desc" => "文件大小(字节)"],
            ["name" => "mimetype", "type" => "string", "desc" => "MIME类型"],
            ["name" => "storage", "type" => "string", "desc" => "存储驱动"],
            ["name" => "width", "type" => "int", "desc" => "图片宽度(仅图片)"],
            ["name" => "height", "type" => "int", "desc" => "图片高度(仅图片)"],
        ]),
    ]
    public function upload(): void
    {
        $file   = $this->request->file('file');
        $driver = $this->request->param('driver', 'local');
        $topic  = $this->request->param('topic', 'default');
        try {
            $upload     = new Upload();
            $attachment = $upload
                ->setFile($file)
                ->setDriver($driver)
                ->setTopic($topic)
                ->upload(null, 0, $this->auth->id);
            unset($attachment['create_time'], $attachment['quote']);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success(__('File uploaded successfully'), [
            'file' => $attachment ?? []
        ]);
    }

    /**
     * 省份地区数据
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取省份地区数据"),
        Apidoc\Tag("地区,数据"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/ajax/area"),
        Apidoc\Query(name:"province",type: "int",require: false,desc: "省份ID(不传返回省份列表,传入返回该省份下的城市列表)"),
        Apidoc\Query(name:"city",type: "int",require: false,desc: "城市ID(需配合province使用,传入返回该城市下的区县列表)"),
        Apidoc\Returned(name:"list",type: "array",desc: "地区列表",children:[
            ["name" => "value", "type" => "int", "desc" => "地区ID"],
            ["name" => "label", "type" => "string", "desc" => "地区名称"],
        ]),
    ]
    public function area(): void
    {
        $this->success('', get_area());
    }

    /**
     * 生成文件后缀SVG图标
     * @throws Throwable
     */
    #[
        Apidoc\Title("生成文件后缀SVG图标"),
        Apidoc\Tag("文件,图标"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/ajax/buildSuffixSvg"),
        Apidoc\Query(name:"suffix",type: "string",require: false,desc: "文件后缀",default:"file"),
        Apidoc\Query(name:"background",type: "string",require: false,desc: "背景颜色(可选)"),
        Apidoc\Returned(name:"content",type: "string",desc: "返回SVG格式的图片内容"),
    ]
    public function buildSuffixSvg(): Response
    {
        $suffix     = $this->request->param('suffix', 'file');
        $background = $this->request->param('background');
        $content    = build_suffix_svg((string)$suffix, (string)$background);
        return response($content, 200, ['Content-Length' => strlen($content)])->contentType('image/svg+xml');
    }
}