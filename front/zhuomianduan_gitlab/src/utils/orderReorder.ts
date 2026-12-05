import type { Router } from 'vue-router'
import { ElMessage } from 'element-plus'
import { resolveOrderZoneId, resolveReorderAccompanyId } from '@/utils/orderParticipants'
import { isMultiAccompanyOrder } from '@/utils/orderChat'

/** 是否展示「再来一单」（多人陪玩 accompany 不展示） */
export function canShowUserOrderReorder(raw?: Record<string, any>) {
  if (!raw) return false
  if (raw.order_type === 'accompany' && isMultiAccompanyOrder(raw)) {
    return false
  }
  return true
}

/** 用户端：再来一单 */
export function navigateUserOrderReorder(router: Router, raw: Record<string, any>) {
  if (!raw) {
    ElMessage.info('暂无法再来一单')
    return false
  }

  const orderType = raw.order_type

  if (orderType === 'game_zone') {
    const zoneId = resolveOrderZoneId(raw)
    if (zoneId) {
      router.push({ name: 'home-player-detail', params: { id: zoneId } }).catch(() => {})
      return true
    }
    ElMessage.info('暂无法再来一单')
    return false
  }

  if (orderType === 'accompany') {
    const zoneId = resolveOrderZoneId(raw)
    if (zoneId) {
      router.push({ name: 'home-player-detail', params: { id: zoneId } }).catch(() => {})
      return true
    }
    const accompanyId = resolveReorderAccompanyId(raw)
    if (accompanyId) {
      router.push({ name: 'home-companion-detail', params: { id: accompanyId } }).catch(() => {})
      return true
    }
    ElMessage.info('暂无法再来一单')
    return false
  }

  ElMessage.info('暂无法再来一单')
  return false
}
