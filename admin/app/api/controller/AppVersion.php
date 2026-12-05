<?php

namespace app\api\controller;

use app\common\controller\Frontend;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("版本控制")]
class AppVersion extends Frontend
{
    protected array $noNeedLogin = ['getStoreControlVersions', 'checkUpdate'];

    /**
     * 获取上架控制版本号（各渠道）
     */
    #[
        Apidoc\Title("获取上架控制版本号"),
        Apidoc\Tag("版本控制"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/appVersion/getStoreControlVersions"),
        Apidoc\Returned(name:"ios",type: "string",desc: "iOS上架控制版本号"),
        Apidoc\Returned(name:"huawei",type: "string",desc: "华为上架控制版本号"),
        Apidoc\Returned(name:"vivo",type: "string",desc: "vivo上架控制版本号"),
        Apidoc\Returned(name:"oppo",type: "string",desc: "OPPO上架控制版本号"),
        Apidoc\Returned(name:"xiaomi",type: "string",desc: "小米上架控制版本号"),
        Apidoc\Returned(name:"sanxing",type: "string",desc: "三星上架控制版本号"),
        Apidoc\Returned(name:"rongyao",type: "string",desc: "荣耀上架控制版本号"),
    ]
    public function getStoreControlVersions(): void
    {
        $default = '1.0.0';
        $data = [
            'ios' => (string)get_sys_config('store_control_version_ios', $default),
            'huawei' => (string)get_sys_config('store_control_version_huawei', $default),
            'vivo' => (string)get_sys_config('store_control_version_vivo', $default),
            'oppo' => (string)get_sys_config('store_control_version_oppo', $default),
            'xiaomi' => (string)get_sys_config('store_control_version_xiaomi', $default),
            'sanxing' => (string)get_sys_config('store_control_version_sanxing', $default),
            'rongyao' => (string)get_sys_config('store_control_version_rongyao', $default),
        ];

        $this->success('', $data);
    }

    /**
     * 检查程序更新
     */
    #[
        Apidoc\Title("检查程序更新"),
        Apidoc\Tag("版本控制"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/appVersion/checkUpdate"),
        Apidoc\Query(name:"platform",type: "string",require: true,desc: "平台:ios/huawei/vivo/oppo/xiaomi/sanxing/rongyao",mock:"huawei"),
        Apidoc\Query(name:"current_version",type: "string",require: false,desc: "当前程序版本号(示例:1.0.0)",mock:"1.0.0"),
        Apidoc\Returned(name:"platform",type: "string",desc: "平台"),
        Apidoc\Returned(name:"current_version",type: "string",desc: "当前版本号"),
        Apidoc\Returned(name:"latest_version",type: "string",desc: "最新程序版本号"),
        Apidoc\Returned(name:"update_desc",type: "string",desc: "更新描述"),
        Apidoc\Returned(name:"has_update",type: "bool",desc: "是否有更新"),
    ]
    public function checkUpdate(): void
    {
        $platform = strtolower(trim((string)$this->request->param('platform', '')));
        $currentVersion = trim((string)$this->request->param('current_version', ''));

        $allowedPlatforms = ['ios', 'huawei', 'vivo', 'oppo', 'xiaomi', 'sanxing', 'rongyao'];
        if (!in_array($platform, $allowedPlatforms, true)) {
            $this->error('平台参数错误，仅支持ios/huawei/vivo/oppo/xiaomi/sanxing/rongyao');
        }

        $versionConfigKey = 'app_update_version_' . $platform;
        $descConfigKey = $platform === 'ios' ? 'app_update_desc_ios' : 'app_update_desc_android';

        $latestVersion = trim((string)get_sys_config($versionConfigKey, ''));
        $updateDesc = trim((string)get_sys_config($descConfigKey, ''));
        $hasUpdate = false;

        if ($latestVersion !== '' && $currentVersion !== '') {
            $hasUpdate = version_compare($latestVersion, $currentVersion, '>');
        }

        $this->success('', [
            'platform' => $platform,
            'current_version' => $currentVersion,
            'latest_version' => $latestVersion,
            'update_desc' => $updateDesc,
            'has_update' => $hasUpdate,
        ]);
    }
}

