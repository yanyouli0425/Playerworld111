<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\AliyunModerationService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("IM聊天")]
class Im extends Frontend
{
    protected array $noNeedLogin = [];

    protected AliyunModerationService $moderation;

    public function initialize(): void
    {
        parent::initialize();
        $this->moderation = new AliyunModerationService();
    }

    /**
     * 聊天消息发送前机审
     *
     * 客户端在通过 GoEasy 直连发送消息前调用本接口，违规则阻止发送。
     * 文本/图片同步判定；语音/视频按已上传URL尝试同步，超时则放行(后端只负责审核与记录)。
     */
    #[
        Apidoc\Title("聊天消息发送前机审"),
        Apidoc\Tag("IM聊天"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/im/checkMessage"),
        Apidoc\Param(name: "msg_type", type: "string", require: true, desc: "消息类型:text=文本,image=图片,voice=语音,video=视频", mock: "text"),
        Apidoc\Param(name: "content", type: "string", require: false, desc: "文本内容(msg_type=text时必填)"),
        Apidoc\Param(name: "url", type: "string", require: false, desc: "媒体URL(image/voice/video时必填,需公网可访问)"),
        Apidoc\Returned(name: "pass", type: "bool", desc: "是否允许发送"),
    ]
    public function checkMessage(): void
    {
        $msgType = (string)$this->request->post('msg_type', 'text');
        $content = (string)$this->request->post('content', '');
        $url     = (string)$this->request->post('url', '');

        // 机审未开启：直接放行
        if (!$this->moderation->isEnabled()) {
            $this->success('', ['pass' => true]);
        }

        $blockMessage = '内容含违规信息，请修改后再发送';

        try {
            switch ($msgType) {
                case 'text':
                    if (trim($content) === '') {
                        $this->success('', ['pass' => true]);
                    }
                    $result = $this->moderation->moderateText($content)['result'];
                    break;

                case 'image':
                    if (trim($url) === '') {
                        $this->success('', ['pass' => true]);
                    }
                    $result = $this->moderation->moderateImage($url)['result'];
                    break;

                case 'voice':
                case 'video':
                    if (trim($url) === '') {
                        $this->success('', ['pass' => true]);
                    }
                    $result = $this->checkMediaSync($msgType, $url);
                    break;

                default:
                    // 未知类型，放行
                    $this->success('', ['pass' => true]);
                    return;
            }
        } catch (Throwable $e) {
            // 审核异常不阻断聊天，放行（已在服务层记录日志）
            $this->success('', ['pass' => true]);
            return;
        }

        // 非合规一律拦截（疑似亦拦截，聊天为实时强管控场景）
        if ($result !== AliyunModerationService::RESULT_PASS && $result !== AliyunModerationService::RESULT_PENDING) {
            $this->error($blockMessage, ['pass' => false]);
        }

        $this->success('', ['pass' => true]);
    }

    /**
     * 语音/视频按URL尝试同步审核：提交异步任务并短轮询，超时返回 pending(放行)
     */
    private function checkMediaSync(string $msgType, string $url): string
    {
        $submit = $msgType === 'video'
            ? $this->moderation->submitVideo($url)
            : $this->moderation->submitVoice($url);

        $taskId = $submit['task_id'] ?? '';
        if ($taskId === '') {
            return AliyunModerationService::RESULT_PENDING;
        }

        // 短轮询最多3次（约6秒），超时则放行
        for ($i = 0; $i < 3; $i++) {
            sleep(2);
            $res = $msgType === 'video'
                ? $this->moderation->queryVideo($taskId)
                : $this->moderation->queryVoice($taskId);
            if (($res['result'] ?? AliyunModerationService::RESULT_PENDING) !== AliyunModerationService::RESULT_PENDING) {
                return $res['result'];
            }
        }

        return AliyunModerationService::RESULT_PENDING;
    }
}
