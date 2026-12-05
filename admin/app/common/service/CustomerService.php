<?php

namespace app\common\service;

use Throwable;
use app\common\model\User;
use app\common\model\QuickReply;
use app\admin\model\Admin;
use app\merchant\model\Merchant;
use app\admin\model\merchant\Club as ClubModel;
use app\admin\model\accompany\ClubMember;
use app\admin\model\accompany\Order as AccompanyOrder;

/**
 * 客服管理服务类
 */
class CustomerService
{
    /**
     * 获取商家主账号ID（如果是子账号，返回主账号ID）
     * @param int $merchantId 商家ID
     * @return int 主账号ID
     */
    private function getMainMerchantId(int $merchantId): int
    {
        $merchant = ClubModel::where('id', $merchantId)->find();
        if (!$merchant) {
            return 0;
        }
        $type = $merchant->account_type ?? 'main';
        if ($type === 'main') {
            return intval($merchant->id);
        }
        return intval($merchant->club_id ?? 0);
    }

    /**
     * 获取快捷回复列表
     * 平台客服：返回平台配置的快捷回复
     * 商家客服：返回平台 + 当前商家主账号配置的快捷回复
     * @param string $agentId   客服ID（包含类型，如：1-admin 或 2-merchant）
     * @param string $agentType 客服类型：admin/merchant
     * @return array
     * @throws Throwable
     */
    public function getQuickReplyList(string $agentId, string $agentType): array
    {
        $query = QuickReply::where('scene', 'customer_service')
            ->where('status', 'enable');

        if ($agentType === 'admin') {
            // 平台客服：仅平台快捷回复
            $query->where('owner_type', 'platform')
                ->where('owner_id', 0);
        } else {
            // 商家客服：平台 + 当前商家主账号的快捷回复
            $merchantId = $this->parseMerchantId($agentId);
            $mainMerchantId = $merchantId > 0 ? $this->getMainMerchantId($merchantId) : 0;

            $query->where(function ($q) use ($mainMerchantId) {
                // 平台快捷回复
                $q->where(function ($sub) {
                    $sub->where('owner_type', 'platform')
                        ->where('owner_id', 0);
                });
                if ($mainMerchantId > 0) {
                    // 商家快捷回复
                    $q->whereOr(function ($sub) use ($mainMerchantId) {
                        $sub->where('owner_type', 'merchant')
                            ->where('owner_id', $mainMerchantId);
                    });
                }
            });
        }

        $list = $query
            ->field('id,owner_type,owner_id,content,weigh')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->select()
            ->toArray();

        return ['list' => $list];
    }

    /**
     * 解析商家ID（从客服ID中提取）
     * @param string $agentId 客服ID（包含类型，如：1-admin）
     * @return int 商家ID，失败返回0
     */
    private function parseMerchantId(string $agentId): int
    {
        $parts = explode('-', $agentId);
        return (int)($parts[0] ?? 0);
    }

