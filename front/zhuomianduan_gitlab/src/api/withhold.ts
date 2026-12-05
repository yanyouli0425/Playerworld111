import request from '@/utils/request'

/** 创建扣单（快速下单） */
export const create_withhold_order = (data?: Record<string, unknown>) =>
  request.post('/api/withholdOrder/create', data) as unknown as Promise<{
    withhold_id?: string | number
    auto_close_time?: number
    expire_time?: number
  }>

/** 关闭扣单 */
export const close_withhold_order = (data?: { withhold_id?: string | number }) =>
  request.post('/api/withholdOrder/close', data)

/** 扣单-陪玩等级列表 */
export const get_withhold_order_level_list = (data?: {
  game_id?: string | number
  type_id?: string | number
}) =>
  request.get('/api/withholdOrder/getLevelList', data) as unknown as Promise<{ list?: any[] }>
