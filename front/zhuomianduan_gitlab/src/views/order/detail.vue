<template>
  <div class="h-full w-full overflow-hidden rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6">
    <div class="flex h-full min-h-0 w-full flex-col gap-4 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div v-if="loading" class="flex flex-1 items-center justify-center text-[14px] text-[#969799]">加载中...</div>

      <template v-else-if="order.id || order.order_id">
        <div class="flex min-h-0 flex-1 flex-col overflow-hidden pr-1">
          <div class="min-h-0 flex-1 overflow-y-auto">
            <div class="flex flex-col gap-4 pb-6">
              <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="flex items-start gap-4 rounded-[16px] border border-solid border-[#ECF4FF] bg-white p-5">
                  <img class="size-7 shrink-0 object-contain" :src="statusIcon" alt="" />
                  <div>
                    <div class="text-[16px] font-semibold" :class="orderStatusClass(order.order_status, false)">
                      {{ orderStatusText(String(order.order_status || '')) }}
                      <span v-if="isMultiAccompany"
                        class="ml-2 rounded-full bg-[#EFF6FF] px-2 py-0.5 text-[12px] font-medium text-[#59A3FF]">
                        组队单 · {{ orderParticipants.length }}人
                      </span>
                      <span v-if="order.has_processing_after_sale"
                        class="ml-2 text-[14px] font-semibold text-[#FF4D4F]">
                        · 售后中
                      </span>
                    </div>
                    <div class="mt-1 text-[13px] text-[#969799]">{{ statusSub }}</div>
                  </div>
                </div>
                <div v-if="isAccompanyRole && counterpartyNickname"
                  class="rounded-[16px] border border-solid border-[#ECF4FF] bg-white p-5">
                  <div class="text-[16px] font-semibold text-[#333]">对方信息</div>
                  <div class="mt-3 text-[16px] text-[#333]">老板昵称：{{ counterpartyNickname }}</div>
                </div>
              </div>

              <div class="rounded-[16px] border border-solid border-[#ECF4FF] bg-white p-5">
                <div class="text-[15px] font-semibold text-[#333]">服务信息</div>
                <div class="mt-4 space-y-3 text-[14px]">
                  <template v-if="order.order_type === 'accompany'">
                    <div v-if="appointmentFmt"
                      class="flex flex-wrap justify-between gap-2 border-b border-[#F5F5F5] py-2">
                      <span class="text-[#666]">预约时间</span>
                      <span class="text-[#333]">{{ appointmentFmt }}</span>
                    </div>
                    <div v-if="orderParticipants.length > 1" class="text-[14px] font-medium text-[#333] pb-2">
                      陪玩信息（{{ orderParticipants.length }}人）
                    </div>
                    <div v-for="(ele, pIndex) in orderParticipants" :key="ele.id || ele.accompany_user_id || pIndex"
                      class="flex gap-3 rounded-[12px] bg-[#F4F9FF] p-3" :class="{ 'mt-2': pIndex > 0 }">
                      <el-avatar :size="48" :src="normalizeImg(ele.accompany_avatar)" />
                      <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                          <span class="truncate font-medium text-[#333]">{{
                            ele.accompany_nickname || '未绑定'
                            }}</span>
                          <span class="shrink-0 text-[13px]">
                            {{ ele.unit_price }}*{{ ele.duration }}{{ ele.price_unit === 'hour' ? '小时' : '局' }}
                          </span>
                        </div>
                        <div class="mt-1 flex items-center justify-between text-[12px]">
                          <span class="text-[#969799]">{{ orderGameName }}</span>
                          <span class="font-semibold text-[#FF4D4F]">
                            {{ formatDiamondAmount(ele.total_amount ?? ele.pay_amount) }}
                          </span>
                        </div>
                      </div>
                    </div>
                    <div v-if="orderParticipants.length <= 1"
                      class="flex flex-wrap justify-between gap-2 border-b border-[#F5F5F5] py-2">
                      <span class="text-[#666]">陪玩昵称</span>
                      <span class="text-right text-[#333]">{{
                        order.accompanyUser?.nickname || orderParticipants[0]?.accompany_nickname || '—'
                        }}</span>
                    </div>
                  </template>
                  <template v-else-if="isGameZoneOrder">
                    <div class="flex flex-wrap justify-between gap-2 border-b border-[#F5F5F5] py-2">
                      <span class="text-[#666]">玩法名称</span>
                      <span class="text-right font-medium text-[#333]">{{ zoneTitle || '未绑定' }}</span>
                    </div>
                    <div class="flex gap-3 rounded-[12px] bg-[#F4F9FF] p-3">
                      <img v-if="gameZoneIcon" class="size-14 shrink-0 rounded-[10px] object-cover bg-[#EFF6FF]"
                        :src="normalizeImg(gameZoneIcon)" alt="" />
                      <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                          <span class="truncate text-[#333]">{{ orderGameName || '玩法专区' }}</span>
                          <span class="shrink-0 text-[13px] font-medium text-[#333]">{{ gameZonePriceSpec }}</span>
                        </div>
                        <div class="mt-2 flex items-center justify-between text-[12px]">
                          <span class="text-[#969799]">{{ orderGameName || zoneTitle }}</span>
                          <span class="font-semibold text-[#FF4D4F]">{{ formatDiamondAmount(gameZoneOrderAmount)
                          }}</span>
                        </div>
                      </div>
                    </div>
                    <div v-if="appointmentFmt"
                      class="flex flex-wrap justify-between gap-2 border-b border-[#F5F5F5] py-2">
                      <span class="text-[#666]">预约时间</span>
                      <span class="text-[#333]">{{ appointmentFmt }}</span>
                    </div>
                    <template v-if="orderParticipants.length">
                      <div class="text-[14px] font-medium text-[#333] pt-2">
                        陪玩信息（{{ orderParticipants.length }}人）
                      </div>
                      <div v-for="(ele, pIndex) in orderParticipants" :key="ele.id || ele.accompany_user_id || pIndex"
                        class="flex items-center gap-3 rounded-[12px] bg-[#F4F9FF] px-3 py-2.5"
                        :class="{ 'mt-2': pIndex > 0 }">
                        <el-avatar :size="40" :src="normalizeImg(ele.accompany_avatar)" />
                        <span class="truncate font-medium text-[#333]">{{
                          ele.accompany_nickname || '未绑定'
                        }}</span>
                      </div>
                    </template>
                    <div v-if="serviceDurationText"
                      class="flex flex-wrap justify-between gap-2 border-t border-[#F5F5F5] py-2">
                      <span class="text-[#666]">服务时长</span>
                      <span class="text-[#333]">{{ serviceDurationText }}</span>
                    </div>
                    <div class="flex flex-wrap justify-between gap-2 border-b border-[#F5F5F5] py-2">
                      <span class="text-[#666]">俱乐部名称</span>
                      <span class="text-right text-[#333]">{{ order.merchant?.club_name || '未绑定' }}</span>
                    </div>
                    <div v-if="order.gender_requirement"
                      class="flex flex-wrap justify-between gap-2 border-t border-[#F5F5F5] py-2">
                      <span class="text-[#666]">性别要求</span>
                      <span class="text-[#333]">{{ formatGenderRequirement(order.gender_requirement) }}</span>
                    </div>
                  </template>
                </div>
              </div>

              <div class="space-y-3 rounded-[16px] border border-solid border-[#ECF4FF] bg-white p-5 text-[14px]">
                <div class="text-[15px] font-semibold text-[#333]">订单信息</div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <span class="text-[#666]">订单编号</span>
                  <span class="flex items-center gap-2">
                    <span class="text-[#333]">{{ order.order_no }}</span>
                    <button type="button" class="cursor-pointer border-0 bg-transparent p-0 text-[#59A3FF]"
                      @click="copyNo(order.order_no)">
                      复制
                    </button>
                  </span>
                </div>
                <div v-if="!(isAccompanyRole && isGameZoneOrder)"
                  class="flex flex-wrap justify-between gap-2 border-t border-[#F5F5F5] pt-3">
                  <span class="text-[#666]">{{ amountPayableLabel }}</span>
                  <span class="text-[#333]">{{ amountPayableDisplay }}</span>
                </div>
                <div v-if="Number(order.coupon_amount) > 0"
                  class="flex flex-wrap justify-between gap-2 border-t border-[#F5F5F5] pt-3">
                  <span class="text-[#666]">优惠券</span>
                  <span class="text-[#FF4D4F]">-{{ order.coupon_amount }}钻石</span>
                </div>
                <div class="flex flex-wrap justify-between gap-2 border-t border-[#F5F5F5] pt-3">
                  <span class="text-[#666]">{{ amountActualLabel }}</span>
                  <span class="font-semibold text-[#FF4D4F]">
                    {{ formatDiamondAmount(order.total_amount ?? order.pay_amount) }}
                  </span>
                </div>
                <div v-if="order.early_end && order.early_end.status !== 'refunded'"
                  class="flex flex-wrap justify-between gap-2 border-t border-[#F5F5F5] pt-3">
                  <span class="text-[#666]">提前结束申退金额</span>
                  <span class="text-[#FF4D4F]">{{ formatDiamondAmount(order.early_end?.refund_amount) }}</span>
                </div>
                <div v-if="order.early_end?.status === 'rejected' && order.early_end?.reject_reason"
                  class="flex flex-wrap justify-between gap-2 border-t border-[#F5F5F5] pt-3">
                  <span class="text-[#666]">提前结束拒绝原因</span>
                  <span class="text-right text-[#FF4D4F]">{{ order.early_end.reject_reason }}</span>
                </div>
                <div class="flex flex-wrap justify-between gap-2 border-t border-[#F5F5F5] pt-3">
                  <span class="text-[#666]">下单时间</span>
                  <span>{{ formatOrderTime(order.create_time) || '—' }}</span>
                </div>
                <div v-if="order.pay_time" class="flex flex-wrap justify-between gap-2 border-t border-[#F5F5F5] pt-3">
                  <span class="text-[#666]">付款时间</span>
                  <span>{{ formatOrderTime(order.pay_time) }}</span>
                </div>
                <div v-if="order.accept_time"
                  class="flex flex-wrap justify-between gap-2 border-t border-[#F5F5F5] pt-3">
                  <span class="text-[#666]">接单时间</span>
                  <span>{{ formatOrderTime(order.accept_time) }}</span>
                </div>
                <div v-if="order.start_time"
                  class="flex flex-wrap justify-between gap-2 border-t border-[#F5F5F5] pt-3">
                  <span class="text-[#666]">服务开始时间</span>
                  <span>{{ formatOrderTime(order.start_time) }}</span>
                </div>
                <div v-if="order.end_time" class="flex flex-wrap justify-between gap-2 border-t border-[#F5F5F5] pt-3">
                  <span class="text-[#666]">服务结束时间</span>
                  <span>{{ formatOrderTime(order.end_time) }}</span>
                </div>
                <div v-if="order.customer_requirement"
                  class="flex flex-wrap justify-between gap-2 border-t border-[#F5F5F5] pt-3">
                  <span class="text-[#666]">备注信息</span>
                  <span class="max-w-[70%] text-right text-[#333]">{{ order.customer_requirement }}</span>
                </div>
              </div>

              <div v-if="showScreenshotSection"
                class="rounded-[16px] border border-solid border-[#ECF4FF] bg-white p-5">
                <div class="text-[15px] font-semibold text-[#333]">完单截图</div>
                <div v-if="orderImages.length" class="mt-4 flex flex-wrap gap-2">
                  <img v-for="(u, i) in orderImages" :key="i"
                    class="size-[100px] cursor-pointer rounded-[12px] object-cover" :src="u" alt=""
                    @click="previewIdx = i" />
                </div>
                <div v-else class="mt-2 text-[13px] text-[#969799]">暂无截图</div>
              </div>
            </div>
          </div>

          <div class="flex shrink-0 flex-wrap justify-end gap-2 border-t border-[#ECF4FF] pt-3">
            <template v-for="(btn, bidx) in footerButtons" :key="`d-${bidx}-${btn.key}`">
              <el-button :class="btn.primary
                ? '!rounded-[10px] !border-0 !min-w-[120px] !h-10'
                : '!rounded-[10px] !min-w-[120px] !h-10'
                " :type="btn.primary ? 'primary' : 'default'"
                :style="btn.primary ? { backgroundColor: '#59A3FF' } : {}" @click="btn.run()">
                {{ btn.label }}
              </el-button>
            </template>
          </div>
        </div>
      </template>

      <div v-else class="flex flex-1 items-center justify-center text-[14px] text-[#969799]">订单不存在或已删除</div>
    </div>

    <el-image-viewer v-if="previewIdx >= 0" :url-list="orderImages" :initial-index="previewIdx"
      @close="previewIdx = -1" />

    <AfterSaleDialog v-model="afterSaleVisible" :order-id="dialogOrderId" :order-no="dialogOrderNo"
      @success="onAfterSaleSuccess" />
    <EarlyEndDialog v-model="earlyEndVisible" :order="dialogOrderRef" :role="props.role" @success="onDialogSuccess" />
    <ReviewDialog v-model="reviewVisible" :order="dialogOrderRef" @success="onDialogSuccess" />
    <FinishScreenshotDialog v-model="finishVisible" :order="dialogOrderRef" @success="onDialogSuccess" />
  </div>
</template>

<script setup lang="ts">
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  accept_order,
  agree_early_end,
  cancel_order,
  confirm_complete,
  delete_order,
  get_order_detail,
  reject_early_end,
  start_service
} from '@/api/order'
import { useOrdersStoreForRole } from '@/composables/useOrdersStoreForRole'
import type { OrderRoleType } from '@/stores/orderTypes'
import { checkLogin, copyText } from '@/utils/common'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { buildOrderAcceptPushNotification } from '@/utils/im-push-notification'
import { createImCustomMessage, sendImMessage } from '@/utils/goeasy'
import {
  buildAcceptNotifyImTo,
  canShowUserMerchantChat,
  canShowUserOrderGroupChat,
  getAccompanyOrderChatButtonText,
  getUserOrderChatButtonText,
  isMultiAccompanyOrder,
  navigateOrderChat
} from '@/utils/orderChat'
import { navigateOrderContactService } from '@/utils/openImChat'
import {
  formatGameZonePriceSpec,
  formatServiceDuration,
  getAccompanyParticipants,
  getGameZoneIcon,
  getGameZoneOrderAmount,
  getOrderGameName,
  getZoneTitle
} from '@/utils/orderParticipants'
import { canShowUserOrderReorder, navigateUserOrderReorder } from '@/utils/orderReorder'
import { formatGenderRequirement } from '@/utils/im-format'
import AfterSaleDialog from '@/views/order/components/AfterSaleDialog.vue'
import EarlyEndDialog from '@/views/order/components/EarlyEndDialog.vue'
import FinishScreenshotDialog from '@/views/order/components/FinishScreenshotDialog.vue'
import ReviewDialog from '@/views/order/components/ReviewDialog.vue'
import {
  formatDiamondAmount,
  formatOrderTime,
  orderStatusClass,
  orderStatusText,
  resolveOrderId
} from '@/views/order/utils'

