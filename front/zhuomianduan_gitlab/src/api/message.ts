import request from '@/utils/request'

export const get_interaction_notification_list = (params?: { page?: number; limit?: number }) =>
  request.get('/api/interactionNotification/getList', params) as unknown as Promise<{ list?: any[] }>

export const get_acceptable_order_list = (params?: { page?: number; limit?: number }) =>
  request.get('/api/team/getAcceptableOrderList', params) as unknown as Promise<{ list?: any[] }>

export const get_withhold_order_list = (params?: { page?: number; limit?: number }) =>
  request.get('/api/withholdOrder/getList', params) as unknown as Promise<{ list?: any[] }>

export const respond_withhold_order = (data?: { withhold_id: string | number }) =>
  request.post('/api/withholdOrder/respond', data)
