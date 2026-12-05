<template>
  <div class="flex h-full min-h-0 flex-col">
    <div class="flex shrink-0 items-center gap-3 border-b border-[#ECF4FF] px-6 py-4">
      <el-avatar :size="44" :src="avatarSrc" />
      <div class="min-w-0 flex-1">
        <div class="text-[16px] font-semibold text-[#333]">{{ title }}</div>
        <div class="mt-0.5 text-[12px] text-[#969799]">群聊</div>
      </div>

      <custom-diamond-recharge class="shrink-0" />
    </div>

    <div ref="scrollRef" class="min-h-0 flex-1 overflow-y-auto bg-[#F4F9FF] px-6 py-4" @scroll="onScroll">
      <div v-if="loadingMore" class="py-2 text-center text-[12px] text-[#969799]">加载更早消息...</div>
      <div v-if="loadingHistory && !messages.length" class="py-8 text-center text-[13px] text-[#969799]">加载中...</div>
      <div v-for="(msg, index) in messages" :key="msg.messageId || index" class="mb-4">
        <div v-if="showTimeDivider(msg, index)" class="mb-3 text-center text-[12px] text-[#969799]">
          {{ formatChatMessageTime(msg.timestamp) }}
        </div>
        <div v-if="msg.recalled" class="py-2 text-center text-[12px] text-[#969799]">
          {{ isSelf(msg) ? '你撤回了一条消息' : `${senderName(msg)}撤回了一条消息` }}
        </div>
        <div v-else-if="isOrderStyleImMessage(msg)" class="flex gap-3" :class="isSelf(msg) ? 'flex-row-reverse' : ''">
          <el-avatar :size="40" :src="senderAvatar(msg)" class="cursor-pointer shrink-0"
            @click="onMemberAvatarClick(msg)" />
          <div class="min-w-0 max-w-[75%]">
            <div v-if="!isSelf(msg)" class="mb-1 flex items-center gap-1.5">
              <CustomVipLevelBadge v-if="senderVipBadgeVisible(msg.senderId)"
                :vip-id="senderVipBadgeProps(msg.senderId).vipId"
                :level-name="senderVipBadgeProps(msg.senderId).levelName"
                :level-id="senderVipBadgeProps(msg.senderId).levelId" />
              <span class="truncate text-[12px] text-[#969799]">{{ senderName(msg) }}</span>
            </div>
            <ImMessageContent :message="msg" :peer-id="groupId" :peer-name="title" :peer-avatar="avatar"
              chat-scene="group" @responded="onOrderMessageResponded"
              @open-group-chat="emit('open-group-chat', $event)" />
          </div>
        </div>
        <div v-else class="flex gap-3" :class="isSelf(msg) ? 'flex-row-reverse' : ''">
          <el-avatar :size="40" :src="senderAvatar(msg)" class="cursor-pointer shrink-0"
            @click="onMemberAvatarClick(msg)" />
          <div class="min-w-0 max-w-[70%]">
            <div v-if="!isSelf(msg)" class="mb-1 flex items-center gap-1.5">
              <CustomVipLevelBadge v-if="senderVipBadgeVisible(msg.senderId)"
                :vip-id="senderVipBadgeProps(msg.senderId).vipId"
                :level-name="senderVipBadgeProps(msg.senderId).levelName"
                :level-id="senderVipBadgeProps(msg.senderId).levelId" />
              <span class="truncate text-[12px] text-[#969799]">{{ senderName(msg) }}</span>
            </div>
            <div class="flex items-end gap-2" :class="isSelf(msg) ? 'flex-row-reverse' : ''">
              <el-icon v-if="msg.status === 'sending'" class="animate-spin text-[#969799]" :size="18">
                <Loading />
              </el-icon>
              <el-icon v-if="msg.status === 'fail'" class="text-[#F56C6C]" :size="18">
                <WarningFilled />
              </el-icon>
              <div class="rounded-[12px] px-4 py-2.5 text-[14px] leading-relaxed whitespace-pre-wrap break-words"
                :class="isSelf(msg) ? 'bg-[#59A3FF] text-white' : 'bg-white text-[#333] border border-[#ECF4FF]'">
                <template v-if="msg.type === 'text'">{{ msg.payload?.text }}</template>
                <template v-else-if="msg.type === 'image'">
                  <img :src="msg.payload?.url" class="max-h-[200px] cursor-pointer rounded-lg" alt=""
                    @click="previewImage(msg.payload?.url)" />
                </template>
                <template v-else>{{ lastMessagePreview(msg) }}</template>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <ChatInputBar v-model="text" :sending="sending" placeholder="发送消息" @send="sendText" @image-files="sendImages" />

    <el-image-viewer v-if="previewUrl" :url-list="[previewUrl]" @close="previewUrl = ''" />
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { Loading, WarningFilled } from '@element-plus/icons-vue'
import CustomDiamondRecharge from '@/components/custom-diamond-recharge/custom-diamond-recharge.vue'
import CustomVipLevelBadge from '@/components/custom-vip-level-badge/custom-vip-level-badge.vue'
import { useUserVipStore } from '@/stores/userVip'
import { collectGroupSenderUserIds } from '@/utils/userVipCache'
import {
  createImImageMessage,
  createImTextMessage,
  getGoEasyInstance,
  IM_EVENT,
  IM_SCENE,
  imDebugLog,
  loadImHistory,
  markImMessageAsRead,
  sendImMessage
} from '@/utils/goeasy'
import { buildImImagePushNotification, buildImTextPushNotification } from '@/utils/im-push-notification'
import { formatChatMessageTime, lastMessagePreview } from '@/utils/im-format'
import { normalizeImg } from '@/utils/normalizeImg'
import { useChatStore } from '@/stores/chat'
import { useUserStore } from '@/stores/user'
import { subscribeGoEasyGroups } from '@/utils/goeasyGroup'
import ChatInputBar from '@/views/message/components/ChatInputBar.vue'
import ImMessageContent from '@/views/message/components/chat/ImMessageContent.vue'
import {
  isOrderStyleImMessage,
  normalizeImMessage,
  normalizeImMessages
} from '@/views/message/utils/orderMessageNav'

