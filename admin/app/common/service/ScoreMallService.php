<?php

namespace app\common\service;

use app\admin\model\scoreMall\Category;
use app\admin\model\scoreMall\Goods;
use app\admin\model\scoreMall\GoodsSku;
use app\admin\model\scoreMall\Order;
use app\admin\model\user\Address;
use app\admin\model\UserScoreLog;
use app\admin\service\ScoreMallGoodsService;
use ba\PayLib;
use think\facade\Db;

/**
 * 积分商城服务类
 */
class ScoreMallService
{
    protected ScoreMallGoodsService $goodsService;

    public function __construct()
    {
        $this->goodsService = new ScoreMallGoodsService();
    }

    /**
     * 获取商品分类列表
     * @return array
     */
    public function getCategoryList(): array
    {
        $list = Category::where('status', 'enable')
            ->order('weigh', 'desc')
            ->select();

        $result = [];
        foreach ($list as $item) {
            $result[] = [
                'id' => $item->id,
                'name' => $item->name,
                'status' => $item->status,
                'create_time' => $item->create_time ? date('Y-m-d H:i:s', $item->create_time) : '',
            ];
        }

        return $result;
    }

    /**
     * 获取商品列表
     * @param array $params 查询参数
     * @return array
     */
    public function getGoodsList(array $params = []): array
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $categoryId = $params['category_id'] ?? 0;
        $keyword = $params['keyword'] ?? '';

        $goodsModel = new Goods();
        $query = $goodsModel->where('status', 'enable');

        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        // 模糊查询商品名称
        if (!empty($keyword)) {
            $query->where('name', 'like', '%' . $keyword . '%');
        }

        $list = $query->with(['category'])
            ->order('weigh', 'desc')
            ->paginate([
                'list_rows' => (int)$limit,
                'page' => (int)$page,
            ]);

        $result = [];
        foreach ($list->items() as $item) {
            $result[] = [
                'id' => $item->id,
                'category_id' => $item->category_id,
                'category_name' => $item->category->name ?? '',
                'name' => $item->name,
                'image' => $item->image,
                'images' => $item->images ?? [],
                'price' => (float)$item->price,
                'freight' => (float)$item->freight,
                'stock' => (int)$item->stock,
                'sales' => (int)$item->sales,
                'create_time' => $item->create_time ? date('Y-m-d H:i:s', $item->create_time) : '',
            ];
        }

