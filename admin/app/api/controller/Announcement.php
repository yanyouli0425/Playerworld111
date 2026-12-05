<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\admin\model\announcement\Announcement as AnnouncementModel;
use hg\apidoc\annotation as Apidoc;

/**
 * 平台公告控制器
 */
#[Apidoc\Title("平台公告")]
class Announcement extends Frontend
{
    /**
     * 无需登录的方法列表
     * @var array
     */
    protected array $noNeedLogin = ['getList', 'getDetail'];

    /**
     * 获取公告列表
     * @return void
     */
    #[
        Apidoc\Title("获取公告列表"),
        Apidoc\Tag("平台公告"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/announcement/getList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Returned(name:"list",type: "array",desc: "公告列表", children: [
            ["name" => "id", "type" => "int", "desc" => "公告ID"],
            ["name" => "cover", "type" => "string", "desc" => "封面图片URL"],
            ["name" => "title", "type" => "string", "desc" => "公告标题"],
            ["name" => "publish_time", "type" => "int", "desc" => "发布时间(时间戳)"],
            ["name" => "publish_time_text", "type" => "string", "desc" => "发布时间(格式化)"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getList(): void
    {
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);

        try {
            $now = time();
            $res = AnnouncementModel::where('status', 'enable')
                ->where('publish_time', '<=', $now)
                ->field('id, cover, title, publish_time')
                ->order('weigh', 'desc')
                ->order('publish_time', 'desc')
                ->paginate([
                    'page' => $page,
                    'list_rows' => $limit,
                ]);

            $list = [];
            foreach ($res->items() as $item) {
                $row = $item->toArray();
                $row['publish_time_text'] = date('Y-m-d H:i:s', $row['publish_time']);
                $list[] = $row;
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', [
            'list' => $list,
            'total' => $res->total(),
        ]);
    }

    /**
     * 获取公告详情
     * @return void
     */
    #[
        Apidoc\Title("获取公告详情"),
        Apidoc\Tag("平台公告"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/announcement/getDetail"),
        Apidoc\Query(name:"id",type: "int",require: true,desc: "公告ID"),
        Apidoc\Returned(name:"id",type: "int",desc: "公告ID"),
        Apidoc\Returned(name:"cover",type: "string",desc: "封面图片URL"),
        Apidoc\Returned(name:"title",type: "string",desc: "公告标题"),
        Apidoc\Returned(name:"detail",type: "string",desc: "公告详情(富文本HTML)"),
        Apidoc\Returned(name:"publish_time",type: "int",desc: "发布时间(时间戳)"),
        Apidoc\Returned(name:"publish_time_text",type: "string",desc: "发布时间(格式化)"),
    ]
    public function getDetail(): void
    {
        $id = (int)$this->request->param('id', 0);
        if (!$id) {
            $this->error('参数错误');
        }

        try {
            $now = time();
            $announcement = AnnouncementModel::where('id', $id)
                ->where('status', 'enable')
                ->where('publish_time', '<=', $now)
                ->find();

            if (!$announcement) {
                throw new \Exception('公告不存在或已下架');
            }

            $data = $announcement->toArray();
            $data['publish_time_text'] = date('Y-m-d H:i:s', $data['publish_time']);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', $data);
    }
}
