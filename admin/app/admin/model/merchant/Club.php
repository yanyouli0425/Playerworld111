<?php

namespace app\admin\model\merchant;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 俱乐部(商家)入驻模型
 * 注意：复用商家端账号表(site_merchant)
 *
 * @property int         $id
 * @property int         $user_id
 * @property string|null $username
 * @property string      $nickname
 * @property string      $avatar
 * @property string      $email
 * @property string      $mobile
 * @property string      $club_name
 * @property string      $leader_name
 * @property string      $leader_mobile
 * @property string      $leader_email
 * @property string      $business_license
 * @property string      $logo
 * @property string      $intro
 * @property string      $description
 * @property string      $audit_status
 * @property string      $audit_remark
 * @property int|null    $audit_time
 * @property float       $praise_rate
 * @property int         $experience_count
 * @property int         $is_complete
 * @property float       $deposit
 * @property string      $deposit_status
 * @property string      $status
 * @property int|null    $createtime
 * @property int|null    $updatetime
 * @property float       $money           余额
 * @property float       $total_money     累计收益
 * @property string|null $goeasy_tpl_order_pay_merchant
 * @property string|null $goeasy_tpl_order_accepted_user
 * @property string|null $goeasy_tpl_order_confirmed_user
 * @property string|null $goeasy_tpl_after_sale
 */
class Club extends Model
{
    protected $name = 'site_merchant';

    protected $autoWriteTimestamp = true;
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';

    protected $append = [
        'tag_ids',
        'tag_names',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'user_id', 'id');
    }

    public function getTagIdsAttr($value, $row): array
    {
        $merchantId = intval($row['id'] ?? 0);
        if ($merchantId <= 0) {
            return [];
        }
        return TagRelation::where('merchant_id', $merchantId)->column('tag_id');
    }

    public function getTagNamesAttr($value, $row): string
    {
        $ids = $this->getTagIdsAttr($value, $row);
        if (empty($ids)) {
            return '';
        }
        $names = Tag::whereIn('id', $ids)->order('weigh', 'desc')->column('name');
        return $names ? implode(',', $names) : '';
    }

    /**
     * 关联资金变动日志
     */
    public function moneyLogs()
    {
        return $this->hasMany(MoneyLog::class, 'merchant_id', 'id');
    }
}

