<template>
  <div class="h-full w-full rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6 overflow-hidden">
    <div class="flex h-full min-h-0 gap-4 overflow-hidden rounded-[20px] bg-[#F4F9FF]">
      <aside class="flex w-[280px] shrink-0 flex-col overflow-hidden rounded-[16px] border border-[#ECF4FF] bg-white">
        <div class="shrink-0 border-b border-[#ECF4FF] px-4 py-4">
          <div class="text-[18px] font-semibold text-[#333]">消息</div>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto">
          <div v-for="row in conversations" :key="row.key"
            class="flex cursor-pointer items-center gap-3 border-b border-[#F5F5F5] px-4 py-3 transition hover:bg-[#F8FBFF]"
            :class="selectedKey === row.key ? 'bg-[#EFF6FF] border-l-2 border-l-[#59A3FF]' : ''"
            @click="selectRow(row)">
            <el-badge :value="row.unread" :hidden="!row.unread" :max="99">
              <GroupCompositeAvatar v-if="row.pane === 'group'" :members="row.groupMembers" :size="44" />
              <el-avatar v-else :size="44" :src="row.avatar" />
            </el-badge>
            <div class="min-w-0 flex-1">
              <div class="flex items-center justify-between gap-2">
                <div class="flex min-w-0 flex-1 items-center gap-1.5">
                  <CustomVipLevelBadge v-if="row.vipBadgeVisible" :vip-id="row.vipIconLevelId"
                    :level-name="row.vipLevelName" :level-id="row.vipIconLevelId" />
                  <span class="truncate text-[14px] font-medium text-[#333]">{{ row.title }}</span>
                </div>
                <span class="shrink-0 text-[11px] text-[#969799]">{{ row.timeText }}</span>
              </div>
              <p class="mt-1 truncate text-[12px] text-[#969799]">{{ row.preview || ' ' }}</p>
            </div>
          </div>
        </div>
      </aside>

      <main class="min-w-0 flex-1 overflow-hidden rounded-[16px] border border-[#ECF4FF] bg-white">
        <PrivateChatPanel v-if="selected?.pane === 'private' && selected.peerId"
          :key="`chat-${selected.peerId}-${selected.chatType}`" :peer-id="selected.peerId"
          :chat-type="selected.chatType || 'private'" :title="selected.title" :avatar="selected.avatar"
          :vip-icon-level-id="selected.vipIconLevelId" :vip-level-name="selected.vipLevelName" @read="onPaneRead"
          @open-group-chat="onOpenGroupChat" />
        <GroupChatPanel v-else-if="selected?.pane === 'group' && selected.groupId" :key="`group-${selected.groupId}`"
          :group-id="selected.groupId" :title="selected.title" :avatar="selected.avatar" @read="onPaneRead"
          @open-group-chat="onOpenGroupChat" />
        <SystemImNotifyPanel v-else-if="selected?.pane === 'system_im' && selected.systemPeerId"
          :key="`sys-${selected.systemPeerId}`" :peer-id="selected.systemPeerId" :title="selected.title"
          :avatar="selected.avatar" @read="onPaneRead" @open-group-chat="onOpenGroupChat" />
        <InteractionPanel v-else-if="selected?.pane === 'interaction'" @read="onPaneRead" />
        <OrderNotifyPanel v-else-if="isAccompany && selected?.pane === 'order_accept'" channel="accept"
          @read="onPaneRead" />
        <OrderNotifyPanel v-else-if="isAccompany && selected?.pane === 'order_withhold'" channel="withhold"
          @read="onPaneRead" />
        <div v-else class="flex h-full items-center justify-center text-[14px] text-[#969799]">请选择左侧会话</div>
      </main>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'MessageIndex' })

