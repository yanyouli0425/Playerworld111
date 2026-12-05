import request from '@/utils/request'

// ===================== 基础数据相关接口 =====================

/** 获取游戏列表 */
export const get_game_list = (data?: any) => request.get('/api/accompany/getGameList', data)
/** 游戏详情（含陪玩类型与等级树，入驻表单用） */
export const get_game_detail = (data?: { id?: string | number }) => request.get('/api/accompany/getGameDetail', data)
/** 获取陪玩类型列表 */
export const get_accompany_type_list = (data?: any) => request.get('/api/accompany/getTypeList', data)

// ===================== 陪玩相关接口 =====================

/** 推荐大神列表 */
export const get_recommend_masters = (data?: any) => request.get('/api/team/recommendMasters', data)
/** 获取陪玩详情 */
export const get_accompany_detail = (data?: any) => request.get('/api/team/getAccompanyDetail', data)
/** 获取相关陪玩推荐 */
export const get_related_accompany = (data?: any) => request.get('/api/team/getRelatedAccompany', data)
/** 获取评价列表 */
export const get_review_list = (data?: any) => request.get('/api/team/getReviewList', data)
/** 获取陪玩手册列表 */
export const get_manual_list = (data?: any) => request.get('/api/accompany/getManualList', data)

// ===================== 技能认证相关接口 =====================

/** 技能认证详情（编辑/重新认证回显） */
export const get_game_auth_detail = (data?: { id?: string | number }) =>
  request.get('/api/accompany/getGameAuthDetail', data)

/** 提交技能认证 */
export const apply_game_auth = (data?: Record<string, unknown>) =>
  request.post('/api/accompany/applyGameAuth', data)

/** 我的游戏名片列表 */
export const get_my_game_card_list = (data?: { page?: number; limit?: number }) =>
  request.get('/api/accompany/getMyGameCardList', data)

/** 游戏名片详情 */
export const get_game_card_detail = (data?: { id?: string | number }) =>
  request.get('/api/accompany/getGameCardDetail', data)

/** 编辑游戏名片 */
export const edit_game_card = (data?: Record<string, unknown>) =>
  request.post('/api/accompany/editGameCard', data)

// ===================== 玩法专区相关接口 =====================

/** 获取玩法专区列表 */
export const get_game_zone_list = (data?: any) => request.get('/api/gameZone/getGameZoneList', data)
/** 获取玩法详情 */
export const get_game_zone_detail = (data?: any) => request.get('/api/gameZone/getGameZoneDetail', data)
/** 获取玩法评价 */
export const get_game_zone_reviews = (data?: any) => request.get('/api/gameZone/getGameZoneReviews', data)
/** 玩法专区下单（无扣单，旧流程） */
export const place_game_zone_order = (data?: Record<string, unknown>) =>
  request.post('/api/gameZone/placeOrder', data) as unknown as Promise<Record<string, any>>

/** 玩法专区扣单后创建订单（与 App createGameZoneOrder 一致） */
export const create_game_zone_order = (data?: Record<string, unknown>) =>
  request.post('/api/withholdOrder/createGameZoneOrder', data) as unknown as Promise<Record<string, any>>

export const pay_game_zone_order = (data?: Record<string, unknown>) =>
  request.post('/api/gameZone/payOrder', data) as unknown as Promise<Record<string, any>>

/** 下单可用优惠券（与 App `getAvailableCoupons`） */
export const get_available_order_coupons = (params?: { order_amount?: string | number }) =>
  request.get('/api/team/getAvailableCoupons', params) as unknown as Promise<{ list?: any[] }>

/** 陪玩下单（order_type=accompany，与玩法专区同订单列表） */
export const place_accompany_order = (data?: Record<string, unknown>) =>
  request.post('/api/team/placeOrder', data) as unknown as Promise<Record<string, any>>

export const pay_accompany_order = (data?: Record<string, unknown>) =>
  request.post('/api/team/payOrder', data) as unknown as Promise<Record<string, any>>

/** 预约可选时段 */
export const get_appointment_time_list = (params?: {
  accompany_id?: string | number
  date?: string
}) => request.get('/api/team/getAppointmentTimeList', params) as unknown as Promise<{ list?: any[] }>
