<?php

namespace app\common\model;

use think\Model;

/**
 * 导出任务模型
 */
class ExportTask extends Model
{
    protected $name = 'site_export_task'; 
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = true;
    // 状态常量
    const STATUS_PENDING = 0;
    const STATUS_PROCESSING = 1;
    const STATUS_COMPLETED = 2;
    const STATUS_FAILED = 3;

    public function getStatusTextAttr($value, $data)
    {
        $status = [
            0 => '待处理',
            1 => '处理中',
            2 => '已完成',
            3 => '失败',
        ];
        return $status[$data['status']] ?? '未知';
    }
}
