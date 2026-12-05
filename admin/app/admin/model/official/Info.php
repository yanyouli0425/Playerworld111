<?php

namespace app\admin\model\official;

use think\Model;

/**
 * 官网信息模型（单条记录 id=1）
 */
class Info extends Model
{
    protected $name = 'site_official_info';
    protected $autoWriteTimestamp = true;

    protected $insert = [
        'company_name' => '',
        'company_address' => '',
        'after_sale_email' => '',
        'recruit_email' => '',
        'cooperate_email' => '',
        'record_number' => '',
        'status' => 'enable',
    ];
}
