import { loadQuickOrderState, type QuickOrderState } from '@/utils/quickOrderSession'
import { loadZoneWithholdState, type ZoneWithholdState } from '@/utils/zoneWithholdSession'

function isDispatchStateActive(state: QuickOrderState | ZoneWithholdState | null): boolean {
  if (!state?.isOrderCreated) return false
  const now = Math.floor(Date.now() / 1000)
  if (state.expire_time && state.expire_time <= now) return false
  return true
}

export function hasActiveQuickWithholdDispatch(): boolean {
  return isDispatchStateActive(loadQuickOrderState())
}

export function hasActiveZoneWithholdDispatch(): boolean {
  return isDispatchStateActive(loadZoneWithholdState())
}

/** 开始快速下单前校验；返回错误文案，null 表示可继续 */
export function assertCanStartQuickWithhold(): string | null {
  if (hasActiveZoneWithholdDispatch()) {
    return '玩法扣单进行中，请先关闭后再进行快速下单'
  }
  return null
}

/** 开始玩法扣单前校验 */
export function assertCanStartZoneWithhold(): string | null {
  if (hasActiveQuickWithholdDispatch()) {
    return '快速下单扣单进行中，请先关闭后再进行玩法下单'
  }
  return null
}
