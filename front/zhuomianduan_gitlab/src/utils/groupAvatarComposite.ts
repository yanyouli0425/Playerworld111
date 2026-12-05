import { imageBase } from '@/utils/normalizeImg'

const DEFAULT_AVATAR = '/static/images/avatar.png'

export type GroupMemberAvatar = { avatar?: string; nickname?: string }

export function normalizeMemberAvatarUrl(avatar?: string): string {
  const raw = String(avatar || '').trim()
  if (!raw) return DEFAULT_AVATAR
  if (/^(https?:|data:|blob:|file:)/i.test(raw)) return raw
  if (raw.startsWith('/static/')) return raw
  const base = imageBase.replace(/\/$/, '')
  return `${base}${raw.startsWith('/') ? raw : `/${raw}`}`
}

export function getDisplayMembers(members?: GroupMemberAvatar[]): GroupMemberAvatar[] {
  const list = Array.isArray(members) ? members : []
  if (!list.length) return [{ avatar: DEFAULT_AVATAR, nickname: '成员' }]
  return list.slice(0, 4)
}

export function buildGroupChatTitle(payload?: { order_no?: string; orderNo?: string }): string {
  const orderNo = String(payload?.order_no || payload?.orderNo || '').trim()
  return orderNo ? `订单群聊：${orderNo}` : '订单群聊'
}

export function normalizeGroupChatTitle(name?: string, orderNo?: string): string {
  const no = String(orderNo || '').trim()
  if (no) return buildGroupChatTitle({ order_no: no })
  const raw = String(name || '').trim()
  if (!raw) return '订单群聊'
  const matched = raw.match(/^订单群聊[\s：:](.+)$/)
  if (matched?.[1]) return buildGroupChatTitle({ order_no: matched[1].trim() })
  return raw
}

export function isCommaSeparatedAvatars(avatarStr?: string): boolean {
  return String(avatarStr || '').includes(',')
}

export function parseCommaAvatarsToMembers(avatarStr?: string): GroupMemberAvatar[] {
  const s = String(avatarStr || '').trim()
  if (!s || !s.includes(',')) return []
  return s
    .split(',')
    .map(a => a.trim())
    .filter(Boolean)
    .map((avatar, index) => ({ avatar, nickname: `成员${index + 1}` }))
}

export function isGroupConversation(item?: { type?: string; groupId?: string }): boolean {
  const type = String(item?.type || '').toLowerCase()
  return type === 'group' || Boolean(item?.groupId)
}

export function resolveGroupConversationMembers(conversation?: Record<string, any>): GroupMemberAvatar[] {
  const last = conversation?.lastMessage
  const avatarStr =
    conversation?.data?.avatar || last?.to?.data?.avatar || last?.receiver?.data?.avatar || ''

  if (isCommaSeparatedAvatars(avatarStr)) {
    const parsed = parseCommaAvatarsToMembers(avatarStr)
    if (parsed.length) return parsed
  }

  const notifyMembers = last?.payload?.member_avatars
  if (Array.isArray(notifyMembers) && notifyMembers.length) {
    return getDisplayMembers(notifyMembers)
  }

  const single = String(avatarStr || '').trim()
  if (single) return [{ avatar: single, nickname: '群聊' }]

  return getDisplayMembers([])
}