        return [
            'list' => $result,
            'total' => $list->total(),
        ];
    }

    /**
     * 获取商品详情（包含规格和SKU）
     * @param int $id
     * @return array|null
     */
    public function getGoodsDetail(int $id): ?array
    {
        $goodsDetail = $this->goodsService->getGoodsDetail($id);
        if (!$goodsDetail) {
            return null;
        }

        // 格式化时间字段
        if (isset($goodsDetail['create_time'])) {
            $goodsDetail['create_time'] = $goodsDetail['create_time'] ? date('Y-m-d H:i:s', $goodsDetail['create_time']) : '';
        }
        if (isset($goodsDetail['update_time'])) {
            $goodsDetail['update_time'] = $goodsDetail['update_time'] ? date('Y-m-d H:i:s', $goodsDetail['update_time']) : '';
        }

        // 格式化价格和库存
        $goodsDetail['price'] = (float)($goodsDetail['price'] ?? 0);
        $goodsDetail['freight'] = (float)($goodsDetail['freight'] ?? 0);
        $goodsDetail['stock'] = (int)($goodsDetail['stock'] ?? 0);
        $goodsDetail['sales'] = (int)($goodsDetail['sales'] ?? 0);

        // 转换为前端需要的格式
        $result = [
            // 商品基本信息
            'goodsInfo' => [
                'id' => $goodsDetail['id'],
                'category_id' => $goodsDetail['category_id'] ?? 0,
                'name' => $goodsDetail['name'] ?? '',
                'image' => $goodsDetail['image'] ?? '',
                'images' => $goodsDetail['images'] ?? [],
                'description' => $goodsDetail['description'] ?? '',
                'price' => $goodsDetail['price'],
                'freight' => $goodsDetail['freight'],
                'stock' => $goodsDetail['stock'],
                'sales' => $goodsDetail['sales'],
            ],
            // SKU树形结构
            'skuTree' => [],
            // SKU列表
            'skuList' => [],
        ];

        // 转换规格为skuTree格式，并建立规格名称到字段名的映射
        $specs = $goodsDetail['specs'] ?? [];
        foreach ($specs as $spec) {

            // skuTree的children中的id必须是规格值ID（value_id），用于前端选择匹配
            $result['skuTree'][] = [
                'label' => $spec['label'] ?? $spec['name'],
                'name' => $spec['name'],
                'children' => array_map(function ($value) {
                    return [
                        'id' => (int)$value['id'], // 规格值ID（value_id）
                        'name' => $value['name'],
                    ];
                }, $spec['values'] ?? []),
            ];
        }

        // 转换SKU为skuList格式
        $skus = $goodsDetail['skus'] ?? [];
        foreach ($skus as $sku) {

            $skuItem = [
                'id' => $sku['id'],
                'sku_code' => $sku['sku_code'] ?? '',
                'price' => (float)($sku['price'] ?? 0),
                'stock' => (int)($sku['stock'] ?? 0),
            ];

            foreach ($sku['spec_values'] as $sv) {
                $skuItem[$sv['spec_name']] = $sv['value_id'];
            }

            $result['skuList'][] = $skuItem;
        }

        return $result;
    }

    /**
     * 将规格名称转换为英文字段名
     * @param string $specName 规格名称（可能是中文或英文）
     * @return string 英文字段名
     */
    protected function convertSpecNameToField(string $specName): string
    {
        // 常见的中文规格名称映射
        $nameMap = [
            '颜色' => 'color',
            '尺寸' => 'size',
            '规格' => 'spec',
            '型号' => 'model',
            '款式' => 'style',
            '材质' => 'material',
            '容量' => 'capacity',
            '重量' => 'weight',
        ];

        // 如果已经在映射表中，直接返回
        if (isset($nameMap[$specName])) {
            return $nameMap[$specName];
        }

        // 如果已经是英文（只包含字母、数字、下划线），直接返回小写
        if (preg_match('/^[a-zA-Z0-9_]+$/', $specName)) {
            return strtolower($specName);
        }

        // 否则，尝试使用拼音或返回默认字段名
        // 这里简化处理，使用规格名称的拼音首字母或直接使用name字段
        // 实际项目中可能需要使用拼音转换库
        return strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', $specName));
    }

    /**
     * 创建订单并支付（合并下单和支付接口）
     * @param int $userId 用户ID
     * @param array $data 订单数据
     * @return array
     * @throws \Exception
     */
    public function createAndPayOrder(int $userId, array $data): array
    {
        $goodsId = $data['goods_id'] ?? 0;
        $skuCode = $data['sku_code'] ?? '';
        $quantity = $data['quantity'] ?? 1;
        $addressId = $data['address_id'] ?? 0;
        $payType = $data['pay_type'] ?? '';
        $payClient = isset($data['pay_client']) ? strtolower((string)$data['pay_client']) : 'app';

        // 参数验证
        if ($goodsId <= 0) {
            throw new \Exception('商品ID不能为空');
        }
        if ($quantity <= 0) {
            throw new \Exception('购买数量必须大于0');
        }
        if ($addressId <= 0) {
            throw new \Exception('收货地址不能为空');
        }

        // 获取收货地址
        $address = Address::where('id', $addressId)
            ->where('user_id', $userId)
            ->where('status', 'enable')
            ->find();
        if (!$address) {
            throw new \Exception('收货地址不存在');
        }

        Db::startTrans();
        try {
            // 使用行锁获取商品信息（防止并发问题）
            $goods = Goods::where('id', $goodsId)
                ->where('status', 'enable')
                ->lock(true)
                ->find();
            if (!$goods) {
                throw new \Exception('商品不存在或已下架');
            }

            // 获取SKU信息（如果指定了SKU）
            $sku = null;
            $price = $goods->price;
            $specInfo = '';
            if (!empty($skuCode)) {
                $sku = GoodsSku::where('sku_code', $skuCode)
                    ->where('goods_id', $goodsId)
                    ->lock(true)
                    ->find();
                if (!$sku) {
                    throw new \Exception('SKU不存在');
                }
                $price = $sku->price;
                $specInfo = $this->formatSpecInfo($sku->spec_values);
            }

            // 检查库存（使用行锁后的数据）
            $stock = $sku ? $sku->stock : $goods->stock;
            if ($stock < $quantity) {
                throw new \Exception('库存不足');
            }

            // 计算总积分（仅商品价格，不含运费）
            $totalScore = $price * $quantity;
            $freight = (float)$goods->freight;

            // 使用行锁获取用户信息（防止并发问题）
            $user = \app\common\model\User::where('id', $userId)->lock(true)->find();
            if (!$user) {
                throw new \Exception('用户不存在');
            }

            // 检查积分是否足够
            if ($user->score < $totalScore) {
                throw new \Exception('积分不足');
            }

            // 生成订单号（必须在创建UserScoreLog之前，因为memo需要订单号）
            $orderNo = 'S' . date('YmdHis') . rand(1000, 9999);

            // 扣除积分（商品价格）- UserScoreLog会自动处理积分扣除和行锁
            UserScoreLog::create([
                'user_id' => $userId,
                'score' => -$totalScore,
                'memo' => '积分商城订单支付：' . $orderNo,
            ]);

            // 更新商品销量和库存
            $goods->sales += $quantity;
            $goods->stock -= $quantity;
            $goods->save();

            // 更新SKU库存（如果存在）
            if ($sku) {
                $sku->stock -= $quantity;
                $sku->save();
            }

            // 确定订单状态
            // 如果运费为0，订单状态直接为pending（待发货）
            // 如果运费>0，订单状态为unpaid（待支付运费）
            $orderStatus = $freight > 0 ? 'unpaid' : 'pending';

            // 创建订单
            $order = Order::create([
                'order_no' => $orderNo,
                'user_id' => $userId,
                'address_id' => $addressId,
                'goods_id' => $goodsId,
                'sku_code' => $skuCode ?: '',
                'goods_name' => $goods->name,
                'spec_info' => $specInfo,
                'price' => $price,
                'quantity' => $quantity,
                'freight' => $freight,
                'total_score' => $totalScore,
                'receiver_name' => $address->receiver_name,
                'receiver_mobile' => $address->receiver_mobile,
                'receiver_address' => $this->formatAddress($address),
                'order_status' => $orderStatus,
            ]);

            Db::commit();

            $result = [
                'order_no' => $order->order_no,
                'order_status' => $order->order_status,
                'total_score' => $order->total_score,
                'freight' => $order->freight,
            ];

            // 如果运费>0，生成支付参数
            if ($freight > 0) {
                if (empty($payType) || !in_array($payType, ['alipay', 'wechat'])) {
                    throw new \Exception('运费大于0时，必须指定支付方式：alipay 或 wechat');
                }
                if (!in_array($payClient, PayLib::PAY_CLIENTS, true)) {
                    throw new \Exception('支付客户端类型错误');
                }
                $payResult = $this->generatePayParams($orderNo, $freight, $goods->name, $payType, $payClient);
                $result['pay_params'] = $payResult['pay_params'];
                $result['pay_type'] = $payResult['pay_type'];
                $result['pay_client'] = $payResult['pay_client'];
            }

            return $result;
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 格式化规格信息
     * @param string|array $specValues 规格值JSON字符串或数组
     * @return string
     */
    protected function formatSpecInfo($specValues): string
    {
        if (is_string($specValues)) {
            $specValues = json_decode($specValues, true);
        }
        if (!is_array($specValues)) {
            return '';
        }

        $specNames = [];
        foreach ($specValues as $sv) {
            $specNames[] = ($sv['spec_name'] ?? '') . ':' . ($sv['value_name'] ?? '');
        }
        return implode(' ', $specNames);
    }

    /**
     * 格式化收货地址
     * @param Address $address 地址模型
     * @return string
     */
    protected function formatAddress(Address $address): string
    {
        $cityText = '';
        if (!empty($address->city) && is_array($address->city)) {
            $cityNames = Db::name('area')->whereIn('id', $address->city)->column('name');
            $cityText = $cityNames ? implode(',', $cityNames) : '';
        }
        $addressStr = trim($cityText . ' ' . $address->address);
        if (!empty($address->postal_code)) {
            $addressStr .= ' ' . $address->postal_code;
        }
        return $addressStr;
    }

    /**
     * 生成支付参数
     * @param string $orderNo 订单号
     * @param float $amount 金额
     * @param string $subject 商品名称
     * @param string $payType 支付方式
     * @return array
     */
    protected function generatePayParams(
        string $orderNo,
        float $amount,
        string $subject,
        string $payType,
        string $payClient = 'app'
    ): array {
        if (!in_array($payClient, PayLib::PAY_CLIENTS, true)) {
            throw new \Exception('支付客户端类型错误');
        }

        $notifyUrl = request()->domain() . '/index.php/api/payNotify/scoreMall' . ucfirst($payType);
        $paySubject = '积分商城订单运费：' . $subject;
        $payParams = PayLib::buildThirdPartyPayParams($payType, $payClient, [
            'out_trade_no' => $orderNo . '_freight',
            'notify_url' => $notifyUrl,
            'subject' => $paySubject,
            'description' => wechat_description_limit($paySubject),
            'total_amount' => $amount,
        ]);

        return [
            'pay_params' => $payParams,
            'pay_type' => $payType,
            'pay_client' => $payClient,
        ];
    }


    /**
     * 获取订单列表
     * @param int $userId 用户ID
     * @param array $params 查询参数
     * @return array
     */
    public function getOrderList(int $userId, array $params = []): array
    {
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;
        $orderStatus = $params['order_status'] ?? '';

        $orderModel = new Order();
        $query = $orderModel->where('user_id', $userId)
            ->with(['goods', 'sku', 'expressCompany']);

        if ($orderStatus !== '') {
            $query->where('order_status', $orderStatus);
        }

        $list = $query->order('id', 'desc')
            ->paginate([
                'list_rows' => (int)$limit,
                'page' => (int)$page,
            ]);

        $result = [];
        foreach ($list->items() as $item) {
            $result[] = [
                'id' => $item->id,
                'order_no' => $item->order_no,
                'goods_id' => $item->goods_id,
                'goods_name' => $item->goods_name,
                'goods_image' => $item->goods->image ?? '',
                'spec_info' => $item->spec_info,
                'price' => (float)$item->price,
                'quantity' => (int)$item->quantity,
                'freight' => (float)$item->freight,
                'total_score' => (int)$item->total_score,
                'receiver_name' => $item->receiver_name,
                'receiver_mobile' => $item->receiver_mobile,
                'receiver_address' => $item->receiver_address,
                'order_status' => $item->order_status,
                'express_company_name' => $item->expressCompany->name ?? '',
                'express_no' => $item->express_no,
                'ship_time' => $item->ship_time ? date('Y-m-d H:i:s', $item->ship_time) : '',
                'complete_time' => $item->complete_time ? date('Y-m-d H:i:s', $item->complete_time) : '',
                'create_time' => $item->create_time ? date('Y-m-d H:i:s', $item->create_time) : '',
            ];
        }

        return [
            'list' => $result,
            'total' => $list->total(),
        ];
    }

    /**
     * 获取订单详情
     * @param int $userId 用户ID
     * @param int $orderId 订单ID
     * @return array
     * @throws \Exception
     */
    public function getOrderDetail(int $userId, int $orderId): array
    {
        $order = Order::where('id', $orderId)
            ->where('user_id', $userId)
            ->with(['goods', 'sku', 'expressCompany', 'address'])
            ->find();

        if (!$order) {
            throw new \Exception('订单不存在');
        }

        return [
            'id' => $order->id,
            'order_no' => $order->order_no,
            'goods_id' => $order->goods_id,
            'goods_name' => $order->goods_name,
            'goods_image' => $order->goods->image ?? '',
            'goods_images' => $order->goods->images ?? [],
            'spec_info' => $order->spec_info,
            'price' => (float)$order->price,
            'quantity' => (int)$order->quantity,
            'freight' => (float)$order->freight,
            'total_score' => (int)$order->total_score,
            'receiver_name' => $order->receiver_name,
            'receiver_mobile' => $order->receiver_mobile,
            'receiver_address' => $order->receiver_address,
            'order_status' => $order->order_status,
            'refund_status' => $order->refund_status,
            'refund_reason' => $order->refund_reason,
            'refund_score' => (int)$order->refund_score,
            'refund_freight' => (float)$order->refund_freight,
            'refund_time' => $order->refund_time ? date('Y-m-d H:i:s', $order->refund_time) : '',
            'express_company_id' => (int)$order->express_company_id,
            'express_company_name' => $order->expressCompany->name ?? '',
            'express_company_code' => $order->expressCompany->code ?? '',
            'express_no' => $order->express_no,
            'ship_time' => $order->ship_time ? date('Y-m-d H:i:s', $order->ship_time) : '',
            'complete_time' => $order->complete_time ? date('Y-m-d H:i:s', $order->complete_time) : '',
            'create_time' => $order->create_time ? date('Y-m-d H:i:s', $order->create_time) : '',
            'update_time' => $order->update_time ? date('Y-m-d H:i:s', $order->update_time) : '',
        ];
    }

    /**
     * 取消订单
     * @param int $userId 用户ID
     * @param int $orderId 订单ID
     * @return bool
     * @throws \Exception
     */
    public function cancelOrder(int $userId, int $orderId): bool
    {
        Db::startTrans();
        try {
            $order = Order::where('id', $orderId)
                ->where('user_id', $userId)
                ->lock(true)
                ->find();
            
            if (!$order) {
                throw new \Exception('订单不存在');
            }

            // 只能取消待支付运费和待发货状态的订单
            if ($order->order_status !== 'unpaid' && $order->order_status !== 'pending') {
                throw new \Exception('订单状态不正确，无法取消');
            }

            // 如果订单已支付积分，需要退还积分
            if ($order->order_status === 'pending') {
                $user = \app\common\model\User::where('id', $userId)->lock(true)->find();
                if ($user) {
                    $user->score += $order->total_score;
                    $user->save();

                    // 记录积分退还日志
                    UserScoreLog::create([
                        'user_id' => $userId,
                        'score' => $order->total_score,
                        'before_score' => $user->score - $order->total_score,
                        'after_score' => $user->score,
                        'memo' => '订单取消退还积分，订单号：' . $order->order_no,
                    ]);
                }
            }

            // 更新订单状态
            $order->order_status = 'cancelled';
            $order->save();

            Db::commit();
            return true;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 去支付（重新生成支付参数）
     * @param int $userId 用户ID
     * @param int $orderId 订单ID
     * @param string $payType 支付方式:alipay=支付宝APP,wechat=微信APP
     * @return array
     * @throws \Exception
     */
    public function payOrder(int $userId, int $orderId, string $payType, string $payClient = 'app'): array
    {
        $order = Order::where('id', $orderId)
            ->where('user_id', $userId)
            ->find();
        
        if (!$order) {
            throw new \Exception('订单不存在');
        }

        if ($order->order_status !== 'unpaid') {
            throw new \Exception('订单状态不正确，只能支付待支付运费的订单');
        }

        if ($order->freight <= 0) {
            throw new \Exception('订单无需支付运费');
        }

        if (!in_array($payType, ['alipay', 'wechat'])) {
            throw new \Exception('支付方式不正确');
        }

        $payResult = $this->generatePayParams($order->order_no, $order->freight, $order->goods_name, $payType, $payClient);

        return [
            'order_no' => $order->order_no,
            'pay_params' => $payResult['pay_params'],
            'pay_type' => $payResult['pay_type'],
            'pay_client' => $payResult['pay_client'],
            'freight' => $order->freight,
        ];
    }

    /**
     * 处理积分商城订单运费支付成功（由支付回调调用）
     * @param string $orderNo 订单号（不含_freight后缀）
     * @return bool
     * @throws \Exception
     */
    public function handleFreightPaySuccess(string $orderNo): bool
    {
        Db::startTrans();
        try {
            // 使用行锁获取订单
            $order = Order::where('order_no', $orderNo)
                ->lock(true)
                ->find();

            if (!$order) {
                throw new \Exception('订单不存在');
            }

            // 检查订单状态，防止重复处理
            if ($order->order_status !== 'unpaid') {
                // 如果订单状态不是待支付运费，说明已经处理过了
                Db::commit();
                return true;
            }

            // 更新订单状态为待发货
            $order->order_status = 'pending';
            $order->save();

            Db::commit();
            return true;
        } catch (\Throwable $e) {
            Db::rollback();
            \think\facade\Log::error('处理积分商城订单运费支付成功失败：' . $e->getMessage(), [
                'order_no' => $orderNo,
                'error' => $e->getMessage(),
            ]);
            throw new \Exception('处理积分商城订单运费失败：' . $e->getMessage());
        }
    }

    /**
     * 申请退款
     * @param int $userId 用户ID
     * @param int $orderId 订单ID
     * @param string $reason 退款原因
     * @return bool
     * @throws \Exception
     */
    public function applyRefund(int $userId, int $orderId, string $reason = ''): bool
    {
        Db::startTrans();
        try {
            $order = Order::where('id', $orderId)
                ->where('user_id', $userId)
                ->lock(true)
                ->find();
            
            if (!$order) {
                throw new \Exception('订单不存在');
            }

            // 只能对待发货的订单申请退款
            if (!in_array($order->order_status, ['pending'])) {
                throw new \Exception('订单状态不正确，无法申请退款');
            }

            // 检查是否已有退款申请
            if ($order->refund_status !== 'none' && $order->refund_status !== 'rejected') {
                throw new \Exception('该订单已有退款申请，请勿重复申请');
            }

            // 更新退款状态为申请中
            $order->refund_status = 'applying';
            $order->refund_reason = $reason;
            $order->refund_score = $order->total_score;
            $order->refund_freight = $order->freight;
            $order->save();

            Db::commit();
            return true;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 处理退款（后台审核）
     * @param int $orderId 订单ID
     * @param string $action 操作:approve=同意,reject=拒绝
     * @param string $remark 备注
     * @return bool
     * @throws \Exception
     */
    public function processRefund(int $orderId, string $action, string $remark = ''): bool
    {
        Db::startTrans();
        try {
            $order = Order::where('id', $orderId)
                ->lock(true)
                ->find();
            
            if (!$order) {
                throw new \Exception('订单不存在');
            }

            // 只能处理申请中的退款
            if ($order->refund_status !== 'applying') {
                throw new \Exception('订单退款状态不正确，无法处理');
            }

            if ($action === 'approve') {
                // 同意退款，设置为已同意状态（管理员审核通过）
                $order->refund_status = 'approved';
                $order->save();

                // 执行退款操作（退还积分）
                // 注意：对于积分退款，不需要支付处理步骤，所以同意后立即执行退款操作
                $user = \app\common\model\User::where('id', $order->user_id)->lock(true)->find();
                if ($user) {
                    // 退还积分
                    $user->score += $order->refund_score;
                    $user->save();

                    // 记录积分退还日志
                    UserScoreLog::create([
                        'user_id' => $order->user_id,
                        'score' => $order->refund_score,
                        'before_score' => $user->score - $order->refund_score,
                        'after_score' => $user->score,
                        'memo' => '订单退款退还积分，订单号：' . $order->order_no . ($order->refund_reason ? '，原因：' . $order->refund_reason : '') . ($remark ? '，备注：' . $remark : ''),
                    ]);
                }

                // 退款处理完成，更新订单状态为已退款
                $order->refund_status = 'refunded';
                $order->refund_time = time();
                $order->order_status = 'cancelled';
                $order->save();
            } elseif ($action === 'reject') {
                // 拒绝退款
                $order->refund_status = 'rejected';
                if ($remark) {
                    $order->refund_reason = $order->refund_reason . '（拒绝原因：' . $remark . '）';
                }
                $order->save();
            } else {
                throw new \Exception('操作类型不正确');
            }

            Db::commit();
            return true;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 确认收货
     * @param int $userId 用户ID
     * @param int $orderId 订单ID
     * @return bool
     * @throws \Exception
     */
    public function confirmReceive(int $userId, int $orderId): bool
    {
        $order = Order::where('id', $orderId)
            ->where('user_id', $userId)
            ->find();
        
        if (!$order) {
            throw new \Exception('订单不存在');
        }

        if ($order->order_status !== 'shipped') {
            throw new \Exception('订单状态不正确，只能确认已发货的订单');
        }

        $order->order_status = 'completed';
        $order->complete_time = time();
        $order->save();

        return true;
    }

    /**
     * 删除订单
     * @param int $userId 用户ID
     * @param int $orderId 订单ID
     * @return bool
     * @throws \Exception
     */
    public function deleteOrder(int $userId, int $orderId): bool
    {
        $order = Order::where('id', $orderId)
            ->where('user_id', $userId)
            ->find();
        
        if (!$order) {
            throw new \Exception('订单不存在');
        }

        // 只能删除已取消或已完成的订单
        if ($order->order_status !== 'cancelled' && $order->order_status !== 'completed') {
            throw new \Exception('订单状态不正确，只能删除已取消或已完成的订单');
        }

        $order->delete();

        return true;
    }
}
