<?php

namespace app\merchant\model;

use think\Model;

/**
 * MerchantGroup模型
 */
class MerchantGroup extends Model
{
    /**
     * 数据表名称
     */
    protected $name = 'site_merchant_group';

    protected $autoWriteTimestamp = true;

    /**
     * 创建时间字段
     */
    protected $createTime = 'createtime';

    /**
     * 更新时间字段
     */
    protected $updateTime = 'updatetime';
}

