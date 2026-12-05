<?php

namespace app\common\service;

use Throwable;
use think\facade\Log;
use app\admin\model\ContentModerationTask;
use app\admin\model\post\Post as PostModel;
use app\admin\model\accompany\Accompany as AccompanyModel;
use app\admin\model\accompany\GameCard as GameCardModel;

/**
 * 内容机审编排服务
 *
 * 对上层业务屏蔽阿里云细节：同步文本/图片判定、异步视频/语音任务创建与结果回写。
 * 统一三态：pass(合规) / reject(违规) / review(疑似)。
 */
class ContentModerationService
{
    /** 业务类型：帖子(视频) */
    public const BIZ_POST = 'post';
    /** 业务类型：陪玩入驻(语音) */
    public const BIZ_ACCOMPANY = 'accompany';
    /** 业务类型：游戏名片(语音) */
    public const BIZ_GAME_CARD = 'game_card';

    /** 违规统一提示文案 */
    public const VIOLATION_MESSAGE = '内容检测到违规信息，请修改后重新上传';

    protected AliyunModerationService $aliyun;

    public function __construct()
    {
        $this->aliyun = new AliyunModerationService();
    }

    /**
     * 机审是否开启
     */
    public function isEnabled(): bool
    {
        return $this->aliyun->isEnabled();
    }

    /**
     * 同步文本机审，返回三态结果
     */
    public function moderateText(string $text): string
    {
        if (!$this->isEnabled()) {
            return AliyunModerationService::RESULT_PASS;
        }
        return $this->aliyun->moderateText($text)['result'];
    }

    /**
     * 同步图片机审，返回三态结果
     */
    public function moderateImage(string $imageUrl): string
    {
        if (!$this->isEnabled()) {
            return AliyunModerationService::RESULT_PASS;
        }
        return $this->aliyun->moderateImage($imageUrl)['result'];
    }

    /**
     * 同步批量机审（多文本+多图），返回三态结果
     * @param array $texts
     * @param array $imageUrls
     * @return string pass|reject|review
     */
    public function moderateBatch(array $texts = [], array $imageUrls = []): string
    {
        if (!$this->isEnabled()) {
            return AliyunModerationService::RESULT_PASS;
        }
        return $this->aliyun->moderateBatch($texts, $imageUrls)['result'];
    }

    /**
     * 将「同步三态结果」映射为有审核字段入口的 audit_status
     * pass=>pass, reject=>reject, review=>pending(转人工)
     */
    public function toAuditStatus(string $result): string
    {
        switch ($result) {
            case AliyunModerationService::RESULT_REJECT:
                return 'reject';
            case AliyunModerationService::RESULT_REVIEW:
                return 'pending';
            default:
                return 'pass';
        }
    }

    /**
     * 有审核字段入口：同步机审多文本+多图，返回 audit_status('pass'|'pending')，违规则抛异常拦截
     * 调用方需自行确保已开启机审(isEnabled)。
     * @throws \Exception 违规
     */
    public function auditStatusOrThrow(array $texts = [], array $imageUrls = []): string
    {
        $result = $this->aliyun->moderateBatch($texts, $imageUrls)['result'];
        if ($result === AliyunModerationService::RESULT_REJECT) {
            throw new \Exception(self::VIOLATION_MESSAGE);
        }
        return $result === AliyunModerationService::RESULT_REVIEW ? 'pending' : 'pass';
    }

    /**
     * 无审核字段入口（提交即生效）：同步机审，非合规(违规/疑似)一律拦截
     * 调用方需自行确保已开启机审(isEnabled)。
     * @throws \Exception 命中风险
     */
    public function assertPassOrThrow(array $texts = [], array $imageUrls = []): void
    {
        $result = $this->aliyun->moderateBatch($texts, $imageUrls)['result'];
        if ($result !== AliyunModerationService::RESULT_PASS) {
            throw new \Exception(self::VIOLATION_MESSAGE);
        }
    }

