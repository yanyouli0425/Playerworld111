<?php

namespace app\common\service;

use app\admin\model\SplashGuide as SplashGuideModel;

/**
 * 启动页/引导页服务类
 */
class SplashGuideService
{
    /**
     * 获取启动页
     * @param string $platform 平台:ios=iOS,android=Android（传入ios或android时会自动包含all平台的数据）
     * @return array|null
     */
    public function getSplash(string $platform = ''): ?array
    {
        $where = [
            ['type', '=', 'splash'],
            ['status', '=', 'enable'],
        ];
        
        // 如果指定了平台（ios或android），自动包含all平台的数据
        if (in_array($platform, ['ios', 'android'])) {
            $where[] = ['platform', 'in', ['all', $platform]];
        }
        
        $splash = SplashGuideModel::where($where)
            ->order('weigh desc,id desc')
            ->find();
        
        if (!$splash) {
            return null;
        }
        
        return [
            'id' => $splash->id,
            'type' => $splash->type,
            'title' => $splash->title,
            'image' => $splash->image,
            'duration' => $splash->duration,
            'platform' => $splash->platform,
        ];
    }

    /**
     * 获取引导页列表
     * @param string $platform 平台:ios=iOS,android=Android（传入ios或android时会自动包含all平台的数据）
     * @return array
     */
    public function getGuideList(string $platform = ''): array
    {
        $where = [
            ['type', '=', 'guide'],
            ['status', '=', 'enable'],
        ];
        
        // 如果指定了平台（ios或android），自动包含all平台的数据
        if (in_array($platform, ['ios', 'android'])) {
            $where[] = ['platform', 'in', ['all', $platform]];
        }
        
        $list = SplashGuideModel::where($where)
            ->order('weigh desc,id desc')
            ->select();
        
        $result = [];
        foreach ($list as $item) {
            $result[] = [
                'id' => $item->id,
                'type' => $item->type,
                'title' => $item->title,
                'image' => $item->image,
                'platform' => $item->platform,
            ];
        }
        
        return $result;
    }
}