import iconPending from '@/assets/common/pending-pay.png'
import iconAccepted from '@/assets/common/shipped.png'
import iconPlaying from '@/assets/common/received.png'
import iconCompleted from '@/assets/common/completed.png'
import iconCancelled from '@/assets/common/canceled.png'

const props = defineProps<{
  role: OrderRoleType
}>()

const route = useRoute()
const router = useRouter()
const ordersStore = useOrdersStoreForRole(props.role)

const loading = ref(true)
const order = ref<Record<string, any>>({})
const previewIdx = ref(-1)

const afterSaleVisible = ref(false)
const earlyEndVisible = ref(false)
const reviewVisible = ref(false)
const finishVisible = ref(false)
const dialogOrderId = ref('')
const dialogOrderNo = ref('')
const dialogOrderRef = computed(() => order.value as Record<string, any>)

const orderId = computed(() => String(route.params.orderId || '').trim())
const isAccompanyRole = computed(() => props.role === 'accompany')
const userTypeApi = computed<OrderRoleType>(() => props.role)

const normalizeImg = (u?: string) => _normalizeImg(u || '')

const counterpartyNickname = computed(() => {
  const u = order.value.user?.nickname
  if (u) return String(u)
  return String(order.value.accompanyUser?.nickname || '')
})

const appointmentFmt = computed(() => formatOrderTime(order.value.appointment_time))
const orderParticipants = computed(() => getAccompanyParticipants(order.value))
const isMultiAccompany = computed(
  () => isMultiAccompanyOrder(order.value) && orderParticipants.value.length > 0
)
const orderGameName = computed(() => getOrderGameName(order.value))
const serviceDurationText = computed(() => formatServiceDuration(order.value))
const isGameZoneOrder = computed(() => order.value.order_type === 'game_zone')
const zoneTitle = computed(() => getZoneTitle(order.value))
const gameZoneIcon = computed(() => getGameZoneIcon(order.value))
const gameZonePriceSpec = computed(() => formatGameZonePriceSpec(order.value))
const gameZoneOrderAmount = computed(() => getGameZoneOrderAmount(order.value))

