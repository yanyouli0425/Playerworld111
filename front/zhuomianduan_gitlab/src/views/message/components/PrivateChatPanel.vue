<template>
  <div class="flex h-full min-h-0 flex-col">
    <div class="flex shrink-0 items-center gap-3 border-b border-[#ECF4FF] px-6 py-4">
      <el-avatar :size="44" :src="headerAvatar" class="cursor-pointer shrink-0"
        @click="onAvatarClick(isCs ? undefined : peerId)" />
      <div class="min-w-0 flex-1">
        <div class="flex items-center gap-2">
          <CustomVipLevelBadge v-if="friendVipBadgeVisible" :vip-id="friendVipBadgeProps.vipId"
            :level-name="friendVipBadgeProps.levelName" :level-id="friendVipBadgeProps.levelId" />
          <div class="min-w-0 truncate text-[16px] font-semibold text-[#333]">{{ title }}</div>
        </div>
        <div v-if="mutualFollow"
          class="mt-1 inline-flex rounded-full bg-[#EFF6FF] px-2 py-0.5 text-[12px] text-[#59A3FF]">
          互相关注
        </div>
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
          <template v-if="String(msg.recaller?.id) === String(userStore.userinfo?.id)">
            你撤回了一条消息
            <button v-if="msg.type === 'text' && Date.now() - Number(msg.timestamp) < 60000" type="button"
              class="ml-2 text-[#59A3FF]" @click="text = String(msg.payload?.text || '')">
              重新编辑
            </button>
          </template>
          <template v-else>{{ msg.recaller?.data?.name || '对方' }}撤回了一条消息</template>
        </div>
        <div v-else-if="isSystemTip(msg)" class="py-2 text-center text-[12px] text-[#969799]">
          {{ systemTipText(msg) }}
        </div>
        <div v-else-if="isOrderStyleImMessage(msg)" class="flex gap-3" :class="isSelf(msg) ? 'flex-row-reverse' : ''">
          <el-avatar :size="40" :src="messageAvatar(msg)" class="cursor-pointer shrink-0"
            @click="onAvatarClick(isSelf(msg) ? userStore.userinfo?.id : msg.senderId)" />
          <ImMessageContent :message="msg" :peer-id="peerId" :peer-name="friend.nickname || title"
            :peer-avatar="friend.avatar || avatar" chat-scene="private" @responded="onOrderMessageResponded"
            @open-group-chat="emit('open-group-chat', $event)" />
        </div>
        <div v-else class="flex gap-3" :class="isSelf(msg) ? 'flex-row-reverse' : ''">
          <el-avatar :size="40" :src="messageAvatar(msg)" class="cursor-pointer shrink-0"
            @click="onAvatarClick(isSelf(msg) ? userStore.userinfo?.id : msg.senderId)" />
          <div class="flex max-w-[75%] items-end gap-2" :class="isSelf(msg) ? 'flex-row-reverse' : ''">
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
import { fetchUserProfile } from '@/utils/fetchUserProfile'
import { pickVipBadgeProps } from '@/utils/vipLevelBadge'
import { IM_SYSTEM_AVATAR } from '@/config/im'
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
import ChatInputBar from '@/views/message/components/ChatInputBar.vue'
import ImMessageContent from '@/views/message/components/chat/ImMessageContent.vue'
import {
  isOrderStyleImMessage,
  normalizeImMessage,
  normalizeImMessages
} from '@/views/message/utils/orderMessageNav'

const props = defineProps<{
  peerId: string
  chatType: 'private' | 'cs'
  title: string
  avatar: string
  mutualFollow?: boolean
  vipIconLevelId?: string | number
  vipLevelName?: string
}>()

const emit = defineEmits<{
  (e: 'read'): void
  (e: 'open-group-chat', payload: { groupId: string; title: string; groupAvatars?: string }): void
}>()

const router = useRouter()
const userStore = useUserStore()
const chatStore = useChatStore()

