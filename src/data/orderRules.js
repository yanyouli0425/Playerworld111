import { companions } from './companions.js'
import { playerLevels } from './playerLevels.js'

export const DEMO_RESPONSE_LIMIT = Math.min(5, companions.length)
export const MAX_ORDER_HOURS = 24

export function missingOrderFields(order) {
  const missing = []
  if (!order.game) missing.push('选择游戏')
  if (!playerLevels.some(level => level.value === order.playerLevel)) missing.push('选择陪玩级别')
  if (!order.gameInfo?.trim()) missing.push('填写游戏 ID / 组队码')
  if (!Number.isInteger(order.people) || order.people < 1 || order.people > DEMO_RESPONSE_LIMIT) missing.push(`将陪玩人数设为 1–${DEMO_RESPONSE_LIMIT} 人`)
  if (!Number.isInteger(order.hours) || order.hours < 1 || order.hours > MAX_ORDER_HOURS) missing.push(`将服务时长设为 1–${MAX_ORDER_HOURS} 小时`)
  return missing
}