import { computed, onActivated, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { IM_SYSTEM_AVATAR } from '@/config/im'
import { getGoEasyInstance, IM_EVENT, imDebugLog, latestConversations } from '@/utils/goeasy'
import { ensureGroupChatReadyFromImContent } from '@/utils/goeasyGroup'
import {
  normalizeGroupChatTitle,
  resolveGroupConversationMembers
} from '@/utils/groupAvatarComposite'
import { formatConversationTime, lastMessagePreview } from '@/utils/im-format'
import { syncPeerDisplayNamesFromConversations } from '@/utils/im-notification'
import { normalizeImg } from '@/utils/normalizeImg'
import { useUserStore } from '@/stores/user'
import GroupCompositeAvatar from '@/components/GroupCompositeAvatar.vue'
import CustomVipLevelBadge from '@/components/custom-vip-level-badge/custom-vip-level-badge.vue'
import { pickVipBadgeProps } from '@/utils/vipLevelBadge'
import { useUserVipStore } from '@/stores/userVip'
import { isPrivateImConversation } from '@/utils/userVipCache'
import type { ConversationRow } from '@/views/message/types'
import PrivateChatPanel from '@/views/message/components/PrivateChatPanel.vue'
import GroupChatPanel from '@/views/message/components/GroupChatPanel.vue'
import SystemImNotifyPanel from '@/views/message/components/SystemImNotifyPanel.vue'
import InteractionPanel from '@/views/message/components/InteractionPanel.vue'
import OrderNotifyPanel from '@/views/message/components/OrderNotifyPanel.vue'
import { syncImUnreadFromConversations } from '@/utils/activityAnnouncementIm'
import { resolveMessagePaneFromPeer } from '@/utils/imNotificationNav'

const route = useRoute()
const userStore = useUserStore()
const userVipStore = useUserVipStore()

const conversations = ref<ConversationRow[]>([])
const selectedKey = ref('')
const selected = ref<ConversationRow | null>(null)

/** 与手机端 message/index：仅陪玩展示接单/扣单通知 */
const isAccompany = computed(() => Number(userStore.userinfo?.is_accompany) === 1)

function isAccompanyOnlyPane(pane?: string) {
  return pane === 'order_accept' || pane === 'order_withhold'
}

function buildPermanentRows(): ConversationRow[] {
  const rows: ConversationRow[] = []
  if (isAccompany.value) {
    rows.push({
      key: 'order_accept',
      title: '接单通知',
      avatar: IM_SYSTEM_AVATAR.accept,
      timeText: '',
      preview: '',
      unread: 0,
      pane: 'order_accept'
    })
    rows.push({
      key: 'order_withhold',
      title: '扣单通知',
      avatar: IM_SYSTEM_AVATAR.withhold,
      timeText: '',
      preview: '',
      unread: 0,
      pane: 'order_withhold'
    })
  }
  rows.push({
    key: 'cs:platform',
    title: '平台客服',
    avatar: IM_SYSTEM_AVATAR.platform,
    timeText: '',
    preview: '',
    unread: 0,
    pane: 'private',
    peerId: 'platform',
    chatType: 'cs'
  })
  rows.push({
    key: 'system:message',
    title: '消息通知',
    avatar: IM_SYSTEM_AVATAR.message,
    timeText: '',
    preview: '',
    unread: 0,
    pane: 'system_im',
    systemPeerId: 'message'
  })
  rows.push({
    key: 'interaction',
    title: '互动通知',
    avatar: IM_SYSTEM_AVATAR.interaction,
    timeText: '',
    preview: '',
    unread: 0,
    pane: 'interaction'
  })
  return rows
}

function buildPrivateRowBadge(c: Record<string, unknown>) {
  const userId = String(c.userId || '')
  void userVipStore.byUserId[userId]
  const cached = userVipStore.getConversationData(userId)
  const badge = pickVipBadgeProps({ ...((c.data as Record<string, unknown>) || {}), ...cached }, 'conversation')
  const visible =
    (!!badge?.levelName && !!(badge?.levelId || badge?.vipId)) || userVipStore.isBadgeVisible(userId)
  return {
    vipIconLevelId: badge?.levelId || badge?.vipId,
    vipLevelName: badge?.levelName,
    vipBadgeVisible: visible
  }
}

function refreshPrivateVipBadges() {
  conversations.value = conversations.value.map(row => {
    if (row.pane !== 'private' || row.chatType === 'cs' || !row.peerId || row.peerId === 'platform') {
      return row
    }
    const raw = row.raw as Record<string, unknown> | undefined
    if (!raw || !isPrivateImConversation(raw)) return row
    return { ...row, ...buildPrivateRowBadge(raw) }
  })
}

async function syncListVipsAndRefresh(content: unknown) {
  const rawList = Array.isArray((content as { conversations?: unknown[] })?.conversations)
    ? ((content as { conversations: Record<string, unknown>[] }).conversations)
    : []
  await userVipStore.syncMessageListVips(rawList)
  refreshPrivateVipBadges()
}

function mergeConversations(content: any) {
  const map = new Map<string, ConversationRow>()
  buildPermanentRows().forEach(r => map.set(r.key, { ...r }))

  const dynamic = Array.isArray(content?.conversations) ? content.conversations : []
  dynamic.forEach((c: any) => {
    const uid = String(c.userId || c.groupId || c.id || '')
    if (!uid || uid === 'withhold_response') return

    if (uid === 'accept' || uid === 'withhold') {
      if (!isAccompany.value) return
      const key = uid === 'accept' ? 'order_accept' : 'order_withhold'
      if (map.has(key)) {
        const prev = map.get(key)!
        map.set(key, {
          ...prev,
          timeText: formatConversationTime(c.lastMessage?.timestamp),
          preview: lastMessagePreview(c.lastMessage),
          unread: Number(c.unread) || 0
        })
      }
      return
    }

    if (['interaction', 'message', 'order_notify'].includes(uid)) {
      const key =
        uid === 'interaction'
          ? 'interaction'
          : uid === 'message' || uid === 'order_notify'
            ? 'system:message'
            : 'system:message'
      if (map.has(key)) {
        const prev = map.get(key)!
        map.set(key, {
          ...prev,
          timeText: formatConversationTime(c.lastMessage?.timestamp),
          preview: lastMessagePreview(c.lastMessage),
          unread: Number(c.unread) || 0
        })
      }
      return
    }

    const isGroup = c.type === 'group' || Boolean(c.groupId)
    if (isGroup) {
      const groupId = String(c.groupId || c.id || uid)
      const key = `group:${groupId}`
      const orderNo = c?.lastMessage?.payload?.order_no
      map.set(key, {
        key,
        title: normalizeGroupChatTitle(c.data?.name, orderNo),
        avatar: normalizeImg(c.data?.avatar),
        groupMembers: resolveGroupConversationMembers(c),
        timeText: formatConversationTime(c.lastMessage?.timestamp),
        preview: lastMessagePreview(c.lastMessage),
        unread: Number(c.unread) || 0,
        pane: 'group',
        groupId,
        raw: c
      })
      return
    }

    const isCs = c.type === 'cs'
    const peerId = isCs ? String(c.id || uid) : String(uid)
    const key = isCs ? `cs:${peerId}` : `private:${peerId}`
    const vipFields = isCs
      ? { vipIconLevelId: undefined, vipLevelName: undefined, vipBadgeVisible: false }
      : buildPrivateRowBadge(c)
    map.set(key, {
      key,
      title: c.data?.name || (isCs ? '客服' : '用户'),
      avatar: normalizeImg(c.data?.avatar),
      timeText: formatConversationTime(c.lastMessage?.timestamp),
      preview: lastMessagePreview(c.lastMessage),
      unread: Number(c.unread) || 0,
      pane: 'private',
      peerId,
      chatType: isCs ? 'cs' : 'private',
      vipIconLevelId: vipFields.vipIconLevelId,
      vipLevelName: vipFields.vipLevelName,
      vipBadgeVisible: vipFields.vipBadgeVisible,
      raw: c
    })
  })

  conversations.value = Array.from(map.values()).filter(
    row => isAccompany.value || !isAccompanyOnlyPane(row.pane)
  )
}

async function loadConversations() {
  try {
    const content = await latestConversations()
    syncImUnreadFromConversations(content)
    syncPeerDisplayNamesFromConversations(content?.conversations || [])
    void ensureGroupChatReadyFromImContent(content, userStore.userinfo)
    imDebugLog('MessageIndex 会话列表', {
      unreadTotal: content?.unreadTotal,
      conversations: content?.conversations
    })
    mergeConversations(content)
    void syncListVipsAndRefresh(content)
  } catch {
    conversations.value = buildPermanentRows()
  }
}

function selectRow(row: ConversationRow) {
  if (!isAccompany.value && isAccompanyOnlyPane(row.pane)) return
  selectedKey.value = row.key
  selected.value = row
}

function clearAccompanySelectionIfNeeded() {
  if (isAccompany.value) return
  if (selected.value && isAccompanyOnlyPane(selected.value.pane)) {
    selected.value = null
    selectedKey.value = ''
    pickInitialSelection()
  }
}

function onPaneRead() {
  void loadConversations()
}

function onOpenGroupChat(payload: { groupId: string; title: string; groupAvatars?: string }) {
  const groupId = String(payload.groupId).trim()
  if (!groupId) return
  const key = `group:${groupId}`
  let row = conversations.value.find(r => r.key === key)
  if (!row) {
    row = {
      key,
      title: payload.title || '订单群聊',
      avatar: normalizeImg(payload.groupAvatars || ''),
      timeText: '',
      preview: '',
      unread: 0,
      pane: 'group',
      groupId
    }
    conversations.value = [...conversations.value, row]
  }
  selectRow(row)
}

function onConversationsUpdated(content: any) {
  imDebugLog('MessageIndex 会话列表更新', content)
  syncImUnreadFromConversations(content)
  syncPeerDisplayNamesFromConversations(content?.conversations || [])
  void ensureGroupChatReadyFromImContent(content, userStore.userinfo)
  mergeConversations(content)
  void syncListVipsAndRefresh(content)
}

function bindListeners() {
  getGoEasyInstance().im.on(IM_EVENT.CONVERSATIONS_UPDATED, onConversationsUpdated)
}

function unbindListeners() {
  try {
    getGoEasyInstance().im.off(IM_EVENT.CONVERSATIONS_UPDATED, onConversationsUpdated)
  } catch {
    /* ignore */
  }
}

function ensurePrivateRow(peer: string, chatType: 'private' | 'cs', title: string, avatar?: string) {
  const key = chatType === 'cs' ? `cs:${peer}` : `private:${peer}`
  let row = conversations.value.find(r => r.key === key)
  if (!row) {
    row = {
      key,
      title,
      avatar: avatar ? normalizeImg(avatar) : '',
      timeText: '',
      preview: '',
      unread: 0,
      pane: 'private',
      peerId: peer,
      chatType
    }
    conversations.value = [...conversations.value, row]
  }
  return row
}

function selectOrderNotifyPane(pane: 'order_accept' | 'order_withhold') {
  if (!isAccompany.value) return
  const key = pane === 'order_accept' ? 'order_accept' : 'order_withhold'
  const row = conversations.value.find(r => r.key === key)
  if (row) selectRow(row)
}

function pickInitialSelection() {
  const groupId = route.query.groupId ? String(route.query.groupId).trim() : ''
  if (groupId) {
    const key = `group:${groupId}`
    const title = route.query.title ? String(route.query.title) : '订单群聊'
    const groupAvatars = route.query.groupAvatars ? String(route.query.groupAvatars) : ''
    let row = conversations.value.find(r => r.key === key)
    if (!row) {
      row = {
        key,
        title,
        avatar: normalizeImg(groupAvatars),
        timeText: '',
        preview: '',
        unread: 0,
        pane: 'group',
        groupId
      }
      conversations.value = [...conversations.value, row]
    }
    selectRow(row)
    return
  }

  const paneQuery = route.query.pane ? String(route.query.pane) : ''
  if (paneQuery === 'order_accept' || paneQuery === 'order_withhold') {
    selectOrderNotifyPane(paneQuery)
    return
  }

  const peer = route.query.peer ? String(route.query.peer) : ''
  const peerPane = resolveMessagePaneFromPeer(peer)
  if (peerPane) {
    selectOrderNotifyPane(peerPane)
    return
  }

  const chatType = route.query.chatType === 'cs' ? 'cs' : 'private'
  if (peer) {
    const key = chatType === 'cs' ? `cs:${peer}` : `private:${peer}`
    const existing = conversations.value.find(
      r => r.key === key || (r.pane === 'private' && r.peerId === peer && (r.chatType || 'private') === chatType)
    )
    if (existing) {
      selectRow(existing)
      return
    }
    const title = route.query.title ? String(route.query.title) : chatType === 'cs' ? '店铺客服' : '用户'
    const avatar = route.query.avatar ? String(route.query.avatar) : undefined
    selectRow(ensurePrivateRow(peer, chatType, title, avatar))
    return
  }
  if (!selected.value && conversations.value.length) {
    const firstPrivate = conversations.value.find(r => r.pane === 'private' && r.peerId !== 'platform')
    selectRow(firstPrivate || conversations.value[0])
  }
}

watch(
  () => userVipStore.byUserId,
  () => refreshPrivateVipBadges(),
  { deep: true }
)

watch(
  () => userStore.userinfo?.id,
  () => {
    void loadConversations().then(() => {
      clearAccompanySelectionIfNeeded()
      pickInitialSelection()
    })
  }
)

watch(isAccompany, () => {
  void loadConversations().then(() => {
    clearAccompanySelectionIfNeeded()
    pickInitialSelection()
  })
})

watch(
  () => [route.query.peer, route.query.groupId, route.query.pane] as const,
  () => pickInitialSelection()
)

onMounted(async () => {
  bindListeners()
  await userStore.refreshSession(true)
  await loadConversations()
  pickInitialSelection()
})

onActivated(() => {
  void loadConversations()
})

onBeforeUnmount(unbindListeners)
</script>
