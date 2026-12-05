import request from '@/utils/request'

/** VIP 套餐列表（与 App `getVipList` → `/api/vip/getList` 一致） */
export const get_vip_list = (params?: Record<string, unknown>) =>
  request.get('/api/vip/getList', params)
