<?php

namespace app\merchant\controller\club;

use Throwable;
use app\merchant\controller\Backend;
use app\common\service\MerchantClubProfileService;
use app\common\service\MerchantClubApplyService;

/**
 * 俱乐部资料（商家端完善）
 */
class Profile extends Backend
{
    protected MerchantClubProfileService $merchantClubProfileService;

    protected MerchantClubApplyService $merchantClubApplyService;

    public function initialize(): void
    {
        parent::initialize();
        $this->merchantClubProfileService = new MerchantClubProfileService();
        $this->merchantClubApplyService = new MerchantClubApplyService();
    }

    /**
     * 获取俱乐部资料&标签列表
     * @throws Throwable
     */
    public function index(): void
    {
        $merchantId = $this->auth->id;
        try {
            $info = $this->merchantClubProfileService->getProfile($merchantId);
            $tags = $this->merchantClubApplyService->getTagList();
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', [
            'info' => $info,
            'tag_list' => $tags,
            'remark' => get_route_remark(),
        ]);
    }

    /**
     * 保存俱乐部资料（审核通过后可完善）
     * @throws Throwable
     */
    public function save(): void
    {
        if ($this->request->isPost()) {
            $merchantId = $this->auth->id;
            $data = $this->request->only([
                'logo', 'intro', 'description', 'tag_ids', 'game_zone_commission_rate', 'accompany_commission_rate',
                'goeasy_tpl_order_pay_merchant', 'goeasy_tpl_order_accepted_user', 'goeasy_tpl_order_confirmed_user', 'goeasy_tpl_after_sale',
            ]);

            // 兼容 tag_ids 为 JSON 字符串/逗号分隔
            if (!empty($data['tag_ids']) && is_string($data['tag_ids'])) {
                $decoded = json_decode($data['tag_ids'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $data['tag_ids'] = $decoded;
                } else {
                    $data['tag_ids'] = array_filter(array_map('intval', explode(',', $data['tag_ids'])));
                }
            }

            try {
                $isComplete = $this->merchantClubProfileService->saveProfile($merchantId, $data);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
            }

            $this->success('保存成功', ['is_complete' => $isComplete]);
        }

        $this->error(__('Parameter error'));
    }
}

