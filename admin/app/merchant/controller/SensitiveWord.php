<?php

namespace app\merchant\controller;

use Throwable;
use app\common\service\SensitiveWordService;

class SensitiveWord extends Backend
{
    protected array $noNeedLogin = [];
    protected array $noNeedPermission = ['*'];
    
    protected SensitiveWordService $sensitiveWordService;

    public function initialize(): void
    {
        parent::initialize();
        $this->sensitiveWordService = new SensitiveWordService();
    }

    /**
     * 过滤敏感词
     * @throws Throwable
     */
    public function filter(): void
    {
        $text = $this->request->post('text', '');

        if (empty(trim($text))) {
            $this->error('文本内容不能为空');
        }

        $isFilter = get_sys_config('is_filter');
        if ($isFilter !== '1') {
            $this->success('', [
                'text' => $text,
            ]);
        }

        try {
            $result = $this->sensitiveWordService->filter($text);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('', [
            'text' => $result['text'],
        ]);
    }
}