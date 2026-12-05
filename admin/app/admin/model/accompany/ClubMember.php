<?php

namespace app\admin\model\accompany;

use think\Model;

/**
 * 陪玩俱乐部成员模型
 */
class ClubMember extends Model
{
    protected $name = 'accompany_club';

    protected $autoWriteTimestamp = true;

    protected $createTime = 'create_time';

    protected $updateTime = 'update_time';

    /**
     * 关联用户
     */
    public function user(): \think\model\relation\BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'user_id', 'id');
    }

    /**
     * 关联俱乐部（商家）
     */
    public function merchant(): \think\model\relation\BelongsTo
    {
        return $this->belongsTo(\app\admin\model\merchant\Club::class, 'merchant_id', 'id');
    }

    /**
     * 申请状态获取器
     */
    public function getApplyStatusTextAttr($value, $data): string
    {
        $status = $data['apply_status'] ?? '';
        $map = [
            'pending' => '待审核',
            'pass' => '已通过',
            'reject' => '已驳回',
        ];
        return $map[$status] ?? $status;
    }

    /**
     * 成员状态获取器
     */
    public function getMemberStatusTextAttr($value, $data): string
    {
        $status = $data['member_status'] ?? '';
        $map = [
            'none' => '非成员',
            'active' => '正常',
            'left' => '已退出',
            'kicked' => '已踢出',
        ];
        return $map[$status] ?? $status;
    }
}
