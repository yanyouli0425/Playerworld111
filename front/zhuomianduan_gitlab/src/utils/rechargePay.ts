/** 桌面端 / H5 充值支付（对齐官网 guanwang rechargePay） */

export function getPayClient(): 'pc' | 'h5' {
  return 'pc'
}

export function getAlipayReturnUrl(hashPath = '#/home/companion'): string {
  const base = `${window.location.origin}${window.location.pathname}`
  const hash = hashPath.startsWith('#') ? hashPath : `#${hashPath}`
  return `${base}${hash}`
}

/** 桌面端下单/支付统一传参（pay_client: pc） */
export function buildPcPayPayload(returnHash: string) {
  const returnUrl = getAlipayReturnUrl(returnHash)
  return {
    pay_client: getPayClient(),
    return_url: returnUrl,
    quit_url: returnUrl
  }
}

function normalizeDataUrl(src: string): string {
  const s = src.trim()
  if (s.startsWith('data:image')) return s
  if (/^https?:\/\//i.test(s)) return s
  const b64 = s.replace(/\s/g, '')
  if (b64.length > 80 && /^[A-Za-z0-9+/=]+$/.test(b64)) {
    return `data:image/png;base64,${b64}`
  }
  return s
}

function extractQrFromValue(params: unknown): string | null {
  if (params == null) return null

  if (typeof params === 'object' && params !== null) {
    const o = params as Record<string, unknown>
    const img = o.qrcode || o.qr_code || o.qrCode || o.code_url_img || o.image
    if (typeof img === 'string' && img.trim()) return normalizeDataUrl(img)
    return null
  }

  if (typeof params !== 'string') return null
  const s = params.trim()
  if (!s) return null
  if (s.startsWith('data:image') || /^https?:\/\//i.test(s)) return normalizeDataUrl(s)
  if (s.startsWith('<') || s.includes('mweb_url') || s.includes('<form')) return null
  return normalizeDataUrl(s)
}

export function extractQrImageSrc(body: Record<string, unknown>): string | null {
  let params: unknown = body.pay_params != null ? body.pay_params : body.payParams
  const fromParams = extractQrFromValue(params)
  if (fromParams) return fromParams

  const direct = body.qr_code ?? body.qrcode ?? body.code_img_url
  if (typeof direct === 'string' && direct.trim()) return normalizeDataUrl(direct)
  if (typeof params === 'string' && params.startsWith('http')) return normalizeDataUrl(params)
  return null
}

export function extractPayOrderNo(body: Record<string, unknown>, fallbackOrderId?: string | number): string {
  return String(
    body.order_no ?? body.orderNo ?? body.pay_order_no ?? body.out_trade_no ?? fallbackOrderId ?? ''
  ).trim()
}

/** syncPayStatus 业务类型（与后端约定；响应含 biz_type 时优先使用） */
export function resolvePayBizType(
  body: Record<string, unknown>,
  fallback: 'score_mall' | 'team' | 'game_zone' | 'recharge' | 'deposit'
): string {
  const fromBody = body.biz_type ?? body.bizType
  if (fromBody != null && String(fromBody).trim()) return String(fromBody).trim()
  return fallback
}

export function redirectPay(body: Record<string, unknown>): boolean {
  const payTypeRes = (body.pay_type || body.payType) as string | undefined
  let paramsPay: unknown = body.pay_params != null ? body.pay_params : body.payParams
  if (payTypeRes === 'wechat' || payTypeRes === 'wxpay') {
    if (typeof paramsPay === 'string') {
      try {
        paramsPay = JSON.parse(paramsPay)
      } catch {
        /* ignore */
      }
    }
    const p = paramsPay as Record<string, string> | null
    const mweb = (p && (p.mweb_url || p.h5_url)) || (body.mweb_url as string) || (body.h5_url as string)
    if (mweb) {
      window.location.href = mweb
      return true
    }
  }
  if (payTypeRes === 'alipay') {
    if (typeof paramsPay === 'string' && paramsPay.indexOf('<form') !== -1) {
      const div = document.createElement('div')
      div.style.display = 'none'
      div.innerHTML = paramsPay
      document.body.appendChild(div)
      const form = div.querySelector('form')
      if (form) {
        form.submit()
        return true
      }
    }
    const u =
      (body.pay_url as string) ||
      (typeof paramsPay === 'string' && paramsPay.indexOf('http') === 0 ? paramsPay : '')
    if (u) {
      window.location.href = u
      return true
    }
  }
  return false
}

export type PayHandleResult = 'redirect' | 'qr' | 'fail'

export function handlePayResponse(body: Record<string, unknown>): PayHandleResult {
  if (extractQrImageSrc(body)) return 'qr'
  if (redirectPay(body)) return 'redirect'
  return 'fail'
}

/** pay_status=paid 即成功（request 已解包 data 字段） */
export function isSyncPayStatusSuccess(res: unknown): boolean {
  const d = (res as Record<string, unknown>) || {}
  if (d.paid === true || d.is_paid === 1 || d.pay_success === true) return true

  const status = String(d.pay_status ?? d.status ?? d.order_status ?? '').toLowerCase()
  return status === 'paid' || status === 'success' || status === '1'
}

export function rechargeBizType(rechargeType: 'diamond' | 'deposit_accompany'): string {
  return rechargeType === 'deposit_accompany' ? 'deposit' : 'recharge'
}
