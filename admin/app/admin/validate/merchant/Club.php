<?php

namespace app\admin\validate\merchant;

use think\Validate;

class Club extends Validate
{
    protected $failException = true;

    protected $rule = [
        'user_id'          => 'require|integer|>=:1',
        'club_name'        => 'require|max:100',
        'leader_name'      => 'require|max:50',
        'leader_mobile'    => 'require|max:20',
        'leader_email'     => 'require|email|max:100',
        'business_license' => 'max:255',
        'logo'             => 'max:255',
        'intro'            => 'max:255',
        'audit_status'     => 'in:pending,pass,reject',
        'praise_rate'      => 'float|>=:0',
        'experience_count'       => 'integer|>=:0',
        'status'                 => 'require|in:enable,disable',
        'platform_commission_rate'   => 'checkPlatformCommissionRate',
        'game_zone_commission_rate'  => 'checkCommissionRateRange',
        'accompany_commission_rate'  => 'checkCommissionRateRange',
    ];

    protected $message = [
        'platform_commission_rate.checkPlatformCommissionRate' => '平台抽成比例须在0~1之间',
        'game_zone_commission_rate.checkCommissionRateRange'   => '玩法订单抽成须在0~1之间',
        'accompany_commission_rate.checkCommissionRateRange'   => '陪玩订单抽成须在0~1之间',
    ];

    protected $field = [];

    protected $scene = [
        'add'  => ['user_id', 'club_name', 'leader_name', 'leader_mobile', 'leader_email', 'business_license', 'logo', 'intro', 'audit_status', 'praise_rate', 'experience_count', 'status', 'platform_commission_rate', 'game_zone_commission_rate', 'accompany_commission_rate'],
        'edit' => ['user_id', 'club_name', 'leader_name', 'leader_mobile', 'leader_email', 'business_license', 'logo', 'intro', 'audit_status', 'praise_rate', 'experience_count', 'status', 'platform_commission_rate', 'game_zone_commission_rate', 'accompany_commission_rate'],
    ];

    public function __construct()
    {
        $this->field = [
            'user_id'          => __('User id'),
            'club_name'        => __('Club name'),
            'leader_name'      => __('Leader name'),
            'leader_mobile'    => __('Leader mobile'),
            'leader_email'     => __('Leader email'),
            'business_license' => __('Business license'),
            'logo'             => __('Logo'),
            'intro'            => __('Intro'),
            'audit_status'     => __('Audit status'),
            'praise_rate'      => __('Praise rate'),
            'experience_count'       => __('Experience count'),
            'status'                 => __('Status'),
            'platform_commission_rate'   => __('平台抽成比例'),
            'game_zone_commission_rate'  => __('玩法订单抽成'),
            'accompany_commission_rate'  => __('陪玩订单抽成'),
        ];
        parent::__construct();
    }

    /**
     * 平台抽成比例：可为空，有值时须在 0~1 之间
     */
    protected function checkPlatformCommissionRate($value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        if (!is_numeric($value)) {
            return false;
        }
        $v = (float)$value;
        return $v >= 0 && $v <= 1;
    }

    /**
     * 玩法/陪玩订单抽成：可为空，有值时须在 0~1 之间
     */
    protected function checkCommissionRateRange($value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        if (!is_numeric($value)) {
            return false;
        }
        $v = (float)$value;
        return $v >= 0 && $v <= 1;
    }
}