const text = ref('')
const sending = ref(false)
const loadingHistory = ref(false)
const loadingMore = ref(false)
const messages = ref<any[]>([])
const scrollRef = ref<HTMLElement | null>(null)
const friend = ref<Record<string, any>>({})
const previewUrl = ref('')
const oldestTimestamp = ref<number | undefined>(undefined)
const hasMoreHistory = ref(true)

const myAvatar = computed(() => normalizeImg(String(userStore.userinfo?.avatar || '')))
const avatarSrc = computed(() => normalizeImg(props.avatar))
const imScene = computed(() => (props.chatType === 'cs' ? IM_SCENE.CS : IM_SCENE.PRIVATE))
const isCs = computed(() => props.chatType === 'cs')

const friendVipBadgeProps = computed(() => {
  const fromProfile = pickVipBadgeProps(friend.value, 'profile')
  if (fromProfile.levelName) return fromProfile
  return pickVipBadgeProps(
    {
      vip_id: props.vipIconLevelId,
      vip_level_id: props.vipIconLevelId,
      vip_level_name: props.vipLevelName
    },
    'conversation'
  )
})

const friendVipBadgeVisible = computed(() => {
  const { levelName, vipId, levelId } = friendVipBadgeProps.value
  return !!levelName && (!!vipId || !!levelId)
})

function buildImPeerData() {
  const badge = friendVipBadgeProps.value
  const data: Record<string, unknown> = {
    name: friend.value.nickname || props.title,
    avatar: friend.value.avatar || props.avatar
  }
  if (badge.levelName) {
    data.vip_level_name = badge.levelName
  }
  if (badge.levelId || badge.vipId) {
    data.vip_id = badge.levelId || badge.vipId
    data.vip_level_id = badge.levelId || badge.vipId
  }
  return data
}

async function loadFriendProfile() {
  if (isCs.value || !props.peerId) {
    friend.value = { nickname: props.title, avatar: props.avatar }
    return
  }

  try {
    const data: any = await fetchUserProfile({ user_id: props.peerId })
    friend.value = {
      ...data,
      nickname: data?.nickname || props.title,
      avatar: data?.avatar || props.avatar,
      user_id: String(data?.user_id ?? data?.id ?? props.peerId)
    }
  } catch {
    friend.value = { nickname: props.title, avatar: props.avatar }
  }
}

const headerAvatar = computed(() => {
  if (isCs.value && props.peerId === 'platform') return IM_SYSTEM_AVATAR.platform
  return avatarSrc.value
})

const isSelf = (msg: any) => String(msg.senderId) === String(userStore.userinfo?.id)

function messageAvatar(msg: any) {
  if (isCs.value && msg.teamId === 'platform' && !isSelf(msg)) {
    return IM_SYSTEM_AVATAR.platform
  }
  return isSelf(msg) ? myAvatar.value : avatarSrc.value
}

function isSystemTip(msg: any) {
  return ['CS_TRANSFER', 'CS_ACCEPT', 'CS_END'].includes(msg.type)
}

function systemTipText(msg: any) {
  if (msg.type === 'CS_TRANSFER') return '正在为您快速转接其他客服'
  if (msg.type === 'CS_ACCEPT') return '客服已接入会话'
  if (msg.type === 'CS_END') return '客服已结束会话'
  return ''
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
      id: props.peerId,
      type: imScene.value,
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
      imDebugLog('PrivateChatPanel 历史消息已加载', { peerId: props.peerId, count: messages.value.length })
      await nextTick()
      scrollToBottom()
    }
    if (list.length < 20) hasMoreHistory.value = false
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
    await markImMessageAsRead(props.peerId, imScene.value)
    emit('read')
  } catch {
    /* ignore */
  }
}

function onMessageReceived(message: any) {
  if (props.chatType === 'private') {
    const sid = String(message.senderId)
    if (sid !== props.peerId && String(message.receiverId) !== props.peerId) return
  }
  imDebugLog('PrivateChatPanel 收到新消息', message)
  appendMessage(message)
  nextTick(() => scrollToBottom())
  void markRead()
}

