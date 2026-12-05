<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\WithholdService;
use hg\apidoc\annotation as Apidoc;

/**
 * 扣单管理控制器
 */
#[Apidoc\Title("扣单管理")]
class WithholdOrder extends Frontend
{
    /**
     * 扣单服务
     * @var WithholdService
     */
    protected WithholdService $withholdService;

    /**
     * 初始化
     */
    public function initialize(): void
    {
        parent::initialize();
        $this->withholdService = new WithholdService();
    }

    /**
     * 获取陪玩等级列表(扣单创建时使用,根据 game_id + type_id 联动)
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取陪玩等级列表(扣单创建时选择, 按 game_id + type_id 联动)"),
        Apidoc\Tag("扣单管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/withholdOrder/getLevelList"),
        Apidoc\Query(name:"game_id",type: "int",require: true,desc: "游戏ID"),
        Apidoc\Query(name:"type_id",type: "int",require: true,desc: "陪玩类型ID(关联 site_accompany_type;服务端读其 type_kind 定位 game_accompany_type)"),
        Apidoc\Returned(name:"type_kind",type: "string",desc: "陪玩类型种类:entertainment=娱乐陪,technical=技术陪"),
        Apidoc\Returned(name:"list",type: "array",desc: "等级列表(按权重降序;若该游戏对应类型未配置,返回空数组)",children: [
            ["name" => "id", "type" => "int", "desc" => "等级ID(扣单 create 时传入 level_id)"],
            ["name" => "level_code", "type" => "string", "desc" => "等级编码:entertainment=normal/star,technical=level1/level2/level3/star"],
            ["name" => "level_name", "type" => "string", "desc" => "等级名称:普通/明星级/一级/二级/三级"],
            ["name" => "min_price", "type" => "float", "desc" => "等级最低接单价格(元)"],
            ["name" => "max_price", "type" => "float", "desc" => "等级最高接单价格(元)"],
            ["name" => "weigh", "type" => "int", "desc" => "权重(降序)"],
            ["name" => "type_kind", "type" => "string", "desc" => "类型种类(同顶层 type_kind)"],
        ]),
    ]
    public function getLevelList(): void
    {
        $gameId = (int)$this->request->param('game_id', 0);
        $typeId = (int)$this->request->param('type_id', 0);

        try {
            $result = $this->withholdService->getAccompanyLevelList($gameId, $typeId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }

        $this->success('', $result);
    }

    /**
     * 创建扣单（兼容陪玩扣单 kind=accompany 与玩法扣单 kind=game_zone）
     * @throws Throwable
     */
    #[
        Apidoc\Title("创建扣单(兼容玩法扣单 kind=game_zone)"),
        Apidoc\Tag("扣单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/withholdOrder/create"),
        Apidoc\Param(name:"kind",type: "string",require: false,desc: "扣单类型:accompany=陪玩扣单,game_zone=玩法扣单",default:"accompany"),
        Apidoc\Param(name:"zone_id",type: "int",require: false,desc: "玩法专区ID(kind=game_zone 必填,所需陪玩数量与商家ID由后端按玩法快照)"),
        Apidoc\Param(name:"game_id",type: "int",require: false,desc: "游戏ID(kind=accompany 必填)"),
        Apidoc\Param(name:"type_id",type: "int",require: false,desc: "陪玩类型ID(kind=accompany 必填,关联 site_accompany_type)"),
        Apidoc\Param(name:"level_id",type: "int",require: false,desc: "陪玩等级ID(可选,kind=accompany 有效;关联 site_game_accompany_level;与单价独立生效,同时传则均需满足)",default:"0"),
        Apidoc\Param(name:"gender_requirement",type: "string",require: false,desc: "性别要求:none=不限,male=男,female=女",default:"none"),
        Apidoc\Param(name:"min_price",type: "float",require: false,desc: "最低单价(元) kind=accompany 必填;与 level_id 独立生效"),
        Apidoc\Param(name:"max_price",type: "float",require: false,desc: "最高单价(元) kind=accompany 必填;与 level_id 独立生效"),
        Apidoc\Param(name:"duration",type: "float",require: true,desc: "服务时长(小时数或局数)"),
        Apidoc\Param(name:"requirement",type: "string",require: false,desc: "其他要求(备注)"),
        Apidoc\Returned(name:"withhold_id",type: "int",desc: "扣单ID"),
        Apidoc\Returned(name:"kind",type: "string",desc: "扣单类型"),
        Apidoc\Returned(name:"zone_id",type: "int",desc: "玩法专区ID(仅 game_zone)"),
        Apidoc\Returned(name:"merchant_id",type: "int",desc: "商家ID(仅 game_zone)"),
        Apidoc\Returned(name:"accompany_count_required",type: "int",desc: "最少需选陪玩数量(N,仅 game_zone;实际下单可多选,不可少选)"),
        Apidoc\Returned(name:"status",type: "string",desc: "扣单状态"),
        Apidoc\Returned(name:"expire_time",type: "int",desc: "扣单过期时间戳(如果配置了自动关闭时间，则为创建时间+自动关闭时间，否则为0)"),
        Apidoc\Returned(name:"auto_close_time",type: "int",desc: "后台配置的自动关闭时间(分钟，0表示不自动关闭)"),
    ]
    public function create(): void
    {
        $userId = $this->auth->id;

        $data = [
            'kind' => (string)$this->request->param('kind', 'accompany'),
            'zone_id' => (int)$this->request->param('zone_id', 0),
            'game_id' => (int)$this->request->param('game_id', 0),
            'type_id' => (int)$this->request->param('type_id', 0),
            'level_id' => (int)$this->request->param('level_id', 0),
            'gender_requirement' => $this->request->param('gender_requirement', 'none'),
            'min_price' => (float)$this->request->param('min_price', 0),
            'max_price' => (float)$this->request->param('max_price', 0),
            'duration' => (float)$this->request->param('duration', 0),
            'requirement' => $this->request->param('requirement', ''),
        ];

        try {
            $result = $this->withholdService->createWithhold($userId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('扣单创建成功', $result);
    }

    /**
     * 获取扣单列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取扣单列表(陪玩查看符合自己接单需求的历史扣单列表,支持 kind 过滤)"),
        Apidoc\Tag("扣单管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/withholdOrder/getList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"20"),
        Apidoc\Query(name:"status",type: "string",require: false,desc: "状态筛选:active=进行中,closed=已关闭,ordered=已下单"),
        Apidoc\Query(name:"kind",type: "string",require: false,desc: "扣单类型筛选:accompany=陪玩扣单,game_zone=玩法扣单"),
        Apidoc\Returned(name:"list",type: "array",desc: "扣单列表",children: [
            ["name" => "id", "type" => "int", "desc" => "扣单ID"],
            ["name" => "kind", "type" => "string", "desc" => "扣单类型:accompany=陪玩扣单(选游戏),game_zone=玩法扣单(选玩法专区)"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "user_nickname", "type" => "string", "desc" => "用户昵称"],
            ["name" => "user_avatar", "type" => "string", "desc" => "用户头像"],
            ["name" => "zone_id", "type" => "int", "desc" => "玩法专区ID(kind=game_zone 时有效)"],
            ["name" => "zone_title", "type" => "string", "desc" => "玩法名称(kind=game_zone 时有效)"],
            ["name" => "zone_image", "type" => "string", "desc" => "玩法封面图(kind=game_zone 时有效)"],
            ["name" => "merchant_id", "type" => "int", "desc" => "俱乐部ID(kind=game_zone 时有效)"],
            ["name" => "merchant_name", "type" => "string", "desc" => "俱乐部名称(kind=game_zone 时有效)"],
            ["name" => "accompany_count_required", "type" => "int", "desc" => "最少需选陪玩数量(kind=game_zone 时为玩法配置,kind=accompany 固定为1;实际下单可多选,不可少选)"],
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "game_icon", "type" => "string", "desc" => "游戏图标"],
            ["name" => "type_id", "type" => "int", "desc" => "陪玩类型ID"],
            ["name" => "type_name", "type" => "string", "desc" => "陪玩类型名称"],
            ["name" => "level_id", "type" => "int", "desc" => "陪玩等级ID(关联site_game_accompany_level,0=不限)"],
            ["name" => "level_name", "type" => "string", "desc" => "陪玩等级名称(level_id>0 时返回)"],
            ["name" => "gender_requirement", "type" => "string", "desc" => "性别要求:none=不限,male=男,female=女"],
            ["name" => "min_price", "type" => "float", "desc" => "最低单价(元)"],
            ["name" => "max_price", "type" => "float", "desc" => "最高单价(元)"],
            ["name" => "price_unit", "type" => "string", "desc" => "价格单位:hour=小时,round=局数"],
            ["name" => "duration", "type" => "float", "desc" => "服务时长(小时数或局数)"],
            ["name" => "requirement", "type" => "string", "desc" => "其他要求(备注)"],
            ["name" => "status", "type" => "string", "desc" => "状态:active=进行中,closed=已关闭,ordered=已下单"],
            ["name" => "order_id", "type" => "int", "desc" => "关联订单ID(如果选择了陪玩下单)"],
            ["name" => "response_count", "type" => "int", "desc" => "响应数量(有多少陪玩响应了此扣单)"],
            ["name" => "is_responded", "type" => "bool", "desc" => "当前陪玩是否已响应:true=已响应,false=未响应"],
            ["name" => "expire_time", "type" => "int", "desc" => "扣单过期时间戳(如果配置了自动关闭时间，则为创建时间+自动关闭时间，否则为0)"],
            ["name" => "auto_close_time", "type" => "int", "desc" => "后台配置的自动关闭时间(分钟，0表示不自动关闭)"],
            ["name" => "close_time", "type" => "int", "desc" => "关闭时间"],
            ["name" => "order_time", "type" => "int", "desc" => "下单时间"],
            ["name" => "create_time", "type" => "int", "desc" => "创建时间"],
            ["name" => "update_time", "type" => "int", "desc" => "更新时间"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getList(): void
    {
        $userId = $this->auth->id;
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 20);
        $status = $this->request->param('status');
        $kind = $this->request->param('kind');

        // 验证当前用户是否为陪玩
        $accompany = \app\admin\model\accompany\Accompany::where('user_id', $userId)
            ->where('status', 'enable')
            ->where('audit_status', 'pass')
            ->find();
        if (!$accompany) {
            $this->error('您不是陪玩或未审核通过');
        }

        try {
            $result = $this->withholdService->getWithholdList($accompany->id, $page, $limit, $status, $kind);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', $result);
    }

    /**
     * 获取扣单响应列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取扣单响应列表"),
        Apidoc\Tag("扣单管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/withholdOrder/getResponseList"),
        Apidoc\Query(name:"withhold_id",type: "int",require: true,desc: "扣单ID"),
        Apidoc\Returned(name:"list",type: "array",desc: "响应列表(与 GoEasy withhold_response 推送字段一致;前端 v-for 请使用 id 做 :key,玩法扣单 kind=game_zone 时 game_card_id/level_id 恒为 0,易撞 key 导致塌行)",children: [
            ["name" => "id", "type" => "int", "desc" => "响应ID(唯一,前端 :key 建议使用)"],
            ["name" => "response_id", "type" => "int", "desc" => "响应ID(同 id)"],
            ["name" => "kind", "type" => "string", "desc" => "扣单类型:accompany=陪玩扣单,game_zone=玩法扣单"],
            ["name" => "withhold_id", "type" => "int", "desc" => "扣单ID"],
            ["name" => "accompany_id", "type" => "int", "desc" => "陪玩ID"],
            ["name" => "accompany_user_id", "type" => "int", "desc" => "陪玩用户ID"],
            ["name" => "nickname", "type" => "string", "desc" => "昵称(关联缺失时返回 '已注销陪玩')"],
            ["name" => "avatar", "type" => "string", "desc" => "头像"],
            ["name" => "gender", "type" => "int", "desc" => "性别"],
            ["name" => "age", "type" => "int", "desc" => "年龄"],
            ["name" => "rating", "type" => "float", "desc" => "评分"],
            ["name" => "game_card_id", "type" => "int", "desc" => "游戏名片ID(accompany 取名片;game_zone 恒为 0)"],
            ["name" => "game_card_rank_tag", "type" => "string", "desc" => "名片段位标签(accompany 有值;game_zone 为空)"],
            ["name" => "game_card_price", "type" => "float", "desc" => "单价(元):accompany 取名片价;game_zone 取 withhold.min_price"],
            ["name" => "game_card_intro", "type" => "string", "desc" => "名片简介(accompany 有值;game_zone 为空)"],
            ["name" => "game_card_home_image", "type" => "string", "desc" => "名片主页图(accompany 有值;game_zone 为空)"],
            ["name" => "game_card_type_id", "type" => "int", "desc" => "名片陪玩类型ID(accompany 有值;game_zone 为 0)"],
            ["name" => "game_card_type_name", "type" => "string", "desc" => "名片陪玩类型名称"],
            ["name" => "game_card_level_id", "type" => "int", "desc" => "名片等级ID(accompany 有值;game_zone 为 0)"],
            ["name" => "game_card_level_code", "type" => "string", "desc" => "名片等级编码"],
            ["name" => "game_card_level_name", "type" => "string", "desc" => "名片等级名称"],
            ["name" => "game_card_voice_intro", "type" => "string", "desc" => "名片语音介绍 URL"],
            ["name" => "game_card_voice_intro_duration", "type" => "int", "desc" => "名片语音介绍时长(秒)"],
            ["name" => "price_unit", "type" => "string", "desc" => "价格单位:hour=小时,round=局数(accompany 优先名片游戏;game_zone 取 withhold.price_unit)"],
            ["name" => "type_id", "type" => "int", "desc" => "陪玩类型ID(同 game_card_type_id;game_zone 恒为 0)"],
            ["name" => "level_id", "type" => "int", "desc" => "陪玩等级ID(同 game_card_level_id;game_zone 恒为 0)"],
            ["name" => "level_code", "type" => "string", "desc" => "陪玩等级编码"],
            ["name" => "level_name", "type" => "string", "desc" => "陪玩等级名称"],
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID(accompany 优先名片;game_zone 取 withhold.game_id)"],
            ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "game_icon", "type" => "string", "desc" => "游戏图标"],
            ["name" => "zone_id", "type" => "int", "desc" => "玩法专区ID(仅 game_zone 有值;accompany 为 0)"],
            ["name" => "zone_title", "type" => "string", "desc" => "玩法名称(仅 game_zone 有值)"],
            ["name" => "zone_image", "type" => "string", "desc" => "玩法封面(仅 game_zone 有值)"],
            ["name" => "merchant_id", "type" => "int", "desc" => "俱乐部ID(仅 game_zone 有值;accompany 为 0)"],
            ["name" => "merchant_name", "type" => "string", "desc" => "俱乐部名称(仅 game_zone 有值)"],
            ["name" => "accompany_count_required", "type" => "int", "desc" => "最少需选陪玩数量(仅 game_zone 有效;accompany 多为 1)"],
            ["name" => "duration", "type" => "float", "desc" => "服务时长(小时数或局数,来自 withhold 快照)"],
            ["name" => "requirement", "type" => "string", "desc" => "其他要求/备注(来自 withhold 快照)"],
            ["name" => "min_price", "type" => "float", "desc" => "扣单最低单价(元,来自 withhold 快照)"],
            ["name" => "max_price", "type" => "float", "desc" => "扣单最高单价(元,来自 withhold 快照)"],
            ["name" => "status", "type" => "string", "desc" => "响应状态"],
            ["name" => "is_selected", "type" => "int", "desc" => "是否被买家选中(玩法扣单转单后置 1):0=否,1=是"],
            ["name" => "selected_at", "type" => "int", "desc" => "被选中时间戳(0=未选中)"],
            ["name" => "respond_time", "type" => "int", "desc" => "响应时间"],
            ["name" => "is_invalid", "type" => "int", "desc" => "关联陪玩/用户记录是否缺失(已注销等):0=正常,1=占位行(前端可灰显)"],
        ]),
    ]
    public function getResponseList(): void
    {
        $userId = $this->auth->id;
        $withholdId = (int)$this->request->param('withhold_id', 0);

        if ($withholdId <= 0) {
            $this->error('扣单ID不能为空');
        }

        try {
            $result = $this->withholdService->getWithholdResponseList($withholdId, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', ['list' => $result]);
    }

    /**
     * 关闭扣单
     * @throws Throwable
     */
    #[
        Apidoc\Title("关闭扣单"),
        Apidoc\Tag("扣单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/withholdOrder/close"),
        Apidoc\Param(name:"withhold_id",type: "int",require: true,desc: "扣单ID"),
        Apidoc\Returned(name:"withhold_id",type: "int",desc: "扣单ID"),
        Apidoc\Returned(name:"status",type: "string",desc: "扣单状态"),
    ]
    public function close(): void
    {
        $userId = $this->auth->id;
        $withholdId = (int)$this->request->param('withhold_id', 0);

        if ($withholdId <= 0) {
            $this->error('扣单ID不能为空');
        }

        try {
            $result = $this->withholdService->closeWithhold($withholdId, $userId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('扣单已关闭', $result);
    }

    /**
     * 陪玩响应扣单
     * @throws Throwable
     */
    #[
        Apidoc\Title("陪玩响应扣单(玩法扣单兼容,自动按扣单 kind 适配)"),
        Apidoc\Tag("扣单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/withholdOrder/respond"),
        Apidoc\Param(name:"withhold_id",type: "int",require: true,desc: "扣单ID"),
        Apidoc\Returned(name:"response_id",type: "int",desc: "响应ID"),
        Apidoc\Returned(name:"kind",type: "string",desc: "扣单类型:accompany/game_zone"),
        Apidoc\Returned(name:"status",type: "string",desc: "响应状态"),
    ]
    public function respond(): void
    {
        // 验证是否为陪玩
        $userId = $this->auth->id;
        $accompany = \app\admin\model\accompany\Accompany::where('user_id', $userId)
            ->where('status', 'enable')
            ->where('audit_status', 'pass')
            ->find();
        if (!$accompany) {
            $this->error('您不是陪玩或未审核通过');
        }

        $withholdId = (int)$this->request->param('withhold_id', 0);
        if ($withholdId <= 0) {
            $this->error('扣单ID不能为空');
        }

        try {
            $result = $this->withholdService->respondWithhold($withholdId, $accompany->id);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('响应成功', $result);
    }

    /**
     * 玩法扣单转正式订单（用户从响应里勾选恰好 N 名陪玩 → 生单+支付，N 由玩法 accompany_count 决定）
     * @throws Throwable
     */
    #[
        Apidoc\Title("玩法扣单转正式订单(用户勾选 ≥ N 名陪玩 → 生单)"),
        Apidoc\Tag("扣单管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/withholdOrder/createGameZoneOrder"),
        Apidoc\Param(name:"withhold_id",type: "int",require: true,desc: "扣单ID(kind=game_zone)"),
        Apidoc\Param(name:"response_ids",type: "array",require: true,desc: "选中的响应ID列表(长度必须 >= 扣单 accompany_count_required,可多选不可少选;订单总价 = gameZone.price × duration 固定不变,分账按实际人数 M 均摊)"),
        Apidoc\Param(name:"coupon_id",type: "int",require: false,desc: "优惠券ID"),
        Apidoc\Param(name:"remark",type: "string",require: false,desc: "其他要求(备注)"),
        Apidoc\Param(name:"duration",type: "float",require: false,desc: "服务时长/局数(可覆盖扣单的 duration)"),
        Apidoc\Param(name:"gender_requirement",type: "string",require: false,desc: "性别要求"),
        Apidoc\Returned(name:"order_id",type: "int",desc: "订单ID"),
        Apidoc\Returned(name:"order_no",type: "string",desc: "订单号"),
        Apidoc\Returned(name:"withhold_id",type: "int",desc: "扣单ID"),
        Apidoc\Returned(name:"pay_amount",type: "float",desc: "应付金额"),
        Apidoc\Returned(name:"pay_status",type: "string",desc: "支付状态(此时仍为 unpaid，前端需调 /api/gameZone/payOrder 完成支付)"),
        Apidoc\Returned(name:"selected_response_ids",type: "array",desc: "被选中的响应ID列表"),
        Apidoc\Returned(name:"selected_user_ids",type: "array",desc: "被选中的陪玩 user_id 列表"),
    ]
    public function createGameZoneOrder(): void
    {
        $userId = $this->auth->id;
        $withholdId = (int)$this->request->param('withhold_id', 0);
        $responseIds = $this->request->param('response_ids', []);
        if (!is_array($responseIds)) {
            $responseIds = array_filter(array_map('intval', explode(',', (string)$responseIds)));
        }

        if ($withholdId <= 0) {
            $this->error('扣单ID不能为空');
        }
        if (empty($responseIds)) {
            $this->error('请选择陪玩');
        }

        $params = [
            'coupon_id' => (int)$this->request->param('coupon_id', 0),
            'remark' => (string)$this->request->param('remark', ''),
        ];
        $duration = $this->request->param('duration');
        if ($duration !== null && $duration !== '') {
            $params['duration'] = (float)$duration;
        }
        $gender = $this->request->param('gender_requirement');
        if ($gender !== null && $gender !== '') {
            $params['gender_requirement'] = (string)$gender;
        }

        try {
            $result = $this->withholdService->createGameZoneOrderFromWithhold($withholdId, $userId, $responseIds, $params);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('生单成功', $result);
    }

    /**
     * 按订单ID拉取扣单里被选中的陪玩(供 finish/售后弹窗回填)
     * @throws Throwable
     */
    #[
        Apidoc\Title("按订单ID拉取玩法订单参与陪玩名单(供 finish/售后弹窗回填)"),
        Apidoc\Tag("扣单管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/withholdOrder/getSelectedAccompaniesForOrder"),
        Apidoc\Query(name:"order_id",type: "int",require: true,desc: "订单ID(必须为玩法订单)"),
        Apidoc\Returned(name:"list",type: "array",desc: "参与陪玩列表(来源 accompany_order_participant,排除 declined/refunded,按 id 升序)",children: [
            ["name" => "user_id", "type" => "int", "desc" => "陪玩用户ID"],
            ["name" => "accompany_id", "type" => "int", "desc" => "陪玩ID"],
            ["name" => "ratio", "type" => "float", "desc" => "分成比例(俱乐部 finishZoneWithParticipants 后有值;否则为 0)"],
            ["name" => "nickname", "type" => "string", "desc" => "陪玩昵称"],
            ["name" => "avatar", "type" => "string", "desc" => "陪玩头像"],
        ]),
    ]
    public function getSelectedAccompaniesForOrder(): void
    {
        $orderId = (int)$this->request->param('order_id', 0);
        if ($orderId <= 0) {
            $this->error('订单ID不能为空');
        }

        try {
            $list = $this->withholdService->getSelectedAccompaniesForOrder($orderId);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', ['list' => $list]);
    }
}
