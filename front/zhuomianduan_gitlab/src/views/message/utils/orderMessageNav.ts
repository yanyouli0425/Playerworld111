import type { Router } from 'vue-router'

/** 是否订单类自定义消息（卡片样式，对齐 App 私聊内订单展示） */
const ORDER_CARD_TYPES = [
  'terminate',
  'terminate_result',
  'accept_orders',
  'order_notify',
  'message_notify',
  'club_notify',
  'accompany_notify',
  'deposit_notify',
  'after_sale_notify'
]

/** 归一化 GoEasy 消息 type（部分环境自定义消息 type 为 custom） */
export function normalizeImMessage(msg: Record<string, any> | null | undefined): Record<string, any> {
  if (!msg || typeof msg !== 'object') return msg || {}
  const rawType = String(msg.type ?? '').trim()
  if (rawType && rawType !== 'custom') return msg

  const candidates = [msg.customType, msg.customMessageType, msg.payload?.type, msg.payload?.customType]
    .map(v => String(v ?? '').trim())
    .filter(Boolean)

  for (const t of candidates) {
    if (ORDER_CARD_TYPES.includes(t) || t === 'text' || t === 'image') {
      return { ...msg, type: t }
    }
  }
  return msg
}

export function normalizeImMessages(list: any[]): any[] {
  return (list || []).map(normalizeImMessage)
}

/** 卡片式订单/通知消息（对齐 App privateChat / groupChat 内订单展示） */
export function isOrderStyleImMessage(msg: { type?: string }): boolean {
  const normalized = normalizeImMessage(msg as Record<string, any>)
  return ORDER_CARD_TYPES.includes(String(normalized?.type || ''))
}

/** @deprecated 统一走 ImMessageContent 卡片展示 */
export function isSimpleOrderBubbleMessage(_msg: { type?: string }): boolean {
  return false
}

export function resolveOrderDetailRouteName(
  payload: Record<string, any>,
  senderId: string | number | undefined,
  currentUserId: string | number,
  fallbackIsAccompany = false
): string {
  const applicant = String(payload.applicant_type || '')
  const isSender = String(currentUserId) === String(senderId ?? '')

  if (applicant === 'accompany') {
    return isSender ? 'accompany-order-detail' : 'service-order-detail'
  }
  if (applicant === 'user') {
    return isSender ? 'service-order-detail' : 'accompany-order-detail'
  }
  return fallbackIsAccompany ? 'accompany-order-detail' : 'service-order-detail'
}

export function navigateToOrderFromImMessage(
  router: Router,
  msg: { payload?: Record<string, any>; senderId?: string | number },
  currentUserId: string | number,
  fallbackIsAccompany = false
) {
  const payload = msg?.payload || {}
  const orderId = payload.order_id ?? payload.id
  if (!orderId) return
  const name = resolveOrderDetailRouteName(payload, msg.senderId, currentUserId, fallbackIsAccompany)
  router.push({ name, params: { orderId: String(orderId) } }).catch(() => {})
}

export function formatOrderDuration(payload: Record<string, any>): string {
  const unit = payload.price_unit === 'hour' ? '小时' : '局'
  return `${payload.duration ?? '-'}${unit}`
}
