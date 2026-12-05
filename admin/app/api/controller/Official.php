<?php

namespace app\api\controller;

use app\common\controller\Frontend;
use app\admin\model\official\Help as HelpModel;
use app\admin\model\official\Banner as BannerModel;
use app\admin\model\official\Download as DownloadModel;
use app\admin\model\official\Activity as ActivityModel;
use app\admin\model\official\Info as InfoModel;
use app\common\service\QrCodeService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title('官网管理')]
class Official extends Frontend
{
    protected array $noNeedLogin = ['getBannerList', 'getActivityList', 'getActivityDetail', 'getHelpList', 'getDownloadLinks', 'getContactInfo'];

    #[
        Apidoc\Title('获取官网轮播图'),
        Apidoc\Tag('官网管理'),
        Apidoc\Method('GET'),
        Apidoc\Url('/api/official/getBannerList'),
        Apidoc\Query(name: 'type', type: 'string', require: false, desc: '类型:activity|help'),
    ]
    public function getBannerList(): void
    {
        $type = (string)$this->request->param('type', '');
        $query = BannerModel::where('status', 'enable');
        if (in_array($type, ['activity', 'help'])) {
            $query->where('type', $type);
        }
        $list = $query->order('weigh', 'desc')->order('id', 'desc')->select();
        $this->success('', ['list' => $list]);
    }

    #[
        Apidoc\Title('获取活动列表'),
        Apidoc\Tag('官网管理'),
        Apidoc\Method('GET'),
        Apidoc\Url('/api/official/getActivityList'),
        Apidoc\Returned(name: 'is_ended', type: 'int', desc: '是否结束:0=未结束,1=已结束'),
    ]
    public function getActivityList(): void
    {
        $list = ActivityModel::where('status', 'enable')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->field('id,title,image,start_time,end_time')
            ->select()
            ->toArray();

        $now = time();
        foreach ($list as &$item) {
            $endTime = (int)($item['end_time'] ?? 0);
            $item['is_ended'] = $endTime > 0 && $endTime < $now ? 1 : 0;
        }
        unset($item);
        $this->success('', ['list' => $list]);
    }

    #[
        Apidoc\Title('获取活动详情'),
        Apidoc\Tag('官网管理'),
        Apidoc\Method('GET'),
        Apidoc\Url('/api/official/getActivityDetail'),
        Apidoc\Query(name: 'id', type: 'int', require: true, desc: '活动ID'),
        Apidoc\Returned(name: 'is_ended', type: 'int', desc: '是否结束:0=未结束,1=已结束'),
    ]
    public function getActivityDetail(): void
    {
        $id = (int)$this->request->param('id', 0);
        if ($id <= 0) {
            $this->error('活动ID不能为空');
        }

        $detail = ActivityModel::where('id', $id)
            ->where('status', 'enable')
            ->find();
        if (!$detail) {
            $this->error('活动不存在或已禁用');
        }

        $detailData = $detail->toArray();
        $endTime = (int)($detailData['end_time'] ?? 0);
        $detailData['is_ended'] = $endTime > 0 && $endTime < time() ? 1 : 0;
        $this->success('', $detailData);
    }

    #[
        Apidoc\Title('获取帮助中心列表'),
        Apidoc\Tag('官网管理'),
        Apidoc\Method('GET'),
        Apidoc\Url('/api/official/getHelpList'),
    ]
    public function getHelpList(): void
    {
        $list = HelpModel::where('status', 'enable')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->field('id,title,pdf_url')
            ->select();
        $this->success('', ['list' => $list]);
    }

    #[
        Apidoc\Title('获取下载链接'),
        Apidoc\Tag('官网管理'),
        Apidoc\Method('GET'),
        Apidoc\Url('/api/official/getDownloadLinks'),
        Apidoc\Returned(name: 'list', type: 'array', desc: '下载链接列表(每条记录包含 ios/android 二维码base64)', children: [
            ['name' => 'platform', 'type' => 'string', 'desc' => '平台:ios|android|windows'],
            ['name' => 'url', 'type' => 'string', 'desc' => '下载地址'],
            ['name' => 'ios_qr_base64', 'type' => 'string', 'desc' => 'iOS下载链接二维码(base64,仅platform=ios时有效)'],
            ['name' => 'android_qr_base64', 'type' => 'string', 'desc' => '安卓下载链接二维码(base64,仅platform=android时有效)'],
        ]),
    ]
    public function getDownloadLinks(): void
    {
        $list = DownloadModel::where('status', 'enable')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->field('platform,url')
            ->select()
            ->toArray();

        $iosUrl = '';
        $androidUrl = '';
        foreach ($list as $item) {
            $platform = (string)($item['platform'] ?? '');
            if ($platform === 'ios') {
                $iosUrl = (string)($item['url'] ?? '');
            } elseif ($platform === 'android') {
                $androidUrl = (string)($item['url'] ?? '');
            }
        }

        $iosQrBase64 = '';
        if ($iosUrl !== '') {
            try {
                $iosQrBase64 = (new QrCodeService())->generateBase64($iosUrl, 300);
            } catch (\Throwable $e) {
                $iosQrBase64 = '';
            }
        }

        $androidQrBase64 = '';
        if ($androidUrl !== '') {
            try {
                $androidQrBase64 = (new QrCodeService())->generateBase64($androidUrl, 300);
            } catch (\Throwable $e) {
                $androidQrBase64 = '';
            }
        }

        // 将二维码字段放入 list 内部（不再顶层单独返回）
        foreach ($list as &$item) {
            $platform = (string)($item['platform'] ?? '');
            if ($platform === 'ios') {
                $item['ios_qr_base64'] = $iosQrBase64;
                $item['android_qr_base64'] = '';
            } elseif ($platform === 'android') {
                $item['android_qr_base64'] = $androidQrBase64;
                $item['ios_qr_base64'] = '';
            } else {
                $item['ios_qr_base64'] = '';
                $item['android_qr_base64'] = '';
            }
        }
        unset($item);

        $this->success('', [
            'list' => $list,
        ]);
    }

    #[
        Apidoc\Title('获取官网联系信息'),
        Apidoc\Tag('官网管理'),
        Apidoc\Method('GET'),
        Apidoc\Url('/api/official/getContactInfo'),
        Apidoc\Returned(name: 'company_name', type: 'string', desc: '公司名称'),
        Apidoc\Returned(name: 'company_address', type: 'string', desc: '公司地址'),
        Apidoc\Returned(name: 'after_sale_email', type: 'string', desc: '售后/服务邮箱'),
        Apidoc\Returned(name: 'recruit_email', type: 'string', desc: '招聘/考核邮箱'),
        Apidoc\Returned(name: 'cooperate_email', type: 'string', desc: '招商/合作邮箱'),
        Apidoc\Returned(name: 'record_number', type: 'string', desc: '备案号'),
    ]
    public function getContactInfo(): void
    {
        $row = InfoModel::where('id', 1)
            ->where('status', 'enable')
            ->field('company_name,company_address,after_sale_email,recruit_email,cooperate_email,record_number')
            ->find();
        if (!$row) {
            $this->error('信息暂不可用');
        }
        $this->success('', $row->toArray());
    }
}

