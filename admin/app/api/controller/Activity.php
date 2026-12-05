<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\admin\model\activity\Activity as ActivityModel;
use app\admin\model\activity\ActivityReward;
use app\admin\model\activity\ActivityRegistration;
use app\common\service\ActivityService;
use app\common\service\GoEasyMessageService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("活动管理")]
class Activity extends Frontend
{
    protected array $noNeedLogin = ['getActivityList', 'getActivityDetail'];

    protected ActivityService $activityService;

    public function initialize(): void
    {
        parent::initialize();
        $this->activityService = new ActivityService();
    }

    /**
     * 获取活动列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取活动列表"),
        Apidoc\Tag("活动管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/activity/getActivityList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Query(name:"type",type: "string",require: false,desc: "活动类型:normal=普通活动,lottery=抽奖活动,guaranteed=百分百中奖"),
        Apidoc\Query(name:"scope",type: "string",require: false,desc: "活动范围:platform=平台活动,club=俱乐部活动"),
        Apidoc\Query(name:"merchant_id",type: "int",require: false,desc: "俱乐部ID(scope=club时可选)"),
        Apidoc\Query(name:"keyword",type: "string",require: false,desc: "关键词(标题/描述模糊搜索)"),
        Apidoc\Query(name:"status",type: "string",require: false,desc: "状态筛选:ongoing=进行中,ended=已结束,upcoming=未开始"),
        Apidoc\Returned(name:"list",type: "array",desc: "活动列表", children: [
            ["name" => "id", "type" => "int", "desc" => "活动ID"],
            ["name" => "type", "type" => "string", "desc" => "活动类型"],
            ["name" => "scope", "type" => "string", "desc" => "活动范围"],
            ["name" => "merchant_id", "type" => "int", "desc" => "俱乐部ID"],
            ["name" => "merchant_name", "type" => "string", "desc" => "俱乐部名称"],
            ["name" => "cover", "type" => "string", "desc" => "封面图片URL"],
            ["name" => "title", "type" => "string", "desc" => "活动标题"],
            ["name" => "description", "type" => "string", "desc" => "活动描述"],
            ["name" => "start_time", "type" => "string", "desc" => "活动开始时间,格式:Y-m-d H:i:s"],
            ["name" => "end_time", "type" => "string", "desc" => "活动结束时间,格式:Y-m-d H:i:s"],
            ["name" => "is_drawn", "type" => "int", "desc" => "是否已开奖:0=未开奖,1=已开奖"],
            ["name" => "participation_type", "type" => "string", "desc" => "参与条件类型"],
            ["name" => "registration_count", "type" => "int", "desc" => "报名人数"],
            ["name" => "activity_status", "type" => "string", "desc" => "活动状态:ongoing=进行中,ended=已结束,upcoming=未开始"],
            ["name" => "is_registered", "type" => "bool", "desc" => "当前用户是否已参加"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getActivityList(): void
    {
        $params = $this->request->only(['page', 'limit', 'type', 'scope', 'merchant_id', 'keyword', 'status']);
        $page = (int)($params['page'] ?? 1);
        $limit = (int)($params['limit'] ?? 10);

        $where = [];
        $where[] = ['status', '=', 'enable'];
        
        if (!empty($params['type'])) {
            $where[] = ['type', '=', $params['type']];
        }
        
        if (!empty($params['scope'])) {
            $where[] = ['scope', '=', $params['scope']];
            if ($params['scope'] === 'club' && !empty($params['merchant_id'])) {
                $where[] = ['merchant_id', '=', $params['merchant_id']];
            } elseif ($params['scope'] === 'platform') {
                $where[] = ['merchant_id', '=', 0];
            }
        }
        
        if (!empty($params['keyword'])) {
            $where[] = ['title|description', 'like', '%' . $params['keyword'] . '%'];
        }

        $now = time();
        
        // 状态筛选
        if (!empty($params['status'])) {
            switch ($params['status']) {
                case 'ongoing':
                    $where[] = ['start_time', '<=', $now];
                    $where[] = ['end_time', '>=', $now];
                    break;
                case 'ended':
                    $where[] = ['end_time', '<', $now];
                    break;
                case 'upcoming':
                    $where[] = ['start_time', '>', $now];
                    break;
            }
        }

        $list = ActivityModel::where($where)
            ->order('weigh', 'desc')
            ->order('id', 'desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ]);

        $result = [];
        foreach ($list->items() as $item) {
            $merchantName = '';
            if ($item->merchant_id > 0) {
                $merchant = \app\admin\model\merchant\Club::find($item->merchant_id);
                $merchantName = $merchant ? $merchant->club_name : '';
            }

            // 计算活动状态
            $activityStatus = 'ongoing';
            if ($item->start_time > $now) {
                $activityStatus = 'upcoming';
            } elseif ($item->end_time < $now) {
                $activityStatus = 'ended';
            }

            // 报名人数
            $registrationCount = ActivityRegistration::where('activity_id', $item->id)->count();

            // 检查当前用户是否已报名
            $isRegistered = false;
            if ($this->auth->isLogin()) {
                $registration = ActivityRegistration::where('activity_id', $item->id)
                    ->where('user_id', $this->auth->id)
                    ->find();
                $isRegistered = !empty($registration);
            }

            $result[] = [
                'id' => $item->id,
                'type' => $item->type ?? '',
                'scope' => $item->scope ?? '',
                'merchant_id' => intval($item->merchant_id ?? 0),
                'merchant_name' => $merchantName,
                'cover' => $item->cover ?? '',
                'title' => $item->title ?? '',
                'description' => $item->description ?? '',
                'start_time' => $item->start_time ? date('Y-m-d H:i:s', $item->start_time) : '',
                'end_time' => $item->end_time ? date('Y-m-d H:i:s', $item->end_time) : '',
                'is_drawn' => intval($item->is_drawn ?? 0),
                'participation_type' => $item->participation_type ?? '',
                'registration_count' => $registrationCount,
                'activity_status' => $activityStatus,
                'is_registered' => $isRegistered,
            ];
        }

        $this->success('', [
            'list' => $result,
            'total' => $list->total(),
        ]);
    }

    /**
     * 获取活动详情
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取活动详情"),
        Apidoc\Tag("活动管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/activity/getActivityDetail"),
        Apidoc\Query(name:"id",type: "int",require: true,desc: "活动ID",mock:"1"),
        Apidoc\Returned(name:"info",type: "object",desc: "活动详情", children: [
            ["name" => "id", "type" => "int", "desc" => "活动ID"],
            ["name" => "type", "type" => "string", "desc" => "活动类型"],
            ["name" => "scope", "type" => "string", "desc" => "活动范围"],
            ["name" => "merchant_id", "type" => "int", "desc" => "俱乐部ID"],
            ["name" => "merchant_name", "type" => "string", "desc" => "俱乐部名称"],
            ["name" => "cover", "type" => "string", "desc" => "封面图片URL"],
            ["name" => "title", "type" => "string", "desc" => "活动标题"],
            ["name" => "description", "type" => "string", "desc" => "活动描述"],
            ["name" => "detail", "type" => "string", "desc" => "活动详情(富文本)"],
            ["name" => "start_time", "type" => "string", "desc" => "活动开始时间"],
            ["name" => "end_time", "type" => "string", "desc" => "活动结束时间"],
            ["name" => "is_drawn", "type" => "int", "desc" => "是否已开奖"],
            ["name" => "draw_time", "type" => "string", "desc" => "开奖时间"],
            ["name" => "participation_type", "type" => "string", "desc" => "参与条件类型"],
            ["name" => "participation_tag_id", "type" => "int", "desc" => "标签ID"],
            ["name" => "participation_view_count", "type" => "int", "desc" => "浏览量要求"],
            ["name" => "registration_count", "type" => "int", "desc" => "报名人数"],
            ["name" => "activity_status", "type" => "string", "desc" => "活动状态"],
            ["name" => "is_registered", "type" => "bool", "desc" => "当前用户是否已报名"],
            ["name" => "rewards", "type" => "array", "desc" => "奖励列表"],
        ]),
    ]
    public function getActivityDetail(): void
    {
        $id = (int)$this->request->param('id', 0);
        if (!$id) {
            $this->error('活动ID不能为空');
        }

        $activity = ActivityModel::where('id', $id)
            ->where('status', 'enable')
            ->find();

        if (!$activity) {
            $this->error('活动不存在或已禁用');
        }

        $merchantName = '';
        if ($activity->merchant_id > 0) {
            $merchant = \app\admin\model\merchant\Club::find($activity->merchant_id);
            $merchantName = $merchant ? $merchant->club_name : '';
        }

        // 获取奖励列表
        $rewards = ActivityReward::where('activity_id', $id)
            ->order('weigh', 'desc')
            ->order('id', 'asc')
            ->select();

        $rewardList = [];
        foreach ($rewards as $reward) {
            $rewardName = $reward->reward_name;
            if (empty($rewardName)) {
                switch ($reward->reward_type) {
                    case 'score':
                        $rewardName = $reward->reward_value . '积分';
                        break;
                    case 'diamond':
                        $rewardName = $reward->reward_value . '钻石';
                        break;
                    default:
                        $rewardName = '奖品';
                }
            }
            $rewardList[] = [
                'id' => $reward->id,
                'reward_type' => $reward->reward_type ?? '',
                'reward_name' => $rewardName,
                'reward_value' => intval($reward->reward_value ?? 0),
                'reward_quantity' => intval($reward->reward_quantity ?? 0),
            ];
        }

        $now = time();
        $activityStatus = 'ongoing';
        if ($activity->start_time > $now) {
            $activityStatus = 'upcoming';
        } elseif ($activity->end_time < $now) {
            $activityStatus = 'ended';
        }

        // 报名人数
        $registrationCount = ActivityRegistration::where('activity_id', $id)->count();

        // 检查当前用户是否已报名
        $isRegistered = false;
        if ($this->auth->isLogin()) {
            $registration = ActivityRegistration::where('activity_id', $id)
                ->where('user_id', $this->auth->id)
                ->find();
            $isRegistered = !empty($registration);
        }

        $this->success('', [
            'info' => [
                'id' => $activity->id,
                'type' => $activity->type ?? '',
                'scope' => $activity->scope ?? '',
                'merchant_id' => intval($activity->merchant_id ?? 0),
                'merchant_name' => $merchantName,
                'cover' => $activity->cover ?? '',
                'title' => $activity->title ?? '',
                'description' => $activity->description ?? '',
                'detail' => $activity->detail ?? '',
                'start_time' => $activity->start_time ? date('Y-m-d H:i:s', $activity->start_time) : '',
                'end_time' => $activity->end_time ? date('Y-m-d H:i:s', $activity->end_time) : '',
                'is_drawn' => intval($activity->is_drawn ?? 0),
                'draw_time' => $activity->draw_time ? date('Y-m-d H:i:s', $activity->draw_time) : '',
                'participation_type' => $activity->participation_type ?? '',
                'participation_tag_id' => intval($activity->participation_tag_id ?? 0),
                'participation_view_count' => intval($activity->participation_view_count ?? 0),
                'registration_count' => $registrationCount,
                'activity_status' => $activityStatus,
                'is_registered' => $isRegistered,
                'rewards' => $rewardList,
            ],
        ]);
    }

    /**
     * 活动报名
     * @throws Throwable
     */
    #[
        Apidoc\Title("活动报名"),
        Apidoc\Tag("活动管理"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/activity/register"),
        Apidoc\Param(name:"activity_id",type: "int",require: true,desc: "活动ID"),
        Apidoc\Param(name:"name",type: "string",require: true,desc: "姓名"),
        Apidoc\Param(name:"mobile",type: "string",require: true,desc: "手机号"),
        Apidoc\Returned(name:"registration_id",type: "int",desc: "报名ID"),
    ]
    public function register(): void
    {
        $userId = $this->auth->id;
        $activityId = (int)$this->request->post('activity_id', 0);
        $name = trim($this->request->post('name', ''));
        $mobile = trim($this->request->post('mobile', ''));

        if ($activityId <= 0) {
            $this->error('活动ID不能为空');
        }

        if (empty($name)) {
            $this->error('姓名不能为空');
        }

        if (empty($mobile)) {
            $this->error('手机号不能为空');
        }

        try {
            $registrationId = $this->activityService->register($userId, $activityId, $name, $mobile);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }

        $activity = ActivityModel::find($activityId);
        if ($activity) {
            GoEasyMessageService::notifyCouponActivityJoinSuccess($userId, (string)$activity->title);
        }

        $this->success('报名成功', ['registration_id' => $registrationId]);
    }

