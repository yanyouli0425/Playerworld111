import request from '@/utils/request'

export type OrderRoleType = 'user' | 'accompany'

export const get_order_list = (data?: Record<string, unknown>) =>
  request.post('/api/order/getList', data) as unknown as Promise<{ list?: any[] }>

export const get_order_detail = (params?: { order_id: string | number; user_type?: OrderRoleType }) =>
  request.get('/api/order/getDetail', params) as unknown as Promise<Record<string, any>>

export const get_my_after_sale_list = (params?: Record<string, unknown>) =>
  request.get('/api/order/getMyAfterSaleList', params) as unknown as Promise<{ list?: any[] }>

export const get_my_after_sale_detail = (params?: { after_sale_id: string | number }) =>
  request.get('/api/order/getMyAfterSaleDetail', params) as unknown as Promise<Record<string, any>>

export const apply_after_sale = (data?: Record<string, unknown>) =>
  request.post('/api/order/applyAfterSale', data) as unknown as Promise<void>

export const cancel_after_sale = (data?: Record<string, unknown>) =>
  request.post('/api/order/cancelAfterSale', data) as unknown as Promise<void>

export const delete_after_sale = (data?: Record<string, unknown>) =>
  request.post('/api/order/deleteAfterSale', data) as unknown as Promise<void>

export const appeal_after_sale = (data?: Record<string, unknown>) =>
  request.post('/api/order/appealAfterSale', data) as unknown as Promise<void>

export const get_review_tags = (params?: { review_type?: string }) =>
  request.get('/api/order/getReviewTags', params) as unknown as Promise<{ list?: any[] }>

export const submit_order_review = (data?: Record<string, unknown>) =>
  request.post('/api/order/submitReview', data) as unknown as Promise<void>

export const accept_order = (data?: { order_id: string | number }) =>
  request.post('/api/team/acceptOrder', data) as unknown as Promise<void>

export const start_service = (data?: { order_id: string | number }) =>
  request.post('/api/order/startService', data) as unknown as Promise<void>

export const finish_service = (data?: { order_id: string | number; screenshots?: string[] }) =>
  request.post('/api/order/finishService', data) as unknown as Promise<void>

export const apply_early_end = (data?: Record<string, unknown>) =>
  request.post('/api/order/applyEarlyEnd', data) as unknown as Promise<void>

export const agree_early_end = (data?: { early_end_id: string | number }) =>
  request.post('/api/order/agreeEarlyEnd', data) as unknown as Promise<void>

export const reject_early_end = (data?: { early_end_id: string | number; reject_reason?: string }) =>
  request.post('/api/order/rejectEarlyEnd', data) as unknown as Promise<void>

export const confirm_complete = (data?: { order_id: string | number }) =>
  request.post('/api/order/confirmComplete', data) as unknown as Promise<void>

export const cancel_order = (data?: { order_id: string | number; user_type?: OrderRoleType }) =>
  request.post('/api/order/cancelOrder', data) as unknown as Promise<void>

export const delete_order = (data?: { order_id: string | number; user_type?: OrderRoleType }) =>
  request.post('/api/order/deleteOrder', data) as unknown as Promise<void>
