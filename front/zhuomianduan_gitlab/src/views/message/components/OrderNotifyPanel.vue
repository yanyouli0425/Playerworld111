<template>
  <div class="flex h-full min-h-0 flex-col">
    <div class="flex shrink-0 items-center justify-between border-b border-[#ECF4FF] px-6 py-4">
      <div class="flex items-center gap-2">
        <el-avatar :size="40" :src="iconSrc" />
        <span class="text-[16px] font-semibold text-[#333]">{{ title }}</span>
      </div>
      <custom-diamond-recharge class="shrink-0" />
    </div>

    <div ref="scrollRef" class="min-h-0 flex-1 overflow-y-auto bg-[#F4F9FF] px-6 py-4" @scroll="onScroll">
      <div v-if="loadingMore" class="mb-3 text-center text-[12px] text-[#969799]">加载更早通知...</div>
      <div v-for="(item, idx) in list" :key="item.id ?? item.order_id ?? idx" class="mb-4">
        <div class="mb-3 text-center text-[12px] text-[#969799]">
          {{ formatChatMessageTime(item.create_time * 1000) }}
        </div>
        <div class="flex gap-3">
          <el-avatar :size="40" :src="iconSrc" />
          <div class="flex-1 rounded-[12px] border border-[#ECF4FF] bg-white p-4 shadow-sm">
            <div class="flex items-center gap-2 border-b border-[#F5F5F5] pb-3">
              <img v-if="item.game_icon" :src="normalizeImg(item.game_icon)" class="size-8 rounded-full object-cover"
                alt="" />
              <span class="text-[15px] font-medium text-[#333]">{{ item.game_name || '订单' }}</span>
            </div>
            <div v-if="channel === 'accept' && isMultiAccompanyOrder(item)" class="mt-3 text-[13px]">
              <span class="text-[#666]">订单类型：</span>
              <span class="text-[#59A3FF]">组队单</span>
            </div>
            <div v-if="item.zone_title" class="mt-2 text-[13px] text-[#666]">玩法名称：{{ item.zone_title }}</div>
            <div v-if="item.merchant_name" class="mt-2 text-[13px] text-[#666]">俱乐部名称：{{ item.merchant_name }}</div>
            <div v-if="channel === 'withhold' && item.kind !== 'game_zone'" class="mt-2 text-[13px] text-[#666]">
              陪玩类型：{{ item.type_name }}
            </div>
            <div v-if="channel === 'withhold' && item.level_name" class="mt-2 text-[13px] text-[#666]">
              陪玩等级：{{ item.level_name }}
            </div>
            <div v-if="channel === 'accept' && item.appointment_time_text" class="mt-2 text-[13px] text-[#666]">
              预约时间：{{ item.appointment_time_text }}
            </div>
            <div class="mt-2 text-[13px] text-[#666]">
              服务时长：{{ item.duration }}{{ item.price_unit === 'hour' ? '小时' : '局' }}
            </div>
            <div v-if="channel === 'withhold'" class="mt-2 text-[13px] text-[#666]">
              性别要求：{{ formatGenderRequirement(item.gender_requirement) }}
            </div>
            <div v-if="item.requirement || item.customer_requirement" class="mt-2 text-[13px] text-[#666]">
              其他要求：{{ item.requirement || item.customer_requirement }}
            </div>
            <div v-if="channel === 'accept'" class="mt-2 text-[13px] text-[#666]">
              组队金额：{{ item.unit_price ?? item.pay_amount }}
            </div>
            <el-button class="!mt-4 !w-full !rounded-[10px]" type="primary" :disabled="isButtonDisabled(item)"
              :loading="actingId === getItemKey(item)" @click="onAction(item)">
              <span>{{ actionLabel(item) }}</span>
              <span v-if="countdownText(item)" class="ml-2 text-[12px] opacity-90">{{ countdownText(item) }}</span>
            </el-button>
          </div>
        </div>
      </div>
      <div v-if="!loading && !list.length" class="py-16 text-center text-[#969799]">暂无通知</div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { IM_SYSTEM_AVATAR } from '@/config/im'
import { get_acceptable_order_list, get_withhold_order_list, respond_withhold_order } from '@/api/message'
import { accept_order, start_service } from '@/api/order'
import {
  buildGoEasyPushNotification,
  buildOrderAcceptPushNotification
} from '@/utils/im-push-notification'
import {
  createImCustomMessage,
  createImTextMessage,
  getGoEasyInstance,
  IM_EVENT,
  IM_SCENE,
  markImMessageAsRead,
  sendImMessage
} from '@/utils/goeasy'
import { buildAcceptNotifyImTo, isMultiAccompanyOrder } from '@/utils/orderChat'
import { formatChatMessageTime, formatGenderRequirement } from '@/utils/im-format'
import { normalizeImg } from '@/utils/normalizeImg'
import CustomDiamondRecharge from '@/components/custom-diamond-recharge/custom-diamond-recharge.vue'