    /**
     * 获取我的报名列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取我的报名列表"),
        Apidoc\Tag("活动管理"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/activity/getMyRegistrationList"),
        Apidoc\Query(name:"page",type: "int",require: false,desc: "页码",default:"1"),
        Apidoc\Query(name:"limit",type: "int",require: false,desc: "每页数量",default:"10"),
        Apidoc\Returned(name:"list",type: "array",desc: "报名列表", children: [
            ["name" => "id", "type" => "int", "desc" => "报名ID"],
            ["name" => "activity_id", "type" => "int", "desc" => "活动ID"],
            ["name" => "activity_title", "type" => "string", "desc" => "活动标题"],
            ["name" => "activity_cover", "type" => "string", "desc" => "活动封面"],
            ["name" => "activity_type", "type" => "string", "desc" => "活动类型"],
            ["name" => "name", "type" => "string", "desc" => "姓名"],
            ["name" => "mobile", "type" => "string", "desc" => "手机号"],
            ["name" => "is_winner", "type" => "int", "desc" => "是否中奖:0=未中奖,1=已中奖"],
            ["name" => "reward_name", "type" => "string", "desc" => "中奖奖励名称"],
            ["name" => "grant_status", "type" => "string", "desc" => "发放状态:pending=待发放,success=已发放,failed=发放失败"],
            ["name" => "create_time", "type" => "string", "desc" => "报名时间"],
        ]),
        Apidoc\Returned(name:"total",type: "int",desc: "总数量"),
    ]
    public function getMyRegistrationList(): void
    {
        $userId = $this->auth->id;
        $page = (int)$this->request->param('page', 1);
        $limit = (int)$this->request->param('limit', 10);

        $list = ActivityRegistration::where('user_id', $userId)
            ->order('id', 'desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ]);

        $result = [];
        foreach ($list->items() as $item) {
            $activity = ActivityModel::find($item->activity_id);
            
            $result[] = [
                'id' => $item->id,
                'activity_id' => $item->activity_id,
                'activity_title' => $activity ? $activity->title : '',
                'activity_cover' => $activity ? $activity->cover : '',
                'activity_type' => $activity ? $activity->type : '',
                'name' => $item->name ?? '',
                'mobile' => $item->mobile ?? '',
                'is_winner' => intval($item->is_winner ?? 0),
                'reward_name' => $item->reward_name ?? '',
                'grant_status' => $item->grant_status ?? 'pending',
                'create_time' => $item->create_time ? date('Y-m-d H:i:s', $item->create_time) : '',
            ];
        }

        $this->success('', [
            'list' => $result,
            'total' => $list->total(),
        ]);
    }
}
