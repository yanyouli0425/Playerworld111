<?php

namespace app\merchant\controller;

use Throwable;
use think\facade\Log;
use app\merchant\controller\Backend;
use app\merchant\service\WithdrawService;

class Withdraw extends Backend
{
    /**
     * 无需鉴权的方法
     * @var array
     */
    protected array $noNeedPermission = ['getAvailableAmount', 'calculateFee'];

    protected WithdrawService $withdrawService;

    public function initialize(): void
    {
        parent::initialize();
        $this->withdrawService = new WithdrawService();
    }

    /**
     * 获取提现列表
     * @return void
     */
    public function index(): void
    {
        $merchantId = $this->auth->id;
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);

        try {
            $result = $this->withdrawService->getWithdrawList($merchantId, $page, $limit);
        } catch (Throwable $e) {
            $this->error('获取提现列表失败');
        }

        $this->success('', $result);
    }

    /**
     * 申请提现
     * @return void
     */
    public function apply(): void
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }

        $merchantId = $this->auth->id;
        $data = $this->request->only(['amount', 'payment_account_id', 'type'], 'post');

        try {
            $withdraw = $this->withdrawService->applyWithdraw($merchantId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('申请提现成功', [
            'withdraw_id' => $withdraw->id,
        ]);
    }

    /**
     * 获取可提现金额
     * @return void
     */
    public function getAvailableAmount(): void
    {
        $merchantId = $this->auth->id;
        $type = $this->request->param('type', 'money');

        try {
            $amount = $this->withdrawService->getAvailableAmount($merchantId, $type);
            $config = $this->withdrawService->getWithdrawConfig($merchantId, $type);
        } catch (Throwable $e) {
            $this->error('获取可提现金额失败：' . $e->getMessage());
        }

        $this->success('', [
            'available_amount' => $amount,
            'fee_rate' => $config['fee_rate'],
            'min_amount' => $config['min_amount'],
            'max_amount' => $config['max_amount'],
        ]);
    }

    /**
     * 计算手续费
     * @return void
     */
    public function calculateFee(): void
    {
        $merchantId = $this->auth->id;
        $amount = (float)$this->request->param('amount', 0);
        $type = $this->request->param('type', 'money');

        if ($amount <= 0) {
            $this->error('提现金额必须大于0');
        }

        try {
            $fee = $this->withdrawService->calculateFee($merchantId, $amount, $type);
            $actualAmount = bcsub((string)$amount, (string)$fee, 2);
        } catch (Throwable $e) {
            $this->error('计算手续费失败：' . $e->getMessage());
        }

        $this->success('', [
            'fee' => (float)$fee,
            'actual_amount' => (float)$actualAmount,
        ]);
    }
}