const props = defineProps<{
  channel: 'accept' | 'withhold'
}>()

const emit = defineEmits<{ (e: 'read'): void }>()

const title = computed(() => (props.channel === 'accept' ? '接单通知' : '扣单通知'))
const iconSrc = computed(() => (props.channel === 'accept' ? IM_SYSTEM_AVATAR.accept : IM_SYSTEM_AVATAR.withhold))
const systemPeerId = computed(() => props.channel)

const list = ref<any[]>([])
const scrollRef = ref<HTMLElement | null>(null)
const page = ref(1)
const limit = 20
const loading = ref(false)
const loadingMore = ref(false)
const noMore = ref(false)
const actingId = ref('')
const now = ref(Date.now())
let tickTimer: ReturnType<typeof setInterval> | null = null

function getItemKey(item: any) {
  return String(item.order_id ?? item.id ?? '')
}

/** 与手机端 orderNotification 聊天模式一致：旧在上、新在下 */
function sortNotifyAsc(items: any[]) {
  return [...items].sort((a, b) => Number(a.create_time || 0) - Number(b.create_time || 0))
}

function mergeNotifyList(older: any[], current: any[]) {
  const seen = new Set<string>()
  return sortNotifyAsc([...older, ...current]).filter(item => {
    const key = getItemKey(item) || String(item.id ?? '')
    if (!key || seen.has(key)) return false
    seen.add(key)
    return true
  })
}

function scrollToBottom() {
  const el = scrollRef.value
  if (el) el.scrollTop = el.scrollHeight
}

function getRemainMs(expireTime?: number) {
  const t = Number(expireTime)
  if (!t) return 0
  return Math.max(0, t * 1000 - now.value)
}

