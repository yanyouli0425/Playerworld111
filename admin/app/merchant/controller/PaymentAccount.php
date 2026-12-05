<?php

namespace app\merchant\controller;

use Throwable;
use app\merchant\controller\Backend;
use app\merchant\service\PaymentAccountService;

class PaymentAccount extends Backend
{
    protected PaymentAccountService $paymentAccountService;

    public function initialize(): void
    {
        parent::initialize();
        $this->paymentAccountService = new PaymentAccountService();
    }

    /**
     * 获取收款账户列表
     * @return void
     */
    public function index(): void
    {
        $merchantId = $this->auth->id;

        try {
            $list = $this->paymentAccountService->getMyPaymentAccountList($merchantId);
        } catch (Throwable $e) {
            $this->error('获取收款账户列表失败');
        }

        $this->success('', ['list' => $list]);
    }

    /**
     * 添加收款账户
     * @return void
     */
    public function add(): void
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }

        $merchantId = $this->auth->id;
        $data = $this->request->only(['type', 'account', 'real_name', 'mobile', 'bank_name', 'bank_account', 'qr_code', 'is_default'], 'post');

        try {
            $account = $this->paymentAccountService->addPaymentAccount($merchantId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('添加成功', ['account' => $account]);
    }

    /**
     * 编辑收款账户
     * @return void
     */
    public function edit(): void
    {
        $merchantId = $this->auth->id;
        $id = (int)$this->request->param('id', 0);

        if ($id <= 0) {
            $this->error('参数错误');
        }

        // 获取要编辑的账户
        $account = $this->paymentAccountService->getPaymentAccountById($merchantId, $id);
        if (!$account) {
            $this->error('收款账户不存在');
        }

        // POST 请求：提交编辑数据
        if ($this->request->isPost()) {
            $data = $this->request->only(['type', 'account', 'real_name', 'mobile', 'bank_name', 'bank_account', 'qr_code', 'is_default', 'status'], 'post');

            try {
                $account = $this->paymentAccountService->editPaymentAccount($merchantId, $id, $data);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
            }

            $this->success('编辑成功', ['account' => $account]);
            return;
        }

        // GET 请求：返回编辑数据
        $this->success('', ['row' => $account]);
    }

    /**
     * 删除收款账户
     * @return void
     */
    public function del(): void
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }

        $merchantId = $this->auth->id;
        $id = (int)$this->request->param('id', 0);

        try {
            $this->paymentAccountService->deletePaymentAccount($merchantId, $id);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('删除成功');
    }
}
