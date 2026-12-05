<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\PostService;
use hg\apidoc\annotation as Apidoc;

/**
 * 广告（C 端）
 */
#[Apidoc\Title("广告")]
class Ad extends Frontend
{
    protected array $noNeedLogin = ['getDetail'];

    protected PostService $postService;

    public function initialize(): void
    {
        parent::initialize();
        $this->postService = new PostService();
    }

    /**
     * 广告详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("广告详情"),
        Apidoc\Tag("广告"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/ad/getDetail"),
        Apidoc\Query(name: "id", type: "int", require: true, desc: "广告ID"),
        Apidoc\Returned(name: "id", type: "int", desc: "ID"),
        Apidoc\Returned(name: "type", type: "string", desc: "类型，固定为 ad"),
        Apidoc\Returned(name: "title", type: "string", desc: "标题"),
        Apidoc\Returned(name: "content", type: "string", desc: "富文本内容"),
        Apidoc\Returned(name: "images", type: "array", desc: "图片地址数组"),
        Apidoc\Returned(name: "link_type", type: "string", desc: "链接类型"),
        Apidoc\Returned(name: "link_value", type: "string", desc: "链接值"),
        Apidoc\Returned(name: "link_name", type: "string", desc: "关联资源名称(部分类型有值)"),
        Apidoc\Returned(name: "create_time", type: "int", desc: "创建时间(时间戳)"),
    ]
    public function getDetail(): void
    {
        $id = (int)$this->request->param('id', 0);
        if ($id <= 0) {
            $this->error('参数错误');
        }

        $detail = $this->postService->getAdDetail($id);
        if ($detail === null) {
            $this->error('广告不存在或已禁用');
        }

        $this->success('', $detail);
    }
}
