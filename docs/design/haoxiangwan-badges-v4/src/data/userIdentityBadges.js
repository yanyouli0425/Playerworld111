import { assetPath } from './assetPaths.js'

export const MAX_SPENDING_LEVEL = 75
export const MAX_FAN_LEVEL = 20
export const DEMO_USER_IDENTITY = Object.freeze({ consumptionLevel: 38 })

export function identityLevel(value, maximum) {
  const number = Number(value)
  return Number.isFinite(number) ? Math.max(0, Math.min(maximum, Math.trunc(number))) : 0
}

export function spendingBadge(value) {
  const level = identityLevel(value, MAX_SPENDING_LEVEL)
  return level ? { level, src: assetPath(`/images/identity/spending/level-${String(level).padStart(2, '0')}.svg`), label: `平台消费等级 ${level} 级` } : null
}

export function fanBadgeName(shopName, customName = '') {
  const custom = String(customName || '').trim()
  if (/^[\p{Script=Han}]{2,3}$/u.test(custom)) return custom
  const shop = String(shopName || '').trim().replace(/^@+/, '').replace(/(?:电竞俱乐部|电子竞技|游戏俱乐部|俱乐部|电竞|陪玩|工作室|公会)$/, '')
  return Array.from(shop || '店铺').slice(0, 3).join('')
}

export function shopFanBadge(value, shopName, customName, short = false) {
  const level = identityLevel(value, MAX_FAN_LEVEL)
  if (!level || !String(shopName || '').trim()) return null
  const name = fanBadgeName(shopName, customName)
  return { level, name, src: assetPath(`/images/identity/fans/level-${String(level).padStart(2, '0')}${short ? '-short' : ''}.svg`), label: `${shopName}粉丝灯牌 ${level} 级 · ${name}`, darkText: false }
}
