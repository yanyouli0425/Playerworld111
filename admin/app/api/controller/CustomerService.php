<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\CustomerService as CustomerServiceService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("客服管理API")]
class CustomerService extends Frontend
{
    /**
     * 无需登录的方法列表
     * @var array
     */
    protected array $noNeedLogin = ['getCustomerList', 'getCustomerInfo', 'getAgentInfo', 'getQuickReplyList'];

    protected CustomerServiceService $customerServiceService;

    public function initialize(): void
    {
        parent::initialize();
        $this->customerServiceService = new CustomerServiceService();
    }

    /**
     * 获取客户列表
     * @return void
     */
    #[
        Apidoc\Title("获取客户列表"),
        Apidoc\Tag("客服管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/customerService/getCustomerList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"20"),
        Apidoc\Query(name:"keyword",type: "string",require: false,desc: "搜索关键词（昵称/手机号）"),
        Apidoc\Returned(name:"list",type: "array",desc: "客户列表"),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getCustomerList(): void
    {
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 20);
        $keyword = trim($this->request->param('keyword', ''));
        
        // 获取当前登录的客服信息（从URL参数或token中解析）
        $agentInfo = $this->getAgentInfoFromRequest();
        if (!$agentInfo) {
            $this->error('未获取到客服信息');
        }

        try {
            $result = $this->customerServiceService->getCustomerList(
                $agentInfo['id'],
                $agentInfo['type'],
                $page,
                $limit,
                $keyword
            );
        } catch (Throwable $e) {
            $this->error('获取客户列表失败：' . $e->getMessage());
        }

        $this->success('', $result);
    }

    /**
     * 根据客户ID获取客户信息
     * @return void
     */
    #[
        Apidoc\Title("获取客户信息"),
        Apidoc\Tag("客服管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/customerService/getCustomerInfo"),
        Apidoc\Query(name:"customer_id",type: "int",require: true,desc: "客户ID"),
        Apidoc\Returned(name:"id",type: "int",desc: "客户ID"),
        Apidoc\Returned(name:"name",type: "string",desc: "客户昵称"),
        Apidoc\Returned(name:"avatar",type: "string",desc: "客户头像"),
        Apidoc\Returned(name:"email",type: "string",desc: "客户邮箱"),
        Apidoc\Returned(name:"phone",type: "string",desc: "客户手机号"),
    ]
    public function getCustomerInfo(): void
    {
        $customerId = (int)$this->request->param('customer_id', 0);
        
        if ($customerId <= 0) {
            $this->error('客户ID不能为空');
        }

        // 获取当前登录的客服信息
        $agentInfo = $this->getAgentInfoFromRequest();
        if (!$agentInfo) {
            $this->error('未获取到客服信息');
        }

        try {
            $customer = $this->customerServiceService->getCustomerInfo(
                $agentInfo['id'],
                $agentInfo['type'],
                $customerId
            );
            
            if (!$customer) {
                throw new \Exception('客户不存在或无权限查看');
            }
        } catch (Throwable $e) {
            $this->error('获取客户信息失败：' . $e->getMessage());
        }

        $this->success('', $customer);
    }

    /**
     * 获取客服信息
     * @return void
     */
    #[
        Apidoc\Title("获取客服信息"),
        Apidoc\Tag("客服管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/customerService/getAgentInfo"),
        Apidoc\Returned(name:"id",type: "string",desc: "客服ID（包含类型）"),
        Apidoc\Returned(name:"name",type: "string",desc: "客服名称"),
        Apidoc\Returned(name:"avatar",type: "string",desc: "客服头像（完整URL）"),
        Apidoc\Returned(name:"type",type: "string",desc: "客服类型（admin/merchant）"),
    ]
    public function getAgentInfo(): void
    {
        // 获取当前登录的客服信息
        $agentInfo = $this->getAgentInfoFromRequest();
        if (!$agentInfo) {
            $this->error('未获取到客服信息');
        }

        try {
            $result = $this->customerServiceService->getAgentInfo(
                $agentInfo['original_id'],
                $agentInfo['type'],
                $agentInfo['id']
            );
            
            if (!$result) {
                throw new \Exception('客服不存在或已被禁用');
            }
        } catch (Throwable $e) {
            $this->error('获取客服信息失败：' . $e->getMessage());
        }

        $this->success('', $result);
    }

    /**
     * 获取快捷回复列表
     * @return void
     */
    #[
        Apidoc\Title("获取快捷回复列表"),
        Apidoc\Tag("客服管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/customerService/getQuickReplyList"),
        Apidoc\Returned(name:"list",type: "array",desc: "快捷回复列表",children: [
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "owner_type", "type" => "string", "desc" => "所属类型:platform=平台,merchant=商家"],
            ["name" => "owner_id", "type" => "int", "desc" => "所属ID:0=平台,>0=商家ID"],
            ["name" => "content", "type" => "string", "desc" => "快捷回复内容"],
            ["name" => "weigh", "type" => "int", "desc" => "权重"],
        ]),
    ]
    public function getQuickReplyList(): void
    {
        $agentInfo = $this->getAgentInfoFromRequest();
        if (!$agentInfo) {
            $this->error('未获取到客服信息');
        }

        try {
            $result = $this->customerServiceService->getQuickReplyList(
                $agentInfo['id'],
                $agentInfo['type']
            );
        } catch (Throwable $e) {
            $this->error('获取快捷回复失败：' . $e->getMessage());
        }

        $this->success('', $result);
    }

    /**
     * 从请求中获取客服信息
     * @return array|null
     */
    private function getAgentInfoFromRequest(): ?array
    {
        // 从请求头或URL参数中获取客服信息
        // 格式：userId=1-admin 或 userId=2-merchant
        $userId = $this->request->param('userId') ?: $this->request->header('X-Agent-User-Id');
        $token = $this->request->param('token') ?: $this->request->header('X-Agent-Token');
        $type = $this->request->param('type') ?: $this->request->header('X-Agent-Type');

        if (!$userId || !$token) {
            return null;
        }

        // 解析用户ID和类型
        $parts = explode('-', $userId);
        $id = (int)($parts[0] ?? 0);
        $agentType = $parts[1] ?? $type;

        if ($id <= 0 || !in_array($agentType, ['admin', 'merchant'])) {
            return null;
        }

        return [
            'id' => $userId, // 完整ID（包含类型）
            'original_id' => $id, // 原始ID（不含类型）
            'type' => $agentType,
            'token' => $token,
        ];
    }
}
