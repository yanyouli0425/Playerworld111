<?php

namespace app\common\service;

use Throwable;
use app\admin\model\vip\Vip as VipModel;
use app\admin\model\vip\Benefit as BenefitModel;
use app\admin\model\vip\UserVip as UserVipModel;
use app\admin\model\vip\UserVipOrder as UserVipOrderModel;
use app\admin\model\User;
use app\admin\model\UserMoneyLog;
use ba\PayLib;
use Yansongda\Pay\Pay;
use think\facade\Db;
use think\facade\Log;

/**
 * VIP会员服务类
 */
class VipService
{
    /**
     * 获取VIP列表
     * @param array $params 查询参数
     * @return array
     */
    public function getVipList(array $params = []): array
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $userId = (int)($params['user_id'] ?? 0);

        $userConsume = null;
        $currentVipId = 0;
        if ($userId > 0) {
            $userConsume = (new UserConsumeLevelService())->getUserConsumeInfo($userId);
            $userVip = UserVipModel::where('user_id', $userId)->where('status', 'active')->find();
            $currentVipId = $userVip ? (int)$userVip->vip_id : 0;
        }

        $vipModel = new VipModel();
        $list = $vipModel
            ->with(['benefits', 'consumeLevel'])
            ->where('status', 'enable')
            ->order('weigh', 'desc')
            ->paginate([
                'list_rows' => (int)$limit,
                'page' => (int)$page,
            ]);

        $result = [];
        foreach ($list->items() as $item) {
            $result[] = $this->formatVipListItem($item, $userConsume, $currentVipId);
        }

        $response = [
            'list' => $result,
            'total' => $list->total(),
        ];
        if ($userConsume !== null) {
            $response['user_consume'] = [
                'consume_level_id' => $userConsume['consume_level_id'],
                'cumulative_consumed_diamonds' => $userConsume['cumulative_consumed_diamonds'],
                'consume_level' => $userConsume['consume_level'],
                'next_level' => $userConsume['next_level'],
                'remaining_diamonds_to_upgrade' => $userConsume['remaining_diamonds_to_upgrade'],
                'is_max_level' => $userConsume['is_max_level'],
                'progress_percent' => $userConsume['progress_percent'],
            ];
        }

