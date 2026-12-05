<?php
declare (strict_types=1);

namespace app\admin\controller;

use Throwable;
use app\common\controller\Backend;
use app\common\service\SensitiveWordService;

class SensitiveWord extends Backend
{
    protected array $noNeedLogin      = [];

    /**
     * 敏感词过滤
     * @throws Throwable
     */
    public function sensitiveWordFilter(): void
    {
        $text = $this->request->post('text', '');
        if (empty(trim($text))) {
            $this->error('文本内容不能为空');
        }
        try {
            $sensitiveWordService = new SensitiveWordService();
            $result = $sensitiveWordService->filter($text);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('', ['text' => $result['text']]);
    }

}
