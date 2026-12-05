<?php

namespace app\common\service;

use app\admin\model\user\IncomeLog;
use app\admin\model\accompany\Order as AccompanyOrder;
use app\admin\model\accompany\OrderParticipant as AccompanyOrderParticipant;
use app\admin\model\accompany\Accompany;
use app\admin\model\merchant\Club;
use app\admin\model\merchant\MoneyLog as MerchantMoneyLog;
use app\admin\model\PlatformIncomeLog;
use app\common\model\User;
use app\common\model\UserInvite;
use app\common\model\UserMoneyLog;
use app\admin\model\UserScoreLog;
use think\facade\Db;
use think\facade\Log;
use think\facade\Config;
use Exception;
use Throwable;

/**
 * 分销服务类
 */
class DistributionService
{
    /**
     * 处理订单分佣（订单支付完成后调用）
     * @param AccompanyOrder $order 订单对象
     * @throws Throwable
     */
    public function handleOrderCommission(AccompanyOrder $order): void
    {
        if ($order->pay_status !== 'paid') {
            return;
        }
        $payAmount = (float)$order->pay_amount;
        if ($payAmount <= 0) {
            return;
        }

        // 幂等保护:已写过订单收益流水说明本单已结算,直接跳过,防止重复分账
        $settled = IncomeLog::where('order_id', $order->id)
            ->where('source_type', 'order')
            ->count() > 0;
        if ($settled) {
            return;
        }

        Db::startTrans();
        try {
            // 预先获取陪玩信息（避免重复查询）
            $accompany = Accompany::where('id', $order->accompany_id)->find();
            if (!$accompany) {
                Db::commit();
                return;
            }

            // 获取下单用户（使用行锁）
            $user = User::where('id', $order->user_id)->lock(true)->find();
            if (!$user) {
                Db::commit();
                return;
            }

            // 1. 计算上级分销佣金
            $distributionCommission = $this->calculateDistributionCommission($user, $payAmount);
            
            // 2. 计算俱乐部抽成 & 确定平台抽成比例
            $clubCommission = 0.00;
            $platformCommission = 0.00;
            
            // 获取平台抽佣配置
            $platformRateAccompany = (float)get_sys_config('platform_commission_rate_accompany', 0.10);
            $platformRateClub = (float)get_sys_config('platform_commission_rate_club', 0.10);
            
            // 判断陪玩是否有俱乐部（且有效）
            $accompanyUser = User::where('id', $accompany->user_id)->find();
            $clubId = $accompanyUser ? $accompanyUser->club_id : 0;
            $isClubMember = false;
            
            if ($clubId > 0) {
                // 再次确认是否有效成员
                $clubMember = Db::name('accompany_club')
                    ->where('user_id', $accompany->user_id)
                    ->where('merchant_id', $clubId)
                    ->where('member_status', 'active')
                    ->find();
                if ($clubMember) {
                    $isClubMember = true;
                }
            }
            
            if ($isClubMember) {
                // 俱乐部陪玩：优先该俱乐部的平台抽成比例（平台设置），未设置则用统一配置
                $club = Club::where('id', $clubId)->find();
                $platformRate = ($club && $club->platform_commission_rate !== null && $club->platform_commission_rate !== '')
                    ? (float)$club->platform_commission_rate
                    : $platformRateClub;
                // 计算俱乐部抽成
                $clubCommission = $this->calculateClubCommission($accompany, $payAmount);
            } else {
                // 个人陪玩：使用陪玩比例
                $platformRate = $platformRateAccompany;
                // 个人陪玩无俱乐部抽成
                $clubCommission = 0.00;
            }
            
            // 计算平台抽成
            $platformCommission = $platformRate > 0 ? (float)bcmul((string)$payAmount, (string)$platformRate, 2) : 0.00;
            
            // 3. 计算陪玩收益
            // 陪玩收益 = 实付 - 分销 - 俱乐部 - 平台
            $accompanyIncome = bcsub((string)$payAmount, (string)$distributionCommission, 2);
            $accompanyIncome = bcsub((string)$accompanyIncome, (string)$clubCommission, 2);
            $accompanyIncome = bcsub((string)$accompanyIncome, (string)$platformCommission, 2);
            $accompanyIncome = (float)$accompanyIncome;
            
            // 4. 记录收益
            $this->recordCommissions($order, $user, $accompany, $distributionCommission, $clubCommission, $accompanyIncome);
            
            // 更新订单收益信息
            $order->platform_commission = $platformCommission;
            $order->merchant_income = $accompanyIncome; // 这里记录的是陪玩/商家的实际到手收益
            $order->save();

            // 记录平台抽佣日志
            if ($platformCommission > 0) {
                $this->addPlatformIncome($platformCommission, [
                    'type' => 'order_commission',
                    'source_id' => $order->id,
                    'source_no' => $order->order_no,
                    'memo' => '订单抽成：订单' . $order->order_no,
                ]);
            }
            
            // 5. 发放积分
            $this->grantOrderScore($order, $payAmount);
            
            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('订单分佣失败：' . $e->getMessage(), [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * 按服务扣除金额结算一笔（用于提前结束等非售后场景，只写一笔正流水，不先全单结算再冲正）
     * @param AccompanyOrder $order 订单对象（陪玩单，非玩法专区）
     * @param float $serviceDeductAmount 服务扣除金额（未退部分，作为有效实付计算各方收益）
     * @throws Throwable
     */
    public function settleOrderByServiceDeductOnly(AccompanyOrder $order, float $serviceDeductAmount): void
    {
        $payAmount = (float)$order->pay_amount;
        if ($serviceDeductAmount <= 0 || bccomp((string)$serviceDeductAmount, (string)$payAmount, 2) > 0) {
            return;
        }
        if ($order->pay_status !== 'paid') {
            return;
        }

        $accompany = Accompany::where('id', $order->accompany_id)->find();
        if (!$accompany) {
            return;
        }

        $user = User::where('id', $order->user_id)->lock(true)->find();
        if (!$user) {
            return;
        }

        // 以 serviceDeductAmount 为有效实付计算各方金额
        $distributionCommission = $this->calculateDistributionCommission($user, $serviceDeductAmount);
        $clubCommission = 0.00;
        $platformCommission = 0.00;
        $platformRateAccompany = (float)get_sys_config('platform_commission_rate_accompany', 0.10);
        $platformRateClub = (float)get_sys_config('platform_commission_rate_club', 0.10);
        $accompanyUser = User::where('id', $accompany->user_id)->find();
        $clubId = $accompanyUser ? $accompanyUser->club_id : 0;
        $isClubMember = false;
        if ($clubId > 0) {
            $clubMember = Db::name('accompany_club')
                ->where('user_id', $accompany->user_id)
                ->where('merchant_id', $clubId)
                ->where('member_status', 'active')
                ->find();
            if ($clubMember) {
                $isClubMember = true;
            }
        }
        if ($isClubMember) {
            $club = Club::where('id', $clubId)->find();
            $platformRate = ($club && $club->platform_commission_rate !== null && $club->platform_commission_rate !== '')
                ? (float)$club->platform_commission_rate
                : $platformRateClub;
            $clubCommission = $this->calculateClubCommission($accompany, $serviceDeductAmount);
        } else {
            $platformRate = $platformRateAccompany;
        }
        $platformCommission = $platformRate > 0 ? (float)bcmul((string)$serviceDeductAmount, (string)$platformRate, 2) : 0.00;
        $accompanyIncome = bcsub((string)$serviceDeductAmount, (string)$distributionCommission, 2);
        $accompanyIncome = bcsub((string)$accompanyIncome, (string)$clubCommission, 2);
        $accompanyIncome = bcsub((string)$accompanyIncome, (string)$platformCommission, 2);
        $accompanyIncome = (float)$accompanyIncome;

        $this->recordCommissions($order, $user, $accompany, $distributionCommission, $clubCommission, $accompanyIncome);
        $order->platform_commission = $platformCommission;
        $order->merchant_income = $accompanyIncome;
        $order->save();

        if ($platformCommission > 0) {
            $this->addPlatformIncome($platformCommission, [
                'type' => 'order_commission',
                'source_id' => $order->id,
                'source_no' => $order->order_no,
                'memo' => '提前结束订单收益：订单' . $order->order_no,
            ]);
        }
    }

    /**
     * 多陪玩陪玩订单结算：按各 participant 独立计算平台/俱乐部抽成与陪玩收益
     * 仅当订单 order_status=completed 且 is_multi_accompany=1 时执行
     *
     * @throws Throwable
     */
    public function settleAccompanyOrderByParticipants(AccompanyOrder $order): void
    {
        if (($order->order_type ?? '') !== 'accompany') {
            return;
        }
        if ((int)($order->is_multi_accompany ?? 0) !== 1) {
            return;
        }
        if (($order->order_status ?? '') !== 'completed') {
            return;
        }

        $platformRateAccompany = (float)get_sys_config('platform_commission_rate_accompany', 0.10);
        $platformRateClub = (float)get_sys_config('platform_commission_rate_club', 0.10);

        Db::startTrans();
        try {
            $buyer = User::where('id', $order->user_id)->lock(true)->find();
            if (!$buyer) {
                Db::commit();
                return;
            }

            $participants = AccompanyOrderParticipant::where('order_id', $order->id)
                ->where('status', 'finished')
                ->select();

            $platformTotal = 0.00;
            foreach ($participants as $p) {
                $payAmount = (float)$p->pay_amount;
                if ($payAmount <= 0) {
                    continue;
                }
                $accompany = Accompany::where('id', $p->accompany_id)->find();
                if (!$accompany) {
                    continue;
                }
                $accompanyUser = User::where('id', $p->accompany_user_id)->find();
                $clubId = (int)$p->merchant_id;
                if ($clubId <= 0 && $accompanyUser && (int)$accompanyUser->club_id > 0) {
                    $clubId = (int)$accompanyUser->club_id;
                }
                $isClubMember = false;
                $club = null;
                if ($clubId > 0) {
                    $clubMember = Db::name('accompany_club')
                        ->where('user_id', $p->accompany_user_id)
                        ->where('merchant_id', $clubId)
                        ->where('member_status', 'active')
                        ->find();
                    if ($clubMember) {
                        $isClubMember = true;
                        $club = Club::where('id', $clubId)->lock(true)->find();
                    }
                }

                $clubCommission = 0.00;
                if ($isClubMember && $club) {
                    $platformRate = ($club->platform_commission_rate !== null && $club->platform_commission_rate !== '')
                        ? (float)$club->platform_commission_rate
                        : $platformRateClub;
                    $clubCommission = $this->calculateClubCommission($accompany, $payAmount);
                } else {
                    $platformRate = $platformRateAccompany;
                }
                $platformCommission = $platformRate > 0 ? (float)bcmul((string)$payAmount, (string)$platformRate, 2) : 0.00;

                $distributionCommission = $this->calculateDistributionCommission($buyer, $payAmount);

                $accompanyIncome = bcsub((string)$payAmount, (string)$distributionCommission, 2);
                $accompanyIncome = bcsub((string)$accompanyIncome, (string)$clubCommission, 2);
                $accompanyIncome = bcsub((string)$accompanyIncome, (string)$platformCommission, 2);
                $accompanyIncome = (float)$accompanyIncome;
                if ($accompanyIncome < 0) {
                    $accompanyIncome = 0;
                }

                // 1. 上级分销佣金
                if ($distributionCommission > 0 && $buyer->parent_id > 0) {
                    $parentUser = User::where('id', $buyer->parent_id)->lock(true)->find();
                    if ($parentUser) {
                        $commissionRate = get_sys_config('distribution_rate', 0.10);
                        $incomeLog = $this->addUserIncome($parentUser, $distributionCommission, [
                            'type' => 'income',
                            'source_type' => 'distribution',
                            'order_id' => $order->id,
                            'order_type' => 'accompany',
                            'distribution_user_id' => $buyer->id,
                            'commission_rate' => $commissionRate,
                            'memo' => '分销佣金（多陪玩订单）：订单' . $order->order_no . ' #' . $p->id,
                        ]);
                        if ($incomeLog) {
                            $this->updateInviteStats($parentUser->id, $buyer->id, $distributionCommission, $incomeLog->id);
                        }
                    }
                }

                // 2. 俱乐部抽成
                if ($clubCommission > 0 && $club) {
                    $this->addMerchantIncome($club, $clubCommission, [
                        'type' => 'order_commission',
                        'order_id' => $order->id,
                        'memo' => '俱乐部抽成（多陪玩订单）：订单' . $order->order_no . ' #' . $p->id,
                    ]);
                }

                // 3. 陪玩到手收益
                if ($accompanyIncome > 0 && $accompanyUser) {
                    $accompanyUser = User::where('id', $accompanyUser->id)->lock(true)->find();
                    if ($accompanyUser) {
                        $this->addUserIncome($accompanyUser, $accompanyIncome, [
                            'type' => 'income',
                            'source_type' => 'order',
                            'order_id' => $order->id,
                            'order_type' => 'accompany',
                            'memo' => '订单收益（多陪玩）：订单' . $order->order_no . ' #' . $p->id,
                        ]);
                    }
                }

                // 4. 写回 participant 收益字段
                $p->platform_commission = $platformCommission;
                $p->club_commission = $clubCommission;
                $p->accompany_income = $accompanyIncome;
                $p->save();

                $platformTotal = (float)bcadd((string)$platformTotal, (string)$platformCommission, 2);

                if ($platformCommission > 0) {
                    $this->addPlatformIncome($platformCommission, [
                        'type' => 'order_commission',
                        'source_id' => $order->id,
                        'source_no' => $order->order_no,
                        'memo' => '多陪玩订单抽成：订单' . $order->order_no . ' #' . $p->id,
                    ]);
                }
            }

            // 主订单的 platform_commission 写聚合值，merchant_income 多陪玩订单语义上无意义
            $order->platform_commission = $platformTotal;
            $order->save();

            $this->grantOrderScore($order, (float)$order->pay_amount);

            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('多陪玩订单结算失败：' . $e->getMessage(), [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
            ]);
            throw $e;
        }
    }

    /**
     * 玩法专区订单结算（多陪玩分成）
     * @param AccompanyOrder $order
     * @param array $participants each: ['accompany_user_id'=>int,'ratio'=>float]
     * @throws Throwable
     */
    public function settleGameZoneOrderWithParticipants(AccompanyOrder $order, array $participants, ?float $effectivePayAmount = null): void
    {
        if (($order->order_type ?? '') !== 'game_zone' || ($order->order_status ?? '') !== 'completed') {
            return;
        }
        $payAmount = $effectivePayAmount !== null ? (float)$effectivePayAmount : (float)$order->pay_amount;
        if ($payAmount <= 0) {
            return;
        }

        Db::startTrans();
        try {
            // 1) 计算平台抽佣（优先用俱乐部 platform_commission_rate）
            $platformRate = (float)get_sys_config('platform_commission_rate_club', 0.10);
            $clubRate = (float)get_sys_config('platform_game_zone_club_commission_rate', 0.10);
            $club = null;
            if ($order->merchant_id > 0) {
                $club = Club::where('id', $order->merchant_id)->lock(true)->find();
                if ($club) {
                    if ($club->platform_commission_rate !== null && $club->platform_commission_rate !== '') {
                        $platformRate = (float)$club->platform_commission_rate;
                    }
                    if ($club->game_zone_commission_rate !== null && $club->game_zone_commission_rate !== '') {
                        $clubRate = (float)$club->game_zone_commission_rate;
                    }
                }
            }

            $platformCommission = $platformRate > 0 ? (float)bcmul((string)$payAmount, (string)$platformRate, 2) : 0.00;

            // 2) 留给陪玩+俱乐部的剩余金额
            $restForClubAndAccompanies = (float)bcsub((string)$payAmount, (string)$platformCommission, 2);
            if ($restForClubAndAccompanies < 0) {
                $restForClubAndAccompanies = 0.00;
            }

            // 3) 以原 clubRate 算的「俱乐部理论抽佣」作为参考；陪玩可分总额 = rest - clubCommissionBase
            $clubCommissionBase = $clubRate > 0
                ? (float)bcmul((string)$payAmount, (string)$clubRate, 2)
                : 0.00;
            $rest = (float)bcsub((string)$restForClubAndAccompanies, (string)$clubCommissionBase, 2);
            if ($rest < 0) {
                $rest = 0.00;
                $clubCommissionBase = $restForClubAndAccompanies;
            }

            // 4) 各陪玩按 ratio 严格按 2 位向下取整,合计可能比 rest 少几分(尾差)
            $accompanyAmounts = [];
            $sumPaidToAccompanies = 0.00;
            foreach ($participants as $p) {
                $uid = (int)($p['accompany_user_id'] ?? 0);
                $ratio = (float)($p['ratio'] ?? 0);
                if ($uid <= 0 || $ratio <= 0) {
                    continue;
                }
                $amount = (float)bcmul((string)$rest, (string)($ratio / 100.0), 2);
                if ($amount > 0) {
                    $accompanyAmounts[$uid] = ($accompanyAmounts[$uid] ?? 0.00) + $amount;
                    $sumPaidToAccompanies = (float)bcadd((string)$sumPaidToAccompanies, (string)$amount, 2);
                }
            }

            // 5) 俱乐部实际抽佣 = rest 区间剩余 - 陪玩合计的差额吸收
            //    俱乐部最终金额 = restForClubAndAccompanies - sum(陪玩)
            //    这样 platform + sum(陪玩) + clubCommissionFinal = payAmount,
            //    bcmul 向下取整造成的零点几分自动落到俱乐部抽佣里
            $clubCommissionFinal = (float)bcsub((string)$restForClubAndAccompanies, (string)$sumPaidToAccompanies, 2);
            if ($clubCommissionFinal < 0) {
                $clubCommissionFinal = 0.00;
            }

            // 6) 入账：俱乐部抽佣
            if ($club && $clubCommissionFinal > 0) {
                $this->addMerchantIncome($club, $clubCommissionFinal, [
                    'type' => 'order_commission',
                    'order_id' => $order->id,
                    'memo' => '俱乐部抽成(含尾差兜底)：订单' . $order->order_no,
                ]);
            }

            // 7) 入账：平台抽佣
            if ($platformCommission > 0) {
                $this->addPlatformIncome($platformCommission, [
                    'type' => 'order_commission',
                    'source_id' => $order->id,
                    'source_no' => $order->order_no,
                    'memo' => '玩法专区订单抽成：订单' . $order->order_no,
                ]);
            }

            // 8) 入账：陪玩各自分账
            foreach ($accompanyAmounts as $uid => $amount) {
                $accompanyUser = User::where('id', $uid)->lock(true)->find();
                if ($accompanyUser && $amount > 0) {
                    $this->addUserIncome($accompanyUser, (float)$amount, [
                        'type' => 'income',
                        'source_type' => 'order',
                        'order_id' => $order->id,
                        'order_type' => $order->order_type,
                        'memo' => '玩法专区订单分成：订单' . $order->order_no,
                    ]);
                }
            }

            // 9) 更新订单平台抽佣字段
            $order->platform_commission = $platformCommission;
            $order->save();

            $this->grantOrderScore($order, $payAmount);
            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('玩法专区订单结算失败：' . $e->getMessage(), [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * 玩法专区售后首次结算：基数为服务扣除金额（订单总金额-退还金额），分成规则与正常结单一致
     * @param AccompanyOrder $order 已锁订单（调用方需将 order_status 置为 completed 并保存后再调用 settleGameZoneOrderWithParticipants，或由此方法统一写入）
     * @param array $participants [['accompany_user_id'=>int,'ratio'=>float],...]
     * @param float $serviceDeductAmount 有效结算金额
     * @throws Throwable
     */
    public function settleGameZoneAfterSaleFirstTime(AccompanyOrder $order, array $participants, float $serviceDeductAmount): void
    {
        if ($serviceDeductAmount <= 0 || empty($participants)) {
            return;
        }
        $now = time();
        $order->order_status = 'completed';
        if (empty($order->complete_time)) {
            $order->complete_time = $now;
        }
        if (empty($order->end_time)) {
            $order->end_time = $now;
        }
        $order->save();
        $this->settleGameZoneOrderWithParticipants($order, $participants, $serviceDeductAmount);
    }

    /**
     * 售后处理后按扣除金额冲正分账：原已按订单实付分账，现冲正退款部分，使实际分账基数=服务扣除金额
     * @param AccompanyOrder $order 订单（已锁）
     * @param float $refundAmount 本次退款金额
     * @param float $serviceDeductAmount 服务扣除金额（未退部分）
     * @param int $afterSaleId 售后单ID（0=不写售后关联）
     * @param string $afterSaleHandlerType 处理方:club=俱乐部,platform=平台
     * @throws Throwable
     */
    public function adjustSettlementForAfterSale(AccompanyOrder $order, float $refundAmount, float $serviceDeductAmount, int $afterSaleId = 0, string $afterSaleHandlerType = ''): void
    {
        $payAmount = (float)$order->pay_amount;
        if ($payAmount <= 0 || $refundAmount <= 0) {
            return;
        }
        $reverseRatio = (float)bcdiv((string)$refundAmount, (string)$payAmount, 6);
        $afterSaleExtra = $afterSaleId > 0 ? ['after_sale_id' => $afterSaleId, 'after_sale_handler_type' => $afterSaleHandlerType] : [];
        $memoReverse = $afterSaleHandlerType === 'club' ? '俱乐部售后（退款）：订单' . $order->order_no : '平台售后（退款）：订单' . $order->order_no;

        // 1. 冲正分销佣金（上级用户），排除回滚记录避免平台二次处理时重复冲正
        $distLogs = IncomeLog::where('order_id', $order->id)->where('source_type', 'distribution')->where('is_rollback', 0)->select();
        foreach ($distLogs as $log) {
            $reverseAmt = (float)bcmul((string)$log->amount, (string)$reverseRatio, 2);
            if ($reverseAmt > 0) {
                $parentUser = User::where('id', $log->user_id)->lock(true)->find();
                if ($parentUser) {
                    $this->addUserIncome($parentUser, -$reverseAmt, array_merge([
                        'type' => 'income',
                        'source_type' => 'distribution',
                        'order_id' => $order->id,
                        'order_type' => $order->order_type ?? 'accompany',
                        'distribution_user_id' => $log->distribution_user_id ?? 0,
                        'memo' => $memoReverse,
                    ], $afterSaleExtra));
                }
            }
        }

        // 2. 冲正俱乐部抽成，排除回滚记录避免平台二次处理时重复冲正
        if ($order->merchant_id > 0) {
            $clubLogs = MerchantMoneyLog::where('merchant_id', $order->merchant_id)
                ->where('type', 'order_commission')
                ->where('memo', 'like', '%' . $order->order_no . '%')
                ->where('is_rollback', 0)
                ->select();
            $clubReverseTotal = 0.00;
            foreach ($clubLogs as $log) {
                $clubReverseTotal = bcadd((string)$clubReverseTotal, (string)bcmul((string)$log->money, (string)$reverseRatio, 2), 2);
            }
            $clubReverseTotal = (float)$clubReverseTotal;
            if ($clubReverseTotal > 0) {
                $club = Club::where('id', $order->merchant_id)->lock(true)->find();
                if ($club) {
                    $this->addMerchantIncome($club, -$clubReverseTotal, array_merge([
                        'type' => 'order_commission',
                        'order_id' => $order->id,
                        'memo' => $memoReverse,
                    ], $afterSaleExtra));
                }
            }
        }

        // 3. 冲正平台抽成，排除回滚记录避免平台二次处理时重复冲正
        $platformLogs = PlatformIncomeLog::where('source_id', $order->id)->where('type', 'order_commission')->where('is_rollback', 0)->select();
        $platformReverseTotal = 0.00;
        foreach ($platformLogs as $log) {
            $platformReverseTotal = bcadd((string)$platformReverseTotal, (string)bcmul((string)$log->amount, (string)$reverseRatio, 2), 2);
        }
        $platformReverseTotal = (float)$platformReverseTotal;
        if ($platformReverseTotal > 0) {
            $this->addPlatformIncome(-$platformReverseTotal, array_merge([
                'type' => 'order_commission',
                'source_id' => $order->id,
                'source_no' => $order->order_no,
                'memo' => $memoReverse,
            ], $afterSaleExtra));
        }

        // 4. 冲正陪玩/参与人收益（陪玩单一条，玩法专区可能多条），排除回滚记录避免平台二次处理时重复冲正
        $orderLogs = IncomeLog::where('order_id', $order->id)->where('source_type', 'order')->where('is_rollback', 0)->select();
        foreach ($orderLogs as $log) {
            $reverseAmt = (float)bcmul((string)$log->amount, (string)$reverseRatio, 2);
            if ($reverseAmt > 0) {
                $u = User::where('id', $log->user_id)->lock(true)->find();
                if ($u) {
                    $this->addUserIncome($u, -$reverseAmt, array_merge([
                        'type' => 'income',
                        'source_type' => 'order',
                        'order_id' => $order->id,
                        'order_type' => $order->order_type ?? 'accompany',
                        'memo' => $memoReverse,
                    ], $afterSaleExtra));
                }
            }
        }

        // 5. 更新订单上的收益字段为“按扣除金额”后的值
        $keepRatio = (float)bcdiv((string)$serviceDeductAmount, (string)$payAmount, 6);
        $order->platform_commission = (float)bcmul((string)($order->platform_commission ?? 0), (string)$keepRatio, 2);
        if (($order->order_type ?? '') === 'game_zone') {
            // 玩法专区 merchant_income 不单独存
        } else {
            $order->merchant_income = (float)bcmul((string)($order->merchant_income ?? 0), (string)$keepRatio, 2);
        }
        $order->save();
    }

    /**
     * 回滚售后分账（平台二次处理前调用：把商家处理时做的冲正加回各方，恢复为未冲正状态）
     * @param AccompanyOrder $order 订单（已锁）
     * @param float $previousRefundAmount 当时冲正使用的退款金额
     * @param float $previousServiceDeductAmount 当时冲正使用的服务扣除金额
     * @throws Throwable
     */
    public function reverseSettlementAdjustment(AccompanyOrder $order, float $previousRefundAmount, float $previousServiceDeductAmount): void
    {
        $payAmount = (float)$order->pay_amount;
        if ($payAmount <= 0 || $previousRefundAmount <= 0 || $previousServiceDeductAmount <= 0) {
            return;
        }
        $R = (float)bcdiv((string)$previousRefundAmount, (string)$payAmount, 6);
        $oneMinusR = (float)bcsub('1', (string)$R, 6);
        if ($oneMinusR <= 0) {
            return;
        }

        // 1. 分销：该订单下该用户流水净额之和，加回 = 净额 * R / (1-R)
        $distLogs = IncomeLog::where('order_id', $order->id)->where('source_type', 'distribution')->select();
        $distByUser = [];
        foreach ($distLogs as $log) {
            $uid = (int)$log->user_id;
            $distByUser[$uid] = [
                'net' => ($distByUser[$uid]['net'] ?? 0) + (float)$log->amount,
                'distribution_user_id' => $log->distribution_user_id ?? 0,
            ];
        }
        foreach ($distByUser as $uid => $info) {
            $currentNet = (float)$info['net'];
            $addBack = (float)bcdiv((string)bcmul((string)$currentNet, (string)$R, 6), (string)$oneMinusR, 2);
            if ($addBack > 0) {
                $parentUser = User::where('id', $uid)->lock(true)->find();
                if ($parentUser) {
                    $this->addUserIncome($parentUser, $addBack, [
                        'type' => 'income',
                        'source_type' => 'distribution',
                        'order_id' => $order->id,
                        'order_type' => $order->order_type ?? 'accompany',
                        'distribution_user_id' => $info['distribution_user_id'],
                        'memo' => '售后平台二次处理-回滚冲正：订单' . $order->order_no,
                    ]);
                }
            }
        }

        // 2. 俱乐部：该订单相关流水净额之和，加回
        if ($order->merchant_id > 0) {
            $clubLogs = MerchantMoneyLog::where('merchant_id', $order->merchant_id)
                ->where('type', 'order_commission')
                ->where('memo', 'like', '%' . $order->order_no . '%')
                ->select();
            $clubNet = 0.00;
            foreach ($clubLogs as $log) {
                $clubNet = bcadd((string)$clubNet, (string)$log->money, 2);
            }
            $clubNet = (float)$clubNet;
            $clubAddBack = (float)bcdiv((string)bcmul((string)$clubNet, (string)$R, 6), (string)$oneMinusR, 2);
            if ($clubAddBack > 0) {
                $club = Club::where('id', $order->merchant_id)->lock(true)->find();
                if ($club) {
                    $this->addMerchantIncome($club, $clubAddBack, [
                        'type' => 'order_commission',
                        'order_id' => $order->id,
                        'memo' => '售后平台二次处理-回滚冲正：订单' . $order->order_no,
                    ]);
                }
            }
        }

        // 3. 平台：该订单流水净额之和，加回
        $platformLogs = PlatformIncomeLog::where('source_id', $order->id)->where('type', 'order_commission')->select();
        $platformNet = 0.00;
        foreach ($platformLogs as $log) {
            $platformNet = bcadd((string)$platformNet, (string)$log->amount, 2);
        }
        $platformNet = (float)$platformNet;
        $platformAddBack = (float)bcdiv((string)bcmul((string)$platformNet, (string)$R, 6), (string)$oneMinusR, 2);
        if ($platformAddBack > 0) {
            $this->addPlatformIncome($platformAddBack, [
                'type' => 'order_commission',
                'source_id' => $order->id,
                'source_no' => $order->order_no,
                'memo' => '售后平台二次处理-回滚冲正：订单' . $order->order_no,
            ]);
        }

        // 4. 陪玩/参与人：按用户汇总净额后加回
        $orderLogs = IncomeLog::where('order_id', $order->id)->where('source_type', 'order')->select();
        $orderByUser = [];
        foreach ($orderLogs as $log) {
            $uid = (int)$log->user_id;
            $orderByUser[$uid] = ($orderByUser[$uid] ?? 0) + (float)$log->amount;
        }
        foreach ($orderByUser as $uid => $currentNet) {
            $addBack = (float)bcdiv((string)bcmul((string)$currentNet, (string)$R, 6), (string)$oneMinusR, 2);
            if ($addBack > 0) {
                $u = User::where('id', $uid)->lock(true)->find();
                if ($u) {
                    $this->addUserIncome($u, $addBack, [
                        'type' => 'income',
                        'source_type' => 'order',
                        'order_id' => $order->id,
                        'order_type' => $order->order_type ?? 'accompany',
                        'memo' => '售后平台二次处理-回滚冲正：订单' . $order->order_no,
                    ]);
                }
            }
        }

        // 5. 恢复订单收益字段为冲正前的值（当前值 / (1-R) = 原值）
        $order->platform_commission = (float)bcmul((string)($order->platform_commission ?? 0), (string)bcdiv((string)$payAmount, (string)$previousServiceDeductAmount, 6), 2);
        if (($order->order_type ?? '') === 'game_zone') {
            // 玩法专区 merchant_income 不单独存
        } else {
            $order->merchant_income = (float)bcmul((string)($order->merchant_income ?? 0), (string)bcdiv((string)$payAmount, (string)$previousServiceDeductAmount, 6), 2);
        }
        $order->save();
    }

    /**
     * 按俱乐部处理产生的流水精确回滚（平台二次处理时调用：先回滚俱乐部冲正与退钻，再按平台金额重新冲正）
     * @param AccompanyOrder $order 订单（已锁）
     * @param int $afterSaleId 售后单ID
     * @throws Throwable
     */
    public function rollbackClubAfterSaleLogs(AccompanyOrder $order, int $afterSaleId): void
    {
        if ($afterSaleId <= 0) {
            return;
        }
        $rollbackExtra = ['after_sale_id' => $afterSaleId, 'after_sale_handler_type' => 'platform', 'is_rollback' => 1];

        // 1. 回滚用户收益流水（俱乐部冲正产生的负向流水，回滚=加回）
        $incomeLogs = IncomeLog::where('after_sale_id', $afterSaleId)->where('after_sale_handler_type', 'club')->select();
        foreach ($incomeLogs as $log) {
            $amount = (float)$log->amount;
            if ($amount == 0) {
                continue;
            }
            $reverseAmount = -$amount;
            $user = User::where('id', $log->user_id)->lock(true)->find();
            if (!$user) {
                continue;
            }
            $extra = array_merge([
                'type' => $log->type ?? 'income',
                'source_type' => $log->source_type ?? 'order',
                'order_id' => $order->id,
                'order_type' => $order->order_type ?? 'accompany',
                'distribution_user_id' => $log->distribution_user_id ?? 0,
                'memo' => '平台二次处理-回滚俱乐部冲正：订单' . $order->order_no,
            ], $rollbackExtra);
            $this->addUserIncome($user, $reverseAmount, $extra);
        }

        // 2. 回滚俱乐部/商家流水
        $merchantLogs = MerchantMoneyLog::where('after_sale_id', $afterSaleId)->where('after_sale_handler_type', 'club')->select();
        foreach ($merchantLogs as $log) {
            $amount = (float)$log->money;
            if ($amount == 0) {
                continue;
            }
            $club = Club::where('id', $log->merchant_id)->lock(true)->find();
            if (!$club) {
                continue;
            }
            $this->addMerchantIncome($club, -$amount, array_merge([
                'type' => $log->type ?? 'order_commission',
                'order_id' => $order->id,
                'memo' => '平台二次处理-回滚俱乐部冲正：订单' . $order->order_no,
            ], $rollbackExtra));
        }

        // 3. 回滚平台收益流水
        $platformLogs = PlatformIncomeLog::where('after_sale_id', $afterSaleId)->where('after_sale_handler_type', 'club')->select();
        foreach ($platformLogs as $log) {
            $amount = (float)$log->amount;
            if ($amount == 0) {
                continue;
            }
            $this->addPlatformIncome(-$amount, array_merge([
                'type' => $log->type ?? 'order_commission',
                'source_id' => $order->id,
                'source_no' => $order->order_no,
                'memo' => '平台二次处理-回滚俱乐部冲正：订单' . $order->order_no,
            ], $rollbackExtra));
        }

        // 4. 回滚钻石退款（俱乐部退钻流水为正数，回滚=扣回用户钻石）
        $diamondLogs = UserMoneyLog::where('after_sale_id', $afterSaleId)->where('after_sale_handler_type', 'club')->where('money', '>', 0)->select();
        foreach ($diamondLogs as $log) {
            $refundAmount = (float)$log->money;
            if ($refundAmount <= 0) {
                continue;
            }
            UserMoneyLog::create([
                'user_id' => $log->user_id,
                'money' => -$refundAmount,
                'memo' => '平台二次处理-回滚俱乐部退钻：订单' . $order->order_no,
                'after_sale_id' => $afterSaleId,
                'after_sale_handler_type' => 'platform',
                'is_rollback' => 1,
            ]);
        }
    }

    /**
     * 平台二次处理：按俱乐部冲正流水抵消回滚并写一条「平台售后（订单收益）」正流水，客户只看到一条平台收益记录
     * @param AccompanyOrder $order 订单（已锁）
     * @param float $serviceDeductAmount 服务扣除金额（未退部分）
     * @param int $afterSaleId 售后单ID
     * @throws Throwable
     */
    public function settlePlatformAfterSaleSecondTime(AccompanyOrder $order, float $serviceDeductAmount, int $afterSaleId): void
    {
        $payAmount = (float)$order->pay_amount;
        if ($payAmount <= 0 || $afterSaleId <= 0) {
            return;
        }
        $keepRatio = (float)bcdiv((string)$serviceDeductAmount, (string)$payAmount, 6);
        $platformExtra = ['after_sale_id' => $afterSaleId, 'after_sale_handler_type' => 'platform'];
        $memoKeep = '平台售后（订单收益）：订单' . $order->order_no;

        // 1. 用户收益：按俱乐部冲正流水，先抵销回滚（隐藏），再写保留金额（可见）
        $incomeLogs = IncomeLog::where('after_sale_id', $afterSaleId)->where('after_sale_handler_type', 'club')->select();
        foreach ($incomeLogs as $log) {
            $absAmt = (float)abs($log->amount);
            if ($absAmt <= 0) {
                continue;
            }
            $keepAmt = (float)bcmul((string)$absAmt, (string)$keepRatio, 2);
            $user = User::where('id', $log->user_id)->lock(true)->find();
            if (!$user) {
                continue;
            }
            $this->addUserIncome($user, -$absAmt, array_merge([
                'type' => $log->type ?? 'income',
                'source_type' => $log->source_type ?? 'order',
                'order_id' => $order->id,
                'order_type' => $order->order_type ?? 'accompany',
                'distribution_user_id' => $log->distribution_user_id ?? 0,
                'memo' => '平台二次处理-回滚俱乐部冲正：订单' . $order->order_no,
            ], ['is_rollback' => 1]));
            if ($keepAmt > 0) {
                $this->addUserIncome($user, $keepAmt, array_merge([
                    'type' => $log->type ?? 'income',
                    'source_type' => $log->source_type ?? 'order',
                    'order_id' => $order->id,
                    'order_type' => $order->order_type ?? 'accompany',
                    'distribution_user_id' => $log->distribution_user_id ?? 0,
                    'memo' => $memoKeep,
                ], $platformExtra));
            }
        }

        // 2. 俱乐部/商家流水
        $merchantLogs = MerchantMoneyLog::where('after_sale_id', $afterSaleId)->where('after_sale_handler_type', 'club')->select();
        foreach ($merchantLogs as $log) {
            $absAmt = (float)abs($log->money);
            if ($absAmt <= 0) {
                continue;
            }
            $keepAmt = (float)bcmul((string)$absAmt, (string)$keepRatio, 2);
            $club = Club::where('id', $log->merchant_id)->lock(true)->find();
            if (!$club) {
                continue;
            }
            $this->addMerchantIncome($club, -$absAmt, array_merge([
                'type' => $log->type ?? 'order_commission',
                'order_id' => $order->id,
                'memo' => '平台二次处理-回滚俱乐部冲正：订单' . $order->order_no,
            ], ['is_rollback' => 1]));
            if ($keepAmt > 0) {
                $this->addMerchantIncome($club, $keepAmt, array_merge([
                    'type' => $log->type ?? 'order_commission',
                    'order_id' => $order->id,
                    'memo' => $memoKeep,
                ], $platformExtra));
            }
        }

        // 3. 平台收益流水
        $platformLogs = PlatformIncomeLog::where('after_sale_id', $afterSaleId)->where('after_sale_handler_type', 'club')->select();
        foreach ($platformLogs as $log) {
            $absAmt = (float)abs($log->amount);
            if ($absAmt <= 0) {
                continue;
            }
            $keepAmt = (float)bcmul((string)$absAmt, (string)$keepRatio, 2);
            $this->addPlatformIncome(-$absAmt, array_merge([
                'type' => $log->type ?? 'order_commission',
                'source_id' => $order->id,
                'source_no' => $order->order_no,
                'memo' => '平台二次处理-回滚俱乐部冲正：订单' . $order->order_no,
            ], ['is_rollback' => 1]));
            if ($keepAmt > 0) {
                $this->addPlatformIncome($keepAmt, array_merge([
                    'type' => $log->type ?? 'order_commission',
                    'source_id' => $order->id,
                    'source_no' => $order->order_no,
                    'memo' => $memoKeep,
                ], $platformExtra));
            }
        }

        // 4. 更新订单收益字段
        $order->platform_commission = (float)bcmul((string)($order->platform_commission ?? 0), (string)$keepRatio, 2);
        if (($order->order_type ?? '') !== 'game_zone') {
            $order->merchant_income = (float)bcmul((string)($order->merchant_income ?? 0), (string)$keepRatio, 2);
        }
        $order->save();
    }

    /**
     * 计算上级分销佣金
     * @param User $user 下单用户对象
     * @param float $payAmount 实付金额
     * @return float
     */
    private function calculateDistributionCommission(User $user, float $payAmount): float
    {
        if ($user->parent_id <= 0) {
            return 0.00;
        }

        // 获取分销比例
        $distributionRate = (float)get_sys_config('distribution_rate', 0.10);
        if ($distributionRate <= 0) {
            return 0.00;
        }

        // 计算分销佣金
        $commission = bcmul((string)$payAmount, (string)$distributionRate, 2);
        
        return (float)$commission;
    }

    /**
     * 计算俱乐部抽成
     * @param Accompany $accompany 陪玩对象
     * @param float $payAmount 实付金额
     * @return float
     */
    private function calculateClubCommission(Accompany $accompany, float $payAmount): float
    {
        // 获取陪玩用户
        $accompanyUser = User::where('id', $accompany->user_id)->find();
        if (!$accompanyUser) {
            return 0.00;
        }

        // 检查陪玩是否有俱乐部
        $clubId = $accompanyUser->club_id;
        if ($clubId <= 0) {
            return 0.00;
        }

        // 检查陪玩是否在俱乐部中（通过ba_accompany_club表）
        $clubMember = Db::name('accompany_club')
            ->where('user_id', $accompany->user_id)
            ->where('merchant_id', $clubId)
            ->where('member_status', 'active')
            ->find();
        
        if (!$clubMember) {
            return 0.00;
        }

        // 获取俱乐部信息
        $club = Club::where('id', $clubId)->find();
        if (!$club) {
            return 0.00;
        }

        // 获取陪玩订单抽成比例：俱乐部陪玩订单抽成，空则使用平台默认（陪玩订单）
        $commissionRate = null;
        if ($club->accompany_commission_rate !== null && $club->accompany_commission_rate !== '') {
            $commissionRate = (float)$club->accompany_commission_rate;
        } else {
            $commissionRate = (float)get_sys_config('platform_accompany_club_commission_rate', 0.10);
        }

        if ($commissionRate <= 0) {
            return 0.00;
        }

        // 计算俱乐部抽成
        $commission = bcmul((string)$payAmount, (string)$commissionRate, 2);
        
        return (float)$commission;
    }

    /**
     * 记录收益
     * @param AccompanyOrder $order 订单对象
     * @param User $user 下单用户对象
     * @param Accompany $accompany 陪玩对象
     * @param float $distributionCommission 分销佣金
     * @param float $clubCommission 俱乐部抽成
     * @param float $accompanyIncome 陪玩收益
     * @throws Throwable
     */
    private function recordCommissions(AccompanyOrder $order, User $user, Accompany $accompany, float $distributionCommission, float $clubCommission, float $accompanyIncome): void
    {
        // 1. 记录上级分销佣金
        if ($distributionCommission > 0 && $user->parent_id > 0) {
            $parentUser = User::where('id', $user->parent_id)->lock(true)->find();
            if ($parentUser) {
                $commissionRate = get_sys_config('distribution_rate', 0.10);
                $incomeLog = $this->addUserIncome($parentUser, $distributionCommission, [
                    'type' => 'income',
                    'source_type' => 'distribution',
                    'order_id' => $order->id,
                    'order_type' => $order->order_type ?? 'accompany',
                    'distribution_user_id' => $user->id,
                    'commission_rate' => $commissionRate,
                    'memo' => '分销佣金：订单' . $order->order_no,
                ]);
                
                // 更新邀请统计（传入收益记录ID，用于检查是否是首次下单）
                if ($incomeLog) {
                    $this->updateInviteStats($parentUser->id, $user->id, $distributionCommission, $incomeLog->id);
                }
            }
        }
        
        // 2. 记录俱乐部抽成
        if ($clubCommission > 0) {
            $accompanyUser = User::where('id', $accompany->user_id)->find();
            if ($accompanyUser && $accompanyUser->club_id > 0) {
                $club = Club::where('id', $accompanyUser->club_id)->lock(true)->find();
                if ($club) {
                    $this->addMerchantIncome($club, $clubCommission, [
                        'type' => 'order_commission',
                        'order_id' => $order->id,
                        'memo' => '俱乐部抽成：订单' . $order->order_no,
                    ]);
                }
            }
        }
        
        // 3. 记录陪玩收益
        if ($accompanyIncome > 0) {
            $accompanyUser = User::where('id', $accompany->user_id)->lock(true)->find();
            if ($accompanyUser) {
                $this->addUserIncome($accompanyUser, $accompanyIncome, [
                    'type' => 'income',
                    'source_type' => 'order',
                    'order_id' => $order->id,
                    'order_type' => $order->order_type ?? 'accompany',
                    'memo' => '订单收益：订单' . $order->order_no,
                ]);
            }
        }
    }

    /**
     * 增加商家收益
     * @param Club $merchant 商家对象（已使用行锁）
     * @param float $amount 收益金额
     * @param array $extraData 额外数据
     * @return MerchantMoneyLog
     */
    private function addMerchantIncome(Club $merchant, float $amount, array $extraData = []): MerchantMoneyLog
    {
        $beforeMoney = (float)$merchant->money;
        $afterMoney = bcadd((string)$beforeMoney, (string)$amount, 2);

        // 更新商家余额和累计收益
        $merchant->money = $afterMoney;
        if ($amount > 0) {
            $merchant->total_money = bcadd((string)$merchant->total_money, (string)$amount, 2);
        } elseif ($amount < 0) {
            $merchant->total_money = bcsub((string)$merchant->total_money, (string)abs($amount), 2);
        }
        $merchant->save();

        // 记录资金变动日志
        return MerchantMoneyLog::create(array_merge([
            'merchant_id' => $merchant->id,
            'money' => $amount,
            'before' => $beforeMoney,
            'after' => $afterMoney,
            'type' => $extraData['type'] ?? 'order_commission',
            'memo' => $extraData['memo'] ?? '',
        ], $extraData));
    }

    /**
     * 增加平台收益
     * @param float $amount 收益金额
     * @param array $extraData 额外数据
     * @return PlatformIncomeLog
     */
    private function addPlatformIncome(float $amount, array $extraData = []): PlatformIncomeLog
    {
        // 简单起见，这里只记录增加的记录，不做总余额的实时累加（如果需要平台总账户，可以另建配置或表）
        // 这里模拟一个平台账户的累加，假设平台账户ID为0或其他标识，或者只记录流水
        // 实际上，平台收益通常是分散的，这里只记录日志
        
        return PlatformIncomeLog::create(array_merge([
            'amount' => $amount,
            'before' => 0, // 暂不维护平台总余额字段，仅记录流水
            'after' => 0,
            'type' => $extraData['type'] ?? 'order_commission',
            'memo' => $extraData['memo'] ?? '',
        ], $extraData));
    }

    /**
     * 增加用户收益（封装公共方法，避免重复代码）
     * @param User $user 用户对象（已使用行锁）
     * @param float $amount 收益金额
     * @param array $extraData 额外数据（用于IncomeLog）
     * @return IncomeLog|null
     * @throws Throwable
     */
    private function addUserIncome(User $user, float $amount, array $extraData = []): ?IncomeLog
    {
        $beforeAmount = (float)$user->income_amount;
        $afterAmount = (float)bcadd((string)$beforeAmount, (string)$amount, 2);
        // 收益余额不允许为负数（例如二次售后冲正时，最多扣到 0）
        if ($afterAmount < 0) {
            $afterAmount = 0.00;
        }
        
        // 更新用户收益
        $user->income_amount = $afterAmount;
        $user->save();
        
        // 记录收益日志
        $logData = array_merge([
            'user_id' => $user->id,
            'amount' => $amount,
            'before' => $beforeAmount,
            'after' => (float)$afterAmount,
        ], $extraData);
        
        return IncomeLog::create($logData);
    }

    /**
     * 更新邀请统计
     * @param int $userId 用户ID
     * @param int $orderUserId 下单用户ID
     * @param float $commission 佣金金额
     * @param int $currentLogId 当前收益记录ID
     * @throws Throwable
     */
    private function updateInviteStats(int $userId, int $orderUserId, float $commission, int $currentLogId): void
    {
        // 使用行锁获取邀请记录（防止并发问题）
        $invite = UserInvite::where('user_id', $userId)->lock(true)->find();
        if ($invite) {
            // 检查是否是首次下单（通过检查该用户是否有其他订单记录）
            $hasOtherOrder = IncomeLog::where('user_id', $userId)
                ->where('source_type', 'distribution')
                ->where('distribution_user_id', $orderUserId)
                ->where('id', '<>', $currentLogId) // 排除当前订单
                ->find();
            
            // 如果是首次下单，增加邀请人数
            if (!$hasOtherOrder) {
                $invite->invite_count = $invite->invite_count + 1;
            }
            
            // 更新累计佣金
            $invite->total_commission = bcadd((string)$invite->total_commission, (string)$commission, 2);
            $invite->save();
        }
    }

    /**
     * 发放订单积分
     * @param AccompanyOrder $order 订单对象
     * @param float $payAmount 实付金额
     * @throws Throwable
     */
    private function grantOrderScore(AccompanyOrder $order, float $payAmount): void
    {
        // 获取积分比例
        $scoreRate = (float)get_sys_config('order_score_rate', 0.10);
        if ($scoreRate <= 0) {
            return;
        }

        // 计算积分（向下取整）
        $score = floor(bcmul((string)$payAmount, (string)$scoreRate, 2));
        if ($score <= 0) {
            return;
        }

        // 使用UserScoreLog记录积分变动（会自动更新用户积分，使用行锁）
        UserScoreLog::create([
            'user_id' => $order->user_id,
            'score' => $score,
            'memo' => '订单积分奖励：' . $order->order_no,
        ]);
    }

    /**
     * 获取分销收益记录列表
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页数量
     * @return array
     */
    public function getCommissionLogList(int $userId, int $page = 1, int $limit = 10): array
    {
        if ($userId <= 0) {
            return ['list' => [], 'total' => 0];
        }

        try {
            $list = IncomeLog::where('user_id', $userId)
                ->where('source_type', 'distribution')
                ->where('is_rollback', 0)
                ->order('create_time', 'desc')
                ->paginate([
                    'list_rows' => $limit,
                    'page' => $page,
                ]);

            return [
                'list' => $list->items(),
                'total' => $list->total(),
            ];
        } catch (Throwable $e) {
            Log::error('获取分销收益记录失败：' . $e->getMessage(), [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            return ['list' => [], 'total' => 0];
        }
    }
}