const props = defineProps<{
  groupId: string
  title: string
  avatar?: string
}>()

const emit = defineEmits<{
  (e: 'read'): void
  (e: 'open-group-chat', payload: { groupId: string; title: string; groupAvatars?: string }): void
}>()

const router = useRouter()
const userStore = useUserStore()
const chatStore = useChatStore()
const userVipStore = useUserVipStore()

const text = ref('')
const sending = ref(false)
const loadingHistory = ref(false)
const loadingMore = ref(false)
const messages = ref<any[]>([])
const scrollRef = ref<HTMLElement | null>(null)
const previewUrl = ref('')
const oldestTimestamp = ref<number | undefined>(undefined)
const hasMoreHistory = ref(true)

const myAvatar = computed(() => normalizeImg(String(userStore.userinfo?.avatar || '')))
const avatarSrc = computed(() => normalizeImg(props.avatar || ''))
const imScene = IM_SCENE.GROUP

const isSelf = (msg: any) => String(msg.senderId) === String(userStore.userinfo?.id)

function senderName(msg: any) {
  return String(msg.senderData?.name || msg.senderData?.nickname || msg.data?.name || '成员')
}

function senderAvatar(msg: any) {
  if (isSelf(msg)) return myAvatar.value
  const av = msg.senderData?.avatar || msg.data?.avatar
  return av ? normalizeImg(String(av)) : avatarSrc.value
}

function senderVipBadgeProps(senderId: string | number | undefined) {
  const userId = String(senderId || '')
  void userVipStore.byUserId[userId]
  return userVipStore.getBadgeProps(userId)
}

function senderVipBadgeVisible(senderId: string | number | undefined) {
  const userId = String(senderId || '')
  if (!userId || userId === String(userStore.userinfo?.id || '')) return false
  return userVipStore.isBadgeVisible(userId)
}

async function syncGroupMemberVips() {
  const ids = collectGroupSenderUserIds(
    messages.value as Record<string, unknown>[],
    String(userStore.userinfo?.id || '')
  )
  if (!ids.length) return
  await userVipStore.syncGroupVips(ids)
}

function belongsToGroup(message: any) {
  const gid = String(message.groupId || message.receiverId || '')
  return gid === String(props.groupId)
}

function showTimeDivider(msg: any, index: number) {
  if (index === 0) return true
  const prev = messages.value[index - 1]
  if (!prev?.timestamp || !msg?.timestamp) return false
  return Number(msg.timestamp) - Number(prev.timestamp) > 5 * 60 * 1000
}

function sortMessagesChronologically(list: any[]) {
  return [...list].sort((a, b) => Number(a?.timestamp || 0) - Number(b?.timestamp || 0))
}

function appendMessage(message: any) {
  const normalized = normalizeImMessage(message)
  const id = normalized?.messageId
  if (id && messages.value.some(m => m.messageId === id)) return
  messages.value = sortMessagesChronologically([...messages.value, normalized])
}