const amountPayableLabel = computed(() => (isAccompanyRole.value ? '预计到手金额' : '应支付金额'))
const amountActualLabel = computed(() => (isAccompanyRole.value ? '订单金额' : '实支付金额'))

/** 陪玩端预计到手金额用 unit_price（对齐手机 accompany/detail） */
const amountPayableDisplay = computed(() => {
  if (isAccompanyRole.value && !isGameZoneOrder.value) {
    return formatDiamondAmount(order.value.unit_price)
  }
  return formatDiamondAmount(order.value.pay_amount)
})

const orderImages = computed(() => {
  const imgs = order.value.images
  if (Array.isArray(imgs) && imgs.length) return imgs.map((x: string) => normalizeImg(x))
  const shots = order.value.screenshots
  if (!Array.isArray(shots)) return []
  return shots.map((x: string) => normalizeImg(x))
})

const showScreenshotSection = computed(() => {
  if (orderImages.value.length) return true
  const s = String(order.value.order_status || '')
  return !isAccompanyRole.value && ['completed', 'waiting_confirmation'].includes(s)
})

const statusIcon = computed(() => {
  switch (order.value.order_status) {
    case 'pending':
      return iconPending
    case 'accepted':
      return iconAccepted
    case 'playing':
    case 'waiting_confirmation':
      return iconPlaying
    case 'completed':
      return iconCompleted
    case 'cancelled':
      return iconCancelled
    default:
      return iconAccepted
  }
})

