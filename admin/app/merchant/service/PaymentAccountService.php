<?php

namespace app\merchant\service;

use app\merchant\model\PaymentAccount;
use think\facade\Db;
use think\facade\Log;
use Exception;
use Throwable;

/**
 * 商家端收款账户服务类
 */
class PaymentAccountService
{
    /**
     * 获取我的收款账户列表
     * @param int $merchantId 商家ID
     * @return array
     */
    public function getMyPaymentAccountList(int $merchantId): array
    {
        if ($merchantId <= 0) {
            return [];
        }

        try {
            $list = PaymentAccount::where('merchant_id', $merchantId)
                ->where('status', 'enable')
                ->order('is_default', 'desc')
                ->order('create_time', 'desc')
                ->select();

            return $list->toArray();
        } catch (Throwable $e) {
            Log::error('获取收款账户列表失败：' . $e->getMessage(), [
                'merchant_id' => $merchantId,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * 添加收款账户
     * @param int $merchantId 商家ID
     * @param array $data 账户数据
     * @return PaymentAccount
     * @throws Exception
     */
    public function addPaymentAccount(int $merchantId, array $data): PaymentAccount
    {
        if ($merchantId <= 0) {
            throw new Exception('商家ID不能为空');
        }

        // 验证类型
        if (!in_array($data['type'] ?? '', ['wechat', 'alipay', 'bank'])) {
            throw new Exception('账户类型错误');
        }

        // 如果是微信，手机号必填
        if ($data['type'] === 'wechat' && empty($data['mobile'])) {
            throw new Exception('微信账户手机号不能为空');
        }

        // 如果是银行卡，银行名称和银行卡号必填
        if ($data['type'] === 'bank') {
            if (empty($data['bank_name'])) {
                throw new Exception('银行名称不能为空');
            }
            if (empty($data['bank_account'])) {
                throw new Exception('银行卡号不能为空');
            }
        }

        Db::startTrans();
        try {
            // 如果设置为默认，先取消其他默认账户
            if (isset($data['is_default']) && $data['is_default'] == 1) {
                PaymentAccount::where('merchant_id', $merchantId)
                    ->where('is_default', 1)
                    ->update(['is_default' => 0]);
            }

            $account = PaymentAccount::create([
                'merchant_id' => $merchantId,
                'type' => $data['type'],
                'account' => $data['account'] ?? '',
                'real_name' => $data['real_name'] ?? '',
                'mobile' => $data['mobile'] ?? '',
                'bank_name' => $data['bank_name'] ?? '',
                'bank_account' => $data['bank_account'] ?? '',
                'qr_code' => $data['qr_code'] ?? '',
                'status' => 'enable',
                'is_default' => $data['is_default'] ?? 0,
            ]);

            Db::commit();
            return $account;
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('添加收款账户失败：' . $e->getMessage(), [
                'merchant_id' => $merchantId,
                'data' => $data,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * 根据ID获取收款账户
     * @param int $merchantId 商家ID
     * @param int $accountId 账户ID
     * @return PaymentAccount|null
     */
    public function getPaymentAccountById(int $merchantId, int $accountId): ?PaymentAccount
    {
        if ($merchantId <= 0 || $accountId <= 0) {
            return null;
        }

        try {
            $account = PaymentAccount::where('id', $accountId)
                ->where('merchant_id', $merchantId)
                ->find();

            return $account;
        } catch (Throwable $e) {
            Log::error('获取收款账户失败：' . $e->getMessage(), [
                'merchant_id' => $merchantId,
                'account_id' => $accountId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * 编辑收款账户
     * @param int $merchantId 商家ID
     * @param int $accountId 账户ID
     * @param array $data 账户数据
     * @return PaymentAccount
     * @throws Exception
     */
    public function editPaymentAccount(int $merchantId, int $accountId, array $data): PaymentAccount
    {
        if ($merchantId <= 0 || $accountId <= 0) {
            throw new Exception('参数错误');
        }

        $account = PaymentAccount::where('id', $accountId)
            ->where('merchant_id', $merchantId)
            ->find();

        if (!$account) {
            throw new Exception('收款账户不存在');
        }

        // 验证类型
        if (isset($data['type']) && !in_array($data['type'], ['wechat', 'alipay', 'bank'])) {
            throw new Exception('账户类型错误');
        }

        // 如果是微信，手机号必填
        if (isset($data['type']) && $data['type'] === 'wechat' && empty($data['mobile'])) {
            throw new Exception('微信账户手机号不能为空');
        }

        // 如果是银行卡，银行名称和银行卡号必填
        if (isset($data['type']) && $data['type'] === 'bank') {
            if (empty($data['bank_name'])) {
                throw new Exception('银行名称不能为空');
            }
            if (empty($data['bank_account'])) {
                throw new Exception('银行卡号不能为空');
            }
        }

        Db::startTrans();
        try {
            // 如果设置为默认，先取消其他默认账户
            if (isset($data['is_default']) && $data['is_default'] == 1) {
                PaymentAccount::where('merchant_id', $merchantId)
                    ->where('id', '<>', $accountId)
                    ->where('is_default', 1)
                    ->update(['is_default' => 0]);
            }

            $account->save($data);
            Db::commit();
            return $account;
        } catch (Throwable $e) {
            Db::rollback();
            Log::error('编辑收款账户失败：' . $e->getMessage(), [
                'merchant_id' => $merchantId,
                'account_id' => $accountId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * 删除收款账户
     * @param int $merchantId 商家ID
     * @param int $accountId 账户ID
     * @return bool
     * @throws Exception
     */
    public function deletePaymentAccount(int $merchantId, int $accountId): bool
    {
        if ($merchantId <= 0 || $accountId <= 0) {
            throw new Exception('参数错误');
        }

        $account = PaymentAccount::where('id', $accountId)
            ->where('merchant_id', $merchantId)
            ->find();

        if (!$account) {
            throw new Exception('收款账户不存在');
        }

        try {
            $account->delete();
            return true;
        } catch (Throwable $e) {
            Log::error('删除收款账户失败：' . $e->getMessage(), [
                'merchant_id' => $merchantId,
                'account_id' => $accountId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
