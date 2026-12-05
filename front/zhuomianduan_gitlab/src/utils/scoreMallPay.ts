/** 桌面端尝试唤起支付链接 / 表单（对齐手机端 payOrder 返回结构） */
export function tryOpenScoreMallPayChannel(payRes: Record<string, any> | null | undefined): void {
  if (!payRes || typeof payRes !== 'object') return
  const payType = payRes.pay_type
  let params = payRes.pay_params
  if (typeof params === 'string') {
    try {
      params = JSON.parse(params)
    } catch {
      /* 支付宝可能直接返回 form HTML 字符串 */
    }
  }
  if (typeof params === 'string' && String(payType).includes('alipay')) {
    const div = document.createElement('div')
    div.innerHTML = params
    const form = div.querySelector('form')
    if (form) {
      form.setAttribute('target', '_blank')
      document.body.appendChild(form)
      form.submit()
      form.remove()
      return
    }
  }
  const p = params && typeof params === 'object' ? (params as Record<string, any>) : {}
  const url =
    payRes.pay_url ||
    payRes.mweb_url ||
    p.mweb_url ||
    p.h5_url ||
    p.pay_url ||
    payRes.code_url ||
    p.code_url
  if (url) window.open(String(url), '_blank')
}