function bindListeners() {
  const goEasy = getGoEasyInstance()
  goEasy.im.on(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived)
  goEasy.im.on(IM_EVENT.CS_MESSAGE_RECEIVED, onMessageReceived)
}

function unbindListeners() {
  const goEasy = getGoEasyInstance()
  try {
    goEasy.im.off(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived)
    goEasy.im.off(IM_EVENT.CS_MESSAGE_RECEIVED, onMessageReceived)
  } catch {
    /* ignore */
  }
}

async function sendText() {
  const t = text.value.trim()
  if (!t || sending.value) return
  sending.value = true
  const pending = {
    messageId: `local-${Date.now()}`,
    type: 'text',
    payload: { text: t },
    senderId: userStore.userinfo?.id,
    timestamp: Date.now(),
    status: 'sending'
  }
  appendMessage(pending)
  text.value = ''
  await nextTick()
  scrollToBottom()
  try {
    const nickname = String(userStore.userinfo?.nickname || '用户')
    const message = await createImTextMessage({
      text: t,
      to: {
        id: props.peerId,
        type: imScene.value,
        data: buildImPeerData()
      },
      notification: buildImTextPushNotification(nickname, t)
    })
    await sendImMessage(message)
    const idx = messages.value.findIndex(m => m.messageId === pending.messageId)
    if (idx >= 0) messages.value[idx] = { ...message, status: 'success' }
    else appendMessage({ ...message, status: 'success' })
  } catch {
    const idx = messages.value.findIndex(m => m.messageId === pending.messageId)
    if (idx >= 0) messages.value[idx] = { ...pending, status: 'fail' }
    ElMessage.error('发送失败')
  } finally {
    sending.value = false
    await nextTick()
    scrollToBottom()
  }
}

async function sendImages(files: File[]) {
  const nickname = String(userStore.userinfo?.nickname || '用户')
  for (const file of files) {
    const pending = {
      messageId: `local-img-${Date.now()}-${file.name}`,
      type: 'image',
      payload: { url: URL.createObjectURL(file) },
      senderId: userStore.userinfo?.id,
      timestamp: Date.now(),
      status: 'sending'
    }
    appendMessage(pending)
    try {
      const message = await createImImageMessage({
        file,
        to: {
          id: props.peerId,
          type: imScene.value,
          data: buildImPeerData()
        },
        notification: buildImImagePushNotification(nickname)
      })
      await sendImMessage(message)
      const idx = messages.value.findIndex(m => m.messageId === pending.messageId)
      if (idx >= 0) messages.value[idx] = { ...message, status: 'success' }
    } catch {
      const idx = messages.value.findIndex(m => m.messageId === pending.messageId)
      if (idx >= 0) messages.value[idx] = { ...pending, status: 'fail' }
      ElMessage.error('发送图片失败')
    }
  }
  await nextTick()
  scrollToBottom()
}

function previewImage(url?: string) {
  if (url) previewUrl.value = url
}

/** 解析可跳转个人主页的用户 id（排除平台/店铺客服 peer） */
function resolveProfileUserId(uid: string | number | undefined): string | null {
  if (uid == null || uid === '') return null
  const id = String(uid).trim()
  if (!id || id === 'platform' || /-merchant$/i.test(id)) return null
  return id
}

function onAvatarClick(uid: string | number | undefined) {
  if (isCs.value) return
  const id = resolveProfileUserId(uid)
  if (!id) return
  router.push({ name: 'home-user-detail', params: { id } }).catch(() => { })
}

function onOrderMessageResponded() {
  void loadHistory(false)
}

watch(
  () => [props.peerId, props.chatType, props.title, props.avatar] as const,
  async () => {
    chatStore.setActivePeerKey(props.peerId)
    await loadFriendProfile()
    messages.value = []
    await loadHistory(false)
    await markRead()
  },
  { immediate: true }
)

onMounted(bindListeners)
onBeforeUnmount(() => {
  unbindListeners()
  chatStore.setActivePeerKey('')
})
</script>
