<?php

namespace app\merchant\model;

use think\Model;

/**
 * MerchantGroupAccess模型
 * 商家分组映射表
 */
class MerchantGroupAccess extends Model
{
    /**
     * 数据表名称
     */
    protected $name = 'site_merchant_group_access';

    /**
     * 不自动写入时间戳
     */
    protected $autoWriteTimestamp = false;
}