const statusSub = computed(() => {
  const s = String(order.value.order_status || '')
  const m: Record<string, string> = {
    pending: '等待陪玩接单',
    accepted: '陪玩已接单，请保持沟通',
    playing: '服务进行中',
    waiting_confirmation: '服务已结束，请确认完成',
    completed: '订单已完成',
    cancelled: '订单已取消'
  }
  return m[s] || ''
})

const listPath = computed(() => (props.role === 'accompany' ? '/order/accompany' : '/order'))

const breadcrumbItems = computed(() => [
  {
    label: '订单中心',
    action: () => router.push({ path: listPath.value, query: { ...route.query } }).catch(() => { })
  },
  { label: '订单详情', path: '' }
])

function genderText(g: unknown) {
  const n = Number(g)
  if (n === 1) return '男'
  if (n === 2) return '女'
  return '保密'
}

function copyNo(t?: string) {
  if (t) copyText(t)
}

function unwrapDetailPayload(raw: Record<string, any>) {
  const inner = raw?.data ?? raw?.info ?? raw
  const o = inner?.order ?? inner
  return o && typeof o === 'object' ? o : {}
}

function hydrateOrder(o: Record<string, any>) {
  const base = { ...o }
  const shots = Array.isArray(base.screenshots) ? base.screenshots : []
  base.images = shots.map((item: string) => normalizeImg(item))
  return base
}

