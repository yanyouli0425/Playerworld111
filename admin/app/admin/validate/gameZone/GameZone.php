<?php

namespace app\admin\validate\gameZone;

use think\Validate;

class GameZone extends Validate
{
    protected $failException = true;

    protected $rule = [
        'merchant_id'     => 'require|integer',
        'category_id'     => 'require|integer',
        'image'           => 'require|max:255',
        'title'           => 'require|max:100',
        'description'    => 'require|max:255',
        'images'          => 'checkImages',
        'game_category_id' => 'require|integer',
        'game_id'         => 'require|integer',
        'price'           => 'require|float|>=:0',
        'detail'          => 'require',
        'merchant_status' => 'require|in:draft,online,offline',
        'audit_status'    => 'require|in:pending,pass,reject',
        'audit_remark'    => 'max:255',
        'is_admin_top'    => 'boolean',
        'is_merchant_top' => 'boolean',
        'is_priority'     => 'boolean',
        'status'          => 'require|in:enable,disable',
    ];

    protected $message = [];

    protected $field = [];

    protected $scene = [
        'add'  => ['merchant_id', 'category_id', 'image', 'title', 'description', 'images', 'game_category_id', 'game_id', 'price', 'detail', 'merchant_status', 'audit_status', 'status'],
        'edit' => ['merchant_id', 'category_id', 'image', 'title', 'description', 'images', 'game_category_id', 'game_id', 'price', 'detail', 'merchant_status', 'audit_status', 'status'],
        'audit' => ['audit_status', 'audit_remark'],
    ];

    public function __construct()
    {
        $this->field = [
            'merchant_id'     => __('商家ID'),
            'category_id'     => __('分类ID'),
            'image'           => __('封面图片'),
            'title'           => __('标题'),
            'description'    => __('描述'),
            'images'          => __('轮播图'),
            'game_category_id' => __('游戏分类ID'),
            'game_id'         => __('关联游戏ID'),
            'price'           => __('价格'),
            'detail'          => __('玩法详情'),
            'merchant_status' => __('上架状态'),
            'audit_status'    => __('审核状态'),
            'audit_remark'    => __('审核备注'),
            'is_admin_top'    => __('后台是否置顶'),
            'is_merchant_top' => __('商家是否置顶'),
            'is_priority'     => __('是否优先展示'),
            'status'          => __('状态'),
        ];
        parent::__construct();
    }

    /**
     * 验证轮播图（允许数组或空值）
     * @param mixed $value
     * @param string $rule
     * @param array $data
     * @return bool|string
     */
    protected function checkImages($value, $rule, $data)
    {
        // 如果为空，允许通过（轮播图是可选的）
        if (empty($value)) {
            return true;
        }
        
        // 如果是数组，验证通过
        if (is_array($value)) {
            return true;
        }
        
        // 如果是字符串，尝试解析为 JSON
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return true;
            }
        }
        
        return '轮播图必须是数组';
    }
}
