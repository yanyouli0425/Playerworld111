import request from '@/utils/request'

export type IncomeStats = {
  income_amount?: number | string
  total_income?: number | string
  total_withdraw?: number | string
}

export type IncomeLogItem = {
  memo?: string
  type?: string
  amount?: number | string
  create_time?: number | string
  before?: number | string
}

export type DiamondLogItem = {
  memo?: string
  money?: number | string
  create_time?: number | string
  before?: number | string
}

export type ScoreLogItem = {
  memo?: string
  score?: number | string
  create_time?: number | string
  after?: number | string
}

export const get_income_stats = () =>
  request.get('/api/income/getIncomeStats') as unknown as Promise<IncomeStats>

export const get_income_log_list = (params: { page: number; limit: number; type?: string }) =>
  request.get('/api/income/getIncomeLogList', params) as unknown as Promise<{ list: IncomeLogItem[] }>

/** 钻石交易记录（与 App log.vue 一致，可传 start_time / end_time） */
export const get_diamond_log_list = (params: {
  page: number
  limit: number
  start_time?: string
  end_time?: string
}) =>
  request.get('/api/income/getDiamondLogList', params) as unknown as Promise<{ list: DiamondLogItem[] }>

/** 积分流水（与 App score-log.vue 一致） */
export const get_score_log_list = (params: {
  page: number
  limit: number
  start_time?: string
  end_time?: string
}) =>
  request.get('/api/income/getScoreLogList', params) as unknown as Promise<{ list: ScoreLogItem[] }>

/** 设置交易密码（6 位数字） */
export const set_trade_password = (data: { password: string; confirm_password: string }) =>
  request.post('/api/income/setTradePassword', data)

/** 修改交易密码 */
export const change_trade_password = (data: {
  old_password: string
  new_password: string
  confirm_password: string
}) => request.post('/api/income/changeTradePassword', data)

/** 校验交易密码是否正确 */
export const verify_trade_password = (data: { password: string }) =>
  request.post('/api/income/verifyTradePassword', data)

export type WithdrawConfig = {
  fee_rate?: number
  min_amount?: number
  max_amount?: number
  daily_limit?: number
}

export type PaymentAccountRecord = Record<string, unknown>

/** 收款账户列表 */
export const get_payment_account_list = () =>
  request.get<{ list?: PaymentAccountRecord[] }>('/api/income/getPaymentAccountList')

export const add_payment_account = (data: Record<string, unknown>) =>
  request.post('/api/income/addPaymentAccount', data)

export const edit_payment_account = (data: Record<string, unknown>) =>
  request.post('/api/income/editPaymentAccount', data)

export const unbind_payment_account = (data: { account_id: number | string }) =>
  request.post('/api/income/unbindPaymentAccount', data)

export const get_withdraw_config = () =>
  request.get<WithdrawConfig>('/api/income/getWithdrawConfig')

/** 收益提现 */
export const apply_withdraw = (data: {
  target_type?: string
  target_id?: number | string
  amount: number | string
  payment_account_id: number | string
  trade_password: string
}) => request.post('/api/income/applyWithdraw', data)