function formatCountdown(ms: number) {
  if (ms <= 0) return ''
  const totalSec = Math.floor(ms / 1000)
  const h = Math.floor(totalSec / 3600)
  const m = Math.floor((totalSec % 3600) / 60)
  const s = totalSec % 60
  if (h > 0) return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`
}

function getMyParticipantStatus(item: any) {
  const ps = item?.my_participant_status
  return ps ? String(ps).toLowerCase() : ''
}

function showAcceptCountDown(item: any) {
  if (!item?.expire_time || getRemainMs(item.expire_time) <= 0) return false
  const ps = getMyParticipantStatus(item)
  if (ps) return ps === 'pending'
  return item.order_status === 'pending'
}

function countdownText(item: any) {
  if (props.channel === 'accept') {
    if (!showAcceptCountDown(item)) return ''
    return formatCountdown(getRemainMs(item.expire_time))
  }
  if (item.is_responded || item.status !== 'active' || !item.expire_time) return ''
  return formatCountdown(getRemainMs(item.expire_time))
}

function getOrderButtonText(item: any) {
  const { order_status, pay_status } = item
  const ps = getMyParticipantStatus(item)
  if (pay_status === 'refunded') return '用户已提交退款'
  if (pay_status === 'unpaid') return '未支付'
  if (ps) {
    if (ps === 'pending') return '立即接单'
    if (ps === 'accepted') {
      if (isMultiAccompanyOrder(item) && order_status === 'pending') return '已接单，等待其他陪玩'
      return '开始服务'
    }
    if (ps === 'playing') return '服务中'
    if (ps === 'finished' || ps === 'completed') return '已完成'
    if (ps === 'declined' || ps === 'refunded') return '已拒单/已退款'
    if (ps === 'cancelled') return '订单已取消'
  }
  if (order_status === 'cancelled' || pay_status === 'cancelled') return '订单已取消'
  if (order_status === 'pending') return '立即接单'
  if (order_status === 'accepted') return '开始服务'
  if (order_status === 'playing') return '服务中'
  if (order_status === 'completed') return '已完成'
  return '查看详情'
}

function isAcceptOrderButtonDisabled(item: any) {
  const ps = getMyParticipantStatus(item)
  const { order_status, pay_status } = item
  if (pay_status === 'refunded' || pay_status === 'unpaid' || pay_status === 'cancelled') return true
  if (order_status === 'cancelled') return true
  if (ps) {
    if (ps === 'pending') return false
    if (ps === 'accepted') {
      if (isMultiAccompanyOrder(item) && order_status === 'pending') return true
      return order_status !== 'accepted'
    }
    return true
  }
  return !['pending', 'accepted'].includes(String(order_status || ''))
}

function getWithholdButtonText(item: any) {
  if (item.is_responded) return '已扣单'
  if (item.status === 'active') return '立即扣单'
  if (item.status === 'ordered') return '已下单'
  return '已结束'
}

function actionLabel(item: any) {
  return props.channel === 'accept' ? getOrderButtonText(item) : getWithholdButtonText(item)
}

function isButtonDisabled(item: any) {
  if (props.channel === 'withhold') {
    return Boolean(item.is_responded) || item.status !== 'active'
  }
  return isAcceptOrderButtonDisabled(item)
}

async function fetchPage(reset: boolean) {
  if (loading.value || loadingMore.value) return
  if (!reset && noMore.value) return

  const el = scrollRef.value
  const prevHeight = el?.scrollHeight ?? 0

  if (reset) {
    loading.value = true
    page.value = 1
  } else {
    loadingMore.value = true
  }

  try {
    const api = props.channel === 'accept' ? get_acceptable_order_list : get_withhold_order_list
    const data = await api({ page: page.value, limit })
    const rows = Array.isArray(data?.list) ? data.list : []
    rows.forEach((item: any) => {
      if (showAcceptCountDown(item) && getRemainMs(item.expire_time) <= 0) {
        item.my_participant_status = 'cancelled'
        if (item.order_status === 'pending') item.order_status = 'cancelled'
      }
    })
    if (reset) {
      list.value = sortNotifyAsc(rows)
    } else {
      list.value = mergeNotifyList(rows, list.value)
      await nextTick()
      if (el) el.scrollTop = el.scrollHeight - prevHeight
    }
    noMore.value = rows.length < limit
  } catch {
    if (reset) list.value = []
    noMore.value = true
  } finally {
    loading.value = false
    loadingMore.value = false
    if (reset) {
      await nextTick()
      scrollToBottom()
    }
  }
}

function onScroll() {
  const el = scrollRef.value
  if (!el || el.scrollTop > 80) return
  if (loading.value || loadingMore.value || noMore.value) return
  page.value += 1
  void fetchPage(false)
}

function isMyParticipantPending(item: any) {
  const ps = getMyParticipantStatus(item)
  if (ps) return ps === 'pending'
  return item.order_status === 'pending'
}

function isMyParticipantAccepted(item: any) {
  const ps = getMyParticipantStatus(item)
  if (ps) return ps === 'accepted'
  return item.order_status === 'accepted'
}

async function sendAcceptOrdersIm(item: any) {
  const imTo = buildAcceptNotifyImTo(item)
  const msg = await createImCustomMessage({
    type: 'accept_orders',
    payload: {
      text: '我已接单，请问什么时候开始？',
      order_id: item.order_id,
      applicant_type: 'accompany'
    },
    to: imTo,
    notification: buildOrderAcceptPushNotification()
  })
  await sendImMessage(msg)
}

async function sendServiceStartedIm(item: any) {
  const imTo = buildAcceptNotifyImTo(item)
  const multi = isMultiAccompanyOrder(item)
  const msg = await createImTextMessage({
    text: '服务已开始',
    to: imTo,
    notification: buildGoEasyPushNotification(
      multi ? '陪玩已在群聊开始服务' : '陪玩已开始服务',
      '服务已开始',
      'order'
    )
  })
  await sendImMessage(msg)
}

async function onAction(item: any) {
  const id = item.order_id || item.id
  actingId.value = getItemKey(item)
  try {
    if (props.channel === 'withhold') {
      await respond_withhold_order({ withhold_id: item.id })
      ElMessage.success('扣单成功')
      item.is_responded = true
      return
    }

    if (isMyParticipantPending(item)) {
      await accept_order({ order_id: id })
      await sendAcceptOrdersIm(item)
      item.my_participant_status = 'accepted'
      item.order_status = 'accepted'
      ElMessage.success('接单成功')
      return
    }

    if (isMyParticipantAccepted(item) && item.order_status === 'accepted') {
      await ElMessageBox.confirm('确定要开始服务吗？开始后订单状态将变更为服务中', '温馨提示', {
        type: 'info'
      })
      await start_service({ order_id: id })
      await sendServiceStartedIm(item)
      item.my_participant_status = 'playing'
      item.order_status = 'playing'
      ElMessage.success('服务已开始')
    }
  } catch (e: any) {
    if (e !== 'cancel') ElMessage.error(e?.message || '操作失败')
    if (props.channel === 'withhold') {
      const idx = list.value.findIndex(m => m.id === item.id)
      if (idx >= 0) list.value[idx].status = 'closed'
    }
  } finally {
    actingId.value = ''
  }
}

function onMessageReceived() {
  page.value = 1
  void fetchPage(true)
  void markRead()
}

function bindListeners() {
  getGoEasyInstance().im.on(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived)
}

function unbindListeners() {
  try {
    getGoEasyInstance().im.off(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived)
  } catch {
    /* ignore */
  }
}

async function markRead() {
  try {
    await markImMessageAsRead(systemPeerId.value, IM_SCENE.PRIVATE)
    emit('read')
  } catch {
    /* ignore */
  }
}

onMounted(async () => {
  page.value = 1
  tickTimer = setInterval(() => {
    now.value = Date.now()
  }, 1000)
  await fetchPage(true)
  bindListeners()
  await markRead()
})

onBeforeUnmount(() => {
  unbindListeners()
  if (tickTimer) clearInterval(tickTimer)
})
</script>
