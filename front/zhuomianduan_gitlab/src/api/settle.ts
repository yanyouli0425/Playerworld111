import request from '@/utils/request'

/** 陪玩入驻申请详情 */
export const get_apply_detail = (data?: Record<string, unknown>) =>
  request.get('/api/accompany/getApplyDetail', data)

/** 俱乐部入驻申请详情 */
export const get_club_apply_detail = (data?: Record<string, unknown>) =>
  request.get('/api/club/getApplyDetail', data)

/** 首次提交陪玩入驻 */
export const apply_accompany = (data?: Record<string, unknown>) =>
  request.post('/api/accompany/apply', data)

/** 驳回后重新提交陪玩入驻 */
export const reapply_accompany = (data?: Record<string, unknown>) =>
  request.post('/api/accompany/reapply', data)

/** 俱乐部申请入驻 */
export const apply_club = (data?: Record<string, unknown>) => request.post('/api/club/apply', data)

/** 俱乐部重新申请 */
export const reapply_club = (data?: Record<string, unknown>) => request.post('/api/club/reapply', data)
