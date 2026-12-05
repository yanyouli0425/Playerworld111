import type { Router } from 'vue-router'
import { isActivityImPeer } from '@/utils/activityAnnouncementIm'

/** 陪玩接单通知 IM 对端 */
export const IM_ORDER_ACCEPT_PEER = 'accept'
/** 陪玩扣单通知 IM 对端 */
export const IM_ORDER_WITHHOLD_PEER = 'withhold'
/** 用户侧扣单响应（陪玩报名），不弹桌面通知 */
export const IM_WITHHOLD_RESPONSE_PEER = 'withhold_response'

const SILENT_NOTIFICATION_PEERS = new Set([
  IM_WITHHOLD_RESPONSE_PEER,
  'message',
  'order_notify',
  'interaction',
  'platform'
])

export type MessagePaneQuery = 'order_accept' | 'order_withhold'

/** 是否抑制桌面/应用内 IM 通知弹窗 */
export function shouldSuppressImDesktopNotification(peerId: string, message?: Record<string, any>): boolean {
  const senderId = String(message?.senderId ?? '')
  const id = String(peerId || senderId || '').trim()
  if (!id) return false
  return SILENT_NOTIFICATION_PEERS.has(id)
}

export function resolveMessagePaneFromPeer(peerId: string): MessagePaneQuery | null {
  if (peerId === IM_ORDER_ACCEPT_PEER) return 'order_accept'
  if (peerId === IM_ORDER_WITHHOLD_PEER) return 'order_withhold'
  return null
}

export function resolveImNotificationTarget(peerId: string): { path: string; query?: Record<string, string> } {
  if (isActivityImPeer(peerId)) {
    return { path: '/announcement/activity' }
  }
  const pane = resolveMessagePaneFromPeer(peerId)
  if (pane) {
    return { path: '/message', query: { pane } }
  }
  return { path: '/message', query: { peer: peerId } }
}

/** 点击 IM 桌面通知后的统一跳转 */
export function navigateFromImNotification(router: Router, peerId: string) {
  if (!peerId) return
  const target = resolveImNotificationTarget(peerId)
  router.push(target).catch(() => {})
  window.focus?.()
}
