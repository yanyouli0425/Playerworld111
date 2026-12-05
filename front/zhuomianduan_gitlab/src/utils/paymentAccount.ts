export type PaymentAccountType = 'wechat' | 'alipay' | 'bank' | string | number

export type PaymentAccountItem = {
  id: number | string
  type: PaymentAccountType
  real_name?: string
  account?: string
  mobile?: string
  bank_name?: string
  bank_account?: string
  qr_code?: string
  is_default?: number | boolean
}

export function isWechatType(type: PaymentAccountType): boolean {
  return ['wechat', 'wx', 1, '1'].includes(type as string | number)
}

export function isAlipayType(type: PaymentAccountType): boolean {
  return ['alipay', 'ali', 2, '2'].includes(type as string | number)
}

export function isBankType(type: PaymentAccountType): boolean {
  return ['bank', 3, '3'].includes(type as string | number)
}

export function getPaymentTypeName(type: PaymentAccountType): string {
  if (isWechatType(type)) return '微信支付'
  if (isAlipayType(type)) return '支付宝支付'
  if (isBankType(type)) return '银行卡'
  return '账户'
}

export function maskRealName(name?: string): string {
  const s = String(name || '').trim()
  if (!s) return ''
  if (s.length === 2) return `${s[0]}*`
  if (s.length > 2) return `${s[0]}${'*'.repeat(s.length - 2)}${s[s.length - 1]}`
  return s
}

export function maskAccountInfo(account?: string): string {
  const s = String(account || '').trim()
  if (!s) return ''
  if (s.includes('@')) {
    const at = s.indexOf('@')
    if (at <= 3) return `****${s.slice(at)}`
    return `${s.slice(0, 3)}****${s.slice(at)}`
  }
  if (/^\d{12,30}$/.test(s)) {
    return `${s.slice(0, 4)}****${s.slice(-4)}`
  }
  if (s.length >= 11) {
    return `${s.slice(0, 3)}****${s.slice(-4)}`
  }
  if (s.length > 4) {
    return `${s.slice(0, 2)}****${s.slice(-2)}`
  }
  return s
}

export function maskMobile(mobile?: string): string {
  const s = String(mobile || '').trim()
  if (s.length >= 11) return `${s.slice(0, 3)}****${s.slice(-4)}`
  return maskAccountInfo(s)
}

export function parsePaymentAccountList(data: unknown): PaymentAccountItem[] {
  if (!data) return []
  if (Array.isArray(data)) return data as PaymentAccountItem[]
  const o = data as { list?: PaymentAccountItem[] }
  return Array.isArray(o.list) ? o.list : []
}
