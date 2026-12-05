import request from '@/utils/request'

async function syncProfileVipCache(profileData: unknown) {
  if (!profileData || typeof profileData !== 'object') return
  const { useUserVipStore } = await import('@/stores/userVip')
  useUserVipStore().setFromProfile(profileData as Record<string, unknown>)
}

async function syncBatchVipCache(data: unknown) {
  const list = (data as { list?: Record<string, unknown>[] })?.list ?? []
  if (!Array.isArray(list) || !list.length) return
  const { useUserVipStore } = await import('@/stores/userVip')
  useUserVipStore().mergeList(list)
}

export const send_code = (data?: any) => {
  return request.post('/api/sms/send', data)
}

export const login_by_password = (data?: any) => {
  return request.post('/api/account/mobileLoginByPassword', data)
}

export const login_by_code = (data?: any) => {
  return request.post('/api/account/mobileLoginByCode', data)
}

export const get_user_info = () => {
  return request.get('/api/account/getUserInfo')
}

/** 用户 VIP 信息（与 App `getUserVip` 一致） */
export const get_user_vip = () => request.get('/api/vip/getUserVip')

/** 获取用户资料（个人主页，成功时同步 VIP 缓存） */
export const get_user_profile = async (params?: { user_id?: string }) => {
  const data = await request.get('/api/user/getProfile', params)
  await syncProfileVipCache(data)
  return data
}

/** 批量获取用户 VIP 消费等级（成功时同步 VIP 缓存） */
export const get_users_vip_consume_level = async (params?: { user_ids?: string }) => {
  const data = await request.get('/api/user/getUsersVipConsumeLevel', params)
  await syncBatchVipCache(data)
  return data
}

/** 关注列表 */
export const get_following_list = (params?: Record<string, unknown>) =>
  request.get('/api/user/following', params)

/** 粉丝列表 */
export const get_followers_list = (params?: Record<string, unknown>) =>
  request.get('/api/user/followers', params)

/** 更新个人资料（与 App updateProfile 一致） */
export const update_profile = (data?: Record<string, unknown>) =>
  request.post('/api/account/updateProfile', data)

export const logout = (data?: any) => {
  return request.post('/api/account/logout', data)
}

/** 在线心跳（与 App `api.heartbeat` 一致），body 如 `{ type: 'accompany' }` */
export const presence_heartbeat = (data?: { type?: string }) =>
  request.post('/api/presence/heartbeat', data)

/** 手机号注册 */
export const mobile_register = (data?: {
  mobile: string
  password: string
  captcha: string
  invite_code?: string
}) => request.post('/api/account/mobileRegister', data)

/** 找回/重置密码（未登录） */
export const retrieve_password = (data?: {
  type: 'mobile'
  account: string
  captcha: string
  password: string
}) => request.post('/api/account/retrievePassword', data)

/** 修改登录密码（需短信验证码） */
export const change_password = (data?: any) => request.post('/api/account/changePassword', data)

/** 协议富文本：id 与 App 端一致，如 1 用户协议、2 隐私、5 注销须知 */
export const get_agreement_detail = (params?: { id: number | string }) =>
  request.get('/api/agreement/getDetail', params)

/** 注销账号 */
export const cancel_account = (data?: { captcha: string }) => request.post('/api/account/cancelAccount', data)

