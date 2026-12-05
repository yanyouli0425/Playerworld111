/** 用户 VIP 缓存：本地存储 + 批量/Profile 数据归一化 */

export const USER_VIP_STORAGE_KEY = 'pw_user_vip_cache_v1'
export const MESSAGE_LIST_VIP_TTL = 4 * 60 * 60 * 1000
export const GROUP_CHAT_VIP_TTL = 2 * 60 * 60 * 1000

const SYSTEM_CONVERSATION_IDS = new Set([
  'accept',
  'withhold',
  'message',
  'activity',
  'interaction'
])

export type UserVipEntry = {
  user_id: string
  vip: {
    id: string | number
    consume_level: { id: string | number }
  }
  consume_level: { id: string | number; name: string }
  updatedAt: number
}

export function loadUserVipPersisted() {
  try {
    const raw = localStorage.getItem(USER_VIP_STORAGE_KEY)
    if (!raw) return { byUserId: {} as Record<string, UserVipEntry>, messageListBatchAt: 0 }
    const payload = JSON.parse(raw)
    return {
      byUserId:
        payload?.byUserId && typeof payload.byUserId === 'object'
          ? (payload.byUserId as Record<string, UserVipEntry>)
          : {},
      messageListBatchAt: Number(payload?.messageListBatchAt) || 0
    }
  } catch {
    return { byUserId: {} as Record<string, UserVipEntry>, messageListBatchAt: 0 }
  }
}

export function persistUserVipCache(state: {
  byUserId: Record<string, UserVipEntry>
  messageListBatchAt: number
}) {
  try {
    localStorage.setItem(
      USER_VIP_STORAGE_KEY,
      JSON.stringify({
        byUserId: state.byUserId || {},
        messageListBatchAt: Number(state.messageListBatchAt) || 0
      })
    )
  } catch {
    /* ignore */
  }
}

export function normalizeUserVipEntry(raw: Record<string, unknown> | null | undefined): UserVipEntry | null {
  if (!raw || typeof raw !== 'object') return null

  const userId = String(raw.user_id ?? raw.userId ?? raw.id ?? '').trim()
  if (!userId) return null

  const consumeLevel = (raw.consume_level || {}) as Record<string, unknown>
  const vipRaw = (raw.vip || {}) as Record<string, unknown>
  const vipConsumeLevel = (vipRaw.consume_level || {}) as Record<string, unknown>

  return {
    user_id: userId,
    vip: {
      id: (vipRaw.id ?? vipRaw.vip_id ?? '') as string | number,
      consume_level: {
        id: (vipConsumeLevel.id ?? consumeLevel.id ?? '') as string | number
      }
    },
    consume_level: {
      id: (consumeLevel.id ?? '') as string | number,
      name: String(consumeLevel.name ?? '')
    },
    updatedAt: Date.now()
  }
}

/** 从 getProfile 响应写入缓存 */
export function normalizeUserVipFromProfile(profile: Record<string, unknown> | null | undefined) {
  if (!profile || typeof profile !== 'object') return null
  return normalizeUserVipEntry({
    user_id: profile.user_id ?? profile.id,
    vip: profile.vip,
    consume_level: profile.consume_level
  })
}

export function entryToProfileShape(entry: UserVipEntry | null | undefined) {
  if (!entry) return null
  return {
    user_id: entry.user_id,
    vip: entry.vip,
    consume_level: entry.consume_level
  }
}

export function entryToConversationData(entry: UserVipEntry | null | undefined) {
  if (!entry) return {}
  const levelId = entry.vip?.consume_level?.id ?? entry.consume_level?.id ?? ''
  const levelName = entry.consume_level?.name ?? ''
  if (!levelId && !levelName) return {}
  return {
    vip_id: levelId,
    vip_level_id: levelId,
    vip_level_name: levelName
  }
}

export function isPrivateImConversation(item: Record<string, unknown> | null | undefined) {
  if (!item || typeof item !== 'object') return false
  if (item.type === 'group' || item.groupId) return false
  if (item.type === 'cs' || item.id === 'platform') return false
  const uid = String(item.userId || '').trim()
  if (!uid || SYSTEM_CONVERSATION_IDS.has(uid)) return false
  if (uid.includes('-merchant')) return false
  return true
}

export function collectPrivateChatUserIds(conversations: Record<string, unknown>[] = []) {
  const ids = new Set<string>()
  for (const item of conversations) {
    if (!isPrivateImConversation(item)) continue
    ids.add(String(item.userId))
  }
  return [...ids]
}

export function collectGroupSenderUserIds(messages: Record<string, unknown>[] = [], currentUserId = '') {
  const selfId = String(currentUserId || '')
  const ids = new Set<string>()
  for (const msg of messages) {
    const sid = String(msg?.senderId ?? '').trim()
    if (!sid || sid === selfId) continue
    ids.add(sid)
  }
  return [...ids]
}

export function chunkUserIds(userIds: string[], size = 50) {
  const list = [...userIds]
  const chunks: string[][] = []
  for (let i = 0; i < list.length; i += size) {
    chunks.push(list.slice(i, i + size))
  }
  return chunks
}
