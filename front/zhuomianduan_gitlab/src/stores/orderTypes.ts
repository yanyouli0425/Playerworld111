/** 订单视角：个人下单 / 陪玩接单 */
export type OrderRoleType = 'user' | 'accompany'

export type OrderListPatch = Record<string, any> & { _delete?: boolean }
