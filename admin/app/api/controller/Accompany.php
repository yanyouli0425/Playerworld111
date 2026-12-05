<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\AccompanyService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("陪玩管理")]
class Accompany extends Frontend
{
    protected array $noNeedLogin = ['getTypeList', 'getGameList', 'getGameDetail', 'getGameAccompanyTypes', 'search', 'getGameCardDetail', 'getManualList', 'getManualDetail'];

    protected AccompanyService $accompanyService;

    public function initialize(): void
    {
        parent::initialize();
        $this->accompanyService = new AccompanyService();
    }

    /**
     * 获取陪玩类型列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取陪玩类型列表"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/accompany/getTypeList"),
        Apidoc\Returned(name:"list",type: "array",desc: "陪玩类型列表", children: [
            ["name" => "id", "type" => "int", "desc" => "类型ID"],
            ["name" => "name", "type" => "string", "desc" => "类型名称"],
        ]),
    ]
    public function getTypeList(): void
    {
        $list = $this->accompanyService->getTypeList();
        $this->success('', ['list' => $list]);
    }

    /**
     * 获取游戏列表（树状结构）
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取游戏列表（树状结构）"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/accompany/getGameList"),
        Apidoc\Query(name:"is_for_auth",type: "int",require: false,desc: "是否用于游戏认证场景:0=否,1=是(如果是，则排除已提交认证的游戏)",mock:"0"),
        Apidoc\Returned(name:"list",type: "array",desc: "游戏分类树状列表", children: [
            ["name" => "id", "type" => "int", "desc" => "分类ID"],
            ["name" => "name", "type" => "string", "desc" => "分类名称"],
            ["name" => "children", "type" => "array", "desc" => "游戏列表", "children" => [
                ["name" => "id", "type" => "int", "desc" => "游戏ID"],
                ["name" => "name", "type" => "string", "desc" => "游戏名称"],
                ["name" => "icon", "type" => "string", "desc" => "游戏图标URL"],
                ["name" => "category_id", "type" => "int", "desc" => "分类ID"],
                ["name" => "is_hot", "type" => "int", "desc" => "是否热门:0=否,1=是"],
            ]],
        ]),
    ]
    public function getGameList(): void
    {
        $userId = null;
        $isForAuth = $this->request->param('is_for_auth', 0) == 1;
        
        // 如果用于游戏认证场景，需要获取用户ID（此时需要登录）
        if ($isForAuth) {
            $userId = $this->auth->id;
        }
        
        $list = $this->accompanyService->getGameList($userId, $isForAuth);
        $this->success('', ['list' => $list]);
    }

    /**
     * 获取游戏详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取游戏详情"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/accompany/getGameDetail"),
        Apidoc\Query(name:"id",type: "int",require: true,desc: "游戏ID",mock:"1"),
        Apidoc\Returned(name:"info",type: "object",desc: "游戏详情", children: [
            ["name" => "id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "category_id", "type" => "int", "desc" => "分类ID"],
            ["name" => "category_name", "type" => "string", "desc" => "分类名称"],
            ["name" => "name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "icon", "type" => "string", "desc" => "游戏图标URL"],
            ["name" => "price_unit", "type" => "string", "desc" => "价格单位:hour=小时,round=局数"],
            ["name" => "accompany_types", "type" => "array", "desc" => "陪玩类型及各自的等级与表单配置（不包含明星级等级）", "children" => [
                ["name" => "type_id", "type" => "int", "desc" => "陪玩类型ID(原陪玩类型表:site_accompany_type.id，入驻/认证接口使用)"],
                ["name" => "type_name", "type" => "string", "desc" => "陪玩类型名称(如:娱乐陪/技术陪)"],
                ["name" => "game_type_id", "type" => "int", "desc" => "游戏陪玩类型ID(site_game_accompany_type.id)"],
                ["name" => "type_kind", "type" => "string", "desc" => "类型标识:entertainment=娱乐陪,technical=技术陪"],
                ["name" => "type_label", "type" => "string", "desc" => "类型名称:娱乐陪/技术陪"],
                ["name" => "form_config", "type" => "array", "desc" => "该类型的表单配置(JSON数组,包含字段定义、验证规则等)"],
                ["name" => "levels", "type" => "array", "desc" => "该类型下的等级列表（不包含明星级）", "children" => [
                    ["name" => "id", "type" => "int", "desc" => "等级ID"],
                    ["name" => "level_code", "type" => "string", "desc" => "等级编码:normal/level1/level2/level3"],
                    ["name" => "level_name", "type" => "string", "desc" => "等级名称"],
                    ["name" => "min_price", "type" => "float", "desc" => "该等级最低接单价格"],
                    ["name" => "max_price", "type" => "float", "desc" => "该等级最高接单价格"],
                    ["name" => "weigh", "type" => "int", "desc" => "权重(排序)"],
                ]],
            ]],
            ["name" => "is_hot", "type" => "int", "desc" => "是否热门:0=否,1=是"],
            ["name" => "status", "type" => "string", "desc" => "状态:enable=启用,disable=禁用"],
            ["name" => "weigh", "type" => "int", "desc" => "权重(排序)"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
            ["name" => "update_time", "type" => "string", "desc" => "更新时间,格式:Y-m-d H:i:s"],
        ]),
    ]
    public function getGameDetail(): void
    {
        $id = $this->request->param('id', 0);
        if (!$id) {
            $this->error('游戏ID不能为空');
        }

        $info = $this->accompanyService->getGameDetail((int)$id);
        if (!$info) {
            $this->error('游戏不存在');
        }

        $this->success('', ['info' => $info]);
    }

    /**
     * 根据游戏ID获取陪玩类型及等级（不包含明星级）
     * @throws Throwable
     */
    #[
        Apidoc\Title("根据游戏获取陪玩类型及等级"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/accompany/getGameAccompanyTypes"),
        Apidoc\Query(name:"game_id",type: "int",require: true,desc: "游戏ID",mock:"1"),
        Apidoc\Returned(name:"list",type: "array",desc: "陪玩类型及等级列表（已过滤明星级）", children: [
            ["name" => "type_id", "type" => "int", "desc" => "陪玩类型ID(原陪玩类型表:site_accompany_type.id)"],
            ["name" => "type_name", "type" => "string", "desc" => "陪玩类型名称(如:娱乐陪/技术陪)"],
            ["name" => "game_type_id", "type" => "int", "desc" => "游戏陪玩类型ID(site_game_accompany_type.id)"],
            ["name" => "type_kind", "type" => "string", "desc" => "类型标识:entertainment=娱乐陪,technical=技术陪"],
            ["name" => "type_label", "type" => "string", "desc" => "类型名称:娱乐陪/技术陪"],
            ["name" => "levels", "type" => "array", "desc" => "等级列表（不包含明星级）", "children" => [
                ["name" => "id", "type" => "int", "desc" => "等级ID"],
                ["name" => "level_code", "type" => "string", "desc" => "等级编码:normal/level1/level2/level3"],
                ["name" => "level_name", "type" => "string", "desc" => "等级名称"],
                ["name" => "min_price", "type" => "float", "desc" => "最低接单价格(元)"],
                ["name" => "max_price", "type" => "float", "desc" => "最高接单价格(元)"],
                ["name" => "weigh", "type" => "int", "desc" => "权重(排序)"],
            ]],
        ]),
    ]
    public function getGameAccompanyTypes(): void
    {
        $gameId = (int)$this->request->param('game_id', 0);
        if ($gameId <= 0) {
            $this->error('游戏ID不能为空');
        }

        $list = $this->accompanyService->getGameAccompanyTypes($gameId);
        if ($list === null) {
            $this->error('游戏不存在或已禁用');
        }

        $this->success('', ['list' => $list]);
    }