    /**
     * 提交异步媒体审核任务（视频/语音），并记录任务
     * @param string $bizType    业务类型
     * @param int    $bizId      业务记录ID
     * @param string $mediaType  video|voice
     * @param string $mediaUrl   媒体URL
     * @param string $baseStatus 同步审核基线:pass=可通过,pending=需人工
     * @return bool 是否成功提交
     */
    public function submitAsync(string $bizType, int $bizId, string $mediaType, string $mediaUrl, string $baseStatus = 'pass'): bool
    {
        $mediaUrl = trim($mediaUrl);
        if ($mediaUrl === '' || !$this->isEnabled()) {
            return false;
        }

        try {
            $dataId = $bizType . '_' . $bizId;
            if ($mediaType === 'video') {
                $submit = $this->aliyun->submitVideo($mediaUrl, $dataId);
            } else {
                $submit = $this->aliyun->submitVoice($mediaUrl, $dataId);
            }

            if (empty($submit['task_id'])) {
                Log::error('内容机审异步任务提交未返回taskId', ['biz' => $dataId, 'url' => $mediaUrl]);
                return false;
            }

            ContentModerationTask::create([
                'biz_type'    => $bizType,
                'biz_id'      => $bizId,
                'media_type'  => $mediaType,
                'media_url'   => $mediaUrl,
                'task_id'     => $submit['task_id'],
                'service'     => $submit['service'] ?? '',
                'base_status' => in_array($baseStatus, ['pass', 'pending'], true) ? $baseStatus : 'pass',
                'status'      => AliyunModerationService::RESULT_PENDING,
            ]);
            return true;
        } catch (Throwable $e) {
            Log::error('内容机审异步任务提交失败：' . $e->getMessage());
            return false;
        }
    }

    /**
     * 轮询待处理的异步任务，查询结果并回写业务记录
     * @param int $limit 单次处理数量
     * @return array ['done'=>处理完成数, 'pending'=>仍待定数]
     */
    public function pollPending(int $limit = 50): array
    {
        $done    = 0;
        $pending = 0;

        $tasks = ContentModerationTask::where('status', AliyunModerationService::RESULT_PENDING)
            ->order('id', 'asc')
            ->limit($limit)
            ->select();

        foreach ($tasks as $task) {
            try {
                $res = $task->media_type === 'video'
                    ? $this->aliyun->queryVideo($task->task_id)
                    : $this->aliyun->queryVoice($task->task_id);

                $result = $res['result'] ?? AliyunModerationService::RESULT_PENDING;

                if ($result === AliyunModerationService::RESULT_PENDING) {
                    // 仍在处理中，累加重试次数
                    $task->retry_count = (int)$task->retry_count + 1;
                    $task->save();
                    $pending++;
                    continue;
                }

                // 结果已出，回写业务
                $auditStatus = $this->resolveAudit($result, $task->base_status);
                $this->applyResult($task->biz_type, (int)$task->biz_id, $auditStatus);

                $task->status        = $result;
                $task->risk_level    = $res['risk'] ?? '';
                $task->result_labels = implode(',', $res['labels'] ?? []);
                $task->finish_time   = time();
                $task->save();
                $done++;
            } catch (Throwable $e) {
                Log::error('内容机审任务回写失败：' . $e->getMessage(), ['task_id' => $task->task_id]);
                $task->retry_count = (int)$task->retry_count + 1;
                $task->save();
                $pending++;
            }
        }

        return ['done' => $done, 'pending' => $pending];
    }

    /**
     * 结合同步基线，将异步三态结果解析为最终 audit_status
     */
    private function resolveAudit(string $result, string $baseStatus): string
    {
        if ($result === AliyunModerationService::RESULT_REJECT) {
            return 'reject';
        }
        if ($result === AliyunModerationService::RESULT_REVIEW) {
            return 'pending';
        }
        // 合规：受同步基线约束（基线为需人工则仍 pending）
        return $baseStatus === 'pending' ? 'pending' : 'pass';
    }

    /**
     * 回写各业务记录的审核状态
     */
    private function applyResult(string $bizType, int $bizId, string $auditStatus): void
    {
        switch ($bizType) {
            case self::BIZ_POST:
                PostModel::where('id', $bizId)->update(['audit_status' => $auditStatus]);
                break;
            case self::BIZ_ACCOMPANY:
                AccompanyModel::where('id', $bizId)->update(['audit_status' => $auditStatus]);
                break;
            case self::BIZ_GAME_CARD:
                $update = ['content_audit_status' => $auditStatus];
                // 违规则同时下架隐藏(游戏名片无后台人工流程)
                if ($auditStatus === 'reject') {
                    $update['status'] = 'disable';
                }
                GameCardModel::where('id', $bizId)->update($update);
                break;
            default:
                Log::error('未知机审业务类型回写：' . $bizType);
                break;
        }
    }
}
