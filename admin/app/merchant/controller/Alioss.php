<?php

namespace app\merchant\controller;

use app\common\model\Attachment;
use app\merchant\controller\Backend;

class Alioss extends Backend
{
    protected array $noNeedPermission = ['callback'];

    /**
     * 无需登录的方法（OSS回调是外部调用，不需要登录）
     */
    protected array $noNeedLogin = ['callback'];

    /**
     * 细目
     * @var string
     */
    protected string $topic = 'default';

    public function initialize(): void
    {
        parent::initialize();
    }

    public function callback(): void
    {
        $data       = $this->request->post();
        // 商家端使用admin_id字段存储商家ID，前端调用时会自动带上token
        $merchantId = ($this->auth && $this->auth->isLogin()) ? $this->auth->id : 0;
        $params     = [
            'topic'    => $this->topic,
            'admin_id' => $merchantId,
            'user_id'  => 0,
            'url'      => $data['url'],
            'width'    => $data['width'] ?? 0,
            'height'   => $data['height'] ?? 0,
            'name'     => mb_substr(htmlspecialchars(strip_tags($data['name'])), 0, 100),
            'size'     => $data['size'],
            'mimetype' => $data['type'],
            'storage'  => 'alioss',
            'sha1'     => $data['sha1']
        ];
        $attachment = new Attachment();
        $attachment->data(array_filter($params));
        $attachment->save();
    }
}
