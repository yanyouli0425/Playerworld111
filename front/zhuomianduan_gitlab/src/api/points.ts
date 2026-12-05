import request from '@/utils/request'

export const get_score_mall_category_list = (data?: any) => request.get('/api/scoreMall/getCategoryList', data)
export const get_score_mall_goods_list = (data?: any) => request.get('/api/scoreMall/getGoodsList', data)
export const get_score_mall_goods_detail = (data?: any) => request.get('/api/scoreMall/getGoodsDetail', data)

export const create_score_mall_order = (data?: Record<string, unknown>) =>
  request.post('/api/scoreMall/createOrder', data) as unknown as Promise<{ order_id: string }>

export const pay_score_mall_order = (data?: Record<string, unknown>) =>
  request.post('/api/scoreMall/payOrder', data) as unknown as Promise<Record<string, unknown>>

export const get_score_mall_order_list = (params?: { page?: number; limit?: number; order_status?: string }) =>
  request.get('/api/scoreMall/getOrderList', params) as unknown as Promise<{ list: any[] }>

export const get_score_mall_order_detail = (params?: { order_id: string | number }) =>
  request.get('/api/scoreMall/getOrderDetail', params) as unknown as Promise<Record<string, any>>

export const cancel_score_mall_order = (data?: Record<string, unknown>) =>
  request.post('/api/scoreMall/cancelOrder', data) as unknown as Promise<void>

export const confirm_score_mall_receive = (data?: Record<string, unknown>) =>
  request.post('/api/scoreMall/confirmReceive', data) as unknown as Promise<void>

export const delete_score_mall_order = (data?: Record<string, unknown>) =>
  request.post('/api/scoreMall/deleteOrder', data) as unknown as Promise<void>

export const apply_score_mall_refund = (data?: Record<string, unknown>) =>
  request.post('/api/scoreMall/applyRefund', data) as unknown as Promise<void>
