import request from '@/utils/request'

// ===================== 活动与公告相关接口 =====================

/** 获取活动列表 */
export const get_activity_list = (data?: any) => request.get('/api/activity/getActivityList', data)
/** 获取活动详情 */
export const get_activity_detail = (data?: any) => request.get('/api/activity/getActivityDetail', data)
/** 报名活动 */
export const register_activity = (data?: any) => request.post('/api/activity/register', data)

/** 获取公告列表 */
export const get_announcement_list = (data?: any) => request.get('/api/announcement/getList', data)
/** 获取公告详情 */
export const get_announcement_detail = (data?: any) => request.get('/api/announcement/getDetail', data)
