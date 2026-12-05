<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\SensitiveWordService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("敏感词检测")]
class SensitiveWord extends Frontend
{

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
    #[
        Apidoc\Title("过滤敏感词"),
        Apidoc\Tag("敏感词检测"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/sensitiveWord/filter"),
        Apidoc\Param(name:"text",type: "string",require: true,desc: "待检测的文本内容(长度不超过20000字节)",mock:"这是一段测试文本"),
        Apidoc\Returned(name:"text",type: "string",desc: "过滤后的文本"),
    ]
    public function filter(): void
    {
        $text = $this->request->post('text', '');

        if (empty(trim($text))) {
            $this->error('文本内容不能为空');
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
