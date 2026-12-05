<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\admin\model\accompany\Accompany;
use app\admin\model\deposit\DepositLog;
use app\common\service\IncomeService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("陪玩保证金管理")]
class Deposit extends Frontend
{
    protected array $noNeedLogin = [];

    protected IncomeService $incomeService;

    public function initialize(): void
    {
        parent::initialize();
        $this->incomeService = new IncomeService();
    }

    /**
     * 我的保证金
     * @throws Throwable
     */
    #[
        Apidoc\Title("我的保证金"),
        Apidoc\Tag("陪玩保证金管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/deposit/getMyDeposit"),
        Apidoc\Returned(name:"accompany_id",type: "int",desc: "陪玩ID"),
        Apidoc\Returned(name:"deposit",type: "float",desc: "当前保证金(元)"),
        Apidoc\Returned(name:"deposit_status",type: "string",desc: "保证金状态:unpaid=未缴纳,paid=已缴纳,insufficient=不足"),
        Apidoc\Returned(name:"required_amount",type: "float",desc: "需要缴纳的保证金金额(元)"),
        Apidoc\Returned(name:"is_sufficient",type: "bool",desc: "保证金是否充足"),
    ]
    public function getMyDeposit(): void
    {
        $userId = $this->auth->id;

        // 获取当前用户的陪玩信息
        $accompany = Accompany::where('user_id', $userId)->find();
        if (!$accompany) {
            $this->error('您还不是陪玩，请先申请陪玩入驻');
        }

        $deposit = floatval($accompany->deposit ?? 0);
        $depositStatus = $accompany->deposit_status ?? 'unpaid';
        $requiredAmount = (float)get_sys_config('deposit_accompany_amount', 'deposit', false, 0);
        $requiredAmount = bcsub($requiredAmount, $deposit, 2);
        $isSufficient = $requiredAmount <= 0;

        $this->success('', [
            'accompany_id' => $accompany->id,
            'deposit' => $deposit,
            'deposit_status' => $depositStatus,
            'required_amount' => $requiredAmount,
            'is_sufficient' => $isSufficient,
        ]);
    }

    /**
     * 缴纳保证金
     * @throws Throwable
     */
    #[
        Apidoc\Title("缴纳保证金"),
        Apidoc\Tag("陪玩保证金管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/deposit/payDeposit"),
        Apidoc\Param(name:"amount",type: "float",require: true,desc: "充值金额(元)"),
        Apidoc\Param(name:"pay_type",type: "string",require: true,desc: "支付方式:wechat=微信,alipay=支付宝"),
        Apidoc\Param(name:"pay_client",type: "string",require: false,desc: "支付客户端:app=APP(默认),h5=手机H5,pc=PC网页",default:"app"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"order_no",type: "string",desc: "订单号"),
        Apidoc\Returned(name:"amount",type: "float",desc: "支付金额"),
        Apidoc\Returned(name:"pay_type",type: "string",desc: "支付方式"),
        Apidoc\Returned(name:"pay_client",type: "string",desc: "支付客户端:app|h5|pc"),
        Apidoc\Returned(name:"pay_status",type: "string",desc: "支付状态:unpaid=未支付"),
        Apidoc\Returned(name:"pay_params",type: "string",desc: "支付参数(见 createRechargeOrder 说明); PC轮询 POST /api/pay/syncPayStatus(biz_type=recharge)"),
    ]
    public function payDeposit(): void
    {
        $userId = $this->auth->id;
        $amount = (float)$this->request->post('amount', 0);
        $payType = $this->request->post('pay_type', '');
        $payClient = strtolower(trim((string)$this->request->post('pay_client', 'app')));

        if ($amount <= 0) {
            $this->error('充值金额必须大于0');
        }

        if (!in_array($payType, ['wechat', 'alipay'])) {
            $this->error('支付方式错误');
        }

        // 获取当前用户的陪玩信息
        $accompany = Accompany::where('user_id', $userId)->find();
        if (!$accompany) {
            $this->error('您还不是陪玩，请先申请陪玩入驻');
        }

        try {
            $result = $this->incomeService->createRechargeOrder($userId, [
                'recharge_type' => 'deposit_accompany',
                'target_id' => $accompany->id,
                'amount' => $amount,
                'pay_type' => $payType,
                'pay_client' => $payClient,
            ]);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('订单创建成功', $result);
    }

    /**
     * 保证金记录
     * @throws Throwable
     */
    #[
        Apidoc\Title("保证金记录"),
        Apidoc\Tag("陪玩保证金管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/deposit/getDepositLogList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Returned(name:"list",type: "array",desc: "保证金记录列表", children: [
            ["name" => "id", "type" => "int", "desc" => "记录ID"],
            ["name" => "type", "type" => "string", "desc" => "操作类型:pay=缴纳,deduct=扣除,withdraw=提现,refund=退款"],
            ["name" => "amount", "type" => "float", "desc" => "金额(正数为增加,负数为减少)"],
            ["name" => "before", "type" => "float", "desc" => "操作前保证金"],
            ["name" => "after", "type" => "float", "desc" => "操作后保证金"],
            ["name" => "memo", "type" => "string", "desc" => "备注"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
        Apidoc\Returned(name:"page",type: "int",desc: "当前页码"),
        Apidoc\Returned(name:"limit",type: "int",desc: "每页数量"),
    ]
    public function getDepositLogList(): void
    {
        $userId = $this->auth->id;
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);

        // 获取当前用户的陪玩信息
        $accompany = Accompany::where('user_id', $userId)->find();
        if (!$accompany) {
            $this->error('您还不是陪玩，请先申请陪玩入驻');
        }

        $list = DepositLog::where('user_id', $userId)
            ->where('target_type', 'accompany')
            ->where('target_id', $accompany->id)
            ->order('id', 'desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ]);

        $result = [];
        foreach ($list->items() as $item) {
            $result[] = [
                'id' => $item->id,
                'type' => $item->type ?? '',
                'amount' => floatval($item->amount ?? 0),
                'before' => floatval($item->before ?? 0),
                'after' => floatval($item->after ?? 0),
                'memo' => $item->memo ?? '',
                'create_time' => $item->create_time ? date('Y-m-d H:i:s', $item->create_time) : '',
            ];
        }

        $this->success('', [
            'list' => $result,
            'total' => $list->total(),
            'page' => $page,
            'limit' => $limit,
        ]);
    }

    /**
     * 申请保证金提现
     * @throws Throwable
     */
    #[
        Apidoc\Title("申请保证金提现"),
        Apidoc\Tag("陪玩保证金管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/deposit/applyWithdraw"),
        Apidoc\Param(name:"amount",type: "float",require: true,desc: "提现金额(元)"),
        Apidoc\Param(name:"payment_account_id",type: "int",require: true,desc: "收款账户ID"),
        Apidoc\Param(name:"trade_password",type: "string",require: true,desc: "交易密码(6位数字)"),
        Apidoc\Returned(name:"withdraw_id",type: "int",desc: "提现ID"),
        Apidoc\Returned(name:"withdraw_type",type: "string",desc: "提现类型:deposit=保证金提现"),
        Apidoc\Returned(name:"target_type",type: "string",desc: "目标类型:accompany=陪玩"),
        Apidoc\Returned(name:"target_id",type: "int",desc: "目标ID(陪玩ID)"),
        Apidoc\Returned(name:"amount",type: "float",desc: "提现金额"),
        Apidoc\Returned(name:"fee",type: "float",desc: "手续费(保证金提现为0)"),
        Apidoc\Returned(name:"actual_amount",type: "float",desc: "实际到账金额"),
    ]
    public function applyWithdraw(): void
    {
        $userId = $this->auth->id;
        $amount = (float)$this->request->post('amount', 0);
        $paymentAccountId = (int)$this->request->post('payment_account_id', 0);
        $tradePassword = $this->request->post('trade_password', '');

        // 获取当前用户的陪玩信息
        $accompany = Accompany::where('user_id', $userId)->find();
        if (!$accompany) {
            $this->error('您还不是陪玩，请先申请陪玩入驻');
        }

        try {
            $withdraw = $this->incomeService->applyWithdraw($userId, [
                'withdraw_type' => 'deposit',
                'target_type' => 'accompany',
                'target_id' => $accompany->id,
                'amount' => $amount,
                'payment_account_id' => $paymentAccountId,
                'trade_password' => $tradePassword,
            ]);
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
     * 获取保证金提现列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取保证金提现列表"),
        Apidoc\Tag("陪玩保证金管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/deposit/getWithdrawList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Returned(name:"list",type: "array",desc: "提现列表",children: [
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "withdraw_type", "type" => "string", "desc" => "提现类型:deposit=保证金提现"],
            ["name" => "target_type", "type" => "string", "desc" => "目标类型:accompany=陪玩"],
            ["name" => "target_id", "type" => "int", "desc" => "目标ID(陪玩ID)"],
            ["name" => "amount", "type" => "float", "desc" => "提现金额"],
            ["name" => "fee", "type" => "float", "desc" => "手续费(保证金提现为0)"],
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
        $userId = $this->auth->id;
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);

        // 获取当前用户的陪玩信息
        $accompany = Accompany::where('user_id', $userId)->find();
        if (!$accompany) {
            $this->error('您还不是陪玩，请先申请陪玩入驻');
        }

        try {
            $result = $this->incomeService->getMyWithdrawList($userId, $page, $limit);
            // 只返回保证金提现记录
            if (isset($result['list']) && is_array($result['list'])) {
                $filteredList = [];
                foreach ($result['list'] as $item) {
                    if (isset($item->withdraw_type) && 
                        $item->withdraw_type === 'deposit' && 
                        isset($item->target_type) && 
                        $item->target_type === 'accompany' &&
                        isset($item->target_id) &&
                        $item->target_id == $accompany->id) {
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
     * 获取保证金提现详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取保证金提现详情"),
        Apidoc\Tag("陪玩保证金管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/deposit/getWithdrawDetail"),
        Apidoc\Query(name:"withdraw_id",type: "int",require: true,desc: "提现ID"),
        Apidoc\Returned(name:"id",type: "int",desc: "ID"),
        Apidoc\Returned(name:"withdraw_type",type: "string",desc: "提现类型:deposit=保证金提现"),
        Apidoc\Returned(name:"target_type",type: "string",desc: "目标类型:accompany=陪玩"),
        Apidoc\Returned(name:"target_id",type: "int",desc: "目标ID(陪玩ID)"),
        Apidoc\Returned(name:"amount",type: "float",desc: "提现金额"),
        Apidoc\Returned(name:"fee",type: "float",desc: "手续费(保证金提现为0)"),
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

        // 获取当前用户的陪玩信息
        $accompany = Accompany::where('user_id', $userId)->find();
        if (!$accompany) {
            $this->error('您还不是陪玩，请先申请陪玩入驻');
        }

        try {
            $withdraw = $this->incomeService->getWithdrawDetail($userId, $withdrawId);
            if (!$withdraw) {
                throw new \Exception('提现记录不存在');
            }
            // 只返回保证金提现记录
            if ($withdraw->withdraw_type !== 'deposit' || 
                $withdraw->target_type !== 'accompany' || 
                $withdraw->target_id != $accompany->id) {
                throw new \Exception('提现记录不存在');
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('', $withdraw);
    }

    /**
     * 获取保证金充值订单列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取保证金充值订单列表"),
        Apidoc\Tag("陪玩保证金管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/deposit/getRechargeOrderList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Returned(name:"list",type: "array",desc: "充值订单列表",children: [
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "order_no", "type" => "string", "desc" => "订单号"],
            ["name" => "recharge_type", "type" => "string", "desc" => "充值类型:deposit_accompany=陪玩保证金充值"],
            ["name" => "amount", "type" => "float", "desc" => "充值金额"],
            ["name" => "pay_type", "type" => "string", "desc" => "支付方式:wechat=微信,alipay=支付宝"],
            ["name" => "pay_status", "type" => "string", "desc" => "支付状态:unpaid=未支付,paid=已支付,cancelled=已取消"],
            ["name" => "pay_time", "type" => "int", "desc" => "支付时间"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getRechargeOrderList(): void
    {
        $userId = $this->auth->id;
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);

        // 获取当前用户的陪玩信息
        $accompany = Accompany::where('user_id', $userId)->find();
        if (!$accompany) {
            $this->error('您还不是陪玩，请先申请陪玩入驻');
        }

        try {
            $result = $this->incomeService->getMyRechargeOrderList($userId, $page, $limit);
            // 只返回保证金充值订单
            if (isset($result['list']) && is_array($result['list'])) {
                $filteredList = [];
                foreach ($result['list'] as $item) {
                    if (isset($item->recharge_type) && 
                        $item->recharge_type === 'deposit_accompany' &&
                        isset($item->target_id) &&
                        $item->target_id == $accompany->id) {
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
     * 获取保证金充值订单详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取保证金充值订单详情"),
        Apidoc\Tag("陪玩保证金管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/deposit/getRechargeOrderDetail"),
        Apidoc\Query(name:"order_id",type: "int",require: true,desc: "订单ID"),
        Apidoc\Returned(name:"id",type: "int",desc: "ID"),
        Apidoc\Returned(name:"order_no",type: "string",desc: "订单号"),
        Apidoc\Returned(name:"recharge_type",type: "string",desc: "充值类型:deposit_accompany=陪玩保证金充值"),
        Apidoc\Returned(name:"amount",type: "float",desc: "充值金额"),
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

        // 获取当前用户的陪玩信息
        $accompany = Accompany::where('user_id', $userId)->find();
        if (!$accompany) {
            $this->error('您还不是陪玩，请先申请陪玩入驻');
        }

        try {
            $order = $this->incomeService->getRechargeOrderDetail($userId, $orderId);
            if (!$order) {
                throw new \Exception('订单不存在');
            }
            // 只返回保证金充值订单
            if ($order->recharge_type !== 'deposit_accompany' || 
                $order->target_id != $accompany->id) {
                throw new \Exception('订单不存在');
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('', $order);
    }
}