        return $response;
    }

    /**
     * 获取VIP详情
     * @param int $id VIP ID
     * @return array|null
     */
    public function getVipDetail(int $id, int $userId = 0): ?array
    {
        $vipModel = new VipModel();
        $vip = $vipModel
            ->with(['benefits', 'consumeLevel'])
            ->where('id', $id)
            ->where('status', 'enable')
            ->find();

        if (!$vip) {
            return null;
        }

        $userConsume = null;
        $currentVipId = 0;
        if ($userId > 0) {
            $userConsume = (new UserConsumeLevelService())->getUserConsumeInfo($userId);
            $userVip = UserVipModel::where('user_id', $userId)->where('status', 'active')->find();
            $currentVipId = $userVip ? (int)$userVip->vip_id : 0;
        }

        $detail = $this->formatVipListItem($vip, $userConsume, $currentVipId);
        if ($userConsume !== null) {
            $detail['user_consume'] = [
                'consume_level_id' => $userConsume['consume_level_id'],
                'cumulative_consumed_diamonds' => $userConsume['cumulative_consumed_diamonds'],
                'consume_level' => $userConsume['consume_level'],
                'next_level' => $userConsume['next_level'],
                'remaining_diamonds_to_upgrade' => $userConsume['remaining_diamonds_to_upgrade'],
            ];
        }

        return $detail;
    }

    /**
     * 格式化 VIP 列表/详情单项（含登录用户解锁进度）
     *
     * @param VipModel $item
     * @param array<string, mixed>|null $userConsume getUserConsumeInfo 结果
     */
    private function formatVipListItem($item, ?array $userConsume, int $currentVipId): array
    {
        $required = (int)($item->consumeLevel?->min_consumed_diamonds ?? 0);
        $row = [
            'id' => $item->id,
            'name' => $item->name,
            'original_price' => (float)$item->original_price,
            'price' => (float)$item->price,
            'discount' => (float)$item->discount,
            'duration' => (int)$item->duration,
            'consume_level_id' => (int)($item->consume_level_id ?? 0),
            'consume_level' => $this->formatConsumeLevel($item->consumeLevel ?? null),
            'required_consumed_diamonds' => $required,
            'status' => $item->status,
            'create_time' => $item->create_time ? date('Y-m-d H:i:s', $item->create_time) : '',
            'benefits' => $this->formatVipBenefits($item->benefits ?? []),
        ];

        if ($userConsume !== null) {
            $cumulative = (int)($userConsume['cumulative_consumed_diamonds'] ?? 0);
            $row['is_unlocked'] = $cumulative >= $required;
            $row['remaining_diamonds'] = max(0, $required - $cumulative);
            $row['is_current_vip'] = $currentVipId > 0 && $currentVipId === (int)$item->id;
        }

        return $row;
    }

    /**
     * 格式化套餐关联的权益（用于列表/详情输出）
     * @param iterable $benefits
     * @return array<int, array<string, mixed>>
     */
    private function formatVipBenefits(iterable $benefits): array
    {
        $result = [];
        foreach ($benefits as $item) {
            $result[] = [
                'id' => $item->id,
                'name' => $item->name,
                'image' => $item->image ?? '',
                'description' => $item->description ?? '',
            ];
        }

        return $result;
    }

    /**
     * 计算"距离下一个VIP还差多少钻石(经验)"
     *
     * VIP通过 consume_level_id 关联消费等级，其门槛为该消费等级的 min_consumed_diamonds。
     * 下一个VIP = VIP阶梯(按门槛升序)中紧邻"当前VIP"之上的那一档，
     * 不按累计消费跳档（即使累计消费已超过中间档位，仍逐级返回紧邻的上一档）。
     *
     * @param int      $cumulativeConsumedDiamonds 当前累计消费钻石
     * @param int|null $currentVipRequired         当前VIP的所需累计消费门槛;null表示当前无VIP(返回最低档)
     * @return array{next_vip: array<string, mixed>|null, is_max_vip: bool}
     * @throws Throwable
     */
    public function getNextVipInfo(int $cumulativeConsumedDiamonds, ?int $currentVipRequired = null): array
    {
        $vips = VipModel::with(['consumeLevel'])
            ->where('status', 'enable')
            ->select();

        $candidates = [];
        foreach ($vips as $vip) {
            $candidates[] = [
                'id'       => (int)$vip->id,
                'name'     => (string)$vip->name,
                'required' => (int)($vip->consumeLevel?->min_consumed_diamonds ?? 0),
            ];
        }

        usort($candidates, fn($a, $b) => [$a['required'], $a['id']] <=> [$b['required'], $b['id']]);

        foreach ($candidates as $candidate) {
            // 无当前VIP时取最低档;否则取门槛严格高于当前VIP门槛的紧邻一档。
            $isNextTier = $currentVipRequired === null
                ? true
                : $candidate['required'] > $currentVipRequired;
            if ($isNextTier) {
                return [
                    'next_vip'   => [
                        'id'                         => $candidate['id'],
                        'name'                       => $candidate['name'],
                        'required_consumed_diamonds' => $candidate['required'],
                        'remaining_diamonds'         => max(0, $candidate['required'] - $cumulativeConsumedDiamonds),
                    ],
                    'is_max_vip' => false,
                ];
            }
        }

        return [
            'next_vip'   => null,
            'is_max_vip' => true,
        ];
    }

    /**
     * 格式化消费等级
     */
    private function formatConsumeLevel($level): ?array
    {
        if (!$level) {
            return null;
        }

        return [
            'id' => (int)$level->id,
            'name' => (string)$level->name,
            'min_consumed_diamonds' => (int)$level->min_consumed_diamonds,
        ];
    }

    /**
     * 获取全部启用中的会员权益（用于展示权益字典/说明）
     * @return array
     */
    public function getBenefitList(): array
    {
        $benefitModel = new BenefitModel();
        $list = $benefitModel->where('status', 'enable')->order('weigh', 'desc')->select();

        $result = [];
        foreach ($list as $item) {
            $result[] = [
                'id' => $item->id,
                'name' => $item->name,
                'image' => $item->image,
                'description' => $item->description ?? '',
                'status' => $item->status,
                'create_time' => $item->create_time ? date('Y-m-d H:i:s', $item->create_time) : '',
            ];
        }

        return $result;
    }

    /**
     * 获取用户VIP订单列表
     * @param array $params 查询参数
     * @return array
     */
    public function getUserOrderList(array $params = []): array
    {
        $userId = $params['user_id'] ?? 0;
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $payStatus = $params['pay_status']; // 默认只显示已支付的订单

        if ($userId <= 0) {
            return [
                'list' => [],
                'total' => 0,
            ];
        }

        $orderModel = new UserVipOrderModel();
        $query = $orderModel->where('user_id', $userId)->with(['vip']);

        // 只显示已支付的订单
        $query->where('pay_status', $payStatus);

        $list = $query->order('id', 'desc')->paginate([
            'list_rows' => (int)$limit,
            'page' => (int)$page,
        ]);

        $result = [];
        foreach ($list->items() as $item) {
            $result[] = [
                'id' => $item->id,
                'order_no' => $item->order_no,
                'vip_id' => $item->vip_id,
                'vip_name' => $item->vip->name ?? '',
                'original_price' => (float)$item->original_price,
                'price' => (float)$item->price,
                'discount' => (float)$item->discount,
                'pay_type' => $item->pay_type,
                'pay_status' => $item->pay_status,
                'pay_time' => $item->pay_time ? date('Y-m-d H:i:s', $item->pay_time) : '',
                'start_time' => $item->start_time ? date('Y-m-d H:i:s', $item->start_time) : '',
                'expire_time' => $item->expire_time ? date('Y-m-d H:i:s', $item->expire_time) : '',
                'create_time' => $item->create_time ? date('Y-m-d H:i:s', $item->create_time) : '',
            ];
        }

        return [
            'list' => $result,
            'total' => $list->total(),
        ];
    }

    /**
     * 购买VIP（创建订单）
     * @param int $userId 用户ID
     * @param int $vipId  VIP ID
     * @param string $payType 支付方式
     * @return array
     * @throws Throwable
     */
    public function purchaseVip(int $userId, int $vipId, string $payType): array
    {
        // VIP购买逻辑已关闭：VIP改为按用户消费等级永久授予。
        throw new \Exception('VIP已改为消费等级自动获得，暂不支持购买');

        // 获取VIP信息
        $vip = VipModel::where('id', $vipId)
            ->where('status', 'enable')
            ->lock(true)
            ->find();

        if (!$vip) {
            throw new \Exception('VIP不存在或已禁用');
        }

        // 生成订单号
        $orderNo = $this->generateOrderNo($userId);

        // 创建订单（支付成功后再更新用户VIP记录）
        $order = UserVipOrderModel::create([
            'order_no' => $orderNo,
            'user_id' => $userId,
            'vip_id' => $vipId,
            'original_price' => $vip->original_price,
            'price' => $vip->price,
            'discount' => $vip->discount,
            'pay_type' => $payType,
            'pay_status' => 'unpaid',
            'start_time' => 0,
            'expire_time' => 0,
        ]);

        return [
            'order_no' => $order->order_no,
            'price' => (float)$order->price,
        ];
    }

    /**
     * 支付订单（生成支付链接或处理钻石支付）
     * @param string $orderNo 订单号
     * @return array
     * @throws Throwable
     */
    public function payOrder(string $orderNo): array
    {
        // VIP购买逻辑已关闭：保留方法兼容旧客户端入口，统一返回业务错误。
        throw new \Exception('VIP已改为消费等级自动获得，暂不支持购买');

        $order = UserVipOrderModel::where('order_no', $orderNo)
            ->where('pay_status', 'unpaid')
            ->lock(true)
            ->find();

        if (!$order) {
            throw new \Exception('订单不存在或已支付');
        }

        // 钻石支付：直接扣除钻石并完成订单
        if ($order->pay_type === 'balance') {
            return $this->payByBalance($order);
        }

        // 支付宝/微信支付：生成支付链接
        return $this->generatePayUrl($order);
    }

    /**
     * 钻石支付
     * @param UserVipOrderModel $order 订单
     * @return array
     * @throws Throwable
     */
    private function payByBalance(UserVipOrderModel $order): array
    {
        Db::startTrans();
        try {
            // 检查用户钻石
            $user = User::where('id', $order->user_id)->lock(true)->find();
            if (!$user) {
                throw new \Exception('用户不存在');
            }

            $needMoney = (float)$order->price;
            if ($user->money < $needMoney) {
                throw new \Exception('钻石不足');
            }

            // 扣除钻石
            UserMoneyLog::create([
                'user_id' => $order->user_id,
                'money' => -$needMoney,
                'memo' => 'VIP购买：' . $order->order_no,
            ]);

            // 完成订单支付
            $result = $this->completePayOrder($order->order_no);

            Db::commit();

            return [
                'order_no' => $order->order_no,
                'pay_status' => 'paid',
                'pay_type' => 'balance',
            ];
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 生成APP支付参数（支付宝/微信）
     * @param UserVipOrderModel $order 订单
     * @return array
     * @throws Throwable
     */
    private function generatePayUrl(UserVipOrderModel $order): array
    {
        Pay::config(PayLib::getConfig());

        $notifyUrl = request()->domain() . '/index.php/api/payNotify/vip' . ucfirst($order->pay_type);

        // 获取VIP信息
        $vip = VipModel::where('id', $order->vip_id)->find();
        $vipName = $vip ? $vip->name : 'VIP会员';

        $params = [
            'out_trade_no' => $order->order_no,
            'total_amount' => (float)$order->price,
            'subject' => 'VIP会员购买：' . $vipName,
            'description' => wechat_description_limit('VIP会员购买：' . $vipName),
            'notify_url' => $notifyUrl,
        ];

        $payParams = '';
        if ($order->pay_type === 'alipay') {
            // 支付宝APP支付，返回支付参数字符串
            $result = Pay::alipay()->app($params);
            $payParams = PayLib::getPayParamsString($result);
        } elseif ($order->pay_type === 'wechat') {
            // 微信APP支付，返回支付参数数组（JSON格式）
            $wechatParams = [
                'out_trade_no' => $order->order_no,
                'description' => wechat_description_limit('VIP会员购买：' . $vipName),
                'notify_url' => $notifyUrl,
                'amount' => [
                    'total' => (int)round((float)$order->price * 100),
                    'currency' => 'CNY',
                ],
            ];
            $result = Pay::wechat()->app($wechatParams);
            $payParams = json_encode($result->all(), JSON_UNESCAPED_UNICODE);
        }

        return [
            'order_no' => $order->order_no,
            'price' => (float)$order->price,
            'pay_params' => $payParams,
            'pay_type' => $order->pay_type,
        ];
    }

    /**
     * 完成订单支付（支付成功后调用，用于支付回调或钻石支付）
     * @param string $orderNo 订单号
     * @return array
     * @throws Throwable
     */
    public function completePayOrder(string $orderNo): array
    {
        Db::startTrans();
        try {
            $order = UserVipOrderModel::where('order_no', $orderNo)
                ->where('pay_status', 'unpaid')
                ->lock(true)
                ->find();

            if (!$order) {
                throw new \Exception('订单不存在或已支付');
            }

            // 获取VIP信息
            $vip = VipModel::where('id', $order->vip_id)
                ->where('status', 'enable')
                ->find();

            if (!$vip) {
                throw new \Exception('VIP不存在或已禁用');
            }

            // VIP已改为永久权益：历史支付入口仅保留兼容，完成后 expire_time 统一为 0。
            $currentTime = time();
            $startTime = $currentTime;
            $expireTime = 0;

            // 检查用户是否已有active状态的VIP
            $userVip = UserVipModel::where('user_id', $order->user_id)
                ->where('status', 'active')
                ->lock(true)
                ->find();

            if ($userVip) {
                // 已有VIP，直接更新为当前满足的永久VIP类型
                $userVip->vip_id = $order->vip_id; // 更新为当前购买的VIP类型
                $userVip->start_time = $userVip->start_time ?: $startTime;
                $userVip->expire_time = $expireTime;
                $userVip->save();
            } else {
                // 没有VIP，创建永久VIP记录
                $userVip = UserVipModel::create([
                    'user_id' => $order->user_id,
                    'vip_id' => $order->vip_id,
                    'start_time' => $startTime,
                    'expire_time' => $expireTime,
                    'status' => 'active',
                ]);
            }

            // 更新订单状态
            $order->pay_status = 'paid';
            $order->pay_time = $currentTime;
            $order->start_time = $startTime;
            $order->expire_time = $expireTime;
            $order->save();

            Db::commit();

            // 当天购买VIP自动发券（失败不影响主支付流程）
            try {
                (new CouponService())->dispatchVipBuyTodayActivities(
                    (int)$order->user_id,
                    (int)$order->vip_id,
                    (int)$currentTime
                );
            } catch (Throwable $couponEx) {
                Log::error('VIP购买触发优惠券活动失败：' . $couponEx->getMessage(), [
                    'order_no' => $order->order_no,
                    'user_id' => $order->user_id,
                    'vip_id' => $order->vip_id,
                ]);
            }

            return [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'pay_status' => $order->pay_status,
                'pay_time' => $order->pay_time ? date('Y-m-d H:i:s', $order->pay_time) : '',
                'start_time' => $startTime ? date('Y-m-d H:i:s', $startTime) : '',
                'expire_time' => $expireTime ? date('Y-m-d H:i:s', $expireTime) : '',
            ];
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 获取用户当前VIP信息
     * @param int $userId 用户ID
     * @return array|null
     */
    public function getUserVip(int $userId): ?array
    {
        $userVip = UserVipModel::where('user_id', $userId)
            ->where('status', 'active')
            ->with(['vip'])
            ->order('expire_time', 'desc')
            ->find();

        if (!$userVip) {
            return null;
        }

        // VIP现改为永久权益：active记录统一按永久处理，expire_time=0。
        if ((int)$userVip->expire_time !== 0) {
            $userVip->expire_time = 0;
            $userVip->save();
        }

        $vip = VipModel::with(['consumeLevel'])->find((int)$userVip->vip_id);

        $userConsume = (new UserConsumeLevelService())->getUserConsumeInfo($userId);
        $currentVipRequired = $vip ? (int)($vip->consumeLevel?->min_consumed_diamonds ?? 0) : null;
        $nextVip     = $this->getNextVipInfo((int)$userConsume['cumulative_consumed_diamonds'], $currentVipRequired);

        return [
            'id' => $userVip->id,
            'vip_id' => $userVip->vip_id,
            'vip_name' => $vip->name ?? ($userVip->vip->name ?? ''),
            'start_time' => $userVip->start_time ? date('Y-m-d H:i:s', $userVip->start_time) : '',
            'expire_time' => '',
            'status' => $userVip->status,
            'is_permanent' => true,
            'is_expired' => false,
            'remaining_days' => 0,
            'consume_level' => $vip ? $this->formatConsumeLevel($vip->consumeLevel ?? null) : null,
            'required_consumed_diamonds' => $vip ? (int)($vip->consumeLevel?->min_consumed_diamonds ?? 0) : 0,
            'next_vip' => $nextVip['next_vip'],
            'is_max_vip' => $nextVip['is_max_vip'],
            'user_consume' => [
                'consume_level_id' => $userConsume['consume_level_id'],
                'cumulative_consumed_diamonds' => $userConsume['cumulative_consumed_diamonds'],
                'consume_level' => $userConsume['consume_level'],
                'next_level' => $userConsume['next_level'],
                'remaining_diamonds_to_upgrade' => $userConsume['remaining_diamonds_to_upgrade'],
                'is_max_level' => $userConsume['is_max_level'],
                'progress_percent' => $userConsume['progress_percent'],
            ],
        ];
    }

    /**
     * 根据订单号获取订单信息
     * @param string $orderNo 订单号
     * @return array|null
     */
    public function getOrderByNo(string $orderNo): ?array
    {
        $order = UserVipOrderModel::where('order_no', $orderNo)->find();
        if (!$order) {
            return null;
        }

        return [
            'id' => $order->id,
            'order_no' => $order->order_no,
            'user_id' => $order->user_id,
            'vip_id' => $order->vip_id,
            'price' => (float)$order->price,
            'pay_type' => $order->pay_type,
            'pay_status' => $order->pay_status,
        ];
    }

    /**
     * 生成订单号
     * @param int $userId 用户ID
     * @return string
     */
    private function generateOrderNo(int $userId): string
    {
        // 格式：V + 日期(8位) + 用户ID后4位 + 随机数(4位) = 17位
        // 示例：V2024010112345678
        $date = date('Ymd');
        $userIdSuffix = str_pad($userId % 10000, 4, '0', STR_PAD_LEFT);
        $random = mt_rand(1000, 9999);
        return 'V' . $date . $userIdSuffix . $random;
    }
}
