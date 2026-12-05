<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\IncomeService;
use app\common\service\AppleIapService;
use app\admin\model\user\IncomeLog;
use app\common\model\UserMoneyLog;
use app\common\model\UserScoreLog;
use think\facade\Cache;
use think\facade\Db;
use hg\apidoc\annotation as Apidoc;

/**
 * 用户收益管理控制器
 * @property IncomeService $incomeService
 */
#[Apidoc\Title("用户收益管理")]
class Income extends Frontend
{
    /**
     * 无需登录的方法列表
     * @var array
     */
    protected array $noNeedLogin = [];

    /**
     * 收益服务
     * @var IncomeService
     */
    protected IncomeService $incomeService;
    protected AppleIapService $appleIapService;

    /**
     * 初始化控制器
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();
        $this->incomeService = new IncomeService();
        $this->appleIapService = new AppleIapService();
    }

    /**
     * 获取我的收益记录列表
     * @return void
     */
    #[
        Apidoc\Title("获取我的收益记录列表"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/income/getIncomeLogList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Query(name:"type",type: "string",require: false,desc: "类型筛选:income=收入,withdraw=提现"),
        Apidoc\Returned(name:"list",type: "array",desc: "收益记录列表",children: [
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "type", "type" => "string", "desc" => "类型:income=收入,withdraw=提现"],
            ["name" => "amount", "type" => "float", "desc" => "金额(正数为收入,负数为支出)"],
            ["name" => "before", "type" => "float", "desc" => "变动前金额"],
            ["name" => "after", "type" => "float", "desc" => "变动后金额"],
            ["name" => "relation_id", "type" => "int", "desc" => "关联ID"],
            ["name" => "memo", "type" => "string", "desc" => "备注"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getIncomeLogList(): void
    {
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);
        $type = $this->request->param('type', '');
        $userId = $this->auth->id;

        try {
            $result = $this->incomeService->getMyIncomeLogList($userId, $page, $limit, $type);
        } catch (Throwable $e) {
            $this->error('获取收益记录列表失败');
        }
        $this->success('', $result);
    }

    /**
     * 获取我的收款账户列表
     * @return void
     */
    #[
        Apidoc\Title("获取我的收款账户列表"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/income/getPaymentAccountList"),
        Apidoc\Returned(name:"list",type: "array",desc: "收款账户列表",children: [
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "type", "type" => "string", "desc" => "类型:wechat=微信,alipay=支付宝,bank=银行卡"],
            ["name" => "account", "type" => "string", "desc" => "账号(微信/支付宝账号)"],
            ["name" => "real_name", "type" => "string", "desc" => "真实姓名"],
            ["name" => "mobile", "type" => "string", "desc" => "手机号(仅微信)"],
            ["name" => "bank_name", "type" => "string", "desc" => "银行名称(仅银行卡)"],
            ["name" => "bank_account", "type" => "string", "desc" => "银行卡号(仅银行卡)"],
            ["name" => "qr_code", "type" => "string", "desc" => "收款码URL"],
            ["name" => "status", "type" => "string", "desc" => "状态:enable=启用,disable=禁用"],
            ["name" => "is_default", "type" => "int", "desc" => "是否默认:0=否,1=是"],
        ]),
    ]
    public function getPaymentAccountList(): void
    {
        $userId = $this->auth->id;

        try {
            $list = $this->incomeService->getMyPaymentAccountList($userId);
        } catch (Throwable $e) {
            $this->error('获取收款账户列表失败');
        }
        $this->success('', ['list' => $list]);
    }

    /**
     * 添加收款账户
     * @return void
     */
    #[
        Apidoc\Title("添加收款账户"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/income/addPaymentAccount"),
        Apidoc\Param(name:"type",type: "string",require: true,desc: "类型:wechat=微信,alipay=支付宝,bank=银行卡"),
        Apidoc\Param(name:"account",type: "string",require: false,desc: "账号(微信/支付宝账号,type为wechat或alipay时必填)"),
        Apidoc\Param(name:"real_name",type: "string",require: true,desc: "真实姓名"),
        Apidoc\Param(name:"mobile",type: "string",require: false,desc: "手机号(仅微信必填)"),
        Apidoc\Param(name:"bank_name",type: "string",require: false,desc: "银行名称(type为bank时必填)"),
        Apidoc\Param(name:"bank_account",type: "string",require: false,desc: "银行卡号(type为bank时必填)"),
        Apidoc\Param(name:"qr_code",type: "string",require: false,desc: "收款码URL"),
        Apidoc\Param(name:"is_default",type: "int",require: false,desc: "是否默认:0=否,1=是",default:"0"),
        Apidoc\Returned(name:"id",type: "int",desc: "账户ID"),
    ]
    public function addPaymentAccount(): void
    {
        $userId = $this->auth->id;
        $data = $this->request->only([
            'type',
            'account',
            'real_name',
            'mobile',
            'bank_name',
            'bank_account',
            'qr_code',
            'is_default',
        ], 'post');

        try {
            $account = $this->incomeService->addPaymentAccount($userId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('添加成功', ['id' => $account->id]);
    }

    /**
     * 编辑收款账户
     * @return void
     */
    #[
        Apidoc\Title("编辑收款账户"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/income/editPaymentAccount"),
        Apidoc\Param(name:"account_id",type: "int",require: true,desc: "账户ID"),
        Apidoc\Param(name:"type",type: "string",require: false,desc: "类型:wechat=微信,alipay=支付宝,bank=银行卡"),
        Apidoc\Param(name:"account",type: "string",require: false,desc: "账号(微信/支付宝账号)"),
        Apidoc\Param(name:"real_name",type: "string",require: false,desc: "真实姓名"),
        Apidoc\Param(name:"mobile",type: "string",require: false,desc: "手机号(仅微信)"),
        Apidoc\Param(name:"bank_name",type: "string",require: false,desc: "银行名称(仅银行卡)"),
        Apidoc\Param(name:"bank_account",type: "string",require: false,desc: "银行卡号(仅银行卡)"),
        Apidoc\Param(name:"qr_code",type: "string",require: false,desc: "收款码URL"),
        Apidoc\Param(name:"status",type: "string",require: false,desc: "状态:enable=启用,disable=禁用"),
        Apidoc\Param(name:"is_default",type: "int",require: false,desc: "是否默认:0=否,1=是"),
        Apidoc\Returned(name:"success",type: "bool",desc: "是否成功"),
    ]
    public function editPaymentAccount(): void
    {
        $userId = $this->auth->id;
        $accountId = (int)$this->request->post('account_id', 0);
        $data = $this->request->only([
            'type',
            'account',
            'real_name',
            'mobile',
            'bank_name',
            'bank_account',
            'qr_code',
            'status',
            'is_default',
        ], 'post');

        if ($accountId <= 0) {
            $this->error('账户ID不能为空');
        }

        try {
            $this->incomeService->editPaymentAccount($userId, $accountId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('编辑成功');
    }

    /**
     * 删除收款账户
     * @return void
     */
    #[
        Apidoc\Title("删除收款账户"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/income/deletePaymentAccount"),
        Apidoc\Param(name:"account_id",type: "int",require: true,desc: "账户ID"),
        Apidoc\Returned(name:"success",type: "bool",desc: "是否成功"),
    ]
    public function deletePaymentAccount(): void
    {
        $userId = $this->auth->id;
        $accountId = (int)$this->request->post('account_id', 0);

        if ($accountId <= 0) {
            $this->error('账户ID不能为空');
        }

        try {
            $this->incomeService->deletePaymentAccount($userId, $accountId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('删除成功');
    }

    /**
     * 设置默认收款账户
     * @return void
     */
    #[
        Apidoc\Title("设置默认收款账户"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/income/setDefaultPaymentAccount"),
        Apidoc\Param(name:"account_id",type: "int",require: true,desc: "账户ID"),
        Apidoc\Returned(name:"success",type: "bool",desc: "是否成功"),
    ]
    public function setDefaultPaymentAccount(): void
    {
        $userId = $this->auth->id;
        $accountId = (int)$this->request->post('account_id', 0);

        if ($accountId <= 0) {
            $this->error('账户ID不能为空');
            return;
        }

        try {
            $this->incomeService->setDefaultPaymentAccount($userId, $accountId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('设置成功');
    }

    /**
     * 申请提现
     * @return void
     */
    #[
        Apidoc\Title("申请提现"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/income/applyWithdraw"),
        Apidoc\Param(name:"target_type",type: "string",require: false,desc: "目标类型:user=普通用户,accompany=陪玩,club=俱乐部",default:"user"),
        Apidoc\Param(name:"target_id",type: "int",require: false,desc: "目标ID(陪玩ID或俱乐部ID)",default:"0"),
        Apidoc\Param(name:"amount",type: "float",require: true,desc: "提现金额(元)"),
        Apidoc\Param(name:"payment_account_id",type: "int",require: true,desc: "收款账户ID"),
        Apidoc\Param(name:"trade_password",type: "string",require: true,desc: "交易密码(6位数字)"),
        Apidoc\Returned(name:"withdraw_id",type: "int",desc: "提现ID"),
        Apidoc\Returned(name:"withdraw_type",type: "string",desc: "提现类型:income=收益提现"),
        Apidoc\Returned(name:"target_type",type: "string",desc: "目标类型"),
        Apidoc\Returned(name:"target_id",type: "int",desc: "目标ID"),
        Apidoc\Returned(name:"amount",type: "float",desc: "提现金额"),
        Apidoc\Returned(name:"fee",type: "float",desc: "手续费"),
        Apidoc\Returned(name:"actual_amount",type: "float",desc: "实际到账金额"),
    ]
    public function applyWithdraw(): void
    {
        $userId = $this->auth->id;
        $data = $this->request->only([
            'target_type',
            'target_id',
            'amount',
            'payment_account_id',
            'trade_password',
        ], 'post');

        // 收益提现固定类型
        $data['withdraw_type'] = 'income';

        try {
            $withdraw = $this->incomeService->applyWithdraw($userId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('申请成功', [
            'withdraw_id' => $withdraw->id,
            'withdraw_type' => $withdraw->withdraw_type,
            'target_type' => $withdraw->target_type,
            'target_id' => $withdraw->target_id,
            'amount' => $withdraw->amount,
            'fee' => $withdraw->fee,
            'actual_amount' => $withdraw->actual_amount,
        ]);
    }

    /**
     * 获取我的提现列表
     * @return void
     */
    #[
        Apidoc\Title("获取我的提现列表"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/income/getWithdrawList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Returned(name:"list",type: "array",desc: "提现列表",children: [
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "withdraw_type", "type" => "string", "desc" => "提现类型:income=收益提现"],
            ["name" => "target_type", "type" => "string", "desc" => "目标类型:user=普通用户,accompany=陪玩,club=俱乐部"],
            ["name" => "target_id", "type" => "int", "desc" => "目标ID(陪玩ID或俱乐部ID)"],
            ["name" => "amount", "type" => "float", "desc" => "提现金额"],
            ["name" => "fee", "type" => "float", "desc" => "手续费"],
            ["name" => "actual_amount", "type" => "float", "desc" => "实际到账金额"],
            ["name" => "status", "type" => "string", "desc" => "状态:pending=待审核,pass=审核通过,reject=审核拒绝,paid=已打款"],
            ["name" => "audit_remark", "type" => "string", "desc" => "审核备注"],
            ["name" => "audit_time", "type" => "int", "desc" => "审核时间"],
            ["name" => "pay_time", "type" => "int", "desc" => "打款时间"],
            ["name" => "payment_account", "type" => "object", "desc" => "收款账户信息", "children" => [
                ["name" => "id", "type" => "int", "desc" => "账户ID"],
                ["name" => "type", "type" => "string", "desc" => "类型"],
                ["name" => "account", "type" => "string", "desc" => "账号"],
                ["name" => "real_name", "type" => "string", "desc" => "真实姓名"],
            ]],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getWithdrawList(): void
    {
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);
        $userId = $this->auth->id;

        try {
            $result = $this->incomeService->getMyWithdrawList($userId, $page, $limit);
            // 只返回收益提现记录
            if (isset($result['list']) && is_array($result['list'])) {
                $filteredList = [];
                foreach ($result['list'] as $item) {
                    if (isset($item->withdraw_type) && $item->withdraw_type === 'income') {
                        $filteredList[] = $item;
                    }
                }
                $result['list'] = $filteredList;
                $result['total'] = count($filteredList);
            }
        } catch (Throwable $e) {
            $this->error('获取提现列表失败');
        }
        $this->success('', $result);
    }

    /**
     * 获取提现详情
     * @return void
     */
    #[
        Apidoc\Title("获取提现详情"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/income/getWithdrawDetail"),
        Apidoc\Query(name:"withdraw_id",type: "int",require: true,desc: "提现ID"),
        Apidoc\Returned(name:"id",type: "int",desc: "ID"),
        Apidoc\Returned(name:"withdraw_type",type: "string",desc: "提现类型:income=收益提现,deposit=保证金提现"),
        Apidoc\Returned(name:"target_type",type: "string",desc: "目标类型:user=普通用户,accompany=陪玩,club=俱乐部"),
        Apidoc\Returned(name:"target_id",type: "int",desc: "目标ID(陪玩ID或俱乐部ID)"),
        Apidoc\Returned(name:"amount",type: "float",desc: "提现金额"),
        Apidoc\Returned(name:"fee",type: "float",desc: "手续费(保证金提现时为0)"),
        Apidoc\Returned(name:"actual_amount",type: "float",desc: "实际到账金额"),
        Apidoc\Returned(name:"status",type: "string",desc: "状态"),
        Apidoc\Returned(name:"audit_remark",type: "string",desc: "审核备注"),
        Apidoc\Returned(name:"audit_time",type: "int",desc: "审核时间"),
        Apidoc\Returned(name:"pay_time",type: "int",desc: "打款时间"),
        Apidoc\Returned(name:"payment_account",type: "object",desc: "收款账户信息"),
    ]
    public function getWithdrawDetail(): void
    {
        $userId = $this->auth->id;
        $withdrawId = (int)$this->request->param('withdraw_id', 0);

        if ($withdrawId <= 0) {
            $this->error('提现ID不能为空');
            return;
        }

        try {
            $withdraw = $this->incomeService->getWithdrawDetail($userId, $withdrawId);
            if (!$withdraw) {
                throw new \Exception('提现记录不存在');
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('', $withdraw);
    }

    /**
     * 设置交易密码
     * @return void
     */
    #[
        Apidoc\Title("设置交易密码"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/income/setTradePassword"),
        Apidoc\Param(name:"password",type: "string",require: true,desc: "交易密码(6位数字)"),
        Apidoc\Returned(name:"success",type: "bool",desc: "是否成功"),
    ]
    public function setTradePassword(): void
    {
        $userId = $this->auth->id;
        $password = $this->request->post('password', '');

        try {
            $this->incomeService->setTradePassword($userId, $password);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('设置成功');
    }

    /**
     * 修改交易密码
     * @return void
     */
    #[
        Apidoc\Title("修改交易密码"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/income/changeTradePassword"),
        Apidoc\Param(name:"old_password",type: "string",require: true,desc: "旧密码(6位数字)"),
        Apidoc\Param(name:"new_password",type: "string",require: true,desc: "新密码(6位数字)"),
        Apidoc\Returned(name:"success",type: "bool",desc: "是否成功"),
    ]
    public function changeTradePassword(): void
    {
        $userId = $this->auth->id;
        $oldPassword = $this->request->post('old_password', '');
        $newPassword = $this->request->post('new_password', '');

        try {
            $this->incomeService->changeTradePassword($userId, $oldPassword, $newPassword);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('修改成功');
    }

    /**
     * 验证交易密码
     * @return void
     */
    #[
        Apidoc\Title("验证交易密码"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/income/verifyTradePassword"),
        Apidoc\Param(name:"password",type: "string",require: true,desc: "交易密码(6位数字)"),
        Apidoc\Returned(name:"success",type: "bool",desc: "是否验证通过"),
    ]
    public function verifyTradePassword(): void
    {
        $userId = $this->auth->id;
        $password = $this->request->post('password', '');

        try {
            $result = $this->incomeService->verifyTradePassword($userId, $password);
            if (!$result) {
                throw new \Exception('交易密码错误');
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('验证通过');
    }

    /**
     * 获取我的收益统计
     * @return void
     */
    #[
        Apidoc\Title("获取我的收益统计"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/income/getIncomeStats"),
        Apidoc\Returned(name:"income_amount",type: "float",desc: "当前收益金额(元)"),
        Apidoc\Returned(name:"total_income",type: "float",desc: "累计收入(元)"),
        Apidoc\Returned(name:"total_withdraw",type: "float",desc: "累计提现(元)"),
    ]
    public function getIncomeStats(): void
    {
        $userId = $this->auth->id;

        try {
            $user = \app\common\model\User::find($userId);
            if (!$user) {
                throw new \Exception('用户不存在');
            }

            $incomeAmount = isset($user->income_amount) ? (float)$user->income_amount : 0;

            // 累计收入（排除回滚记录）
            $totalIncome = IncomeLog::where('user_id', $userId)
                ->where('type', 'income')
                ->where('is_rollback', 0)
                ->sum('amount');
            $totalIncome = (float)($totalIncome ?? 0);

            // 累计提现（排除回滚记录）
            $totalWithdraw = IncomeLog::where('user_id', $userId)
                ->where('type', 'withdraw')
                ->where('is_rollback', 0)
                ->sum('amount');
            $totalWithdraw = abs((float)($totalWithdraw ?? 0)); // 转为正数
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', [
            'income_amount' => $incomeAmount,
            'total_income' => $totalIncome,
            'total_withdraw' => $totalWithdraw,
        ]);
    }

    /**
     * 获取提现配置信息
     * @return void
     */
    #[
        Apidoc\Title("获取提现配置信息"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/income/getWithdrawConfig"),
        Apidoc\Returned(name:"fee_rate",type: "float",desc: "手续费比例"),
        Apidoc\Returned(name:"fee_min",type: "float",desc: "最低手续费(元)"),
        Apidoc\Returned(name:"fee_max",type: "float",desc: "最高手续费(元,0表示不限制)"),
        Apidoc\Returned(name:"min_amount",type: "float",desc: "最低提现金额(元)"),
        Apidoc\Returned(name:"max_amount",type: "float",desc: "单笔最高提现金额(元)"),
        Apidoc\Returned(name:"daily_limit",type: "float",desc: "每日提现限额(元)"),
        Apidoc\Returned(name:"today_withdraw",type: "float",desc: "今日已提现金额(元)"),
        Apidoc\Returned(name:"today_remaining",type: "float",desc: "今日剩余提现额度(元)"),
    ]
    public function getWithdrawConfig(): void
    {
        $userId = $this->auth->id;

        try {
            $config = $this->incomeService->getWithdrawConfig();
            $todayWithdraw = $this->incomeService->getTodayWithdrawAmount($userId);
            $todayRemaining = max(0, $config['daily_limit'] - $todayWithdraw);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', [
            'fee_rate' => bcmul((string)$config['fee_rate'], '100', 0),
            'fee_min' => $config['fee_min'],
            'fee_max' => $config['fee_max'],
            'min_amount' => $config['min_amount'],
            'max_amount' => $config['max_amount'],
            'daily_limit' => $config['daily_limit'],
            'today_withdraw' => $todayWithdraw,
            'today_remaining' => $todayRemaining,
        ]);
    }

    /**
     * 获取钻石充值套餐列表
     * @return void
     */
    #[
        Apidoc\Title("获取钻石充值套餐列表"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/income/getDiamondPackageList"),
        Apidoc\Returned(name:"list",type: "array",desc: "套餐列表", children: [
            ["name" => "id", "type" => "int", "desc" => "套餐ID"],
            ["name" => "name", "type" => "string", "desc" => "套餐名称"],
            ["name" => "pay_amount", "type" => "float", "desc" => "支付金额(元)"],
            ["name" => "diamond_amount", "type" => "int", "desc" => "钻石数量"],
            ["name" => "bonus_diamond", "type" => "int", "desc" => "赠送钻石数量"],
            ["name" => "total_diamond", "type" => "int", "desc" => "总钻石数量(钻石数量+赠送钻石)"],
            ["name" => "apple_product_id", "type" => "string", "desc" => "苹果商品ID(pay_type=apple时返回，客户端用于 StoreKit 购买)"],
        ]),
    ]
    public function getDiamondPackageList(): void
    {
        $list = \app\admin\model\diamond\Package::where('status', 'enable')
            ->order('weigh', 'desc')
            ->order('id', 'asc')
            ->select();

        $result = [];
        foreach ($list as $item) {
            $result[] = [
                'id' => $item->id,
                'name' => $item->name,
                'pay_amount' => floatval($item->pay_amount ?? 0),
                'diamond_amount' => intval($item->diamond_amount ?? 0),
                'bonus_diamond' => intval($item->bonus_diamond ?? 0),
                'total_diamond' => intval($item->total_diamond ?? 0),
                'apple_product_id' => $item->apple_product_id ?? '',
            ];
        }

        $this->success('', ['list' => $result]);
    }

    /**
     * 创建充值订单
     * @return void
     */
    #[
        Apidoc\Title("创建充值订单"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/income/createRechargeOrder"),
        Apidoc\Param(name:"recharge_type",type: "string",require: false,desc: "充值类型:diamond=钻石充值,deposit_accompany=陪玩保证金充值,deposit_club=俱乐部保证金充值",default:"diamond"),
        Apidoc\Param(name:"package_id",type: "int",require: false,desc: "充值套餐ID(钻石充值时必填)"),
        Apidoc\Param(name:"target_id",type: "int",require: false,desc: "目标ID(保证金充值时必填,陪玩ID或俱乐部ID)"),
        Apidoc\Param(name:"amount",type: "float",require: false,desc: "充值金额(元,保证金充值时必填,钻石充值时由套餐决定)"),
        Apidoc\Param(name:"pay_type",type: "string",require: true,desc: "支付方式:wechat=微信,alipay=支付宝,apple=苹果IAP(仅钻石充值)"),
        Apidoc\Param(name:"pay_client",type: "string",require: false,desc: "支付客户端:app=APP(默认),h5=手机网站/H5外链,pc=PC网页二维码支付",default:"app"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"order_no",type: "string",desc: "订单号"),
        Apidoc\Returned(name:"amount",type: "float",desc: "支付金额"),
        Apidoc\Returned(name:"diamond_amount",type: "int",desc: "钻石数量(钻石充值时有效)"),
        Apidoc\Returned(name:"bonus_diamond",type: "int",desc: "赠送钻石数量(钻石充值时有效)"),
        Apidoc\Returned(name:"total_diamond",type: "int",desc: "总钻石数量(钻石充值时有效)"),
        Apidoc\Returned(name:"pay_type",type: "string",desc: "支付方式"),
        Apidoc\Returned(name:"pay_client",type: "string",desc: "支付客户端:app|h5|pc"),
        Apidoc\Returned(name:"pay_status",type: "string",desc: "支付状态:unpaid=未支付"),
        Apidoc\Returned(name:"pay_params",type: "string",desc: "支付参数:app=SDK参数(JSON字符串); h5=支付宝表单/微信mweb_url(JSON); pc=data:image/png;base64,... 可直接作 img src。PC展示二维码后请每2~3秒轮询 POST /api/pay/syncPayStatus(biz_type=recharge) 直至 pay_status=paid"),
        Apidoc\Returned(name:"apple_product_id",type: "string",desc: "苹果商品ID(pay_type=apple时返回，客户端用于 StoreKit 购买)"),
    ]
    public function createRechargeOrder(): void
    {
        $userId = $this->auth->id;
        $data = $this->request->only(['recharge_type', 'package_id', 'target_id', 'amount', 'pay_type', 'pay_client']);

        if (!in_array($data['pay_type'] ?? '', ['wechat', 'alipay', 'apple'], true)) {
            $this->error('支付方式错误');
            return;
        }

        try {
            $result = $this->incomeService->createRechargeOrder($userId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('订单创建成功', $result);
    }

    /**
     * 苹果 IAP 验单并入账（钻石充值）
     * @return void
     */
    #[
        Apidoc\Title("苹果IAP验单并入账"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/income/iapVerify"),
        Apidoc\Param(name:"order_no",type: "string",require: true,desc: "充值订单号（pay_type=apple）"),
        Apidoc\Param(name:"signed_transaction",type: "string",require: false,desc: "StoreKit 2 返回的 signedTransactionInfo(JWS)，用于提取 transactionId/environment"),
        Apidoc\Param(name:"transaction_receipt",type: "string",require: false,desc: "StoreKit 1/uni-app 返回的 transactionReceipt(base64)"),
        Apidoc\Param(name:"transaction_id",type: "string",require: false,desc: "transactionId（StoreKit 1 可选传入用于精确匹配，StoreKit 2 如已单独拿到可直接传）"),
        Apidoc\Param(name:"environment",type: "string",require: false,desc: "环境:production|sandbox（可选，StoreKit 1 支持 21007/21008 自动切换）"),
        Apidoc\Returned(name:"success",type: "bool",desc: "是否成功"),
        Apidoc\Returned(name:"order_no",type: "string",desc: "订单号"),
        Apidoc\Returned(name:"transaction_id",type: "string",desc: "交易ID(transactionId)"),
    ]
    public function iapVerify(): void
    {
        $rateKey = 'api_iap_verify:' . md5($this->request->ip());
        $n = (int)Cache::get($rateKey, 0);
        if ($n >= 30) {
            $this->error('操作过于频繁，请稍后再试');
            return;
        }
        Cache::set($rateKey, $n + 1, 60);

        $userId = (int)$this->auth->id;
        $orderNo = trim((string)$this->request->post('order_no', ''));
        $signedTransaction = trim((string)$this->request->post('signed_transaction', ''));
        $transactionReceipt = trim((string)$this->request->post('transaction_receipt', ''));
        $transactionId = trim((string)$this->request->post('transaction_id', ''));
        $environment = trim((string)$this->request->post('environment', ''));

        if ($orderNo === '') {
            $this->error('order_no 不能为空');
            return;
        }

        $order = \app\admin\model\user\RechargeOrder::where('order_no', $orderNo)
            ->where('user_id', $userId)
            ->find();
        if (!$order) {
            $this->error('订单不存在');
            return;
        }
        if (($order->pay_type ?? '') !== 'apple') {
            $this->error('该订单不是苹果内购订单');
            return;
        }
        if (($order->recharge_type ?? '') !== 'diamond') {
            $this->error('该订单不是钻石充值订单');
            return;
        }
        if (($order->pay_status ?? '') === 'paid') {
            $this->success('已入账', [
                'success' => true,
                'order_no' => $orderNo,
                'transaction_id' => (string)($order->apple_transaction_id ?? ''),
            ]);
            return;
        }

        $package = \app\admin\model\diamond\Package::where('id', (int)($order->package_id ?? 0))->find();
        if (!$package) {
            $this->error('充值套餐不存在');
            return;
        }
        $expectedProductId = trim((string)($package->apple_product_id ?? ''));
        if ($expectedProductId === '') {
            $this->error('该套餐未配置苹果商品ID');
            return;
        }

        $transaction = [];
        if ($transactionReceipt !== '') {
            if ($environment === '') {
                $environment = 'production';
            }
            if (!in_array($environment, ['production', 'sandbox'], true)) {
                $this->error('environment 参数错误');
                return;
            }

            try {
                $receiptResp = $this->appleIapService->verifyReceipt($transactionReceipt, $environment);
                $environment = (string)$receiptResp['environment'];
                $transaction = $this->appleIapService->findReceiptTransaction(
                    $receiptResp,
                    $expectedProductId,
                    $transactionId
                );
            } catch (Throwable $e) {
                $this->error($e->getMessage());
                return;
            }

            $transactionId = trim((string)($transaction['transaction_id'] ?? ''));
        } else {
            $signedPayload = [];
            if ($transactionId === '' && $signedTransaction !== '') {
                try {
                    $signedPayload = $this->appleIapService->decodeSignedTransaction($signedTransaction);
                } catch (Throwable $e) {
                    $this->error($e->getMessage());
                    return;
                }
                $transactionId = trim((string)($signedPayload['transactionId'] ?? ''));
            }
            if ($transactionId === '') {
                $this->error('transaction_id 或 transaction_receipt 不能为空');
                return;
            }

            if ($environment === '' && !empty($signedPayload)) {
                $env = (string)($signedPayload['environment'] ?? '');
                if (stripos($env, 'sandbox') !== false) {
                    $environment = 'sandbox';
                } elseif ($env !== '') {
                    $environment = 'production';
                }
            }
            if ($environment === '') {
                $environment = 'production';
            }
            if (!in_array($environment, ['production', 'sandbox'], true)) {
                $this->error('environment 参数错误');
                return;
            }

            try {
                $resp = $this->appleIapService->getTransaction($transactionId, $environment);
            } catch (Throwable $e) {
                $this->error($e->getMessage());
                return;
            }

            $transaction = $resp['transaction'] ?? [];
        }

        if (empty($transaction)) {
            $this->error('苹果验单失败：交易信息为空');
            return;
        }

        $bundleId = trim((string)($transaction['bundleId'] ?? $transaction['bundle_id'] ?? ''));
        $productId = trim((string)($transaction['productId'] ?? $transaction['product_id'] ?? ''));
        $verifiedTransactionId = trim((string)($transaction['transactionId'] ?? $transaction['transaction_id'] ?? ''));

        if ($verifiedTransactionId === '') {
            $this->error('苹果验单失败：交易ID为空');
            return;
        }
        if ($transactionId !== '' && $verifiedTransactionId !== $transactionId) {
            $this->error('苹果验单失败：交易ID不一致');
            return;
        }
        $transactionId = $verifiedTransactionId;

        $expectedBundleId = trim((string)(get_sys_config('apple_iap_bundle_id') ?? ''));
        if ($expectedBundleId !== '' && $bundleId !== '' && $bundleId !== $expectedBundleId) {
            $this->error('苹果验单失败：Bundle ID 不匹配');
            return;
        }

        if ($productId === '' || $productId !== $expectedProductId) {
            $this->error('苹果验单失败：商品不匹配');
            return;
        }

        // 4) 幂等：写入 transactionId 后复用现有入账逻辑
        Db::startTrans();
        try {
            /** @var \app\admin\model\user\RechargeOrder|null $locked */
            $locked = \app\admin\model\user\RechargeOrder::where('id', (int)$order->id)->lock(true)->find();
            if (!$locked) {
                throw new \Exception('订单不存在');
            }
            if (($locked->pay_status ?? '') === 'paid') {
                Db::commit();
                $this->success('已入账', [
                    'success' => true,
                    'order_no' => $orderNo,
                    'transaction_id' => (string)($locked->apple_transaction_id ?? ''),
                ]);
                return;
            }

            $usedByOther = \app\admin\model\user\RechargeOrder::where('apple_transaction_id', $transactionId)
                ->where('id', '<>', (int)$locked->id)
                ->find();
            if ($usedByOther) {
                throw new \Exception('该交易已被使用，请勿重复提交');
            }

            $currentTid = trim((string)($locked->apple_transaction_id ?? ''));
            if ($currentTid !== '' && $currentTid !== $transactionId) {
                throw new \Exception('订单已绑定其它交易，请联系管理员');
            }
            if ($currentTid === '') {
                $locked->apple_transaction_id = $transactionId;
                $locked->save();
            }

            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            $this->error($e->getMessage());
            return;
        }

        try {
            $this->incomeService->handleRechargePaySuccess($orderNo);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }

        $this->success('验单成功', [
            'success' => true,
            'order_no' => $orderNo,
            'transaction_id' => $transactionId,
        ]);
    }

    /**
     * 获取我的充值订单列表
     * @return void
     */
    #[
        Apidoc\Title("获取我的充值订单列表"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/income/getRechargeOrderList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Returned(name:"list",type: "array",desc: "充值订单列表",children: [
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "order_no", "type" => "string", "desc" => "订单号"],
            ["name" => "recharge_type", "type" => "string", "desc" => "充值类型:diamond=钻石充值"],
            ["name" => "amount", "type" => "float", "desc" => "充值金额"],
            ["name" => "diamond_amount", "type" => "int", "desc" => "钻石数量"],
            ["name" => "bonus_diamond", "type" => "int", "desc" => "赠送钻石数量"],
            ["name" => "total_diamond", "type" => "int", "desc" => "总钻石数量"],
            ["name" => "pay_type", "type" => "string", "desc" => "支付方式:wechat=微信,alipay=支付宝"],
            ["name" => "pay_status", "type" => "string", "desc" => "支付状态:unpaid=未支付,paid=已支付,cancelled=已取消"],
            ["name" => "pay_time", "type" => "int", "desc" => "支付时间"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getRechargeOrderList(): void
    {
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);
        $userId = $this->auth->id;

        try {
            $result = $this->incomeService->getMyRechargeOrderList($userId, $page, $limit);
            // 只返回钻石充值订单
            if (isset($result['list']) && is_array($result['list'])) {
                $filteredList = [];
                foreach ($result['list'] as $item) {
                    if (isset($item->recharge_type) && $item->recharge_type === 'diamond') {
                        $filteredList[] = $item;
                    }
                }
                $result['list'] = $filteredList;
                $result['total'] = count($filteredList);
            }
        } catch (Throwable $e) {
            $this->error('获取充值订单列表失败');
        }
        $this->success('', $result);
    }

    /**
     * 获取充值订单详情
     * @return void
     */
    #[
        Apidoc\Title("获取充值订单详情"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/income/getRechargeOrderDetail"),
        Apidoc\Query(name:"order_id",type: "int",require: true,desc: "订单ID"),
        Apidoc\Returned(name:"id",type: "int",desc: "ID"),
        Apidoc\Returned(name:"order_no",type: "string",desc: "订单号"),
        Apidoc\Returned(name:"recharge_type",type: "string",desc: "充值类型:diamond=钻石充值"),
        Apidoc\Returned(name:"amount",type: "float",desc: "充值金额"),
        Apidoc\Returned(name:"diamond_amount",type: "int",desc: "钻石数量"),
        Apidoc\Returned(name:"bonus_diamond",type: "int",desc: "赠送钻石数量"),
        Apidoc\Returned(name:"total_diamond",type: "int",desc: "总钻石数量"),
        Apidoc\Returned(name:"pay_type",type: "string",desc: "支付方式"),
        Apidoc\Returned(name:"pay_status",type: "string",desc: "支付状态"),
        Apidoc\Returned(name:"pay_time",type: "int",desc: "支付时间"),
        Apidoc\Returned(name:"create_time",type: "int",desc: "创建时间"),
    ]
    public function getRechargeOrderDetail(): void
    {
        $userId = $this->auth->id;
        $orderId = (int)$this->request->param('order_id', 0);

        if ($orderId <= 0) {
            $this->error('订单ID不能为空');
            return;
        }

        try {
            $order = $this->incomeService->getRechargeOrderDetail($userId, $orderId);
            if (!$order) {
                throw new \Exception('订单不存在');
            }
            // 只返回钻石充值订单
            if ($order->recharge_type !== 'diamond') {
                throw new \Exception('订单不存在');
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('', $order);
    }

    /**
     * 获取钻石消费记录列表
     * @return void
     */
    #[
        Apidoc\Title("获取钻石消费记录列表"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/income/getDiamondLogList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Query(name:"start_time",type: "string",require: false,desc: "开始时间(时间戳或日期字符串,如:2024-01-01 00:00:00)"),
        Apidoc\Query(name:"end_time",type: "string",require: false,desc: "结束时间(时间戳或日期字符串,如:2024-12-31 23:59:59)"),
        Apidoc\Returned(name:"list",type: "array",desc: "钻石消费记录列表",children: [
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "money", "type" => "float", "desc" => "变动钻石数量(正数为增加,负数为减少)"],
            ["name" => "before", "type" => "float", "desc" => "变动前钻石数量"],
            ["name" => "after", "type" => "float", "desc" => "变动后钻石数量"],
            ["name" => "memo", "type" => "string", "desc" => "备注"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间(时间戳)"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getDiamondLogList(): void
    {
        $userId = $this->auth->id;
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);
        $startTime = $this->request->param('start_time', '');
        $endTime = $this->request->param('end_time', '');

        $moneyModel = new UserMoneyLog();
        $query = $moneyModel->where('user_id', $userId)->where('is_rollback', 0);

        // 时间范围筛选
        if (!empty($startTime) || !empty($endTime)) {
            $startTimestamp = null;
            $endTimestamp = null;

            // 处理开始时间
            if (!empty($startTime)) {
                if (is_numeric($startTime)) {
                    $startTimestamp = (int)$startTime;
                } else {
                    $startTimestamp = strtotime($startTime);
                }
                if ($startTimestamp === false) {
                    $this->error('开始时间格式错误');
                }
            }

            // 处理结束时间
            if (!empty($endTime)) {
                if (is_numeric($endTime)) {
                    $endTimestamp = (int)$endTime;
                } else {
                    $endTimestamp = strtotime($endTime);
                    if ($endTimestamp === false) {
                        $this->error('结束时间格式错误');
                    }
                    // 如果结束时间不包含时分秒（且是日期字符串），则设置为当天的23:59:59
                    if (!str_contains($endTime, ':')) {
                        $adjustedTimestamp = strtotime(date('Y-m-d', $endTimestamp) . ' 23:59:59');
                        if ($adjustedTimestamp === false) {
                            $this->error('结束时间格式错误');
                        }
                        $endTimestamp = $adjustedTimestamp;
                    }
                }
            }

            // 应用时间范围筛选
            if ($startTimestamp !== null && $endTimestamp !== null) {
                $query->whereBetween('create_time', [$startTimestamp, $endTimestamp]);
            } elseif ($startTimestamp !== null) {
                $query->where('create_time', '>=', $startTimestamp);
            } elseif ($endTimestamp !== null) {
                $query->where('create_time', '<=', $endTimestamp);
            }
        }

        $res = $query->order('id desc,create_time desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ]);

        // 格式化金额（整数移除小数点）
        $list = [];
        foreach ($res->items() as $item) {
            $data = $item->toArray();
            $money = floatval($data['money'] ?? 0);
            $data['money'] = ($money == intval($money)) ? intval($money) : $money;
            $before = floatval($data['before'] ?? 0);
            $data['before'] = ($before == intval($before)) ? intval($before) : $before;
            $after = floatval($data['after'] ?? 0);
            $data['after'] = ($after == intval($after)) ? intval($after) : $after;
            $list[] = $data;
        }

        $this->success('', [
            'list' => $list,
            'total' => $res->total(),
        ]);
    }

    /**
     * 获取积分记录列表
     * @return void
     */
    #[
        Apidoc\Title("获取积分记录列表"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/income/getScoreLogList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Query(name:"start_time",type: "string",require: false,desc: "开始时间(时间戳或日期字符串,如:2024-01-01 00:00:00)"),
        Apidoc\Query(name:"end_time",type: "string",require: false,desc: "结束时间(时间戳或日期字符串,如:2024-12-31 23:59:59)"),
        Apidoc\Returned(name:"list",type: "array",desc: "积分记录列表",children: [
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "score", "type" => "int", "desc" => "变更积分(正数为增加,负数为减少)"],
            ["name" => "before", "type" => "int", "desc" => "变更前积分"],
            ["name" => "after", "type" => "int", "desc" => "变更后积分"],
            ["name" => "memo", "type" => "string", "desc" => "备注"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间(时间戳)"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getScoreLogList(): void
    {
        $userId = $this->auth->id;
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);
        $startTime = $this->request->param('start_time', '');
        $endTime = $this->request->param('end_time', '');

        $scoreModel = new UserScoreLog();
        $query = $scoreModel->where('user_id', $userId);

        // 时间范围筛选
        if (!empty($startTime) || !empty($endTime)) {
            $startTimestamp = null;
            $endTimestamp = null;

            // 处理开始时间
            if (!empty($startTime)) {
                if (is_numeric($startTime)) {
                    $startTimestamp = (int)$startTime;
                } else {
                    $startTimestamp = strtotime($startTime);
                }
                if ($startTimestamp === false) {
                    $this->error('开始时间格式错误');
                    return;
                }
            }

            // 处理结束时间
            if (!empty($endTime)) {
                if (is_numeric($endTime)) {
                    $endTimestamp = (int)$endTime;
                } else {
                    $endTimestamp = strtotime($endTime);
                    if ($endTimestamp === false) {
                        $this->error('结束时间格式错误');
                        return;
                    }
                    // 如果结束时间不包含时分秒（且是日期字符串），则设置为当天的23:59:59
                    if (!str_contains($endTime, ':')) {
                        $adjustedTimestamp = strtotime(date('Y-m-d', $endTimestamp) . ' 23:59:59');
                        if ($adjustedTimestamp === false) {
                            $this->error('结束时间格式错误');
                            return;
                        }
                        $endTimestamp = $adjustedTimestamp;
                    }
                }
            }

            // 应用时间范围筛选
            if ($startTimestamp !== null && $endTimestamp !== null) {
                $query->whereBetween('create_time', [$startTimestamp, $endTimestamp]);
            } elseif ($startTimestamp !== null) {
                $query->where('create_time', '>=', $startTimestamp);
            } elseif ($endTimestamp !== null) {
                $query->where('create_time', '<=', $endTimestamp);
            }
        }

        $res = $query->order('create_time', 'desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ]);

        $this->success('', [
            'list' => $res->items(),
            'total' => $res->total(),
        ]);
    }
}
