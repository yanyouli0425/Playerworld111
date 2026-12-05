/** 会话列表时间（对齐 App formatTimeListstamp） */
export function formatConversationTime(timestamp?: number | string | null): string {
  if (timestamp == null || timestamp === '') return ''
  const date = new Date(Number(timestamp))
  if (Number.isNaN(date.getTime())) return ''
  const now = new Date()
  const pad = (n: number) => String(n).padStart(2, '0')
  const isToday =
    date.getDate() === now.getDate() &&
    date.getMonth() === now.getMonth() &&
    date.getFullYear() === now.getFullYear()
  const yesterday = new Date(now)
  yesterday.setDate(now.getDate() - 1)
  const isYesterday =
    date.getDate() === yesterday.getDate() &&
    date.getMonth() === yesterday.getMonth() &&
    date.getFullYear() === yesterday.getFullYear()
  const isThisYear = date.getFullYear() === now.getFullYear()

  if (isToday) return `${pad(date.getHours())}:${pad(date.getMinutes())}`
  if (isYesterday) return '昨天'
  if (isThisYear) return `${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
}

/** 聊天详情时间（对齐 App formatChatTime） */
export function formatChatMessageTime(timestamp?: number | string | null): string {
  if (timestamp == null || timestamp === '') return ''
  const date = new Date(Number(timestamp))
  if (Number.isNaN(date.getTime())) return ''
  const now = new Date()
  const pad = (n: number) => String(n).padStart(2, '0')
  const hm = `${pad(date.getHours())}:${pad(date.getMinutes())}`
  const isToday =
    date.getDate() === now.getDate() &&
    date.getMonth() === now.getMonth() &&
    date.getFullYear() === now.getFullYear()
  const yesterday = new Date(now)
  yesterday.setDate(now.getDate() - 1)
  const isYesterday =
    date.getDate() === yesterday.getDate() &&
    date.getMonth() === yesterday.getMonth() &&
    date.getFullYear() === yesterday.getFullYear()
  const isThisYear = date.getFullYear() === now.getFullYear()

  if (isToday) return hm
  if (isYesterday) return `昨天 ${hm}`
  if (isThisYear) return `${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${hm}`
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${hm}`
}

export function lastMessagePreview(lastMessage?: {
  type?: string
  payload?: Record<string, any>
}): string {
  if (!lastMessage) return ''
  const type = lastMessage.type || ''
  if (type === 'text') return String(lastMessage.payload?.text ?? '').replace(/\s+/g, ' ').trim()
  if (type === 'image') return '[图片]'
  if (type === 'terminate') return '[提前结束订单]'
  if (type === 'terminate_result') {
    const st = lastMessage.payload?.status
    if (st === 'agreed') return '[已同意提前结束]'
    if (st === 'completed') return '[已结束订单]'
    return '[已拒绝提前结束]'
  }
  if (type === 'accept_orders') return String(lastMessage.payload?.text ?? '[接单消息]')
  if (type === 'order_notify') return String(lastMessage.payload?.text ?? '[订单通知]')
  if (type === 'message_notify') return String(lastMessage.payload?.text ?? '[订单群聊通知]')
  if (['club_notify', 'accompany_notify', 'deposit_notify', 'after_sale_notify'].includes(type)) {
    return String(lastMessage.payload?.text ?? '[通知]')
  }
  if (type === 'CS_ACCEPT') return '客服已接入会话'
  if (type === 'CS_TRANSFER') return '正在为您快速转接其他客服'
  if (type === 'CS_END') return '客服已结束会话'
  return '[消息]'
}

export function formatGenderRequirement(v: unknown): string {
  const n = Number(v)
  if (n === 1) return '男'
  if (n === 2) return '女'
  return '不限'
}