async function loadHistory(append = false) {
  if (append) {
    if (loadingMore.value || !hasMoreHistory.value) return
    loadingMore.value = true
  } else {
    loadingHistory.value = true
    oldestTimestamp.value = undefined
    hasMoreHistory.value = true
  }
  const el = scrollRef.value
  const prevHeight = el?.scrollHeight ?? 0
  try {
    const list = await loadImHistory({
      id: props.groupId,
      type: imScene,
      lastTimestamp: append ? oldestTimestamp.value : undefined,
      limit: 20
    })
    if (!list.length) {
      hasMoreHistory.value = false
      return
    }
    const sorted = sortMessagesChronologically(normalizeImMessages(list))
    oldestTimestamp.value = Number(sorted[0]?.timestamp) || oldestTimestamp.value
    if (append) {
      const merged = sortMessagesChronologically([...sorted, ...messages.value])
      const seen = new Set<string>()
      messages.value = merged.filter(m => {
        const id = m.messageId
        if (!id) return true
        if (seen.has(id)) return false
        seen.add(id)
        return true
      })
      await nextTick()
      if (el) el.scrollTop = el.scrollHeight - prevHeight
    } else {
      messages.value = sorted
      await nextTick()
      scrollToBottom()
    }
    if (list.length < 20) hasMoreHistory.value = false
    void syncGroupMemberVips()
  } finally {
    loadingHistory.value = false
    loadingMore.value = false
  }
}

function onScroll() {
  const el = scrollRef.value
  if (!el || el.scrollTop > 80) return
  void loadHistory(true)
}

function scrollToBottom() {
  const el = scrollRef.value
  if (el) el.scrollTop = el.scrollHeight
}

async function markRead() {
  try {
    await markImMessageAsRead(props.groupId, imScene)
    emit('read')
  } catch {
    /* ignore */
  }
}

function onMessageReceived(message: any) {
  if (!belongsToGroup(message)) return
  imDebugLog('GroupChatPanel 收到新消息', message)
  appendMessage(message)
  void syncGroupMemberVips()
  nextTick(() => scrollToBottom())
  void markRead()
}

function bindListeners() {
  getGoEasyInstance().im.on(IM_EVENT.GROUP_MESSAGE_RECEIVED, onMessageReceived)
}

function unbindListeners() {
  try {
    getGoEasyInstance().im.off(IM_EVENT.GROUP_MESSAGE_RECEIVED, onMessageReceived)
  } catch {
    /* ignore */
  }
}

async function sendText() {
  const t = text.value.trim()
  if (!t || sending.value) return
  sending.value = true
  try {
    const nickname = String(userStore.userinfo?.nickname || '用户')
    const message = await createImTextMessage({
      text: t,
      to: {
        id: props.groupId,
        type: imScene,
        data: { name: props.title, avatar: props.avatar || '' }
      },
      notification: buildImTextPushNotification(nickname, t)
    })
    await sendImMessage(message)
    appendMessage({ ...message, status: 'success' })
    text.value = ''
    await nextTick()
    scrollToBottom()
  } catch {
    ElMessage.error('发送失败')
  } finally {
    sending.value = false
  }
}

async function sendImages(files: File[]) {
  const nickname = String(userStore.userinfo?.nickname || '用户')
  for (const file of files) {
    try {
      const message = await createImImageMessage({
        file,
        to: {
          id: props.groupId,
          type: imScene,
          data: { name: props.title, avatar: props.avatar || '' }
        },
        notification: buildImImagePushNotification(nickname)
      })
      await sendImMessage(message)
      appendMessage({ ...message, status: 'success' })
    } catch {
      ElMessage.error('发送图片失败')
    }
  }
  await nextTick()
  scrollToBottom()
}

function previewImage(url?: string) {
  if (url) previewUrl.value = url
}

function resolveProfileUserId(uid: string | number | undefined): string | null {
  if (uid == null || uid === '') return null
  const id = String(uid).trim()
  if (!id || id === 'platform' || /-merchant$/i.test(id)) return null
  return id
}

function onMemberAvatarClick(msg: any) {
  const uid = isSelf(msg) ? userStore.userinfo?.id : msg.senderId
  const id = resolveProfileUserId(uid)
  if (!id) return
  router.push({ name: 'home-user-detail', params: { id } }).catch(() => { })
}

function onOrderMessageResponded() {
  void loadHistory(false)
}

watch(
  () => messages.value.length,
  () => {
    void syncGroupMemberVips()
  }
)

watch(
  () => props.groupId,
  async () => {
    chatStore.setActivePeerKey(`group:${props.groupId}`)
    if (props.groupId) await subscribeGoEasyGroups([props.groupId])
    messages.value = []
    await loadHistory(false)
    await markRead()
    void syncGroupMemberVips()
  },
  { immediate: true }
)

onMounted(bindListeners)
onBeforeUnmount(() => {
  unbindListeners()
  chatStore.setActivePeerKey('')
})
</script>
