import request from '@/utils/request'

/** 我的优惠券列表（与 App `getCouponList` 一致）status: unused | used | expired */
export const get_coupon_list = (params?: { status?: string }) => request.get('/api/coupon/my_list', params)

/** 兑换优惠券（与 App `exchangeCoupon`，字段 `cdk`） */
export const exchange_coupon = (data?: { cdk?: string }) =>
  request.post('/api/coupon/exchange', data)
