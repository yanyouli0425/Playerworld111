<?php

namespace app\api\controller;

use app\common\controller\Frontend;
use app\admin\model\HotUpdateVersion;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("热更新")]
class HotUpdate extends Frontend
{
    protected array $noNeedLogin = ['latest'];

    /**
     * 获取最新热更新版本
     */
    #[
        Apidoc\Title("获取最新热更新版本"),
        Apidoc\Tag("热更新"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/hotUpdate/latest"),
        Apidoc\Returned(name:"version",type: "string",desc: "版本号"),
        Apidoc\Returned(name:"is_force",type: "int",desc: "是否强制更新:0否,1是"),
        Apidoc\Returned(name:"update_desc",type: "string",desc: "更新描述"),
        Apidoc\Returned(name:"wgt_url",type: "string",desc: "wgt下载地址"),
        Apidoc\Returned(name:"publish_time",type: "int",desc: "发布时间戳"),
        Apidoc\Returned(name:"publish_time_text",type: "string",desc: "发布时间文本"),
    ]
    public function latest(): void
    {
        $latest = HotUpdateVersion::where('status', 'enable')
            ->where('is_latest', 1)
            ->order('id', 'desc')
            ->find();

        if (!$latest) {
            $latest = HotUpdateVersion::where('status', 'enable')
                ->order('id', 'desc')
                ->find();
        }

        if (!$latest) {
            $this->success('', []);
        }

        $publishTime = (int)($latest->publish_time ?: 0);
        $this->success('', [
            'version' => (string)$latest->version,
            'is_force' => (int)$latest->is_force,
            'update_desc' => (string)$latest->update_desc,
            'wgt_url' => $latest->wgt_file ? full_url((string)$latest->wgt_file) : '',
            'publish_time' => $publishTime,
            'publish_time_text' => $publishTime > 0 ? date('Y-m-d H:i:s', $publishTime) : '',
        ]);
    }
}

