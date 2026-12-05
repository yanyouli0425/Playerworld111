<?php

namespace app\merchant\model;

use think\Model;

/**
 * MerchantRule 模型
 * @property int $status 状态:0=禁用,1=启用
 */
class MerchantRule extends Model
{
    /**
     * 数据表名称
     */
    protected $name = 'site_merchant_rule';

    protected $autoWriteTimestamp = true;

    /**
     * 创建时间字段
     */
    protected $createTime = 'createtime';

    /**
     * 更新时间字段
     */
    protected $updateTime = 'updatetime';

    public function setComponentAttr($value)
    {
        if ($value) $value = str_replace('\\', '/', $value);
        return $value;
    }

}