async function load() {
  if (!checkLogin() || !orderId.value) return
  loading.value = true
  try {
    const raw: any = await get_order_detail({
      order_id: orderId.value,
      user_type: userTypeApi.value
    })
    const o = unwrapDetailPayload(raw)
    order.value = hydrateOrder(o)
  } catch {
    order.value = {}
    ElMessage.error('加载订单失败')
  } finally {
    loading.value = false
  }
}

watch(orderId, () => load(), { immediate: true })

function onAfterSaleSuccess() {
  dialogOrderId.value = ''
  dialogOrderNo.value = ''
  ordersStore.touchList()
  void load()
}

function onDialogSuccess() {
  ordersStore.touchList()
  void load()
}

onBeforeUnmount(() => {
  ordersStore.touchList()
})

function pushCompanionDetail(accompanyId: string | number | undefined) {
  const id = accompanyId != null && String(accompanyId).trim() !== '' ? String(accompanyId).trim() : ''
  if (!id) {
    ElMessage.info('暂无法打开陪玩主页')
    return
  }
  router.push({ name: 'home-companion-detail', params: { id } }).catch(() => { })
}

function goChatOrReorder(mode: 'chat' | 'reorder') {
  const raw = order.value
  if (mode === 'chat') {
    if (!navigateOrderChat(router, raw, 'user')) {
      ElMessage.warning('暂无法进入聊天')
    }
    return
  }
  navigateUserOrderReorder(router, raw)
}

