<?php

namespace app\admin\validate;

use think\Validate;

class ContentCateTag extends Validate
{
    protected $failException = true;

    protected $rule = [
        'content_type'    => 'require|in:1,2,3',
        'content_cate_id' => 'integer|>=:0',
        'tag_id'          => 'require|integer|>:0',
        'match_weight'    => 'require|integer|between:1,5',
        'status'          => 'require|in:enable,disable',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['content_type', 'content_cate_id', 'tag_id', 'match_weight', 'status'],
        'edit' => ['content_type', 'content_cate_id', 'tag_id', 'match_weight', 'status'],
    ];

    public function __construct()
    {
        $this->field = [
            'content_type'    => __('content_type'),
            'content_cate_id' => __('content_cate_id'),
            'tag_id'          => __('tag_id'),
            'match_weight'    => __('match_weight'),
            'status'          => __('status'),
        ];
        parent::__construct();
    }
}

