import request from '@/utils/request'

export type SyncPayStatusParams = {
  biz_type: string
  order_no: string
  pay_type: string
}

/** 轮询支付结果（未支付时 silent，不弹业务错误） */
export const sync_pay_status = (data: SyncPayStatusParams) =>
  request.post<Record<string, unknown>>('/api/pay/syncPayStatus', data, { silent: true })
