import request from '@/utils/request'

/** 获取我的保证金信息 */
export const get_my_deposit = (data?: any) => request.get('/api/deposit/getMyDeposit', data)

/** 获取保证金记录列表 */
export const get_deposit_log_list = (data?: any) => request.get('/api/deposit/getDepositLogList', data)

/** 保证金提现 */
export const apply_withdraw_deposit = (data: {
  amount: number
  payment_account_id: number | string
  trade_password: string
}) => request.post('/api/deposit/applyWithdraw', data)