function addUserDetailChatButtons(btns: FooterBtn[], raw: Record<string, any>, primary = false) {
  const st = String(raw.order_status || '')
  if (!['accepted', 'playing', 'waiting_confirmation'].includes(st)) return
  if (canShowUserOrderGroupChat(raw)) {
    btns.push({
      key: 'chat_group',
      label: '订单群聊',
      primary,
      run: () => {
        if (!navigateOrderChat(router, raw, 'user')) ElMessage.warning('暂无法进入订单群聊')
      }
    })
  }
  if (canShowUserMerchantChat(raw)) {
    btns.push({
      key: 'chat_merchant',
      label: '联系店铺',
      run: () => {
        if (!navigateOrderChat(router, raw, 'user')) ElMessage.warning('暂无法联系店铺')
      }
    })
  } else if (raw.order_type === 'accompany' && !canShowUserOrderGroupChat(raw)) {
    btns.push({
      key: 'chat',
      label: getUserOrderChatButtonText(raw),
      primary,
      run: () => {
        if (!navigateOrderChat(router, raw, 'user')) ElMessage.warning('暂无法进入聊天')
      }
    })
  }
}

function openAfterSale() {
  const id = resolveOrderId(order.value)
  if (!id) return
  dialogOrderId.value = id
  dialogOrderNo.value = String(order.value.order_no || '')
  afterSaleVisible.value = true
}

async function confirmDeleteOrder() {
  const raw = order.value
  try {
    await ElMessageBox.confirm('确定要删除该订单吗？', '提示', { type: 'warning' })
    await delete_order({
      order_id: resolveOrderId(raw),
      user_type: props.role
    })
    ElMessage.success('删除成功')
    ordersStore.setUpdatedOrder({ order_id: resolveOrderId(raw), _delete: true })
    ordersStore.touchList()
    router.replace({ path: listPath.value, query: { ...route.query } }).catch(() => { })
  } catch {
    /* */
  }
}

async function confirmCancelOrder() {
  const raw = order.value
  try {
    await ElMessageBox.confirm('确定要取消该订单吗？', '提示', { type: 'warning' })
    await cancel_order({ order_id: resolveOrderId(raw), user_type: 'user' })
    ElMessage.success('订单已取消')
    ordersStore.setUpdatedOrder({ order_id: resolveOrderId(raw), order_status: 'cancelled' })
    ordersStore.touchList()
    await load()
  } catch {
    /* */
  }
}

