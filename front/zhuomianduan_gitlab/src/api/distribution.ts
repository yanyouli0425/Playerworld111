import request from '@/utils/request'

/** 邀请统计：total_commission、invite_count 等（与 App `getInviteStats`） */
export const get_invite_stats = () => request.get('/api/distribution/getInviteStats')

/** 佣金/邀请记录列表（与 App `getCommissionLog`） */
export const get_commission_log = (params?: { page?: number; limit?: number }) =>
  request.get('/api/distribution/getCommissionLog', params)
