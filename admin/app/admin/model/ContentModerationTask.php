<?php

namespace app\admin\model;

use think\Model;

/**
 * 内容机审异步任务模型
 * @property int    $id            ID
 * @property string $biz_type      业务类型:post=帖子,accompany=陪玩入驻,game_card=游戏名片
 * @property int    $biz_id        业务记录ID
 * @property string $media_type    媒体类型:video=视频,voice=语音
 * @property string $media_url     媒体URL
 * @property string $task_id       阿里云任务ID
 * @property string $service       机审service标识
 * @property string $base_status   同步审核基线:pass=可通过,pending=需人工
 * @property string $status        任务状态:pending=待出结果,pass=合规,reject=违规,review=疑似,error=异常
 * @property string $risk_level    风险等级
 * @property string $result_labels 命中标签
 * @property int    $retry_count   查询重试次数
 * @property int    $create_time   创建时间
 * @property int    $update_time   更新时间
 * @property int    $finish_time   完成时间
 */
class ContentModerationTask extends Model
{
    protected $name = 'site_content_moderation_task';
    protected $autoWriteTimestamp = true;
}
