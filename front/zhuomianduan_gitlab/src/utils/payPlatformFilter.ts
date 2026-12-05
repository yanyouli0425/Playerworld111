/** 第三方支付方式（不含钻石余额） */
export type ThirdPartyPayType = 'wechat' | 'alipay'

/** 桌面端暂隐藏支付宝，仅保留微信扫码 */
export function isThirdPartyPayHidden(type: ThirdPartyPayType): boolean {
  return type === 'alipay'
}

export function getDefaultThirdPartyPayType(): ThirdPartyPayType {
  return 'wechat'
}

/** 过滤支付方式列表（保留 balance 等非第三方支付项） */
export function filterPayMethods<T extends { value: string }>(methods: readonly T[]): T[] {
  return methods.filter(m => {
    if (m.value === 'wechat' || m.value === 'alipay') {
      return !isThirdPartyPayHidden(m.value)
    }
    return true
  })
}

/** 若当前选中项被隐藏，则回退到默认可用方式 */
export function resolveThirdPartyPayType(current: string): ThirdPartyPayType {
  if (current === 'wechat' || current === 'alipay') {
    if (!isThirdPartyPayHidden(current)) return current
  }
  return getDefaultThirdPartyPayType()
}