    /**
     * 获取客户列表
     * @param string $agentId 客服ID（包含类型，如：1-admin）
     * @param string $agentType 客服类型（admin/merchant）
     * @param int $page 页码
     * @param int $limit 每页数量
     * @param string $keyword 搜索关键词（昵称/手机号）
     * @return array
     * @throws Throwable
     */
    public function getCustomerList(string $agentId, string $agentType, int $page = 1, int $limit = 20, string $keyword = ''): array
    {
        // 平台客服：查询所有正常状态的用户
        if ($agentType === 'admin') {
            $query = User::where('status', 'enable');
        } else {
            // 商家客服：先从订单表获取用户ID列表
            $merchantId = $this->parseMerchantId($agentId);
            if ($merchantId <= 0) {
                return [
                    'list' => [],
                    'total' => 0,
                ];
            }

            // 获取主账号ID（如果是子账号，使用主账号ID）
            $mainMerchantId = $this->getMainMerchantId($merchantId);
            if ($mainMerchantId <= 0) {
                return [
                    'list' => [],
                    'total' => 0,
                ];
            }

            // 直接从订单表获取用户ID（去重）
            $customerIds = AccompanyOrder::where('merchant_id', $mainMerchantId)
                ->where('accompany_id', '>', 0) // 只查询陪玩订单，排除玩法专区订单
                ->group('user_id')
                ->column('user_id');

            if (empty($customerIds)) {
                return [
                    'list' => [],
                    'total' => 0,
                ];
            }

            // 用用户ID列表查询用户表
            $query = User::where('status', 'enable')
                ->where('id', 'in', $customerIds);
        }
        
        // 搜索关键词
        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('nickname', 'like', '%' . $keyword . '%')
                  ->whereOr('mobile', 'like', '%' . $keyword . '%');
            });
        }
        
        // 分页查询
        $list = $query->field('id,nickname,avatar,mobile,email')
            ->order('id', 'desc')
            ->paginate(['page' => $page, 'list_rows' => $limit])
            ->toArray();

        // 处理返回字段映射
        foreach ($list['data'] as &$item) {
            $item['name'] = $item['nickname'] ?? '未设置昵称';
            $phone = $item['mobile'] ?? '';
            // 如果是商家客服，手机号脱敏处理
            if ($agentType === 'merchant' && $phone) {
                $item['phone'] = substr($phone, 0, 3) . '****' . substr($phone, -4);
            } else {
                $item['phone'] = $phone;
            }
        }
        
        return [
            'list' => $list['data'],
            'total' => $list['total'],
        ];
    }
    
    /**
     * 获取客户信息
     * @param string $agentId 客服ID（包含类型，如：1-admin）
     * @param string $agentType 客服类型（admin/merchant）
     * @param int $customerId 客户ID
     * @return array|null
     * @throws Throwable
     */
    public function getCustomerInfo(string $agentId, string $agentType, int $customerId): ?array
    {
        // 查询用户
        $user = User::where('id', $customerId)
            ->where('status', 'enable')
            ->field('id,nickname,avatar,mobile,email')
            ->find();
        
        if (!$user) {
            return null;
        }
        
        // 如果是商家客服，检查权限（通过订单表直接查询，避免获取全部ID列表）
        if ($agentType === 'merchant') {
            $merchantId = $this->parseMerchantId($agentId);
            if ($merchantId <= 0) {
                return null;
            }

            // 获取主账号ID（如果是子账号，使用主账号ID）
            $mainMerchantId = $this->getMainMerchantId($merchantId);
            if ($mainMerchantId <= 0) {
                return null;
            }

            // 检查该客户是否有该商家的订单
            $hasOrder = AccompanyOrder::where('merchant_id', $mainMerchantId)
                ->where('user_id', $customerId)
                ->where('accompany_id', '>', 0) // 只查询陪玩订单
                ->count() > 0;

            if (!$hasOrder) {
                // 无权限查看该客户
                return null;
            }
        }
        
        return [
            'id' => $user->id,
            'name' => $user->nickname ?: '未设置昵称',
            'avatar' => $user->avatar,
            'email' => $user->email ?? '',
            'phone' => $user->mobile ?? '',
        ];
    }
    
    /**
     * 获取客服信息
     * @param int $originalId 原始ID（不含类型）
     * @param string $agentType 客服类型（admin/merchant）
     * @param string $agentId 完整客服ID（包含类型）
     * @return array|null
     * @throws Throwable
     */
    public function getAgentInfo(int $originalId, string $agentType, string $agentId): ?array
    {
        if ($agentType === 'admin') {
            // 获取管理员信息
            $admin = Admin::where('id', $originalId)
                ->where('status', 'enable')
                ->field('id,nickname,avatar')
                ->find();
            
            if (!$admin) {
                return null;
            }
            
            return [
                'id' => $agentId,
                'name' => $admin->nickname ?: '平台客服',
                'avatar' => $admin->avatar,
                'type' => $agentType,
            ];
        } else {
            // 获取商家信息
            $merchant = Merchant::where('id', $originalId)
                ->where('status', 'enable')
                ->field('id,club_name,nickname,avatar')
                ->find();
            
            if (!$merchant) {
                return null;
            }

            return [
                'id' => $agentId,
                'name' => $merchant->club_name ?: $merchant->nickname ?: '商家客服',
                'avatar' => $merchant->avatar,
                'type' => $agentType,
            ];
        }
    }
    
}
