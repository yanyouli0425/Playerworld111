import request from '@/utils/request'

export type DiamondPackage = {
  id: number | string
  diamond_amount?: number | string
  pay_amount?: number | string
  bonus_diamond?: number | string
}

export type RechargeType = 'diamond' | 'deposit_accompany'

export type CreateRechargeOrderParams = {
  recharge_type: RechargeType
  pay_type: 'wechat' | 'alipay'
  return_url: string
  quit_url: string
  pay_client: 'pc' | 'h5'
  package_id?: number
  amount?: number
}

/** 钻石套餐列表 */
export const get_diamond_package_list = () =>
  request.get<{ list?: DiamondPackage[] }>('/api/income/getDiamondPackageList')

/** 钻石 / 陪玩保证金充值下单（与官网、App 一致） */
export const create_recharge_order = (data: CreateRechargeOrderParams) =>
  request.post<Record<string, unknown>>('/api/income/createRechargeOrder', data)
