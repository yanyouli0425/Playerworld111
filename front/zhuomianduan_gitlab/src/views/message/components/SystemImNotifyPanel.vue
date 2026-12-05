<template>
  <div class="flex h-full min-h-0 flex-col">
    <div class="flex shrink-0 items-center gap-3 border-b border-[#ECF4FF] px-6 py-4">
      <el-avatar :size="44" :src="avatarSrc" />
      <div class="min-w-0 flex-1">
        <div class="text-[16px] font-semibold text-[#333]">{{ title }}</div>
        <div class="mt-0.5 text-[12px] text-[#969799]">系统通知</div>
      </div>
      <custom-diamond-recharge class="shrink-0" />
    </div>

    <div ref="scrollRef" class="min-h-0 flex-1 overflow-y-auto bg-[#F4F9FF] px-6 py-4" @scroll="onScroll">
      <div v-if="loadingMore" class="mb-3 text-center text-[12px] text-[#969799]">加载更早消息...</div>
      <div v-for="(msg, index) in messages" :key="msg.messageId || index" class="mb-4">
        <div v-if="showTimeDivider(msg, index)" class="mb-3 text-center text-[12px] text-[#969799]">
          {{ formatChatMessageTime(msg.timestamp) }}
        </div>
        <div class="flex gap-3">
          <el-avatar :size="40" :src="avatarSrc" />
          <div class="min-w-0 max-w-[75%]">
            <ImMessageContent :message="msg" :peer-id="peerId" :peer-name="title" :peer-avatar="avatar"
              @responded="onResponded" @open-group-chat="emit('open-group-chat', $event)" />
          </div>
        </div>
      </div>
      <div v-if="!loading && !messages.length" class="py-16 text-center text-[13px] text-[#969799]">暂无通知</div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import CustomDiamondRecharge from '@/components/custom-diamond-recharge/custom-diamond-recharge.vue'
import {
  getGoEasyInstance,
  IM_EVENT,
  IM_SCENE,
  loadImHistory,
  markImMessageAsRead
} from '@/utils/goeasy'
import { formatChatMessageTime } from '@/utils/im-format'
import { normalizeImg } from '@/utils/normalizeImg'
import { useUserStore } from '@/stores/user'
import {
  joinOrderGroupOnCreated,
  processGroupCreatedFromPrivateMessage,
  processGroupCreatedNotifyMessages,
  subscribeGoEasyGroups
} from '@/utils/goeasyGroup'
import ImMessageContent from '@/views/message/components/chat/ImMessageContent.vue'

const props = defineProps<{
  peerId: string
  title: string
  avatar: string
}>()

const emit = defineEmits<{
  (e: 'read'): void
  (e: 'open-group-chat', payload: { groupId: string; title: string; groupAvatars?: string }): void
}>()

const userStore = useUserStore()

const messages = ref<any[]>([])
const loading = ref(false)
const loadingMore = ref(false)
const noMore = ref(false)
const scrollRef = ref<HTMLElement | null>(null)

const avatarSrc = computed(() => normalizeImg(props.avatar))

function sortMessagesChronologically(list: any[]) {
  return [...list].sort((a, b) => Number(a.timestamp) - Number(b.timestamp))
}

function mergeMessages(older: any[], current: any[]) {
  const seen = new Set<string>()
  return sortMessagesChronologically([...older, ...current]).filter(m => {
    const id = m.messageId
    if (!id) return true
    if (seen.has(id)) return false
    seen.add(id)
    return true
  })
}

function scrollToBottom() {
  const el = scrollRef.value
  if (el) el.scrollTop = el.scrollHeight
}

function showTimeDivider(msg: any, index: number) {
  if (index === 0) return true
  const prev = messages.value[index - 1]
  return Number(msg.timestamp) - Number(prev.timestamp) > 5 * 60 * 1000
}

async function markRead() {
  try {
    await markImMessageAsRead(props.peerId, IM_SCENE.PRIVATE)
    emit('read')
  } catch {
    /* ignore */
  }
}

async function fetchHistory(reset = false) {
  if (loading.value || loadingMore.value) return
  if (!reset && noMore.value) return

  const el = scrollRef.value
  const prevHeight = el?.scrollHeight ?? 0

  if (reset) {
    loading.value = true
  } else {
    loadingMore.value = true
  }

  try {
    const lastTimestamp = reset ? undefined : messages.value[0]?.timestamp
    const list = await loadImHistory({
      id: props.peerId,
      type: IM_SCENE.PRIVATE,
      lastTimestamp,
      limit: 20
    })
    const rows = Array.isArray(list) ? list : []
    if (!rows.length) {
      noMore.value = true
    } else if (reset) {
      messages.value = sortMessagesChronologically(rows)
      await processGroupCreatedNotifyMessages(rows, userStore.userinfo)
      if (rows.length < 20) noMore.value = true
      await markRead()
      await nextTick()
      scrollToBottom()
    } else {
      messages.value = mergeMessages(rows, messages.value)
      await processGroupCreatedNotifyMessages(rows, userStore.userinfo)
      if (rows.length < 20) noMore.value = true
      await nextTick()
      if (el) el.scrollTop = el.scrollHeight - prevHeight
    }
  } finally {
    loading.value = false
    loadingMore.value = false
  }
}

function onScroll() {
  const el = scrollRef.value
  if (!el || el.scrollTop > 80) return
  void fetchHistory(false)
}

function onMessageReceived(message: any) {
  const sid = String(message.senderId || '')
  if (sid !== props.peerId && String(message.receiverId) !== props.peerId) return
  const id = message?.messageId
  if (id && messages.value.some(m => m.messageId === id)) return
  void processGroupCreatedFromPrivateMessage(message, userStore.userinfo)
  messages.value = sortMessagesChronologically([...messages.value, message])
  void markRead()
  nextTick(() => scrollToBottom())
}

function onResponded() {
  emit('read')
}

onMounted(async () => {
  noMore.value = false
  await fetchHistory(true)
  const goEasy = getGoEasyInstance()
  goEasy?.im?.on(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived)
})

onBeforeUnmount(() => {
  try {
    getGoEasyInstance()?.im?.off(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived)
  } catch {
    /* ignore */
  }
})
</script>