async function onAcceptOrder() {
  const raw = order.value
  try {
    await ElMessageBox.confirm('确定要接单吗？', '温馨提示', { type: 'warning' })
    await accept_order({ order_id: resolveOrderId(raw) })
    try {
      const imTo = buildAcceptNotifyImTo(raw)
      const msg = await createImCustomMessage({
        type: 'accept_orders',
        payload: {
          text: '我已接单，请问什么时候开始？',
          order_id: resolveOrderId(raw),
          applicant_type: 'accompany'
        },
        to: imTo,
        notification: buildOrderAcceptPushNotification()
      })
      await sendImMessage(msg)
    } catch {
      /* IM 通知失败不影响接单 */
    }
    ElMessage.success('接单成功')
    ordersStore.setUpdatedOrder({ order_id: resolveOrderId(raw), order_status: 'accepted' })
    ordersStore.touchList()
    await load()
  } catch {
    /* */
  }
}

async function onStartService() {
  const raw = order.value
  try {
    await ElMessageBox.confirm('确定要开始服务吗？开始后订单将进入服务中', '温馨提示', { type: 'warning' })
    await start_service({ order_id: resolveOrderId(raw) })
    ElMessage.success('服务已开始')
    ordersStore.setUpdatedOrder({ order_id: resolveOrderId(raw), order_status: 'playing' })
    ordersStore.touchList()
    await load()
  } catch {
    /* */
  }
}

async function onAgreeEarlyEnd() {
  const raw = order.value
  const eid = raw?.early_end?.id
  if (eid == null) return
  try {
    await ElMessageBox.confirm('确定同意提前结束吗？', '提示', { type: 'warning' })
    await agree_early_end({ early_end_id: eid })
    ElMessage.success(isAccompanyRole.value ? '已同意结束' : '已同意')
    const patch = {
      order_id: resolveOrderId(raw),
      order_status: 'completed',
      early_end: { ...raw.early_end, status: 'agreed' }
    }
    ordersStore.setUpdatedOrder(patch)
    ordersStore.touchList()
    await load()
  } catch {
    /* */
  }
}

async function onRejectEarlyEnd() {
  const raw = order.value
  const eid = raw?.early_end?.id
  if (eid == null) return
  try {
    const { value } = await ElMessageBox.prompt('请输入拒绝原因', '拒绝结束', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      inputPlaceholder: '最多 200 字',
      inputValidator: v => {
        if (!String(v || '').trim()) return '请输入拒绝原因'
        if (String(v).length > 200) return '原因过长'
        return true
      }
    })
    await reject_early_end({ early_end_id: eid, reject_reason: String(value).trim() })
    ElMessage.success('已拒绝')
    const patch = {
      order_id: resolveOrderId(raw),
      early_end: { ...raw.early_end, status: 'rejected' }
    }
    ordersStore.setUpdatedOrder(patch)
    ordersStore.touchList()
    await load()
  } catch {
    /* */
  }
}

async function onConfirmComplete() {
  const raw = order.value
  try {
    await ElMessageBox.confirm('确定订单已完成吗？', '确认完成', { type: 'warning' })
    await confirm_complete({ order_id: resolveOrderId(raw) })
    ElMessage.success('已确认完成')
    ordersStore.setUpdatedOrder({ order_id: resolveOrderId(raw), order_status: 'completed' })
    ordersStore.touchList()
    await load()
  } catch {
    /* */
  }
}

type FooterBtn = { key: string; label: string; primary?: boolean; run: () => void }

