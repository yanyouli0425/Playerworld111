<?php

namespace app\common\service;

use app\admin\model\merchant\Club as ClubModel;
use app\admin\model\merchant\Tag as MerchantTagModel;
use think\facade\Db;

/**
 * 俱乐部(商家)入驻服务类（前台API用）
 */
class MerchantClubApplyService
{
    protected MerchantClubService $merchantClubService;

    public function __construct()
    {
        $this->merchantClubService = new MerchantClubService();
    }

    /**
     * 获取商家标签列表（启用）
     * @return array
     */
    public function getTagList(): array
    {
        $list = MerchantTagModel::where('status', 'enable')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->select();

        $result = [];
        foreach ($list as $item) {
            $result[] = [
                'id' => $item->id,
                'name' => $item->name,
            ];
        }
        return $result;
    }

    /**
     * 俱乐部入驻申请
     * @param int $userId 用户ID
     * @param array $data 申请数据
     * @return int 商家(俱乐部)ID
     * @throws \Throwable
     */
    public function apply(int $userId, array $data): int
    {
        if ($userId <= 0) {
            throw new \Exception('用户ID不能为空');
        }
        if (empty($data['club_name'])) {
            throw new \Exception('俱乐部名称不能为空');
        }
        if (empty($data['leader_name'])) {
            throw new \Exception('负责人不能为空');
        }
        if (empty($data['leader_mobile'])) {
            throw new \Exception('负责人手机号不能为空');
        }
        if (empty($data['leader_email'])) {
            throw new \Exception('负责人邮箱不能为空');
        }

        // 机审（俱乐部名称文本 + 营业执照图片）：违规拦截，其余仍交后台人工核验
        $moderation = new ContentModerationService();
        if ($moderation->isEnabled()) {
            $moderation->auditStatusOrThrow(
                [(string)($data['club_name'] ?? '')],
                !empty($data['business_license']) ? [$data['business_license']] : []
            );
        }

        Db::startTrans();
        try {
            $exists = ClubModel::where('user_id', $userId)
                ->where('account_type', 'main')
                ->lock(true)
                ->find();
            if ($exists) {
                $status = $exists->audit_status ?? 'pending';
                if ($status === 'reject') {
                    throw new \Exception('已存在被驳回的申请，请使用重新提交接口');
                }
                throw new \Exception('您已提交过申请，请勿重复申请');
            }

            $insert = [
                'account_type' => 'main',
                'club_id' => 0,
                'user_id' => $userId,
                // 商家端账号字段（待审核阶段不生成账号密码）
                'username' => null,
                'password' => '',
                'salt' => '',
                'nickname' => $data['club_name'] ?? '',
                'avatar' => $data['logo'] ?? '',
                'email' => $data['leader_email'] ?? '',
                'mobile' => $data['leader_mobile'] ?? '',
                // 俱乐部资料字段
                'club_name' => $data['club_name'],
                'leader_name' => $data['leader_name'],
                'leader_mobile' => $data['leader_mobile'],
                'leader_email' => $data['leader_email'],
                'business_license' => $data['business_license'] ?? '',
                'logo' => '',
                'intro' => '',
                'description' => '',
                'praise_rate' => isset($data['praise_rate']) ? floatval($data['praise_rate']) : 0,
                'experience_count' => isset($data['experience_count']) ? intval($data['experience_count']) : 0,
                'is_complete' => 0,
                'audit_status' => 'pending',
                'audit_remark' => '',
                'audit_time' => null,
                // 待审核默认禁用，审核通过后启用
                'status' => 'disable',
            ];

            $merchant = ClubModel::create($insert);

            $this->merchantClubService->syncMerchantTags(intval($merchant->id), []);

            Db::commit();
            return intval($merchant->id);
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 重新提交申请（驳回后）
     * @param int $userId 用户ID
     * @param array $data 申请数据
     * @return int 商家(俱乐部)ID
     * @throws \Throwable
     */
    public function reapply(int $userId, array $data): int
    {
        if ($userId <= 0) {
            throw new \Exception('用户ID不能为空');
        }

        Db::startTrans();
        try {
            /** @var ClubModel|null $merchant */
            $merchant = ClubModel::where('user_id', $userId)
                ->where('account_type', 'main')
                ->lock(true)
                ->find();
            if (!$merchant) {
                throw new \Exception('您还没有申请过俱乐部入驻，请使用申请接口');
            }

            if (($merchant->audit_status ?? 'pending') !== 'reject') {
                throw new \Exception('当前状态不允许重新提交，只有被驳回的申请才能重新提交');
            }

            // 更新资料并重置审核状态
            $merchant->club_name = $data['club_name'] ?? $merchant->club_name;
            $merchant->leader_name = $data['leader_name'] ?? $merchant->leader_name;
            $merchant->leader_mobile = $data['leader_mobile'] ?? $merchant->leader_mobile;
            $merchant->leader_email = $data['leader_email'] ?? $merchant->leader_email;
            $merchant->business_license = $data['business_license'] ?? $merchant->business_license;

            // 机审（俱乐部名称文本 + 营业执照图片）：违规拦截
            $moderation = new ContentModerationService();
            if ($moderation->isEnabled()) {
                $moderation->auditStatusOrThrow(
                    [(string)($merchant->club_name ?? '')],
                    !empty($merchant->business_license) ? [$merchant->business_license] : []
                );
            }

            $merchant->nickname = $merchant->club_name ?? '';
            $merchant->mobile = $merchant->leader_mobile ?? '';
            $merchant->email = $merchant->leader_email ?? '';

            $merchant->audit_status = 'pending';
            $merchant->audit_remark = '';
            $merchant->audit_time = null;
            $merchant->status = 'disable';
            $merchant->is_complete = 0;
            $merchant->save();

            $this->merchantClubService->syncMerchantTags(intval($merchant->id), []);

            Db::commit();
            return intval($merchant->id);
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 获取我的申请详情
     * @param int $userId 用户ID
     * @return array|null
     */
    public function getApplyDetail(int $userId): ?array
    {
        $merchant = ClubModel::where('user_id', $userId)
            ->where('account_type', 'main')
            ->find();
        if (!$merchant) {
            return null;
        }

        return [
            'id' => intval($merchant->id),
            'club_name' => $merchant->club_name ?? '',
            'leader_name' => $merchant->leader_name ?? '',
            'leader_mobile' => $merchant->leader_mobile ?? '',
            'leader_email' => $merchant->leader_email ?? '',
            'business_license' => $merchant->business_license ?? '',
            'logo' => $merchant->logo ?? '',
            'intro' => $merchant->intro ?? '',
            'description' => $merchant->description ?? '',
            'is_complete' => intval($merchant->is_complete ?? 0),
            'audit_status' => $merchant->audit_status ?? 'pending',
            'audit_remark' => $merchant->audit_remark ?? '',
            'audit_time' => $merchant->audit_time ? date('Y-m-d H:i:s', intval($merchant->audit_time)) : '',
            'status' => $merchant->status ?? 'disable',
            'create_time' => $merchant->createtime ? date('Y-m-d H:i:s', intval($merchant->createtime)) : '',
        ];
    }
}