    /**
     * 搜索陪玩
     * @throws Throwable
     */
    #[
        Apidoc\Title("搜索陪玩"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/accompany/search"),
        Apidoc\Query(name:"keyword",type: "string",require: false,desc: "搜索关键词(搜索游戏名称、名片介绍、用户昵称、邀请码)"),
        Apidoc\Query(name:"game_id",type: "int",require: false,desc: "游戏ID(根据游戏筛选)"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Query(name:"rand_token",type: "string",require: false,desc: "随机分页token(首次不传/为空，翻页必须带上次返回值)"),
        Apidoc\Returned(name:"list",type: "array",desc: "陪玩列表",children:[
            ["name" => "id", "type" => "int", "desc" => "游戏名片ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "user_nickname", "type" => "string", "desc" => "用户昵称"],
            ["name" => "user_avatar", "type" => "string", "desc" => "用户头像"],
            ["name" => "invite_code", "type" => "string", "desc" => "用户邀请码"],
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "game_icon", "type" => "string", "desc" => "游戏图标"],
            ["name" => "price", "type" => "float", "desc" => "接单价格(每小时,元)"],
            ["name" => "rank_tag", "type" => "string", "desc" => "段位标签"],
            ["name" => "intro", "type" => "string", "desc" => "名片介绍"],
            ["name" => "home_image", "type" => "string", "desc" => "游戏主页图片"],
            ["name" => "voice_intro", "type" => "string", "desc" => "语音介绍"],
            ["name" => "voice_intro_duration", "type" => "int", "desc" => "语音介绍时长(秒)"],
            ["name" => "home_photos", "type" => "array", "desc" => "主页照片(JSON数组)"],
            ["name" => "is_complete", "type" => "int", "desc" => "信息是否完善"],
            ["name" => "is_priority", "type" => "int", "desc" => "是否优先展示:0=否,1=是"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
        Apidoc\Returned(name:"page",type: "int",desc: "当前页码"),
        Apidoc\Returned(name:"limit",type: "int",desc: "每页数量"),
        Apidoc\Returned(name:"rand_token",type: "string",desc: "随机分页token(翻页请携带)"),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function search(): void
    {
        $keyword = $this->request->param('keyword', '');
        $gameId = $this->request->param('game_id', 0);
        $page = $this->request->param('page', 1);
        $limit = $this->request->param('limit', 10);
        $randToken = $this->request->param('rand_token', '');

        $result = $this->accompanyService->searchAccompany([
            'keyword' => trim($keyword),
            'game_id' => (int)$gameId,
            'page' => (int)$page,
            'limit' => (int)$limit,
            'rand_token' => trim((string)$randToken),
        ]);

        $this->success('', $result);
    }

    /**
     * 陪玩入驻
     * @throws Throwable
     */
    #[
        Apidoc\Title("陪玩入驻"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/accompany/apply"),
        Apidoc\Param(name:"game_id",type: "int",require: true,desc: "选择的游戏ID",mock:"1"),
        Apidoc\Param(name:"type_id",type: "int",require: true,desc: "陪玩类型ID(原陪玩类型表ID,从getGameAccompanyTypes返回的type_id获取)",mock:"1"),
        Apidoc\Param(name:"level_id",type: "int",require: true,desc: "陪玩类型等级ID(从getGameAccompanyTypes或游戏详情返回的levels.id获取)",mock:"1"),
        Apidoc\Param(name:"mobile",type: "string",require: true,desc: "手机号",mock:"13800138000"),
        Apidoc\Param(name:"email",type: "string",require: true,desc: "邮箱",mock:"example@example.com"),
        Apidoc\Param(name:"birthday",type: "string",require: false,desc: "生日(格式:Y-m-d)",mock:"1990-01-01"),
        Apidoc\Param(name:"voice_auth",type: "string",require: true,desc: "语音认证(文件URL)",mock:"/storage/default/xxx.mp3"),
        Apidoc\Param(name:"voice_auth_duration",type: "int",require: false,desc: "语音认证时长(秒)",mock:"30"),
        Apidoc\Param(name:"real_photo",type: "string",require: true,desc: "真人照片(文件URL)",mock:"/storage/default/xxx.jpg"),
        Apidoc\Returned(name:"id",type: "int",desc: "陪玩ID"),
    ]
    public function apply(): void
    {
        $userId = $this->auth->id;
        $data = $this->request->only([ 'game_id', 'type_id', 'level_id', 'mobile', 'email', 'birthday', 'voice_auth', 'voice_auth_duration', 'real_photo']);

        try {
            $id = $this->accompanyService->apply($userId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('申请成功，等待审核', ['id' => $id]);
    }

    /**
     * 获取陪玩入驻详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取陪玩入驻详情"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/accompany/getApplyDetail"),
        Apidoc\Returned(name:"is_applied",type: "bool",desc: "是否已申请入驻"),
        Apidoc\Returned(name:"info",type: "object",desc: "入驻信息(未申请时返回null)", children: [
            ["name" => "id", "type" => "int", "desc" => "陪玩ID"],
            ["name" => "type_id", "type" => "int", "desc" => "陪玩类型ID"],
            ["name" => "type_name", "type" => "string", "desc" => "陪玩类型名称"],
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "level_id", "type" => "int", "desc" => "陪玩等级ID(默认等级，关联game_accompany_level)"],
            ["name" => "level_code", "type" => "string", "desc" => "陪玩等级编码"],
            ["name" => "level_name", "type" => "string", "desc" => "陪玩等级名称"],
            ["name" => "mobile", "type" => "string", "desc" => "手机号"],
            ["name" => "email", "type" => "string", "desc" => "邮箱"],
            ["name" => "birthday", "type" => "string", "desc" => "生日(格式:Y-m-d)"],
            ["name" => "voice_auth", "type" => "string", "desc" => "语音认证(文件URL)"],
            ["name" => "voice_auth_duration", "type" => "int", "desc" => "语音认证时长(秒)"],
            ["name" => "real_photo", "type" => "string", "desc" => "真人照片(文件URL)"],
            ["name" => "audit_status", "type" => "string", "desc" => "审核状态:pending=待审核,pass=审核通过,reject=审核拒绝"],
            ["name" => "audit_remark", "type" => "string", "desc" => "审核备注(驳回原因，当audit_status=reject时显示)"],
            ["name" => "audit_time", "type" => "string", "desc" => "审核时间,格式:Y-m-d H:i:s"],
            ["name" => "status", "type" => "string", "desc" => "状态:enable=启用,disable=禁用"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
    ]
    public function getApplyDetail(): void
    {
        $userId = $this->auth->id;
        $info = $this->accompanyService->getApplyDetail($userId);
        $this->success('', [
            'is_applied' => $info !== null,
            'info' => $info,
        ]);
    }

    /**
     * 重新申请陪玩入驻（驳回后重新提交）
     * 说明：被驳回后可使用此接口修改信息重新申请，所有字段为可选，未传的字段将保留原值
     * @throws Throwable
     */
    #[
        Apidoc\Title("重新申请陪玩入驻"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/accompany/reapply"),
        Apidoc\Param(name:"game_id",type: "int",require: false,desc: "选择的游戏ID(可选，不传则保留原值)",mock:"1"),
        Apidoc\Param(name:"type_id",type: "int",require: false,desc: "陪玩类型ID(可选，不传则保留原值)",mock:"1"),
        Apidoc\Param(name:"mobile",type: "string",require: false,desc: "手机号(可选，不传则保留原值)",mock:"13800138000"),
        Apidoc\Param(name:"email",type: "string",require: false,desc: "邮箱(可选，不传则保留原值)",mock:"example@example.com"),
        Apidoc\Param(name:"birthday",type: "string",require: false,desc: "生日(格式:Y-m-d，可选)",mock:"1990-01-01"),
        Apidoc\Param(name:"voice_auth",type: "string",require: false,desc: "语音认证(文件URL，可选，不传则保留原值)",mock:"/storage/default/xxx.mp3"),
        Apidoc\Param(name:"voice_auth_duration",type: "int",require: false,desc: "语音认证时长(秒，可选)",mock:"30"),
        Apidoc\Param(name:"real_photo",type: "string",require: false,desc: "真人照片(文件URL，可选，不传则保留原值)",mock:"/storage/default/xxx.jpg"),
        Apidoc\Returned(name:"id",type: "int",desc: "陪玩ID"),
    ]
    public function reapply(): void
    {
        $userId = $this->auth->id;
        $data = $this->request->only(['game_id', 'type_id', 'mobile', 'email', 'birthday', 'voice_auth', 'voice_auth_duration', 'real_photo']);

        try {
            $id = $this->accompanyService->reapply($userId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('重新申请成功，等待审核', ['id' => $id]);
    }

    /**
     * 获取我的陪玩信息
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取我的陪玩信息"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/accompany/getMyInfo"),
        Apidoc\Returned(name:"info",type: "object",desc: "陪玩信息", children: [
            ["name" => "id", "type" => "int", "desc" => "陪玩ID"],
            ["name" => "type_id", "type" => "int", "desc" => "陪玩类型ID"],
            ["name" => "type_name", "type" => "string", "desc" => "陪玩类型名称"],
            ["name" => "invite_code", "type" => "string", "desc" => "用户邀请码"],
            ["name" => "mobile", "type" => "string", "desc" => "手机号"],
            ["name" => "email", "type" => "string", "desc" => "邮箱"],
            ["name" => "birthday", "type" => "string", "desc" => "生日(格式:Y-m-d)"],
            ["name" => "voice_auth", "type" => "string", "desc" => "语音认证(文件URL)"],
            ["name" => "real_photo", "type" => "string", "desc" => "真人照片(文件URL)"],
            ["name" => "rating", "type" => "float", "desc" => "评分(最高5分)"],
            ["name" => "order_count", "type" => "int", "desc" => "接单量"],
            ["name" => "presence_status", "type" => "string", "desc" => "心跳在线:online|offline"],
            ["name" => "work_status", "type" => "string", "desc" => "接单中:idle|busy"],
            ["name" => "online_state", "type" => "string", "desc" => "合并态:offline|online|busy(前端优先)"],
            ["name" => "last_seen", "type" => "int", "desc" => "最近心跳时间戳"],
            ["name" => "online_status", "type" => "string", "desc" => "兼容(deprecated):offline|online,由online_state映射"],
            ["name" => "audit_status", "type" => "string", "desc" => "审核状态:pending=待审核,pass=审核通过,reject=审核拒绝"],
            ["name" => "audit_remark", "type" => "string", "desc" => "审核备注"],
            ["name" => "audit_time", "type" => "string", "desc" => "审核时间,格式:Y-m-d H:i:s"],
            ["name" => "status", "type" => "string", "desc" => "状态:enable=启用,disable=禁用"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
    ]
    public function getMyInfo(): void
    {
        $userId = $this->auth->id;
        $info = $this->accompanyService->getMyInfo($userId);
        if (!$info) {
            $this->success('', ['info' => null]);
        } else {
            $this->success('', ['info' => $info]);
        }
    }

    /**
     * 申请游戏认证
     * @throws Throwable
     */
    #[
        Apidoc\Title("申请游戏认证"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/accompany/applyGameAuth"),
        Apidoc\Param(name:"game_id",type: "int",require: true,desc: "游戏ID",mock:"1"),
        Apidoc\Param(name:"type_id",type: "int",require: true,desc: "陪玩类型ID(如:娱乐陪/技术陪)",mock:"1"),
        Apidoc\Param(name:"level_id",type: "int",require: true,desc: "陪玩等级ID(来自游戏陪玩等级列表)",mock:"1"),
        Apidoc\Param(name:"skill_intro",type: "string",require: false,desc: "技能介绍",mock:"擅长中单，段位黄金"),
        Apidoc\Param(name:"form_data",type: "object",require: false,desc: "表单数据(JSON对象,根据游戏表单配置填写,如:{\"段位\":\"黄金\",\"擅长位置\":\"中单\"})",mock:"{\"段位\":\"黄金\",\"擅长位置\":\"中单\"}"),
        Apidoc\Returned(name:"id",type: "int",desc: "游戏认证ID"),
    ]
    public function applyGameAuth(): void
    {
        $userId = $this->auth->id;
        $data = $this->request->only(['game_id', 'type_id', 'level_id', 'skill_intro', 'form_data']);

        // 处理form_data，如果是JSON字符串则解析
        if (!empty($data['form_data']) && is_string($data['form_data'])) {
            $formData = json_decode($data['form_data'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $data['form_data'] = $formData;
            } else {
                $data['form_data'] = [];
            }
        }

        try {
            $id = $this->accompanyService->applyGameAuth($userId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('申请成功，等待审核', ['id' => $id]);
    }

    /**
     * 获取我的游戏认证列表
     * 只获取未审核通过的认证列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取我的游戏认证列表"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/accompany/getMyGameAuthList"),
        Apidoc\Returned(name:"list",type: "array",desc: "游戏认证列表", children: [
            ["name" => "id", "type" => "int", "desc" => "游戏认证ID"],
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "game_icon", "type" => "string", "desc" => "游戏图标URL"],
            ["name" => "skill_intro", "type" => "string", "desc" => "技能介绍"],
            ["name" => "form_data", "type" => "object", "desc" => "表单数据(JSON对象)"],
            ["name" => "audit_status", "type" => "string", "desc" => "审核状态:pending=待审核,pass=审核通过,reject=审核拒绝"],
            ["name" => "audit_remark", "type" => "string", "desc" => "审核备注"],
            ["name" => "audit_time", "type" => "string", "desc" => "审核时间,格式:Y-m-d H:i:s"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
    ]
    public function getMyGameAuthList(): void
    {
        $userId = $this->auth->id;
        $list = $this->accompanyService->getMyGameAuthList($userId);
        $this->success('', ['list' => $list]);
    }

    /**
     * 获取游戏认证详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取游戏认证详情"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/accompany/getGameAuthDetail"),
        Apidoc\Query(name:"id",type: "int",require: true,desc: "游戏认证ID",mock:"1"),
        Apidoc\Returned(name:"info",type: "object",desc: "游戏认证详情", children: [
            ["name" => "id", "type" => "int", "desc" => "游戏认证ID"],
            ["name" => "accompany_id", "type" => "int", "desc" => "陪玩ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "invite_code", "type" => "string", "desc" => "用户邀请码"],
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "game_icon", "type" => "string", "desc" => "游戏图标URL"],
            ["name" => "type_id", "type" => "int", "desc" => "陪玩类型ID"],
            ["name" => "type_name", "type" => "string", "desc" => "陪玩类型名称"],
            ["name" => "level_id", "type" => "int", "desc" => "陪玩等级ID(关联game_accompany_level)"],
            ["name" => "level_code", "type" => "string", "desc" => "陪玩等级编码"],
            ["name" => "level_name", "type" => "string", "desc" => "陪玩等级名称"],
            ["name" => "skill_intro", "type" => "string", "desc" => "技能介绍"],
            ["name" => "form_data", "type" => "object", "desc" => "表单数据(JSON对象)"],
            ["name" => "audit_status", "type" => "string", "desc" => "审核状态:pending=待审核,pass=审核通过,reject=审核拒绝"],
            ["name" => "audit_remark", "type" => "string", "desc" => "审核备注"],
            ["name" => "audit_time", "type" => "string", "desc" => "审核时间,格式:Y-m-d H:i:s"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
            ["name" => "update_time", "type" => "string", "desc" => "更新时间,格式:Y-m-d H:i:s"],
        ]),
    ]
    public function getGameAuthDetail(): void
    {
        $id = $this->request->param('id', 0);
        if (!$id) {
            $this->error('游戏认证ID不能为空');
        }

        $userId = $this->auth->id;
        $info = $this->accompanyService->getGameAuthDetail((int)$id, $userId);
        if (!$info) {
            $this->error('游戏认证不存在或无权限访问');
        }

        $this->success('', ['info' => $info]);
    }

    /**
     * 获取我的游戏名片列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取我的游戏名片列表"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/accompany/getMyGameCardList"),
        Apidoc\Returned(name:"list",type: "array",desc: "游戏名片列表", children: [
            ["name" => "id", "type" => "int", "desc" => "游戏名片ID"],
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "game_icon", "type" => "string", "desc" => "游戏图标URL"],
            ["name" => "price_unit", "type" => "string", "desc" => "价格单位:hour=小时,round=局数"],
            ["name" => "price", "type" => "float", "desc" => "接单价格(每小时,元)"],
            ["name" => "type_id", "type" => "int", "desc" => "陪玩类型ID(关联site_accompany_type)"],
            ["name" => "type_label", "type" => "string", "desc" => "陪玩类型名称:娱乐陪/技术陪"],
            ["name" => "level_id", "type" => "int", "desc" => "陪玩等级ID"],
            ["name" => "level_code", "type" => "string", "desc" => "陪玩等级编码"],
            ["name" => "level_name", "type" => "string", "desc" => "陪玩等级名称"],
            ["name" => "level_min_price", "type" => "float", "desc" => "该等级最低价格"],
            ["name" => "level_max_price", "type" => "float", "desc" => "该等级最高价格"],
            ["name" => "rank_tag", "type" => "string", "desc" => "段位标签"],
            ["name" => "intro", "type" => "string", "desc" => "名片介绍"],
            ["name" => "home_image", "type" => "string", "desc" => "游戏主页图片(文件URL)"],
            ["name" => "voice_intro", "type" => "string", "desc" => "语音介绍(文件URL)"],
            ["name" => "voice_intro_duration", "type" => "int", "desc" => "语音介绍时长(秒)"],
            ["name" => "home_photos", "type" => "array", "desc" => "主页照片(文件URL数组)"],
            ["name" => "price_audit_status", "type" => "string", "desc" => "价格审核状态:none=无需审核,pending=待审核,pass=审核通过,reject=审核拒绝"],
            ["name" => "price_audit_remark", "type" => "string", "desc" => "价格审核备注"],
            ["name" => "price_audit_time", "type" => "string", "desc" => "价格审核时间,格式:Y-m-d H:i:s"],
            ["name" => "is_complete", "type" => "int", "desc" => "信息是否完善:0=未完善,1=已完善"],
            ["name" => "is_priority", "type" => "int", "desc" => "是否优先展示:0=否,1=是"],
            ["name" => "status", "type" => "string", "desc" => "状态:enable=启用,disable=禁用"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
    ]
    public function getMyGameCardList(): void
    {
        $userId = $this->auth->id;
        $list = $this->accompanyService->getMyGameCardList($userId);
        $this->success('', ['list' => $list]);
    }

    /**
     * 获取游戏名片详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取游戏名片详情"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/accompany/getGameCardDetail"),
        Apidoc\Query(name:"id",type: "int",require: true,desc: "游戏名片ID",mock:"1"),
        Apidoc\Returned(name:"info",type: "object",desc: "游戏名片详情", children: [
            ["name" => "id", "type" => "int", "desc" => "游戏名片ID"],
            ["name" => "accompany_id", "type" => "int", "desc" => "陪玩ID"],
            ["name" => "user_id", "type" => "int", "desc" => "用户ID"],
            ["name" => "invite_code", "type" => "string", "desc" => "用户邀请码"],
            ["name" => "game_id", "type" => "int", "desc" => "游戏ID"],
            ["name" => "game_name", "type" => "string", "desc" => "游戏名称"],
            ["name" => "game_icon", "type" => "string", "desc" => "游戏图标URL"],
            ["name" => "price_unit", "type" => "string", "desc" => "价格单位:hour=小时,round=局数"],
            ["name" => "price", "type" => "float", "desc" => "接单价格"],
            ["name" => "type_id", "type" => "int", "desc" => "陪玩类型ID(关联site_accompany_type)"],
            ["name" => "type_label", "type" => "string", "desc" => "陪玩类型名称:娱乐陪/技术陪"],
            ["name" => "level_id", "type" => "int", "desc" => "陪玩等级ID"],
            ["name" => "level_code", "type" => "string", "desc" => "陪玩等级编码"],
            ["name" => "level_name", "type" => "string", "desc" => "陪玩等级名称"],
            ["name" => "level_min_price", "type" => "float", "desc" => "该等级最低价格"],
            ["name" => "level_max_price", "type" => "float", "desc" => "该等级最高价格"],
            ["name" => "rank_tag", "type" => "string", "desc" => "段位标签"],
            ["name" => "intro", "type" => "string", "desc" => "名片介绍"],
            ["name" => "home_image", "type" => "string", "desc" => "游戏主页图片(文件URL)"],
            ["name" => "voice_intro", "type" => "string", "desc" => "语音介绍(文件URL)"],
            ["name" => "voice_intro_duration", "type" => "int", "desc" => "语音介绍时长(秒)"],
            ["name" => "home_photos", "type" => "array", "desc" => "主页照片(JSON数组)"],
            ["name" => "is_priority", "type" => "int", "desc" => "是否优先展示:0=否,1=是"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
    ]
    public function getGameCardDetail(): void
    {
        $id = $this->request->param('id', 0);
        if (!$id) {
            $this->error('游戏名片ID不能为空');
        }

        try {
            $info = $this->accompanyService->getGameCardDetail((int)$id);

        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $this->success('', ['info' => $info]);
    }

    /**
     * 编辑游戏名片
     * @throws Throwable
     */
    #[
        Apidoc\Title("编辑游戏名片"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/accompany/editGameCard"),
        Apidoc\Param(name:"game_id",type: "int",require: true,desc: "游戏ID",mock:"1"),
        Apidoc\Param(name:"price",type: "float",require: true,desc: "接单价格(每小时,元)",mock:"60.00"),
        Apidoc\Param(name:"rank_tag",type: "string",require: false,desc: "段位标签",mock:"黄金"),
        Apidoc\Param(name:"intro",type: "string",require: false,desc: "名片介绍",mock:"专业陪玩，技术过硬"),
        Apidoc\Param(name:"home_image",type: "string",require: false,desc: "游戏主页图片(文件URL)",mock:"/storage/default/xxx.jpg"),
        Apidoc\Param(name:"voice_intro",type: "string",require: false,desc: "语音介绍(文件URL)",mock:"/storage/default/xxx.mp3"),
        Apidoc\Param(name:"voice_intro_duration",type: "int",require: false,desc: "语音介绍时长(秒)",mock:"30"),
        Apidoc\Param(name:"home_photos",type: "array",require: false,desc: "主页照片(文件URL数组,最多3张,如:[\"/storage/default/xxx1.jpg\",\"/storage/default/xxx2.jpg\"])"),
        Apidoc\Param(name:"is_priority",type: "int",require: false,desc: "是否优先展示:0=否,1=是",mock:"1"),
        Apidoc\Returned(name:"id",type: "int",desc: "游戏名片ID"),
        Apidoc\Returned(name:"price_audit_status",type: "string",desc: "价格审核状态:none=无需审核,pending=待审核"),
    ]
    public function editGameCard(): void
    {
        $userId = $this->auth->id;
        $data = $this->request->only(['game_id', 'price', 'rank_tag', 'intro', 'home_image', 'voice_intro', 'voice_intro_duration', 'home_photos', 'is_priority']);

        // 处理home_photos，如果是JSON字符串则解析
        if (!empty($data['home_photos']) && is_string($data['home_photos'])) {
            $homePhotos = json_decode($data['home_photos'], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($homePhotos)) {
                $data['home_photos'] = $homePhotos;
            } else {
                $data['home_photos'] = [];
            }
        }

        try {
            $id = $this->accompanyService->editGameCard($userId, $data);
            // 获取价格审核状态
            $accompany = \app\admin\model\accompany\Accompany::where('user_id', $userId)->find();
            if (!$accompany) {
                throw new \Exception('陪玩信息不存在');
            }
            $gameCard = \app\admin\model\accompany\GameCard::where('accompany_id', $accompany->id)
                ->where('game_id', $data['game_id'])
                ->find();
            $priceAuditStatus = $gameCard ? $gameCard->price_audit_status : 'none';
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('保存成功', ['id' => $id, 'price_audit_status' => $priceAuditStatus]);
    }

    /**
     * 获取陪玩手册列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取陪玩手册列表"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/accompany/getManualList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Returned(name:"list",type: "array",desc: "陪玩手册列表", children: [
            ["name" => "id", "type" => "int", "desc" => "ID"],
            ["name" => "title", "type" => "string", "desc" => "标题"],
            ["name" => "content", "type" => "string", "desc" => "内容(富文本)"],
            ["name" => "weigh", "type" => "int", "desc" => "权重(排序)"],
            ["name" => "status", "type" => "string", "desc" => "状态:enable=启用,disable=禁用"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getManualList(): void
    {
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);

        $list = \app\admin\model\accompany\Manual::where('status', 'enable')
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ]);

        $result = [];
        foreach ($list->items() as $item) {
            $result[] = [
                'id' => $item->id,
                'title' => $item->title ?? '',
                'content' => $item->content ?? '',
                'weigh' => intval($item->weigh ?? 0),
                'status' => $item->status ?? 'enable',
                'create_time' => $item->create_time ? date('Y-m-d H:i:s', $item->create_time) : '',
            ];
        }

        $this->success('', [
            'list' => $result,
            'total' => $list->total(),
        ]);
    }

    /**
     * 获取陪玩手册详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取陪玩手册详情"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/accompany/getManualDetail"),
        Apidoc\Query(name:"id",type: "int",require: true,desc: "手册ID"),
        Apidoc\Returned(name:"id",type: "int",desc: "ID"),
        Apidoc\Returned(name:"title",type: "string",desc: "标题"),
        Apidoc\Returned(name:"content",type: "string",desc: "内容(富文本)"),
        Apidoc\Returned(name:"weigh",type: "int",desc: "权重(排序)"),
        Apidoc\Returned(name:"status",type: "string",desc: "状态:enable=启用,disable=禁用"),
        Apidoc\Returned(name:"create_time",type: "string",desc: "创建时间,格式:Y-m-d H:i:s"),
    ]
    public function getManualDetail(): void
    {
        $id = (int)$this->request->param('id', 0);

        if ($id <= 0) {
            $this->error('手册ID不能为空');
            return;
        }

        $manual = \app\admin\model\accompany\Manual::where('id', $id)
            ->where('status', 'enable')
            ->find();

        if (!$manual) {
            $this->error('手册不存在或已禁用');
            return;
        }

        $this->success('', [
            'id' => $manual->id,
            'title' => $manual->title ?? '',
            'content' => $manual->content ?? '',
            'weigh' => intval($manual->weigh ?? 0),
            'status' => $manual->status ?? 'enable',
            'create_time' => $manual->create_time ? date('Y-m-d H:i:s', $manual->create_time) : '',
        ]);
    }

    /**
     * 设置陪玩上线状态
     * @throws Throwable
     */
    #[
        Apidoc\Title("设置陪玩上线状态(已废弃)"),
        Apidoc\Tag("陪玩管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/accompany/setOnlineStatus"),
        Apidoc\Param(name:"status",type: "string",require: true,desc: "原参数 online|offline，现已忽略",mock:"online"),
        Apidoc\Returned(name:"message",type: "string",desc: "固定返回提示：请使用心跳接口维护在线态"),
    ]
    public function setOnlineStatus(): void
    {
        $userId = $this->auth->id;
        $status = $this->request->post('status', '');
        try {
            $this->accompanyService->setOnlineStatus($userId,$status);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return;
        }
        $this->success('');
    }

}
