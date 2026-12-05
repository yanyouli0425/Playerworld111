<?php

namespace app\common\service;

use app\admin\model\accompany\Order as OrderModel;
use app\admin\model\accompany\GameAuth;
use app\admin\model\accompany\Type;
use app\common\model\OrderScreenshot;
use app\common\model\OrderEarlyEnd;
use app\common\model\OrderAfterSale;
use app\common\model\OrderAfterSaleImage;
use app\common\model\User;
use app\common\model\UserMoneyLog;
use app\admin\model\accompany\ReviewTag;
use app\admin\model\accompany\Review;
use app\admin\model\accompany\OrderParticipant as AccompanyOrderParticipant;
use app\admin\model\user\IncomeLog;
use app\common\service\BackendNotifyPushService;
use app\common\service\DistributionService;
use app\common\service\GoEasyMessageService;
use app\admin\model\merchant\Club;
use think\facade\Db;
use think\facade\Log;
use Throwable;

/**
 * 订单服务类
 */
class OrderService
{
    /**
     * 获取评价标签列表
     * @param string|null $reviewType 可选: accompany | game_zone（当前统一标签，无需区分）
     * @return array
     */
    public function getReviewTags(?string $reviewType = null): array
    {
        $tags = ReviewTag::where('status', 'enable')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->select();
        $result = [];
        foreach ($tags as $tag) {
            $result[] = [
                'id' => $tag->id,
                'name' => $tag->name,
                'weigh' => intval($tag->weigh ?? 0),
            ];
        }
        return ['list' => $result];
    }
    /**
     * 上传完单截图
     * @param int $orderId 订单ID
     * @param int $userId 用户ID（陪玩用户ID）
     * @param array $screenshots 截图URL数组（最多4张）
     * @return array
     * @throws \Exception
     */
    public function uploadScreenshots(int $orderId, int $userId, array $screenshots): array
    {
        if (empty($screenshots)) {
            throw new \Exception('请至少上传一张截图');
        }

        if (count($screenshots) > 4) {
            throw new \Exception('最多只能上传4张截图');
        }

        // 验证订单是否存在
        $order = OrderModel::find($orderId);
        if (!$order) {
            throw new \Exception('订单不存在或无权限操作');
        }

        // 验证当前陪玩用户对该订单是否有权限：
        //  - 单陪玩订单(is_multi_accompany=0)：主单 accompany_user_id 持有人
        //  - 多陪玩订单(is_multi_accompany=1，覆盖 accompany / game_zone)：participants 中未拒/未退的陪玩
        $isMultiAccompany = (int)($order->is_multi_accompany ?? 0) === 1;
        if (!$isMultiAccompany) {
            if ((int)$order->accompany_user_id !== (int)$userId) {
                throw new \Exception('订单不存在或无权限操作');
            }
        } else {
            $hasParticipant = AccompanyOrderParticipant::where('order_id', $order->id)
                ->where('accompany_user_id', $userId)
                ->whereNotIn('status', ['declined', 'refunded'])
                ->count();
            if ($hasParticipant <= 0) {
                throw new \Exception('订单不存在或无权限操作');
            }
        }

        // 验证订单状态（必须是服务中或已完成）
        if (!in_array($order->order_status, ['playing', 'completed'])) {
            throw new \Exception('当前订单状态不允许上传截图');
        }

        // 机审（图片）：命中风险拦截
        $moderation = new \app\common\service\ContentModerationService();
        if ($moderation->isEnabled()) {
            $moderation->assertPassOrThrow([], array_values(array_filter($screenshots)));
        }

        Db::startTrans();
        try {
            // 删除原有截图
            OrderScreenshot::where('order_id', $orderId)->delete();

            // 插入新截图
            $screenshotList = [];
            foreach ($screenshots as $index => $url) {
                if (empty($url)) {
                    continue;
                }
                OrderScreenshot::create([
                    'order_id' => $orderId,
                    'screenshot_url' => $url,
                ]);
                $screenshotList[] = $url;
            }

            Db::commit();

            return [
                'order_id' => $orderId,
                'screenshots' => $screenshotList,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('上传完单截图失败：' . $e->getMessage());
            throw new \Exception('上传截图失败：' . $e->getMessage());
        }
    }

    /**
     * 申请提前结束订单
     * @param int $orderId 订单ID
     * @param string $applicantType 申请人类型:user=用户,accompany=陪玩
     * @param int $applicantId 申请人ID
     * @param string $reason 申请结束原因
     * @param float $refundAmount 申退金额
     * @return array
     * @throws \Exception
     */
    public function applyEarlyEnd(int $orderId, string $applicantType, int $applicantId, string $reason, float $refundAmount): array
    {
        if (empty($reason)) {
            throw new \Exception('请填写申请结束原因');
        }

        if ($refundAmount < 0) {
            throw new \Exception('申退金额不能为负数');
        }

        // 机审（文本）：命中风险拦截
        $moderation = new \app\common\service\ContentModerationService();
        if ($moderation->isEnabled()) {
            $moderation->assertPassOrThrow([$reason]);
        }

        if (!in_array($applicantType, ['user', 'accompany'])) {
            throw new \Exception('申请人类型错误');
        }

        // 验证订单是否存在
        $order = OrderModel::lock(true)->find($orderId);
        if (!$order) {
            throw new \Exception('订单不存在');
        }

        // 验证订单状态（必须是待服务或服务中）
        if (!in_array($order->order_status, ['accepted', 'playing'])) {
            throw new \Exception('当前订单状态不允许申请提前结束');
        }

        // 验证申请人是否为订单相关方
        if ($applicantType === 'user' && $order->user_id != $applicantId) {
            throw new \Exception('无权限操作此订单');
        }
        if ($applicantType === 'accompany') {
            $isMultiAccompany = (int)($order->is_multi_accompany ?? 0) === 1;
            if (!$isMultiAccompany) {
                if ($order->accompany_user_id != $applicantId) {
                    throw new \Exception('无权限操作此订单');
                }
            } else {
                $hasParticipant = AccompanyOrderParticipant::where('order_id', $order->id)
                    ->where('accompany_user_id', $applicantId)
                    ->whereNotIn('status', ['declined', 'refunded'])
                    ->count();
                if ($hasParticipant <= 0) {
                    throw new \Exception('无权限操作此订单');
                }
            }
        }

        // 验证申退金额不能超过实付金额
        if ($refundAmount > $order->pay_amount) {
            throw new \Exception('申退金额不能超过订单实付金额');
        }

        Db::startTrans();
        try {
            // 检查是否已有提前结束申请（所有状态）
            $existing = OrderEarlyEnd::where('order_id', $orderId)
                ->find();

            if ($existing) {
                // 如果状态为已拒绝或已取消，则允许重新申请（更新原记录）
                if (in_array($existing->status, ['rejected', 'cancelled'])) {
                    $existing->applicant_type = $applicantType;
                    $existing->applicant_id = $applicantId;
                    $existing->reason = $reason;
                    $existing->refund_amount = $refundAmount;
                    $existing->status = 'pending';
                    $existing->agree_user_id = 0;
                    $existing->agree_time = 0;
                    $existing->reject_reason = '';
                    $existing->reject_time = 0;
                    $existing->cancel_time = 0;
                    $existing->save();

                    $earlyEnd = $existing;
                } else {
                    // 其他状态（待处理、已同意）不允许重复申请
                    $statusMap = [
                        'pending' => '待处理',
                        'agreed' => '已同意',
                    ];
                    $statusText = $statusMap[$existing->status] ?? $existing->status;
                    throw new \Exception('该订单已有提前结束申请（' . $statusText . '），无法重复申请');
                }
            } else {
                // 创建新的提前结束申请
                $earlyEnd = OrderEarlyEnd::create([
                    'order_id' => $orderId,
                    'applicant_type' => $applicantType,
                    'applicant_id' => $applicantId,
                    'reason' => $reason,
                    'refund_amount' => $refundAmount,
                    'status' => 'pending',
                ]);
            }

            Db::commit();

            return [
                'early_end_id' => $earlyEnd->id,
                'order_id' => $orderId,
                'status' => $earlyEnd->status,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('申请提前结束订单失败：' . $e->getMessage());
            throw new \Exception('申请失败：' . $e->getMessage());
        }
    }

    /**
     * 同意提前结束申请
     * @param int $earlyEndId 提前结束申请ID
     * @param int $userId 同意人ID（对方用户ID）
     * @return array
     * @throws \Exception
     */
    public function agreeEarlyEnd(int $earlyEndId, int $userId): array
    {
        Db::startTrans();
        try {
            $earlyEnd = OrderEarlyEnd::lock(true)->find($earlyEndId);
            if (!$earlyEnd) {
                throw new \Exception('提前结束申请不存在');
            }

            if ($earlyEnd->status !== 'pending') {
                throw new \Exception('该申请已处理，无法再次操作');
            }

            $order = OrderModel::lock(true)->find($earlyEnd->order_id);
            if (!$order) {
                throw new \Exception('订单不存在');
            }

            // 验证同意人是否为对方
            $isUserApplicant = ($earlyEnd->applicant_type === 'user');
            $isAccompanyApplicant = ($earlyEnd->applicant_type === 'accompany');
            $isMultiAccompany = (int)($order->is_multi_accompany ?? 0) === 1;

            if ($isUserApplicant) {
                if (!$isMultiAccompany) {
                    if ($order->accompany_user_id != $userId) {
                        throw new \Exception('无权限操作此申请');
                    }
                } else {
                    $hasParticipant = AccompanyOrderParticipant::where('order_id', $order->id)
                        ->where('accompany_user_id', $userId)
                        ->whereNotIn('status', ['declined', 'refunded'])
                        ->count();
                    if ($hasParticipant <= 0) {
                        throw new \Exception('无权限操作此申请');
                    }
                }
            }
            if ($isAccompanyApplicant && $order->user_id != $userId) {
                throw new \Exception('无权限操作此申请');
            }

            // 更新申请状态
            $earlyEnd->status = 'agreed';
            $earlyEnd->agree_user_id = $userId;
            $earlyEnd->agree_time = time();
            $earlyEnd->save();

            // 计算本次退款金额与服务扣除金额
            $payAmount = (float)$order->pay_amount;
            $refundAmount = (float)($earlyEnd->refund_amount ?? 0);
            if ($refundAmount < 0) {
                $refundAmount = 0;
            }
            if ($refundAmount > $payAmount) {
                $refundAmount = $payAmount;
            }
            $serviceDeductAmount = (float)bcsub((string)$payAmount, (string)$refundAmount, 2);
            if ($serviceDeductAmount < 0) {
                $serviceDeductAmount = 0;
            }

            // 提前结束非售后：只按服务扣除金额结算一笔，不先全单结算再冲正
            $distributionService = new DistributionService();
            if ($serviceDeductAmount > 0 && ($order->order_type ?? 'accompany') !== 'game_zone') {
                $distributionService->settleOrderByServiceDeductOnly($order, $serviceDeductAmount);
            }

            // 更新订单状态为已完成
            $order->order_status = 'completed';
            $order->complete_time = time();
            $order->end_time = time();

            // 退款逻辑：统一退回钻石并记录流水（微信/支付宝也是先购钻石再支付，故只退钻石即可）
            if ($refundAmount > 0) {
                UserMoneyLog::create([
                    'user_id' => $order->user_id,
                    'money' => $refundAmount,
                    'memo' => '提前结束订单退款，订单号：' . $order->order_no,
                ]);
                $order->refund_time = time();
                $order->refund_reason = '提前结束退款';
                if (bccomp((string)$refundAmount, (string)$payAmount, 2) >= 0) {
                    $order->pay_status = 'refunded';
                }
            }

            $order->save();
            $this->syncConsumeLevelAfterOrderComplete($order);

            Db::commit();

            return [
                'early_end_id' => $earlyEnd->id,
                'order_id' => $order->id,
                'status' => $earlyEnd->status,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('同意提前结束申请失败：' . $e->getMessage());
            throw new \Exception('操作失败：' . $e->getMessage());
        }
    }

    /**
     * 拒绝提前结束申请
     * @param int $earlyEndId 提前结束申请ID
     * @param int $userId 拒绝人ID（对方用户ID）
     * @param string $rejectReason 拒绝原因
     * @return array
     * @throws \Exception
     */
    public function rejectEarlyEnd(int $earlyEndId, int $userId, string $rejectReason): array
    {
        if (empty($rejectReason)) {
            throw new \Exception('请填写拒绝原因');
        }

        // 机审（文本）：命中风险拦截
        $moderation = new \app\common\service\ContentModerationService();
        if ($moderation->isEnabled()) {
            $moderation->assertPassOrThrow([$rejectReason]);
        }

        Db::startTrans();
        try {
            $earlyEnd = OrderEarlyEnd::lock(true)->find($earlyEndId);
            if (!$earlyEnd) {
                throw new \Exception('提前结束申请不存在');
            }

            if ($earlyEnd->status !== 'pending') {
                throw new \Exception('该申请已处理，无法再次操作');
            }

            $order = OrderModel::lock(true)->find($earlyEnd->order_id);
            if (!$order) {
                throw new \Exception('订单不存在');
            }

            // 验证拒绝人是否为对方
            $isUserApplicant = ($earlyEnd->applicant_type === 'user');
            $isAccompanyApplicant = ($earlyEnd->applicant_type === 'accompany');
            $isMultiAccompany = (int)($order->is_multi_accompany ?? 0) === 1;

            if ($isUserApplicant) {
                if (!$isMultiAccompany) {
                    if ($order->accompany_user_id != $userId) {
                        throw new \Exception('无权限操作此申请');
                    }
                } else {
                    $hasParticipant = AccompanyOrderParticipant::where('order_id', $order->id)
                        ->where('accompany_user_id', $userId)
                        ->whereNotIn('status', ['declined', 'refunded'])
                        ->count();
                    if ($hasParticipant <= 0) {
                        throw new \Exception('无权限操作此申请');
                    }
                }
            }
            if ($isAccompanyApplicant && $order->user_id != $userId) {
                throw new \Exception('无权限操作此申请');
            }

            // 更新申请状态
            $earlyEnd->status = 'rejected';
            $earlyEnd->reject_reason = $rejectReason;
            $earlyEnd->reject_time = time();
            $earlyEnd->save();

            Db::commit();

            return [
                'early_end_id' => $earlyEnd->id,
                'order_id' => $order->id,
                'status' => $earlyEnd->status,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('拒绝提前结束申请失败：' . $e->getMessage());
            throw new \Exception('操作失败：' . $e->getMessage());
        }
    }

    /**
     * 取消提前结束申请
     * @param int $earlyEndId 提前结束申请ID
     * @param int $applicantId 申请人ID
     * @return array
     * @throws \Exception
     */
    public function cancelEarlyEnd(int $earlyEndId, int $applicantId): array
    {
        Db::startTrans();
        try {
            $earlyEnd = OrderEarlyEnd::lock(true)->find($earlyEndId);
            if (!$earlyEnd) {
                throw new \Exception('提前结束申请不存在');
            }

            if ($earlyEnd->applicant_id != $applicantId) {
                throw new \Exception('无权限操作此申请');
            }

            if ($earlyEnd->status !== 'pending') {
                throw new \Exception('该申请已处理，无法取消');
            }

            // 更新申请状态
            $earlyEnd->status = 'cancelled';
            $earlyEnd->cancel_time = time();
            $earlyEnd->save();

            Db::commit();

            return [
                'early_end_id' => $earlyEnd->id,
                'order_id' => $earlyEnd->order_id,
                'status' => $earlyEnd->status,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('取消提前结束申请失败：' . $e->getMessage());
            throw new \Exception('操作失败：' . $e->getMessage());
        }
    }

    /**
     * 申请售后
     * @param int $orderId 订单ID
     * @param string $applicantType 申请人类型:user=用户,accompany=陪玩
     * @param int $applicantId 申请人ID
     * @param array $data 售后数据
     * @return array
     * @throws \Exception
     */
    public function applyAfterSale(int $orderId, string $applicantType, int $applicantId, array $data): array
    {
        if (empty($data['reason'])) {
            throw new \Exception('请填写申请原因');
        }

        if (!in_array($applicantType, ['user', 'accompany'])) {
            throw new \Exception('申请人类型错误');
        }

        // 验证图片数量（最多3张）
        $images = $data['images'] ?? [];
        if (count($images) > 3) {
            throw new \Exception('最多只能上传3张图片');
        }

        // 机审（文本+图片）：命中风险拦截
        $moderation = new \app\common\service\ContentModerationService();
        if ($moderation->isEnabled()) {
            $moderation->assertPassOrThrow(
                array_filter([(string)($data['reason'] ?? ''), (string)($data['description'] ?? '')]),
                is_array($images) ? array_values(array_filter($images)) : []
            );
        }

        // 验证订单是否存在
        $order = OrderModel::lock(true)->find($orderId);
        if (!$order) {
            throw new \Exception('订单不存在');
        }

        // 验证订单状态：待服务、服务中、已完成均可申请售后
        if (!in_array($order->order_status, ['accepted', 'playing', 'completed'])) {
            throw new \Exception('仅待服务、服务中、已完成的订单可申请售后');
        }

        // 验证申请人是否为订单相关方
        if ($applicantType === 'user' && $order->user_id != $applicantId) {
            throw new \Exception('无权限操作此订单');
        }
        if ($applicantType === 'accompany' && $order->accompany_user_id != $applicantId) {
            throw new \Exception('无权限操作此订单');
        }

        // 自动计算金额
        $payAmount = floatval($order->pay_amount);
        $serviceDeductAmount = 0; // 默认服务扣除金额为0
        $refundAmount = $payAmount; // 默认申请全额退款

        // 有俱乐部则优先俱乐部处理，否则平台处理
        $handlerType = (!empty($order->merchant_id) && (int)$order->merchant_id > 0) ? 'club' : 'platform';

        Db::startTrans();
        try {
            // 检查是否已有待处理的售后申请
            $existing = OrderAfterSale::where('order_id', $orderId)
                ->where('status', 'processing')
                ->where('is_deleted', 0)
                ->find();

            if ($existing) {
                throw new \Exception('该订单已有待处理的售后申请');
            }

            // 创建售后申请
            $afterSale = OrderAfterSale::create([
                'order_id' => $orderId,
                'applicant_type' => $applicantType,
                'applicant_id' => $applicantId,
                'reason' => $data['reason'],
                'description' => $data['description'] ?? '',
                'pay_amount' => $payAmount,
                'service_deduct_amount' => $serviceDeductAmount,
                'refund_amount' => $refundAmount,
                'status' => 'processing',
                'handler_type' => $handlerType,
            ]);

            // 插入图片
            if (!empty($images)) {
                foreach ($images as $index => $imageUrl) {
                    if (empty($imageUrl)) {
                        continue;
                    }
                    OrderAfterSaleImage::create([
                        'after_sale_id' => $afterSale->id,
                        'image_url' => $imageUrl,
                    ]);
                }
            }

            Db::commit();

            $applyRemark = trim(($data['reason'] ?? '') . ' ' . (string)($data['description'] ?? ''));
            $orderForNotify = OrderModel::find($orderId);

            if ($orderForNotify && $afterSale) {
                try {
                    GoEasyMessageService::notifyUserAfterSaleAppliedToCounterparty(
                        $orderForNotify,
                        $afterSale,
                        $applyRemark
                    );
                } catch (Throwable $e) {
                    Log::error('售后申请通知对方用户失败：' . $e->getMessage(), ['order_id' => $orderId]);
                }
            }

            if ($handlerType === 'platform') {
                try {
                    if ($orderForNotify) {
                        GoEasyMessageService::notifyPlatformAdminsAfterSalePending(
                            (string)$orderForNotify->order_no,
                            (int)$orderForNotify->id,
                            $applyRemark,
                            'after_sale_new_apply'
                        );
                    }
                } catch (Throwable $e) {
                    Log::error('申请售后平台后台通知失败：' . $e->getMessage(), ['order_id' => $orderId]);
                }
            } elseif ($handlerType === 'club' && $orderForNotify && (int)$orderForNotify->merchant_id > 0) {
                try {
                    $text = GoEasyMessageService::renderClubOrDefault(
                        null,
                        GoEasyMessageService::CLUB_FIELD_AFTER_SALE,
                        '【新售后申请】订单号：{order_no}。说明：{remark}',
                        [
                            'order_no' => (string)$orderForNotify->order_no,
                            'remark' => mb_substr($applyRemark, 0, 500),
                        ]
                    );
                    BackendNotifyPushService::pushMerchant(
                        (int)$orderForNotify->merchant_id,
                        'after_sale_new_apply',
                        '新售后申请',
                        $text,
                        [
                            'scene' => 'after_sale_new_apply',
                            'order_id' => (int)$orderForNotify->id,
                            'order_no' => $orderForNotify->order_no,
                            'text' => $text,
                        ]
                    );
                } catch (Throwable $e) {
                    Log::error('申请售后商家后台通知失败：' . $e->getMessage(), ['order_id' => $orderId]);
                }
            }

            return [
                'after_sale_id' => $afterSale->id,
                'order_id' => $orderId,
                'status' => $afterSale->status,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('申请售后失败：' . $e->getMessage());
            throw new \Exception('申请失败：' . $e->getMessage());
        }
    }

    /**
     * 取消售后申请
     * @param int $afterSaleId 售后申请ID
     * @param int $applicantId 申请人ID
     * @return array
     * @throws \Exception
     */
    public function cancelAfterSale(int $afterSaleId, int $applicantId): array
    {
        Db::startTrans();
        try {
            $afterSale = OrderAfterSale::lock(true)->find($afterSaleId);
            if (!$afterSale) {
                throw new \Exception('售后申请不存在');
            }

            if ($afterSale->applicant_id != $applicantId) {
                throw new \Exception('无权限操作此申请');
            }

            if ($afterSale->status !== 'processing') {
                throw new \Exception('只有处理中的售后申请才能取消');
            }

            // 更新申请状态
            $afterSale->status = 'cancelled';
            $afterSale->cancel_time = time();
            $afterSale->save();

            Db::commit();

            return [
                'after_sale_id' => $afterSale->id,
                'order_id' => $afterSale->order_id,
                'status' => $afterSale->status,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('取消售后申请失败：' . $e->getMessage());
            throw new \Exception('操作失败：' . $e->getMessage());
        }
    }

    /**
     * 删除售后申请（软删除）
     * @param int $afterSaleId 售后申请ID
     * @param int $applicantId 申请人ID
     * @return array
     * @throws \Exception
     */
    public function deleteAfterSale(int $afterSaleId, int $applicantId): array
    {
        Db::startTrans();
        try {
            $afterSale = OrderAfterSale::lock(true)->find($afterSaleId);
            if (!$afterSale) {
                throw new \Exception('售后申请不存在');
            }

            if ($afterSale->applicant_id != $applicantId) {
                throw new \Exception('无权限操作此申请');
            }

            // 软删除
            $afterSale->is_deleted = 1;
            $afterSale->delete_time = time();
            $afterSale->save();

            Db::commit();

            return [
                'after_sale_id' => $afterSale->id,
                'order_id' => $afterSale->order_id,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('删除售后申请失败：' . $e->getMessage());
            throw new \Exception('操作失败：' . $e->getMessage());
        }
    }

    /**
     * 处理售后申请（支持自定义退款金额；未退部分正常结算）
     * @param int $afterSaleId 售后ID
     * @param array $data process_remark必填；refund_amount、service_deduct_amount 可选，且需满足 refund_amount + service_deduct_amount = pay_amount
     * @param string $handlerType 处理方:club=俱乐部,platform=平台
     * @param int|null $merchantId 俱乐部ID（handlerType=club时必传，用于校验订单归属）
     * @return void
     * @throws \Exception
     */
    public function processAfterSale(int $afterSaleId, array $data, string $handlerType, ?int $merchantId = null): void
    {
        if (empty($data['process_remark'])) {
            throw new \Exception('请填写处理备注');
        }

        Db::startTrans();
        try {
            $afterSale = OrderAfterSale::lock(true)->find($afterSaleId);
            if (!$afterSale) {
                throw new \Exception('售后申请不存在');
            }
            if ($afterSale->status !== 'processing') {
                throw new \Exception('当前状态不允许处理');
            }

            $order = OrderModel::lock(true)->find($afterSale->order_id);
            if (!$order) {
                throw new \Exception('订单不存在');
            }
            if ($handlerType === 'club' && $merchantId !== null && (int)$order->merchant_id !== (int)$merchantId) {
                throw new \Exception('无权处理该售后');
            }

            $payAmount = (float)$afterSale->pay_amount;
            $refundAmount = isset($data['refund_amount']) ? (float)$data['refund_amount'] : $payAmount;
            $serviceDeductAmount = isset($data['service_deduct_amount']) ? (float)$data['service_deduct_amount'] : ($payAmount - $refundAmount);

            if ($refundAmount < 0 || $serviceDeductAmount < 0) {
                throw new \Exception('退款金额或服务扣除金额不能为负数');
            }
            if (bccomp((string)($refundAmount + $serviceDeductAmount), (string)$payAmount, 2) !== 0) {
                throw new \Exception('退款金额+服务扣除金额须等于订单实付金额');
            }

            $distributionService = new DistributionService();
            $participantsPayload = $data['participants'] ?? null;
            // 平台二次处理（俱乐部已处理过）：回滚俱乐部流水后写一条「平台售后（订单收益）」正流水
            $alreadyProcessedOnce = ($afterSale->process_time ?? 0) > 0;
            if ($handlerType === 'platform' && $alreadyProcessedOnce) {
                $distributionService->rollbackClubAfterSaleLogs($order, $afterSaleId);
                $distributionService->settlePlatformAfterSaleSecondTime($order, $serviceDeductAmount, $afterSaleId);
            } else {
                // 售后分账：订单未结算时直接按服务扣除金额结算一笔（不冲正）；已结算时再冲正
                $orderSettled = IncomeLog::where('order_id', $order->id)->where('source_type', 'order')->count() > 0;
                if (!$orderSettled) {
                    if (($order->order_type ?? '') === 'game_zone') {
                        if ($serviceDeductAmount > 0) {
                            if (!is_array($participantsPayload) || empty($participantsPayload)) {
                                throw new \Exception('玩法专区订单请填写陪玩及分成比例');
                            }
                            // 校验比例:单个 0~100,总和 0~100(允许 +0.01 误差);总和可小于100(含全部为0),
                            // 未分配给陪玩的部分结算时自动进入俱乐部账户,与商家端结束订单的规则保持一致
                            $sum = 0.0;
                            foreach ($participantsPayload as $p) {
                                $ratio = round((float)($p['ratio'] ?? 0), 2);
                                if ($ratio < 0 || $ratio > 100) {
                                    throw new \Exception('单个陪玩分成比例必须在0~100之间');
                                }
                                $sum += $ratio;
                            }
                            $sumRounded = round($sum, 2);
                            if ($sumRounded > 100.01) {
                                throw new \Exception('分成比例总和不能超过100');
                            }
                            $now = time();
                            // 玩法订单合并到 accompany_order_participant 表后:
                            //   - 保留已有 participant 的生命周期(unit_price/status/accept_time/...);仅更新 ratio
                            //   - 商家手动新增的陪玩按 finished+主单单价填充
                            //   - 不在新名单里的旧 participant 删除
                            $existingRows = AccompanyOrderParticipant::where('order_id', $order->id)
                                ->select()
                                ->toArray();
                            $existingByUid = [];
                            foreach ($existingRows as $row) {
                                $existingByUid[(int)$row['accompany_user_id']] = $row;
                            }
                            $newUids = [];
                            foreach ($participantsPayload as $p) {
                                $uid = (int)($p['accompany_user_id'] ?? 0);
                                if ($uid <= 0) {
                                    throw new \Exception('请选择有效的陪玩成员');
                                }
                                $newUids[] = $uid;
                            }
                            $toDelete = array_diff(array_keys($existingByUid), $newUids);
                            if (!empty($toDelete)) {
                                AccompanyOrderParticipant::where('order_id', $order->id)
                                    ->where('accompany_user_id', 'in', $toDelete)
                                    ->delete();
                            }
                            foreach ($participantsPayload as $p) {
                                $uid = (int)($p['accompany_user_id'] ?? 0);
                                $ratio = round((float)($p['ratio'] ?? 0), 2);
                                if (isset($existingByUid[$uid])) {
                                    AccompanyOrderParticipant::where('order_id', $order->id)
                                        ->where('accompany_user_id', $uid)
                                        ->update([
                                            'ratio' => $ratio,
                                            'update_time' => $now,
                                        ]);
                                } else {
                                    AccompanyOrderParticipant::create([
                                        'order_id' => (int)$order->id,
                                        'accompany_id' => 0,
                                        'accompany_user_id' => $uid,
                                        'merchant_id' => (int)($order->merchant_id ?? 0),
                                        'game_card_id' => 0,
                                        'unit_price' => (float)$order->unit_price,
                                        'duration' => (float)$order->duration,
                                        'total_amount' => 0,
                                        'coupon_share' => 0,
                                        'pay_amount' => 0,
                                        'platform_commission' => 0,
                                        'club_commission' => 0,
                                        'accompany_income' => 0,
                                        'status' => 'finished',
                                        'accept_time' => $now,
                                        'finish_time' => $now,
                                        'ratio' => $ratio,
                                        'from_withhold_response_id' => 0,
                                        'create_time' => $now,
                                        'update_time' => $now,
                                    ]);
                                }
                            }
                            $participantsRows = AccompanyOrderParticipant::where('order_id', $order->id)->select()->toArray();
                            $distributionService->settleGameZoneAfterSaleFirstTime($order, $participantsRows, $serviceDeductAmount);
                        }
                    } elseif ($serviceDeductAmount > 0) {
                        // 俱乐部/平台首次售后、订单待服务或服务中：直接按服务扣除金额结算收益，无需先全单结算再冲正
                        $distributionService->settleOrderByServiceDeductOnly($order, $serviceDeductAmount);
                    }
                } else {
                    // 订单已结算（用户已确认完成）：按退款金额冲正
                    if ($refundAmount > 0) {
                        $distributionService->adjustSettlementForAfterSale($order, $refundAmount, $serviceDeductAmount, $afterSaleId, $handlerType);
                    }
                }
            }

            $afterSale->refund_amount = $refundAmount;
            $afterSale->service_deduct_amount = $serviceDeductAmount;
            // 保留原有上诉备注，追加本次处理结论（避免覆盖用户/商家上诉说明）
            $afterSale->process_remark = trim(($afterSale->process_remark ?? '') . "\n[处理 " . date('Y-m-d H:i:s') . "] " . $data['process_remark']);
            $afterSale->status = 'processed';
            $afterSale->process_time = time();
            $afterSale->save();

            // 退款逻辑：统一退回钻石并记录流水（微信/支付宝也是先购钻石再支付，故只退钻石即可）
            if ($refundAmount > 0) {
                $refundMemo = $handlerType === 'platform' ? '平台售后（退款）：订单' . $order->order_no : '售后退款，订单号：' . $order->order_no;
                UserMoneyLog::create([
                    'user_id' => $order->user_id,
                    'money' => $refundAmount,
                    'memo' => $refundMemo,
                    'after_sale_id' => $afterSaleId,
                    'after_sale_handler_type' => $handlerType,
                ]);
                $order->refund_time = time();
                $order->refund_reason = '售后退款';
                if (bccomp((string)$refundAmount, (string)$order->pay_amount, 2) >= 0) {
                    $order->pay_status = 'refunded';
                }
            }

            // 售后处理完成后，订单应直接标记为已完成（无论是否有退款）
            $order->order_status = 'completed';
            if (empty($order->complete_time)) {
                $order->complete_time = time();
            }
            if (empty($order->end_time)) {
                $order->end_time = time();
            }
            $order->save();
            $this->syncConsumeLevelAfterOrderComplete($order);

            Db::commit();

            try {
                $this->notifyAfterSaleGoEasy($order, $afterSale, $handlerType, $refundAmount, $serviceDeductAmount, (string)$data['process_remark']);
            } catch (Throwable $e) {
                Log::error('售后处理后台通知失败：' . $e->getMessage(), ['order_id' => $order->id ?? 0]);
            }
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('处理售后失败：' . $e->getMessage());
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * 售后处理完成后：向下单用户发 GoEasy；仅平台处理时向商家后台推送 WS（商家自行处理不再推商家）
     */
    private function notifyAfterSaleGoEasy(
        OrderModel $order,
        OrderAfterSale $afterSale,
        string $handlerType,
        float $refundAmount,
        float $serviceDeductAmount,
        string $processRemark
    ): void {
        $orderNo = (string)$order->order_no;
        $payAmount = (float)$order->pay_amount;
        $vars = [
            'order_no' => $orderNo,
            'pay_amount' => (string)$payAmount,
            'refund_amount' => (string)$refundAmount,
            'service_deduct' => (string)$serviceDeductAmount,
            'remark' => mb_substr($processRemark, 0, 200),
        ];
        $defaultAfterSale = '售后已处理。订单号：{order_no}，实付：{pay_amount}，退款：{refund_amount}，服务扣除：{service_deduct}。说明：{remark}';
        $club = (int)$order->merchant_id > 0 ? Club::find((int)$order->merchant_id) : null;
        GoEasyMessageService::notifyUserAfterSaleProcessed($order, $handlerType, $vars, $club);

        if ($handlerType === 'platform' && $club && (int)$order->merchant_id > 0) {
            $shopText = GoEasyMessageService::renderClubOrDefault(
                $club,
                GoEasyMessageService::CLUB_FIELD_AFTER_SALE,
                $defaultAfterSale,
                $vars
            );
            $payloadMerchant = [
                'scene' => 'after_sale_processed',
                'order_id' => $order->id,
                'order_no' => $orderNo,
                'handler_type' => $handlerType,
                'text' => $shopText,
            ];
            BackendNotifyPushService::pushMerchant(
                (int)$order->merchant_id,
                'after_sale_processed',
                '售后处理通知',
                $shopText,
                $payloadMerchant
            );
        }
    }

    /**
     * 上诉至平台处理（用户或商家在处理中时可提交，必须填写备注供平台查看；可多次上诉，备注追加保留）
     * 规则：仅当当前处理方为俱乐部时允许上诉；若已是平台处理则用户不可再上诉。
     * 分账：与上诉次数无关，仅在「处理完成」时按最终填写的退款/扣除金额执行一次冲正分账。
     * @param int $afterSaleId 售后ID
     * @param string $operatorType 操作方:user=用户,merchant=商家(俱乐部)
     * @param int $operatorId 操作方ID（用户ID或俱乐部merchant_id）
     * @param string $processRemark 处理备注（上诉说明，必填）
     * @return void
     * @throws \Exception
     */
    public function appealAfterSaleToPlatform(int $afterSaleId, string $operatorType, int $operatorId, string $processRemark): void
    {
        if (empty(trim($processRemark))) {
            throw new \Exception('请填写上诉说明');
        }
        if (!in_array($operatorType, ['user', 'merchant'])) {
            throw new \Exception('操作方类型错误');
        }

        Db::startTrans();
        try {
            $afterSale = OrderAfterSale::lock(true)->find($afterSaleId);
            if (!$afterSale) {
                throw new \Exception('售后申请不存在');
            }

            $order = OrderModel::find($afterSale->order_id);
            if (!$order) {
                throw new \Exception('订单不存在');
            }

            // 用户上诉：仅当处理方为俱乐部时可上诉（处理中或商家已处理均可）；已是平台处理则不可再上诉
            if ($operatorType === 'user') {
                if ((int)$afterSale->applicant_id !== (int)$operatorId) {
                    throw new \Exception('无权限操作此申请');
                }
                if (($afterSale->handler_type ?? 'platform') === 'platform') {
                    throw new \Exception('当前已是平台处理，无需上诉');
                }
                // 允许对「商家已处理」的售后上诉，状态改回处理中以便平台二次处理
                if ($afterSale->status !== 'processing' && $afterSale->status !== 'processed') {
                    throw new \Exception('只有处理中或已处理的售后可上诉');
                }
            } else {
                if ($afterSale->status !== 'processing') {
                    throw new \Exception('只有处理中的售后可上诉');
                }
                if ((int)$order->merchant_id !== (int)$operatorId) {
                    throw new \Exception('无权限操作此申请');
                }
            }

            $afterSale->handler_type = 'platform';
            // 若商家已处理过，改回处理中以便平台二次处理
            if ($afterSale->status === 'processed') {
                $afterSale->status = 'processing';
            }
            // 追加备注，保留多次上诉记录供平台查看
            $prefix = '[' . ($operatorType === 'user' ? '用户' : '商家') . '上诉 ' . date('Y-m-d H:i:s') . "] ";
            $afterSale->process_remark = trim(($afterSale->process_remark ?? '') . "\n" . $prefix . trim($processRemark));
            $afterSale->save();

            Db::commit();

            try {
                $orderForNotify = OrderModel::find($afterSale->order_id);
                if ($orderForNotify) {
                    GoEasyMessageService::notifyPlatformAdminsAfterSalePending(
                        (string)$orderForNotify->order_no,
                        (int)$orderForNotify->id,
                        trim($processRemark),
                        'after_sale_appeal'
                    );
                }
            } catch (Throwable $e) {
                Log::error('售后上诉平台GoEasy通知失败：' . $e->getMessage(), ['after_sale_id' => $afterSaleId]);
            }
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('售后上诉平台失败：' . $e->getMessage());
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * 获取订单完单截图列表
     * @param int $orderId 订单ID
     * @return array
     */
    public function getScreenshots(int $orderId): array
    {
        $screenshots = OrderScreenshot::where('order_id', $orderId)
            ->order('id', 'asc')
            ->column('screenshot_url');

        return $screenshots;
    }

    /**
     * 获取订单提前结束申请详情
     * @param int $orderId 订单ID
     * @return array|null
     */
    public function getEarlyEnd(int $orderId): ?array
    {
        $earlyEnd = OrderEarlyEnd::where('order_id', $orderId)
            ->order('create_time', 'desc')
            ->find();

        return $earlyEnd ? $earlyEnd->toArray() : null;
    }

    /**
     * 获取订单售后申请详情
     * @param int $orderId 订单ID
     * @return array|null
     */
    public function getAfterSale(int $orderId): ?array
    {
        $afterSale = OrderAfterSale::where('order_id', $orderId)
            ->where('is_deleted', 0)
            ->order('create_time', 'desc')
            ->find();

        if (!$afterSale) {
            return null;
        }

        $result = $afterSale->toArray();
        $result['handler_type'] = $afterSale->handler_type ?? 'platform';
        $result['handler_type_text'] = $this->getHandlerTypeText($afterSale->handler_type ?? 'platform');

        // 获取图片列表
        $images = OrderAfterSaleImage::where('after_sale_id', $afterSale->id)
            ->order('id', 'asc')
            ->select()
            ->toArray();
        
        $result['images'] = $images;

        return $result;
    }

    /**
     * 陪玩订单角标数量（待服务、服务中、待确认、已完成）
     * @param int $userId 陪玩用户ID
     * @return array [wait_serve, serving, wait_confirm, completed]
     */
    public function getAccompanyOrderBadgeCounts(int $userId): array
    {
        $baseQuery = OrderModel::where('accompany_user_id', $userId)
            ->where('is_deleted_by_accompany', 0)
            ->where('pay_status', 'paid');

        return [
            'accepted'   => (int) (clone $baseQuery)->where('order_status', 'accepted')->count(),
            'playing'      => (int) (clone $baseQuery)->where('order_status', 'playing')->count(),
            'waiting_confirmation' => (int) (clone $baseQuery)->where('order_status', 'waiting_confirmation')->count(),
            'completed'    => 0,
        ];
    }

    /**
     * 用户订单角标数量（待接单、待服务、服务中、已完成、投诉/售后）
     * @param int $userId 用户ID
     * @return array [pending_accept, wait_serve, serving, completed, after_sale]
     */
    public function getUserOrderBadgeCounts(int $userId): array
    {
        $baseQuery = OrderModel::where('user_id', $userId)
            ->where('is_deleted_by_user', 0)
            ->where('pay_status', 'paid');

        $afterSaleCount = OrderAfterSale::where('applicant_type', 'user')
            ->where('applicant_id', $userId)
            ->where('is_deleted', 0)
            ->where('status', 'processing')
            ->count();

        return [
            'pending' => (int) (clone $baseQuery)->where('order_status', 'pending')->count(),
            'accepted'     => (int) (clone $baseQuery)->where('order_status', 'accepted')->count(),
            'playing,waiting_confirmation'        => (int) (clone $baseQuery)->whereIn('order_status', ['playing','waiting_confirmation'])->count(),
            'completed'      => 0,
            'after_sales'     => (int) $afterSaleCount,
        ];
    }

    /**
     * 获取订单列表
     * @param string $userType 用户类型:user=用户,accompany=陪玩
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @param string|null $orderStatus 订单状态筛选
     * @return array
     */
    public function getOrderList(string $userType, int $userId, int $page = 1, int $limit = 20, ?string $orderStatus = null): array
    {
        $query = OrderModel::with([
            'game' => function ($query) {
                $query->field('id,name,icon');
            },
            'accompanyUser' => function ($query) {
                $query->field('id,nickname,avatar');
            },
            'user' => function ($query) {
                $query->field('id,nickname,avatar');
            },
            'merchant' => function ($query) {
                $query->field('id,club_name');
            },
            'gameZone' => function ($query) {
                $query->field('id,title,image,accompany_count');
            },
            'screenshots' => function ($query) {
                $query->field('id,order_id,screenshot_url')->order('id', 'asc');
            },
            'earlyEnds' => function ($query) {
                $query->field('id,order_id,applicant_type,reason,refund_amount,status,create_time')->order('id', 'desc');
            },
            'afterSales' => function ($query) {
                $query->field('id,order_id,applicant_type,reason,refund_amount,status,create_time')->where('is_deleted', 0)->order('id', 'desc');
            },
        ]);

        // 只展示已支付订单
        $query->where('pay_status', 'paid');

        // 根据用户类型筛选
        if ($userType === 'user') {
            $query->where('user_id', $userId)
                  ->where('is_deleted_by_user', 0);
        } elseif ($userType === 'accompany') {
            // 既要本人作为单陪玩订单的 accompany_user_id,也要本人作为多陪玩订单(accompany/game_zone)的 participant
            $participantOrderIds = AccompanyOrderParticipant::where('accompany_user_id', $userId)
                ->column('order_id');
            $query->where(function ($q) use ($userId, $participantOrderIds) {
                $q->where('accompany_user_id', $userId);
                if (!empty($participantOrderIds)) {
                    $q->whereOr('id', 'in', $participantOrderIds);
                }
            })->where('is_deleted_by_accompany', 0);
        } else {
            throw new \Exception('用户类型错误');
        }

        // 状态筛选
        if (!empty($orderStatus)) {
            $query->whereIn('order_status', $orderStatus);
        }

        // 排序：按创建时间倒序
        $query->order('create_time', 'desc');

        // 分页
        $res = $query->paginate([
            'list_rows' => $limit,
            'page' => $page,
        ]);

        $list = [];
        foreach ($res->items() as $order) {
            $item = $order->toArray();
            $item['zone_id'] = $order->zone_id ?? 0;
            $item['zone_title'] = ($order->order_type === 'game_zone' && $order->gameZone) ? ($order->gameZone->title ?? '') : '';
            $item['zone_image'] = ($order->order_type === 'game_zone' && $order->gameZone) ? ($order->gameZone->image ?? '') : '';
            $item['accompany_count_required'] = ($order->order_type === 'game_zone' && $order->gameZone) ? (int)($order->gameZone->accompany_count ?? 0) : 0;
            $item['merchant_name'] = ($order->order_type === 'game_zone' && $order->merchant) ? ($order->merchant->club_name ?? '') : '';
            // 完单截图
            $item['screenshots'] = [];
            if (!empty($order->screenshots)) {
                foreach ($order->screenshots as $shot) {
                    $item['screenshots'][] = $shot->screenshot_url;
                }
            }
            // 提前结束申请（取最新一条）
            $item['early_end'] = null;
            if (count($order->earlyEnds) > 0) {
                $ee = $order->earlyEnds[0];
                $item['early_end'] = [
                    'id' => $ee->id,
                    'applicant_type' => $ee->applicant_type,
                    'reason' => $ee->reason,
                    'refund_amount' => floatval($ee->refund_amount ?? 0),
                    'status' => $ee->status,
                    'create_time' => $ee->create_time,
                ];
            }
            unset($item['earlyEnds']);

            // 售后申请（取最新一条）
            $item['after_sale'] = null;
            $item['has_processing_after_sale'] = false;
            if (count($order->afterSales) > 0) {
                $as = $order->afterSales[0];
                $item['after_sale'] = [
                    'id' => $as->id,
                    'applicant_type' => $as->applicant_type,
                    'reason' => $as->reason,
                    'refund_amount' => floatval($as->refund_amount ?? 0),
                    'status' => $as->status,
                    'create_time' => $as->create_time,
                ];
                $item['has_processing_after_sale'] = ($as->status === 'processing');
            }
            unset($item['afterSales']);

            // 是否已评价
            $item['is_reviewed'] = Review::where('order_id', $order->id)->where('user_id', $order->user_id)->count() > 0;

            // 多陪玩订单(accompany/game_zone)：列表附 participants 简表与群聊ID
            $item['is_multi_accompany'] = (int)($order->is_multi_accompany ?? 0);
            $item['chat_group_id'] = (string)($order->chat_group_id ?? '');
            $item['participants'] = [];
            if ($item['is_multi_accompany'] === 1
                && in_array($order->order_type, ['accompany', 'game_zone'], true)) {
                $item['participants'] = $this->buildOrderParticipantsList((int)$order->id);
            }

            $list[] = $item;
        }

        return [
            'list' => $list,
            'total' => $res->total(),
        ];
    }

    /**
     * 构建订单 participants 简表(accompany 多陪玩订单与 game_zone 玩法订单共用)
     *
     * @param int $orderId 订单ID
     * @return array<int, array<string, mixed>>
     */
    private function buildOrderParticipantsList(int $orderId): array
    {
        $rows = AccompanyOrderParticipant::where('order_id', $orderId)->select();
        if ($rows->isEmpty()) {
            return [];
        }
        $userIds = [];
        foreach ($rows as $p) {
            $userIds[] = (int)$p->accompany_user_id;
        }
        $userMap = [];
        if (!empty($userIds)) {
            $users = User::whereIn('id', array_values(array_unique($userIds)))->select();
            foreach ($users as $u) {
                $userMap[(int)$u->id] = $u;
            }
        }
        $list = [];
        foreach ($rows as $p) {
            $accUser = $userMap[(int)$p->accompany_user_id] ?? null;
            $list[] = [
                'id' => (int)$p->id,
                'accompany_user_id' => (int)$p->accompany_user_id,
                'accompany_id' => (int)$p->accompany_id,
                'accompany_nickname' => $accUser ? (string)($accUser->nickname ?? '') : '',
                'accompany_avatar' => $accUser ? (string)($accUser->avatar ?? '') : '',
                'game_card_id' => (int)$p->game_card_id,
                'unit_price' => (float)$p->unit_price,
                'duration' => (float)$p->duration,
                'total_amount' => (float)$p->total_amount,
                'coupon_share' => (float)$p->coupon_share,
                'pay_amount' => (float)$p->pay_amount,
                'status' => (string)$p->status,
                'accept_time' => (int)$p->accept_time,
                'decline_time' => (int)$p->decline_time,
                'finish_time' => (int)$p->finish_time,
                'ratio' => (float)($p->ratio ?? 0),
                'from_withhold_response_id' => (int)($p->from_withhold_response_id ?? 0),
            ];
        }
        return $list;
    }

    /**
     * 删除订单
     * @param int $orderId 订单ID
     * @param string $userType 用户类型:user=用户,accompany=陪玩
     * @param int $userId 用户ID
     * @return array
     * @throws \Exception
     */
    public function deleteOrder(int $orderId, string $userType, int $userId): array
    {
        if (!in_array($userType, ['user', 'accompany'])) {
            throw new \Exception('用户类型错误');
        }

        Db::startTrans();
        try {
            $order = OrderModel::lock(true)->find($orderId);
            if (!$order) {
                throw new \Exception('订单不存在');
            }

            if ($userType === 'user' && $order->user_id != $userId) {
                throw new \Exception('无权限操作此订单');
            }
            if ($userType === 'accompany' && $order->accompany_user_id != $userId) {
                throw new \Exception('无权限操作此订单');
            }

            if (!in_array($order->order_status, ['completed', 'cancelled'])) {
                throw new \Exception('仅已完成或已取消的订单可删除');
            }

            // 不允许存在处理中售后或待处理提前结束
            $hasPendingEarlyEnd = \app\common\model\OrderEarlyEnd::where('order_id', $orderId)
                ->where('status', 'pending')
                ->lock(true)
                ->find();
            if ($hasPendingEarlyEnd) {
                throw new \Exception('存在待处理的提前结束申请，无法删除');
            }

            $hasProcessingAfterSale = \app\common\model\OrderAfterSale::where('order_id', $orderId)
                ->where('status', 'processing')
                ->where('is_deleted', 0)
                ->lock(true)
                ->find();
            if ($hasProcessingAfterSale) {
                throw new \Exception('存在处理中售后，无法删除');
            }

            // 侧向删除：仅隐藏当前发起方的视图
            if ($userType === 'user') {
                $order->is_deleted_by_user = 1;
            } else {
                $order->is_deleted_by_accompany = 1;
            }
            $order->save();

            Db::commit();
            return [
                'order_id' => $orderId,
                'deleted' => true,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('删除订单失败：' . $e->getMessage(), [
                'order_id' => $orderId,
            ]);
            throw new \Exception('删除订单失败：' . $e->getMessage());
        }
    }

    /**
     * 获取订单详情
     * @param int $orderId 订单ID
     * @param string $userType 用户类型:user=用户,accompany=陪玩
     * @param int $userId 用户ID
     * @return array
     * @throws \Exception
     */
    public function getOrderDetail(int $orderId, string $userType, int $userId): array
    {
        $order = OrderModel::with(['game', 'accompanyUser', 'user', 'merchant', 'gameCard', 'gameZone'])
            ->find($orderId);

        if (!$order) {
            throw new \Exception('订单不存在');
        }

        // 验证权限
        $isMultiAccompany = in_array($order->order_type, ['accompany', 'game_zone'], true)
            && (int)($order->is_multi_accompany ?? 0) === 1;
        if ($userType === 'user' && $order->user_id != $userId) {
            throw new \Exception('无权限查看此订单');
        }
        if ($userType === 'accompany' && $order->accompany_user_id != $userId) {
            // 多陪玩订单：只要在 participants 中即可查看
            $canSee = false;
            if ($isMultiAccompany) {
                $canSee = AccompanyOrderParticipant::where('order_id', $order->id)
                    ->where('accompany_user_id', $userId)
                    ->count() > 0;
            }
            if (!$canSee) {
                throw new \Exception('无权限查看此订单');
            }
        }

        // 如果该侧已删除，则不允许查看详情
        if ($userType === 'user' && intval($order->is_deleted_by_user ?? 0) === 1) {
            throw new \Exception('订单已删除');
        }
        if ($userType === 'accompany' && intval($order->is_deleted_by_accompany ?? 0) === 1) {
            throw new \Exception('订单已删除');
        }

        $result = $order->toArray();
        $result['zone_id'] = $order->zone_id ?? 0;
        $result['zone_title'] = ($order->order_type === 'game_zone' && $order->gameZone) ? ($order->gameZone->title ?? '') : '';
        $result['zone_image'] = ($order->order_type === 'game_zone' && $order->gameZone) ? ($order->gameZone->image ?? '') : '';
        $result['accompany_count_required'] = ($order->order_type === 'game_zone' && $order->gameZone) ? (int)($order->gameZone->accompany_count ?? 0) : 0;
        $result['merchant_name'] = ($order->order_type === 'game_zone' && $order->merchant) ? ($order->merchant->club_name ?? '') : '';

        // 获取陪玩类型信息（从游戏认证中获取）
        $typeId = 0;
        $typeName = '';
        if ($order->accompany_id > 0 && $order->game_id > 0) {
            $gameAuth = GameAuth::where('accompany_id', $order->accompany_id)
                ->where('game_id', $order->game_id)
                ->where('audit_status', 'pass')
                ->find();
            if ($gameAuth && $gameAuth->type_id > 0) {
                $typeId = $gameAuth->type_id;
                $type = Type::find($typeId);
                $typeName = $type ? $type->name : '';
            }
        }

        $result['type_id'] = $typeId;
        $result['type_name'] = $typeName;

        // 获取完单截图
        $result['screenshots'] = $this->getScreenshots($orderId);

        // 获取提前结束申请
        $result['early_end'] = $this->getEarlyEnd($orderId);

        // 获取售后申请
        $result['after_sale'] = $this->getAfterSale($orderId);
        $result['has_processing_after_sale'] = !empty($result['after_sale']) && (($result['after_sale']['status'] ?? '') === 'processing');

        // 是否已评价
        $result['is_reviewed'] = Review::where('order_id', $orderId)->where('user_id', $order->user_id)->count() > 0;

        // 多陪玩订单：附加 participants 与群聊信息
        $result['is_multi_accompany'] = (int)($order->is_multi_accompany ?? 0);
        $result['chat_group_id'] = (string)($order->chat_group_id ?? '');
        $result['refund_total'] = (float)($order->refund_total ?? 0);
        $result['participants'] = [];
        if ($isMultiAccompany) {
            $participantRows = AccompanyOrderParticipant::where('order_id', $orderId)->select();
            $accompanyUserIds = [];
            foreach ($participantRows as $p) {
                $accompanyUserIds[] = (int)$p->accompany_user_id;
            }
            $userMap = [];
            if (!empty($accompanyUserIds)) {
                $users = User::whereIn('id', array_values(array_unique($accompanyUserIds)))->select();
                foreach ($users as $u) {
                    $userMap[(int)$u->id] = $u;
                }
            }
            $list = [];
            foreach ($participantRows as $p) {
                $accUser = $userMap[(int)$p->accompany_user_id] ?? null;
                $list[] = [
                    'id' => (int)$p->id,
                    'accompany_user_id' => (int)$p->accompany_user_id,
                    'accompany_id' => (int)$p->accompany_id,
                    'accompany_nickname' => $accUser ? (string)($accUser->nickname ?? '') : '',
                    'accompany_avatar' => $accUser ? (string)($accUser->avatar ?? '') : '',
                    'game_card_id' => (int)$p->game_card_id,
                    'unit_price' => (float)$p->unit_price,
                    'total_amount' => (float)$p->total_amount,
                    'coupon_share' => (float)$p->coupon_share,
                    'pay_amount' => (float)$p->pay_amount,
                    'status' => (string)$p->status,
                    'platform_commission' => (float)$p->platform_commission,
                    'club_commission' => (float)$p->club_commission,
                    'accompany_income' => (float)$p->accompany_income,
                    'accept_time' => (int)$p->accept_time,
                    'decline_time' => (int)$p->decline_time,
                    'finish_time' => (int)$p->finish_time,
                    'refund_time' => (int)$p->refund_time,
                    'refund_amount' => (float)$p->refund_amount,
                    'decline_reason' => (string)$p->decline_reason,
                ];
            }
            $result['participants'] = $list;
        }

        return $result;
    }

    /**
     * 开始服务
     * @param int $orderId 订单ID
     * @param int $accompanyUserId 陪玩用户ID
     * @return array
     * @throws \Exception
     */
    public function startService(int $orderId, int $accompanyUserId): array
    {
        Db::startTrans();
        try {
            $order = OrderModel::lock(true)->find($orderId);
            if (!$order) {
                throw new \Exception('订单不存在');
            }

            $isMultiAccompany = (int)($order->is_multi_accompany ?? 0) === 1;
            if (!$isMultiAccompany) {
                if ($order->accompany_user_id != $accompanyUserId) {
                    throw new \Exception('无权限操作此订单');
                }
            } else {
                $hasParticipant = AccompanyOrderParticipant::where('order_id', $order->id)
                    ->where('accompany_user_id', $accompanyUserId)
                    ->whereNotIn('status', ['declined', 'refunded'])
                    ->count();
                if ($hasParticipant <= 0) {
                    throw new \Exception('无权限操作此订单');
                }
            }

            if ($order->order_status === 'cancelled') {
                throw new \Exception('订单已取消，无法开始服务');
            }

            // 仅陪玩 / 玩法订单支持开始服务
            if (!in_array($order->order_type, ['accompany', 'game_zone'], true)) {
                throw new \Exception('当前订单类型不支持开始服务操作');
            }

            // 多陪玩订单：任一陪玩点击开始服务即整单转 playing；
            // 其他陪玩二次点击时主单已 playing/waiting_confirmation/completed，按状态给友好提示
            if ($order->order_status === 'playing') {
                throw new \Exception('服务已开始');
            }
            if (in_array($order->order_status, ['waiting_confirmation', 'completed'], true)) {
                throw new \Exception('订单已结束');
            }

            if ($order->order_status !== 'accepted') {
                throw new \Exception('当前订单状态不允许开始服务');
            }

            if ($order->pay_status !== 'paid') {
                throw new \Exception('订单未支付，无法开始服务');
            }

            // 预约订单需要到达预约时间后才能开始服务
            if ($order->appointment_time > 0 && time() < $order->appointment_time) {
                throw new \Exception('还未到预约时间，暂时不能开始服务');
            }

            $now = time();
            $order->order_status = 'playing';
            $order->start_time = $now;
            $order->save();

            if ($isMultiAccompany) {
                AccompanyOrderParticipant::where('order_id', $order->id)
                    ->where('status', 'accepted')
                    ->update(['status' => 'playing']);
            }

            $typeId = 0;
            $typeName = '';
            if ($order->accompany_id > 0 && $order->game_id > 0) {
                $gameAuth = GameAuth::where('accompany_id', $order->accompany_id)
                    ->where('game_id', $order->game_id)
                    ->where('audit_status', 'pass')
                    ->find();
                if ($gameAuth && $gameAuth->type_id > 0) {
                    $typeId = $gameAuth->type_id;
                    $type = Type::find($typeId);
                    $typeName = $type ? $type->name : '';
                }
            }

            Db::commit();

            return [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'order_status' => $order->order_status,
                'start_time' => $order->start_time,
                'start_time_text' => date('Y-m-d H:i:s', $order->start_time),
                'type_id' => $typeId,
                'type_name' => $typeName,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('开始服务失败：' . $e->getMessage(), [
                'order_id' => $orderId,
            ]);
            throw new \Exception('开始服务失败：' . $e->getMessage());
        }
    }

    /**
     * 结束订单（正常完结）
     * @param int $orderId 订单ID
     * @param int $accompanyUserId 陪玩用户ID
     * @return array
     * @throws \Exception
     */
    public function finishService(int $orderId, int $accompanyUserId): array
    {
        Db::startTrans();
        try {
            $order = OrderModel::lock(true)->find($orderId);
            if (!$order) {
                throw new \Exception('订单不存在');
            }

            $isMultiAccompany = (int)($order->is_multi_accompany ?? 0) === 1;
            if (!$isMultiAccompany) {
                if ($order->accompany_user_id != $accompanyUserId) {
                    throw new \Exception('无权限操作此订单');
                }
            } else {
                $hasParticipant = AccompanyOrderParticipant::where('order_id', $order->id)
                    ->where('accompany_user_id', $accompanyUserId)
                    ->whereNotIn('status', ['declined', 'refunded'])
                    ->count();
                if ($hasParticipant <= 0) {
                    throw new \Exception('无权限操作此订单');
                }
            }

            if ($order->order_status === 'cancelled') {
                throw new \Exception('订单已取消，无法结束订单');
            }

            // 仅陪玩 / 玩法订单支持结束操作
            if (!in_array($order->order_type, ['accompany', 'game_zone'], true)) {
                throw new \Exception('当前订单类型不支持结束操作');
            }

            // 多陪玩订单：任一陪玩点击结束即整单转 waiting_confirmation；
            // 其他陪玩二次点击时主单已 waiting_confirmation / completed，统一提示"订单已结束"
            if (in_array($order->order_status, ['waiting_confirmation', 'completed'], true)) {
                throw new \Exception('订单已结束');
            }

            if ($order->order_status !== 'playing') {
                throw new \Exception('当前订单状态不允许结束订单');
            }

            if ($order->pay_status !== 'paid') {
                throw new \Exception('订单未支付，无法结束订单');
            }

            $now = time();
            $order->order_status = 'waiting_confirmation';
            $order->end_time = $now;
            // 待用户确认后才算完成
            // $order->complete_time = $now;
            $order->save();

            $typeId = 0;
            $typeName = '';
            if ($order->accompany_id > 0 && $order->game_id > 0) {
                $gameAuth = GameAuth::where('accompany_id', $order->accompany_id)
                    ->where('game_id', $order->game_id)
                    ->where('audit_status', 'pass')
                    ->find();
                if ($gameAuth && $gameAuth->type_id > 0) {
                    $typeId = $gameAuth->type_id;
                    $type = Type::find($typeId);
                    $typeName = $type ? $type->name : '';
                }
            }

            Db::commit();

            return [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'order_status' => $order->order_status,
                'end_time' => $order->end_time,
                'end_time_text' => date('Y-m-d H:i:s', $order->end_time),
                'complete_time' => $order->complete_time,
                'complete_time_text' => date('Y-m-d H:i:s', $order->complete_time),
                'type_id' => $typeId,
                'type_name' => $typeName,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('结束订单失败：' . $e->getMessage(), [
                'order_id' => $orderId,
            ]);
            throw new \Exception('结束订单失败：' . $e->getMessage());
        }
    }

    /**
     * 用户确认完成订单
     * @param int $orderId 订单ID
     * @param int $userId 用户ID
     * @return array
     * @throws \Exception
     */
    public function confirmComplete(int $orderId, int $userId): array
    {
        Db::startTrans();
        try {
            $order = OrderModel::lock(true)->find($orderId);
            if (!$order) {
                throw new \Exception('订单不存在');
            }

            if ($order->user_id != $userId) {
                throw new \Exception('无权限操作此订单');
            }

            if ($order->order_status === 'cancelled') {
                throw new \Exception('订单已取消，无法确认完成');
            }

            if ($order->order_status !== 'waiting_confirmation') {
                throw new \Exception('当前订单状态不允许确认完成');
            }

            $now = time();
            $order->order_status = 'completed';
            $order->complete_time = $now;
            $order->save();

            // 结算分佣
            $distributionService = new DistributionService();
            if ($order->order_type === 'game_zone') {
                // 玩法订单合并到 accompany_order_participant 表后,participants 含 ratio 字段
                $participants = AccompanyOrderParticipant::where('order_id', $order->id)->select()->toArray();
                $distributionService->settleGameZoneOrderWithParticipants($order, $participants);
            } elseif ((int)($order->is_multi_accompany ?? 0) === 1) {
                // 多陪玩订单：把非 declined 的 participants 标记为 finished，再按 participants 各结各的
                AccompanyOrderParticipant::where('order_id', $order->id)
                    ->whereNotIn('status', ['declined', 'refunded'])
                    ->update([
                        'status' => 'finished',
                        'finish_time' => $now,
                    ]);
                $distributionService->settleAccompanyOrderByParticipants($order);
            } else {
                $distributionService->handleOrderCommission($order);
            }
            $this->syncConsumeLevelAfterOrderComplete($order);

            Db::commit();

            // 关闭多陪玩订单群聊
            if ((int)($order->is_multi_accompany ?? 0) === 1 && (string)($order->chat_group_id ?? '') !== '') {
                try {
                    (new \app\common\service\AccompanyOrderGroupService())->closeGroup((int)$order->id, '订单已完成');
                } catch (Throwable $e) {
                    Log::error('多陪玩订单完成关闭群聊失败：' . $e->getMessage(), ['order_id' => $orderId]);
                }
            }

            try {
                GoEasyMessageService::notifyUserOrderConfirmedComplete($order);
            } catch (Throwable $e) {
                Log::error('确认完成GoEasy通知失败：' . $e->getMessage(), ['order_id' => $orderId]);
            }

            return [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'order_status' => $order->order_status,
                'complete_time' => $order->complete_time,
                'complete_time_text' => date('Y-m-d H:i:s', $order->complete_time),
            ];
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('确认订单失败：' . $e->getMessage(), [
                'order_id' => $orderId,
            ]);
            throw new \Exception('确认订单失败：' . $e->getMessage());
        }
    }

    /**
     * 自动完成服务结束已超时的陪玩/玩法专区订单
     * 按 end_time + 配置的分钟数自动完成并结算收益
     * @return array ['count' => int, 'order_ids' => int[]]
     */
    public function autoCompleteExpiredOrders(): array
    {
        $minutes = (int)get_sys_config('order_auto_complete_minutes', 30);
        if ($minutes <= 0) {
            return ['count' => 0, 'order_ids' => []];
        }

        $deadline = time() - $minutes * 60;

        // 查询候选订单（首次筛选，不加锁）
        $orders = OrderModel::where('pay_status', 'paid')
            ->whereIn('order_type', ['accompany', 'game_zone'])
            ->whereIn('order_status', ['playing', 'waiting_confirmation'])
            ->where('end_time', '>', 0)
            ->where('end_time', '<=', $deadline)
            ->limit(100)
            ->select();

        if ($orders->isEmpty()) {
            return ['count' => 0, 'order_ids' => []];
        }

        $processed = 0;
        $processedIds = [];

        foreach ($orders as $item) {
            Db::startTrans();
            try {
                /** @var OrderModel|null $order */
                $order = OrderModel::lock(true)->find($item->id);
                if (!$order) {
                    Db::rollback();
                    continue;
                }

                // 再次校验条件，防止并发下状态已改变
                if ($order->pay_status !== 'paid') {
                    Db::rollback();
                    continue;
                }
                if (!in_array($order->order_type, ['accompany', 'game_zone'], true)) {
                    Db::rollback();
                    continue;
                }
                if (!in_array($order->order_status, ['playing', 'waiting_confirmation'], true)) {
                    Db::rollback();
                    continue;
                }
                if (empty($order->end_time) || $order->end_time > $deadline) {
                    Db::rollback();
                    continue;
                }

                // 存在处理中售后或待处理提前结束时不自动完成
                $hasProcessingAfterSale = OrderAfterSale::where('order_id', $order->id)
                    ->where('status', 'processing')
                    ->count() > 0;
                if ($hasProcessingAfterSale) {
                    Db::rollback();
                    continue;
                }
                $hasPendingEarlyEnd = OrderEarlyEnd::where('order_id', $order->id)
                    ->where('status', 'pending')
                    ->count() > 0;
                if ($hasPendingEarlyEnd) {
                    Db::rollback();
                    continue;
                }

                // 标记为已完成
                $now = time();
                $order->order_status = 'completed';
                if (empty($order->complete_time)) {
                    $order->complete_time = $now;
                }
                $order->save();

                // 结算分佣（复用确认完成逻辑）
                $distributionService = new DistributionService();
                if ($order->order_type === 'game_zone') {
                    $participants = AccompanyOrderParticipant::where('order_id', $order->id)->select()->toArray();
                    $distributionService->settleGameZoneOrderWithParticipants($order, $participants);
                } elseif ((int)($order->is_multi_accompany ?? 0) === 1) {
                    AccompanyOrderParticipant::where('order_id', $order->id)
                        ->whereNotIn('status', ['declined', 'refunded'])
                        ->update(['status' => 'finished', 'finish_time' => $now]);
                    $distributionService->settleAccompanyOrderByParticipants($order);
                } else {
                    $distributionService->handleOrderCommission($order);
                }
                $this->syncConsumeLevelAfterOrderComplete($order);

                Db::commit();

                $processed++;
                $processedIds[] = $order->id;
            } catch (Throwable $e) {
                Db::rollback();
                Log::error('自动完成订单失败：' . $e->getMessage(), [
                    'order_id' => $item->id,
                ]);
            }
        }

        return ['count' => $processed, 'order_ids' => $processedIds];
    }

    /**
     * 取消订单
     * @param int $orderId 订单ID
     * @param string $userType 用户类型:user=用户,accompany=陪玩
     * @param int $userId 用户ID
     * @return array
     * @throws \Exception
     */
    public function cancelOrder(int $orderId, string $userType, int $userId): array
    {
        if (!in_array($userType, ['user', 'accompany'])) {
            throw new \Exception('用户类型错误');
        }

        Db::startTrans();
        try {
            $order = OrderModel::lock(true)->find($orderId);
            if (!$order) {
                throw new \Exception('订单不存在');
            }

            if ($userType === 'user' && $order->user_id != $userId) {
                throw new \Exception('无权限操作此订单');
            }
            if ($userType === 'accompany' && $order->accompany_user_id != $userId) {
                throw new \Exception('无权限操作此订单');
            }

            if (!in_array($order->order_type, ['accompany', 'game_zone'], true)) {
                throw new \Exception('当前订单类型不支持取消');
            }

            if ($order->order_status === 'cancelled') {
                throw new \Exception('订单已取消');
            }

            if ($order->order_status !== 'pending') {
                throw new \Exception('当前订单状态不允许取消');
            }

            // 玩法专区订单仅允许下单用户取消；陪玩订单允许用户/陪玩在待接单场景取消
            if ($order->order_type === 'game_zone') {
                if ($userType !== 'user' || $order->user_id != $userId) {
                    throw new \Exception('无权限操作此订单');
                }
            }

            $now = time();
            $order->order_status = 'cancelled';
            $order->pay_status = $order->pay_status === 'paid' ? 'cancelled' : $order->pay_status;
            $order->cancel_time = $now;
            $order->cancel_reason = '用户取消订单';
            $order->save();

            if ($order->pay_amount > 0 && $order->pay_status === 'cancelled') {
                // 统一退回钻石并记录流水（微信/支付宝也是先购钻石再支付，故只退钻石即可）
                UserMoneyLog::create([
                    'user_id' => $order->user_id,
                    'money' => $order->pay_amount,
                    'memo' => '订单取消退款，订单号：' . $order->order_no,
                ]);
                $order->pay_status = 'refunded';
                $order->refund_time = $now;
                $order->refund_reason = '订单取消退款';
                $order->save();
            }

            if ($order->coupon_id > 0) {
                $userCoupon = \app\admin\model\coupon\UserCoupon::where('id', $order->coupon_id)
                    ->where('order_id', $order->id)
                    ->lock(true)
                    ->find();
                if ($userCoupon && $userCoupon->use_status === 'used') {
                    $userCoupon->use_status = 'unused';
                    $userCoupon->use_time = 0;
                    $userCoupon->order_id = 0;
                    $userCoupon->save();
                }
                // 未支付取消：优惠券可能仅关联订单未标记已使用
                if ($userCoupon && $userCoupon->use_status === 'unused' && (int)$userCoupon->order_id === (int)$order->id) {
                    $userCoupon->order_id = 0;
                    $userCoupon->save();
                }
            }

            $typeId = 0;
            $typeName = '';
            if ($order->order_type === 'accompany' && $order->accompany_id > 0 && $order->game_id > 0) {
                $gameAuth = GameAuth::where('accompany_id', $order->accompany_id)
                    ->where('game_id', $order->game_id)
                    ->where('audit_status', 'pass')
                    ->find();
                if ($gameAuth && $gameAuth->type_id > 0) {
                    $typeId = $gameAuth->type_id;
                    $type = Type::find($typeId);
                    $typeName = $type ? $type->name : '';
                }
            }

            Db::commit();

            return [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'order_status' => $order->order_status,
                'cancel_time' => $order->cancel_time,
                'cancel_time_text' => $order->cancel_time > 0 ? date('Y-m-d H:i:s', $order->cancel_time) : '',
                'cancel_reason' => $order->cancel_reason,
                'type_id' => $typeId,
                'type_name' => $typeName,
            ];
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('取消订单失败：' . $e->getMessage(), [
                'order_id' => $orderId,
            ]);
            throw new \Exception('取消订单失败：' . $e->getMessage());
        }
    }

    /**
     * 获取我的投诉售后列表
     * @param string $applicantType 申请人类型:user=用户,accompany=陪玩
     * @param int $applicantId 申请人ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @param string|null $status 状态筛选:processing=处理中,processed=已处理,cancelled=已取消
     * @return array
     */
    public function getMyAfterSaleList(string $applicantType, int $applicantId, int $page = 1, int $limit = 20, ?string $status = null): array
    {
        $query = OrderAfterSale::with(['order' => function ($query) {
            $query->field('id,order_no,order_type,user_id,accompany_user_id,game_id,unit_price,price_unit,duration,total_amount,pay_amount,order_status');
        }, 'order.game', 'order.user', 'order.accompanyUser', 'order.gameZone', 'order.screenshots', 'images'])
            ->where('applicant_type', $applicantType)
            ->where('applicant_id', $applicantId)
            ->where('is_deleted', 0);

        // 状态筛选
        if (!empty($status) && in_array($status, ['processing', 'processed', 'cancelled'])) {
            $query->where('status', $status);
        }

        $list = $query->order('create_time', 'desc')
            ->order('id', 'desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ]);

        $result = [];
        foreach ($list->items() as $item) {
            // 获取图片列表
            $images = [];
            if ($item->images) {
                foreach ($item->images as $image) {
                    $images[] = [
                        'id' => $image->id,
                        'image_url' => $image->image_url,
                    ];
                }
                // 按id排序（已通过查询时的order保证顺序）
            }

            $order = $item->order;
            $orderInfo = null;
            if ($order) {
                $orderInfo = $order->toArray();
                $orderInfo['zone_id'] = $order->zone_id ?? 0;
                $orderInfo['zone_title'] = ($order->order_type === 'game_zone' && $order->gameZone) ? ($order->gameZone->title ?? '') : '';
                // 完单截图
                $orderInfo['screenshots'] = [];
                if (!empty($order->screenshots)) {
                    foreach ($order->screenshots as $shot) {
                        $orderInfo['screenshots'][] = $shot->screenshot_url;
                    }
                }
                
                // 补充关联信息
                $orderInfo['game_name'] = $order->game ? $order->game->name : '';
                $orderInfo['game_icon'] = $order->game ? $order->game->icon : '';
                $orderInfo['user_nickname'] = $order->user ? $order->user->nickname : '';
                $orderInfo['user_avatar'] = $order->user ? $order->user->avatar : '';
                $orderInfo['accompany_nickname'] = $order->accompanyUser ? $order->accompanyUser->nickname : '';
                $orderInfo['accompany_avatar'] = $order->accompanyUser ? $order->accompanyUser->avatar : '';
            }

            $handlerType = $item->handler_type ?? 'platform';
            $result[] = [
                'id' => $item->id,
                'order_id' => $item->order_id,
                'order_no' => $order ? $order->order_no : '',
                'order_type' => $order ? $order->order_type : '',
                'applicant_type' => $item->applicant_type,
                'applicant_id' => $item->applicant_id,
                'reason' => $item->reason ?? '',
                'description' => $item->description ?? '',
                'pay_amount' => floatval($item->pay_amount ?? 0),
                'service_deduct_amount' => floatval($item->service_deduct_amount ?? 0),
                'refund_amount' => floatval($item->refund_amount ?? 0),
                'status' => $item->status ?? '',
                'handler_type' => $handlerType,
                'handler_type_text' => $this->getHandlerTypeText($handlerType),
                'process_remark' => $item->process_remark ?? '',
                'process_time' => $item->process_time ? date('Y-m-d H:i:s', $item->process_time) : '',
                'cancel_time' => $item->cancel_time ? date('Y-m-d H:i:s', $item->cancel_time) : '',
                'create_time' => $item->create_time ? date('Y-m-d H:i:s', $item->create_time) : '',
                'update_time' => $item->update_time ? date('Y-m-d H:i:s', $item->update_time) : '',
                'images' => $images,
                // 订单相关信息
                'order_info' => $orderInfo,
            ];
        }
        return [
            'list' => $result,
            'total' => $list->total(),
            'page' => $page,
            'limit' => $limit,
        ];
    }

    /**
     * 获取我的投诉售后详情
     * @param int $afterSaleId 售后申请ID
     * @param string $applicantType 申请人类型:user=用户,accompany=陪玩
     * @param int $applicantId 申请人ID
     * @return array
     * @throws \Exception
     */
    public function getMyAfterSaleDetail(int $afterSaleId, string $applicantType, int $applicantId): array
    {
        $afterSale = OrderAfterSale::with(['order' => function ($query) {
            $query->field('id,order_no,order_type,user_id,accompany_user_id,game_id,unit_price,price_unit,duration,total_amount,pay_amount,order_status,create_time,zone_id');
        }, 'order.game', 'order.user', 'order.accompanyUser', 'order.gameZone', 'order.screenshots', 'images'])
            ->where('id', $afterSaleId)
            ->where('applicant_type', $applicantType)
            ->where('applicant_id', $applicantId)
            ->where('is_deleted', 0)
            ->find();

        if (!$afterSale) {
            throw new \Exception('售后申请不存在或无权限');
        }

        // 获取图片列表
        $images = [];
        if ($afterSale->images) {
            foreach ($afterSale->images as $image) {
                $images[] = [
                    'id' => $image->id,
                    'image_url' => $image->image_url,
                ];
            }
            // 按id排序（已通过关联查询时的order保证顺序）
        }

        $order = $afterSale->order;
        $orderInfo = null;
        if ($order) {
            $orderInfo = $order->toArray();
            $orderInfo['zone_id'] = $order->zone_id ?? 0;
            $orderInfo['zone_title'] = ($order->order_type === 'game_zone' && $order->gameZone) ? ($order->gameZone->title ?? '') : '';
            // 完单截图
            $orderInfo['screenshots'] = [];
            if (!empty($order->screenshots)) {
                foreach ($order->screenshots as $shot) {
                    $orderInfo['screenshots'][] = $shot->screenshot_url;
                }
            }
            
            // 补充关联信息
            $orderInfo['game_name'] = $order->game ? $order->game->name : '';
            $orderInfo['game_icon'] = $order->game ? $order->game->icon : '';
            $orderInfo['user_nickname'] = $order->user ? $order->user->nickname : '';
            $orderInfo['user_avatar'] = $order->user ? $order->user->avatar : '';
            $orderInfo['accompany_nickname'] = $order->accompanyUser ? $order->accompanyUser->nickname : '';
            $orderInfo['accompany_avatar'] = $order->accompanyUser ? $order->accompanyUser->avatar : '';
            $orderInfo['order_create_time'] = $order->create_time ? date('Y-m-d H:i:s', $order->create_time) : '';
        }

        $handlerType = $afterSale->handler_type ?? 'platform';
        $result = [
            'id' => $afterSale->id,
            'order_id' => $afterSale->order_id,
            'order_no' => $order ? $order->order_no : '',
            'order_type' => $order ? $order->order_type : '',
            'applicant_type' => $afterSale->applicant_type,
            'applicant_id' => $afterSale->applicant_id,
            'reason' => $afterSale->reason ?? '',
            'description' => $afterSale->description ?? '',
            'pay_amount' => floatval($afterSale->pay_amount ?? 0),
            'service_deduct_amount' => floatval($afterSale->service_deduct_amount ?? 0),
            'refund_amount' => floatval($afterSale->refund_amount ?? 0),
            'status' => $afterSale->status ?? '',
            'handler_type' => $handlerType,
            'handler_type_text' => $this->getHandlerTypeText($handlerType),
            'process_remark' => $afterSale->process_remark ?? '',
            'process_time' => $afterSale->process_time ? date('Y-m-d H:i:s', $afterSale->process_time) : '',
            'cancel_time' => $afterSale->cancel_time ? date('Y-m-d H:i:s', $afterSale->cancel_time) : '',
            'create_time' => $afterSale->create_time ? date('Y-m-d H:i:s', $afterSale->create_time) : '',
            'update_time' => $afterSale->update_time ? date('Y-m-d H:i:s', $afterSale->update_time) : '',
            'images' => $images,
            // 订单相关信息
            'order_info' => $orderInfo,
        ];

        return $result;
    }

    /**
     * 售后处理方描述：club=俱乐部处理,platform=平台处理
     * @param string $handlerType
     * @return string
     */
    private function getHandlerTypeText(string $handlerType): string
    {
        return match ($handlerType) {
            'club' => '俱乐部处理',
            'platform' => '平台处理',
            default => '平台处理',
        };
    }

    /**
     * 陪玩单/玩法单完成后结算消费经验并同步消费等级与永久 VIP。
     * 仅订单完成时按净消费(实付-退款)计入经验,下单扣钻不计入。
     */
    private function syncConsumeLevelAfterOrderComplete(OrderModel $order): void
    {
        if (($order->order_status ?? '') !== 'completed') {
            return;
        }
        if (($order->pay_status ?? '') !== 'paid' && ($order->pay_status ?? '') !== 'refunded') {
            return;
        }
        if (!in_array((string)($order->order_type ?? ''), ['accompany', 'game_zone'], true)) {
            return;
        }
        if ((int)($order->user_id ?? 0) <= 0) {
            return;
        }

        $targetNet       = $this->calculateOrderNetConsumeDiamonds($order);
        $alreadyRecorded = (int)($order->consume_exp_recorded ?? 0);
        $consumeService  = new UserConsumeLevelService();

        $consumeService->settleOrderConsumeExp((int)$order->user_id, $targetNet, $alreadyRecorded);

        if ($targetNet !== $alreadyRecorded) {
            $order->consume_exp_recorded = $targetNet;
            $order->save();
        }

        $consumeService->syncLevelAndVip((int)$order->user_id);
    }

    /**
     * 计算订单应计入消费经验的净消费钻石数（供同步命令等外部调用）
     */
    public function calculateOrderNetConsumeDiamondsForSync(OrderModel $order): int
    {
        return $this->calculateOrderNetConsumeDiamonds($order);
    }

    /**
     * 计算订单应计入消费经验的净消费钻石数
     */
    private function calculateOrderNetConsumeDiamonds(OrderModel $order): int
    {
        $payAmount   = (float)($order->pay_amount ?? 0);
        $totalRefund = $this->getOrderTotalRefundDiamonds($order);
        $net         = max(0, $payAmount - $totalRefund);

        return (int)floor($net);
    }

    /**
     * 统计订单累计退款钻石(拒单/提前结束/售后等)
     */
    private function getOrderTotalRefundDiamonds(OrderModel $order): float
    {
        $total = (float)($order->refund_total ?? 0);

        $afterSaleRefund = (float)OrderAfterSale::where('order_id', $order->id)
            ->where('status', 'processed')
            ->sum('refund_amount');
        $total = (float)bcadd((string)$total, (string)$afterSaleRefund, 2);

        $earlyEndRefund = (float)OrderEarlyEnd::where('order_id', $order->id)
            ->where('status', 'agreed')
            ->sum('refund_amount');
        $total = (float)bcadd((string)$total, (string)$earlyEndRefund, 2);

        $payAmount = (float)($order->pay_amount ?? 0);
        if ($total > $payAmount) {
            return $payAmount;
        }

        return $total;
    }
}
