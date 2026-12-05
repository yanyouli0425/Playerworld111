<?php

namespace app\common\service;

use app\admin\model\Agreement as AgreementModel;

/**
 * 协议政策服务类
 */
class AgreementService
{
    /**
     * 获取协议政策列表
     * @return array
     */
    public function getAgreementList(): array
    {
        $list = AgreementModel::where('status', 'enable')
            ->order('weigh desc,id desc')
            ->select();

        $result = [];
        foreach ($list as $item) {
            $result[] = [
                'id' => $item->id,
                'title' => $item->title,
                'content' => $item->content,
            ];
        }

        return $result;
    }

    /**
     * 获取协议政策详情
     * @param int $id
     * @return array|null
     */
    public function getAgreementDetail(int $id): ?array
    {
        $agreement = AgreementModel::where('id', $id)
            ->where('status', 'enable')
            ->find();

        if (!$agreement) {
            return null;
        }

        return [
            'id' => $agreement->id,
            'title' => $agreement->title,
            'content' => $agreement->content,
        ];
    }
}
