import { defineStore } from 'pinia'
import { ref } from 'vue'
import { get_users_vip_consume_level } from '@/api/user'
import { pickVipBadgeProps } from '@/utils/vipLevelBadge'
import {
  chunkUserIds,
  collectPrivateChatUserIds,
  entryToConversationData,
  entryToProfileShape,
  GROUP_CHAT_VIP_TTL,
  loadUserVipPersisted,
  MESSAGE_LIST_VIP_TTL,
  normalizeUserVipEntry,
  normalizeUserVipFromProfile,
  persistUserVipCache,
  type UserVipEntry
} from '@/utils/userVipCache'

export const useUserVipStore = defineStore('userVip', () => {
  const persisted = loadUserVipPersisted()
  const byUserId = ref<Record<string, UserVipEntry>>(persisted.byUserId || {})
  const messageListBatchAt = ref(persisted.messageListBatchAt || 0)

  let fetchingPromise: Promise<void> | null = null

  function save() {
    persistUserVipCache({
      byUserId: byUserId.value,
      messageListBatchAt: messageListBatchAt.value
    })
  }

  function getEntry(userId: string | number | null | undefined) {
    const id = String(userId || '').trim()
    if (!id) return null
    return byUserId.value[id] || null
  }

  function mergeEntry(entry: Record<string, unknown> | UserVipEntry | null | undefined) {
    const normalized = normalizeUserVipEntry(entry as Record<string, unknown>)
    if (!normalized?.user_id) return
    byUserId.value = {
      ...byUserId.value,
      [normalized.user_id]: {
        ...(byUserId.value[normalized.user_id] || {}),
        ...normalized,
        updatedAt: Date.now()
      }
    }
    save()
  }

  function mergeList(list: Record<string, unknown>[] = []) {
    if (!Array.isArray(list)) return
    for (const item of list) {
      mergeEntry(item)
    }
  }

  function setFromProfile(profile: Record<string, unknown> | null | undefined) {
    const entry = normalizeUserVipFromProfile(profile)
    if (!entry) return
    mergeEntry(entry)
  }

  function getConversationData(userId: string | number | null | undefined) {
    return entryToConversationData(getEntry(userId))
  }

  function getBadgeProps(userId: string | number | null | undefined) {
    const profileShape = entryToProfileShape(getEntry(userId))
    if (!profileShape) return { vipId: '', levelName: '', levelId: '' }
    return pickVipBadgeProps(profileShape, 'profile')
  }

  function isBadgeVisible(userId: string | number | null | undefined) {
    const { vipId, levelName, levelId } = getBadgeProps(userId)
    return !!levelName && (!!vipId || !!levelId)
  }

  function filterStaleUserIds(userIds: string[], ttl: number) {
    const now = Date.now()
    return userIds.filter(id => {
      const entry = getEntry(id)
      if (!entry) return true
      return now - Number(entry.updatedAt || 0) >= ttl
    })
  }

  async function requestBatch(userIds: string[]) {
    const ids = [...new Set(userIds.map(id => String(id).trim()).filter(Boolean))]
    if (!ids.length) return

    const chunks = chunkUserIds(ids)
    for (const chunk of chunks) {
      try {
        await get_users_vip_consume_level({ user_ids: chunk.join(',') })
      } catch (e) {
        console.warn('[userVip] batch fetch failed', e)
      }
    }
  }

  async function fetchUsersVip(userIds: string[]) {
    const ids = [...new Set((userIds || []).map(id => String(id).trim()).filter(Boolean))]
    if (!ids.length) return

    if (fetchingPromise) {
      await fetchingPromise
    }

    fetchingPromise = requestBatch(ids).finally(() => {
      fetchingPromise = null
    })
    await fetchingPromise
  }

  /** 消息列表：私聊成员批量拉取，4 小时一次（或有新用户未缓存时立即拉） */
  async function syncMessageListVips(conversations: Record<string, unknown>[] = []) {
    const userIds = collectPrivateChatUserIds(conversations)
    if (!userIds.length) return

    const now = Date.now()
    const batchExpired = now - Number(messageListBatchAt.value || 0) >= MESSAGE_LIST_VIP_TTL
    const hasMissing = userIds.some(id => !getEntry(id))

    if (!batchExpired && !hasMissing) return

    await fetchUsersVip(userIds)
    messageListBatchAt.value = now
    save()
  }

  /** 群聊：成员 VIP，单用户 2 小时过期 */
  async function syncGroupVips(userIds: string[] = []) {
    const ids = [...new Set(userIds.map(id => String(id).trim()).filter(Boolean))]
    if (!ids.length) return

    const staleIds = filterStaleUserIds(ids, GROUP_CHAT_VIP_TTL)
    if (!staleIds.length) return

    await fetchUsersVip(staleIds)
  }

  function clearCache() {
    byUserId.value = {}
    messageListBatchAt.value = 0
    save()
  }

  return {
    byUserId,
    messageListBatchAt,
    getEntry,
    mergeEntry,
    mergeList,
    setFromProfile,
    getConversationData,
    getBadgeProps,
    isBadgeVisible,
    fetchUsersVip,
    syncMessageListVips,
    syncGroupVips,
    clearCache
  }
})