const footerButtons = computed<FooterBtn[]>(() => {
  const raw = order.value
  const btns: FooterBtn[] = []
  if (!raw || !(raw.id || raw.order_id)) return btns

  if (isAccompanyRole.value) {
    const s = String(raw.order_status || '')
    if (['pending', 'accepted', 'playing', 'waiting_confirmation'].includes(s)) {
      btns.push({
        key: 'chat_boss',
        label: getAccompanyOrderChatButtonText(raw),
        primary: s !== 'pending',
        run: () => {
          if (!navigateOrderChat(router, raw, 'accompany')) ElMessage.warning('暂无法进入聊天')
        }
      })
    }
    if (s === 'pending') {
      btns.push({ key: 'accept', label: '立即接单', primary: true, run: () => onAcceptOrder() })
    }
    if (s === 'accepted') {
      btns.push({ key: 'start', label: '开始服务', primary: true, run: () => onStartService() })
    }
    if (s === 'playing') {
      const ee = raw.early_end
      if (ee && ee.status === 'pending' && ee.applicant_type === 'user') {
        btns.push({ key: 'reject_end', label: '拒绝结束', run: () => onRejectEarlyEnd() })
        btns.push({ key: 'agree_end', label: '同意结束', primary: true, run: () => onAgreeEarlyEnd() })
      } else if (!ee || ee.status !== 'pending') {
        btns.push({
          key: 'early_end',
          label: '提前结束',
          run: () => {
            earlyEndVisible.value = true
          }
        })
        btns.push({
          key: 'finish',
          label: '结束订单',
          primary: true,
          run: () => {
            finishVisible.value = true
          }
        })
      } else {
        btns.push({
          key: 'wait',
          label: '等待确认',
          run: () => ElMessage.info('等待对方确认提前结束')
        })
      }
    }
    if (s === 'waiting_confirmation') {
      btns.push({ key: 'cs', label: '联系客服', run: () => navigateOrderContactService(router, raw) })
    }
    if (s === 'completed' || s === 'cancelled') {
      btns.push({ key: 'cs', label: '联系客服', run: () => navigateOrderContactService(router, raw) })
      btns.push({ key: 'delete', label: '删除订单', run: () => confirmDeleteOrder() })
    }
    return btns
  }

  const s = String(raw.order_status || '')
  if (s === 'pending') {
    btns.push({ key: 'cancel', label: '取消订单', run: () => confirmCancelOrder() })
  }
  if (s === 'accepted') {
    if (!raw.has_processing_after_sale) {
      btns.push({ key: 'complaint', label: '投诉售后', run: () => openAfterSale() })
    }
    addUserDetailChatButtons(btns, raw, true)
  }
  if (s === 'playing' || s === 'waiting_confirmation') {
    if (!raw.has_processing_after_sale) {
      btns.push({ key: 'complaint', label: '投诉售后', run: () => openAfterSale() })
    }
    if (s === 'waiting_confirmation') {
      btns.push({ key: 'confirm_done', label: '确认完成', primary: true, run: () => onConfirmComplete() })
    } else if (raw.order_type !== 'game_zone') {
      const ee = raw.early_end
      if (ee && ee.status === 'pending' && ee.applicant_type === 'accompany') {
        btns.push({ key: 'agree_end', label: '同意结束', run: () => onAgreeEarlyEnd() })
        btns.push({ key: 'reject_end', label: '拒绝结束', run: () => onRejectEarlyEnd() })
      } else if (!ee || ee.status !== 'pending') {
        btns.push({
          key: 'early_end',
          label: '提前结束',
          run: () => {
            earlyEndVisible.value = true
          }
        })
      } else {
        btns.push({
          key: 'wait',
          label: '等待确认',
          run: () => ElMessage.info('等待对方确认提前结束')
        })
      }
    }
    addUserDetailChatButtons(btns, raw, s !== 'waiting_confirmation')
  }
  if (s === 'completed') {
    btns.push({ key: 'delete', label: '删除订单', run: () => confirmDeleteOrder() })
    if (!raw.has_processing_after_sale) {
      btns.push({ key: 'complaint', label: '投诉售后', run: () => openAfterSale() })
    }
    if (canShowUserOrderReorder(raw)) {
      btns.push({ key: 'reorder', label: '再来一单', run: () => goChatOrReorder('reorder') })
    }
    if (Number(raw.is_reviewed) !== 1) {
      btns.push({
        key: 'review',
        label: '评价',
        primary: true,
        run: () => {
          reviewVisible.value = true
        }
      })
    }
  }
  if (s === 'cancelled') {
    btns.push({ key: 'delete', label: '删除订单', run: () => confirmDeleteOrder() })
  }
  return btns
})
</script>
