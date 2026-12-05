<template>
  <div class="h-full w-full rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6 overflow-hidden">
    <div class="flex h-full min-h-0 w-full flex-col gap-4 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <el-input v-model="keyword" class="el-input-height-48 el-input-radius-14 !w-[360px]" size="large"
          placeholder="请输入商品名称/订单编号" clearable @keyup.enter="reload">
          <template #prefix>
            <el-icon class="text-[#969799]">
              <Search />
            </el-icon>
          </template>
        </el-input>
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div ref="scrollRef" class="min-h-0 flex-1 overflow-y-auto pr-1" @scroll.passive="onListScroll">
        <div class="flex flex-col gap-4 pb-4">
          <div v-for="(row, idx) in filteredCards" :key="row.id || `row-${idx}`"
            class="cursor-pointer rounded-[16px] border border-solid border-[#ECF4FF] bg-white p-5 shadow-[0_6px_18px_rgba(16,24,40,0.06)] transition hover:border-[#59A3FF]/40"
            role="button" tabindex="0" @click="goCardDetail(row)">
            <div class="flex flex-wrap items-start justify-between gap-3">
              <div class="min-w-0 flex-1">
                <div class="text-[16px] text-[#666]">订单编号：{{ row.orderNo }}</div>
                <div v-if="row.appointmentTime" class="mt-1 text-[13px] text-[#969799]">
                  预约时间：{{ row.appointmentTime }}
                </div>
              </div>
              <div class="flex flex-col items-end gap-1">
                <span class="text-[16px] font-medium" :class="orderStatusClass(row.status, row.isAfterSale)">
                  {{ row.statusLabel }}
                </span>
                <span v-if="!row.isAfterSale && row.raw?.has_processing_after_sale"
                  class="text-[12px] font-semibold text-[#FF4D4F]">
                  售后中
                </span>
              </div>
            </div>

            <div class="mt-4 flex flex-col gap-3">
              <template v-if="row.orderType === 'game_zone' && isAccompanyRole">
                <div class="flex gap-3 rounded-[12px] bg-[#F4F9FF] p-3">
                  <img class="order-zone-icon size-12 shrink-0 object-cover bg-[#EFF6FF]"
                    :src="normalizeImg(row.zoneIcon || row.raw?.game?.icon)" alt="" />
                  <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2">
                      <span class="truncate text-[14px] font-semibold text-[#333]">{{
                        row.zoneTitle || '玩法专区'
                        }}</span>
                      <span class="shrink-0 text-[13px] text-[#333]">{{ row.priceLine || '—' }}</span>
                    </div>
                    <div class="mt-1 flex items-center justify-between text-[12px]">
                      <span class="text-[#969799]">{{ row.gameName || '玩法专区' }}</span>
                      <span class="font-semibold text-[#FF4D4F]">{{ row.actualAmount }} 钻石</span>
                    </div>
                  </div>
                </div>
                <div class="flex items-center gap-3 rounded-[12px] bg-[#F4F9FF] p-3">
                  <img class="size-12 shrink-0 rounded-full object-cover bg-[#EFF6FF]" :src="normalizeImg(row.avatar)"
                    alt="" />
                  <span class="truncate text-[14px] font-semibold text-[#333]">{{ row.nickname || '用户' }}</span>
                </div>
                <div v-if="row.isGameZoneTeam && row.participants.length" class="rounded-[12px] bg-[#F4F9FF] p-3"
                  @click.stop>
                  <el-collapse class="order-team-collapse !border-0" accordion>
                    <el-collapse-item :title="`组队单 · 陪玩信息（${row.participants.length}人）`" :name="row.id">
                      <div class="flex flex-col pt-1">
                        <div v-for="(p, pIdx) in row.participants" :key="p.id || p.accompany_user_id || pIdx"
                          class="flex items-center gap-3 py-2.5">
                          <img class="size-10 shrink-0 rounded-full object-cover"
                            :src="normalizeImg(p.accompany_avatar)" alt="" />
                          <span class="truncate text-[14px] font-medium text-[#333]">{{ p.accompany_nickname || '陪玩'
                          }}</span>
                        </div>
                      </div>
                    </el-collapse-item>
                  </el-collapse>
                </div>
              </template>
              <template v-else-if="row.orderType === 'game_zone'">
                <div class="flex flex-col gap-3">
                  <div class="flex gap-3 rounded-[12px] bg-[#F4F9FF] p-3">
                    <img class="order-zone-icon size-12 shrink-0 object-cover bg-[#EFF6FF]"
                      :src="normalizeImg(row.avatar)" alt="" />
                    <div class="min-w-0 flex-1">
                      <div class="flex items-center justify-between gap-2">
                        <span class="truncate text-[14px] font-semibold text-[#333]">{{
                          row.nickname || row.zoneTitle || '玩法专区'
                        }}</span>
                        <span class="shrink-0 text-[13px] text-[#333]">{{ row.priceLine || '—' }}</span>
                      </div>
                      <div class="mt-1 flex items-center justify-between text-[12px]">
                        <span class="text-[#969799]">{{ row.gameName || '玩法专区' }}</span>
                        <span class="font-semibold text-[#FF4D4F]">{{ row.actualAmount }} 钻石</span>
                      </div>
                    </div>
                  </div>
                  <div v-if="row.participants.length" class="rounded-[12px] bg-[#F4F9FF] p-3" @click.stop>
                    <el-collapse class="order-team-collapse !border-0" accordion>
                      <el-collapse-item :title="`组队单 · 陪玩信息（${row.participants.length}人）`"
                        :name="`${row.id}-zone-team`">
                        <div class="flex flex-col pt-1">
                          <div v-for="(p, pIdx) in row.participants" :key="p.id || p.accompany_user_id || pIdx"
                            class="flex items-center gap-3 py-2.5">
                            <img class="size-10 shrink-0 rounded-full object-cover"
                              :src="normalizeImg(p.accompany_avatar)" alt="" />
                            <span class="truncate text-[14px] font-medium text-[#333]">{{ p.accompany_nickname || '陪玩'
                              }}</span>
                          </div>
                        </div>
                      </el-collapse-item>
                    </el-collapse>
                  </div>
                </div>
              </template>
              <div v-else-if="row.isMultiAccompany && row.participants.length && row.orderType === 'accompany'"
                class="flex flex-col gap-3">
                <template v-if="!row.participantsCollapsible">
                  <div v-for="(p, pIdx) in row.participants" :key="p.id || p.accompany_user_id || pIdx"
                    class="flex gap-3 rounded-[12px] bg-[#F4F9FF] p-3">
                    <img class="size-12 shrink-0 rounded-full object-cover" :src="normalizeImg(p.accompany_avatar)"
                      alt="" />
                    <div class="min-w-0 flex-1">
                      <div class="flex items-center justify-between gap-2">
                        <span class="truncate text-[14px] font-semibold text-[#333]">{{
                          p.accompany_nickname || '陪玩'
                        }}</span>
                        <span class="shrink-0 text-[13px] text-[#333]">
                          {{ p.unit_price }}*{{ p.duration }}{{ p.price_unit === 'hour' ? '小时' : '局' }}
                        </span>
                      </div>
                      <div class="mt-1 flex items-center justify-between text-[12px]">
                        <span class="text-[#969799]">{{ row.gameName }}</span>
                        <span class="font-semibold text-[#FF4D4F]">{{ p.total_amount ?? p.pay_amount }} 钻石</span>
                      </div>
                    </div>
                  </div>
                </template>
                <div v-else class="rounded-[12px] bg-[#F4F9FF] p-3" @click.stop>
                  <el-collapse class="order-team-collapse !border-0" accordion>
                    <el-collapse-item :title="`组队单 · 陪玩信息（${row.participants.length}人）`" :name="`${row.id}-acc-team`">
                      <div class="flex flex-col gap-3">
                        <div v-for="(p, pIdx) in row.participants" :key="p.id || p.accompany_user_id || pIdx"
                          class="flex gap-3 rounded-[12px] bg-white p-3">
                          <img class="size-12 shrink-0 rounded-full object-cover"
                            :src="normalizeImg(p.accompany_avatar)" alt="" />
                          <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                              <span class="truncate text-[14px] font-semibold text-[#333]">{{
                                p.accompany_nickname || '陪玩'
                              }}</span>
                              <span class="shrink-0 text-[13px] text-[#333]">
                                {{ p.unit_price }}*{{ p.duration }}{{ p.price_unit === 'hour' ? '小时' : '局' }}
                              </span>
                            </div>
                            <div class="mt-1 flex items-center justify-between text-[12px]">
                              <span class="text-[#969799]">{{ row.gameName }}</span>
                              <span class="font-semibold text-[#FF4D4F]">{{ p.total_amount ?? p.pay_amount }} 钻石</span>
                            </div>
                          </div>
                        </div>
                      </div>
                    </el-collapse-item>
                  </el-collapse>
                </div>
              </div>
              <div v-else class="flex flex-wrap gap-4">
                <img class="size-[72px] shrink-0 object-cover bg-[#EFF6FF]"
                  :class="row.orderType === 'game_zone' ? 'order-zone-icon' : 'rounded-full'"
                  :src="normalizeImg(row.avatar)" alt="" @click.stop="goCardDetail(row)" />
                <div class="min-w-0 flex-1 grid grid-cols-1 gap-4 md:grid-cols-3 md:gap-6">
                  <div class="flex min-w-0 flex-col gap-2 border-[#F0F0F0] md:border-r md:pr-6">
                    <div class="text-[12px] text-[#969799]">
                      {{ row.orderType === 'game_zone' ? '玩法名称' : '陪玩名称' }}
                    </div>
                    <div class="flex items-center gap-2">
                      <span class="truncate text-[16px] font-bold leading-snug text-[#333]">{{ row.nickname || '—'
                      }}</span>
                      <span v-if="row.isMultiAccompany"
                        class="shrink-0 rounded-full bg-[#EFF6FF] px-2 py-0.5 text-[11px] text-[#59A3FF]">
                        组队单
                      </span>
                    </div>
                    <div v-if="row.gameName" class="text-[13px] text-[#666]">
                      {{ row.gameName }}
                    </div>
                    <div v-if="row.skillTag"
                      class="inline-flex w-fit rounded-full bg-[#F5F9FF] px-2 py-0.5 text-[12px] text-[#59A3FF]">
                      {{ row.skillTag }}
                    </div>
                    <div class="mt-1 text-[14px] font-semibold text-[#333]">{{ row.priceLine || '—' }}</div>
                  </div>

                  <div class="flex flex-col gap-3 border-[#F0F0F0] text-[12px] md:border-r md:px-6">
                    <div class="flex items-baseline gap-2">
                      <span class="shrink-0 text-[#969799]">应付金额</span>
                      <span class="text-right font-medium text-[#333]">{{ row.payableAmount }}钻石</span>
                    </div>
                    <div class="flex items-baseline gap-2">
                      <span class="shrink-0 text-[#969799]">优惠券</span>
                      <span class="text-right text-[#333]">
                        {{ Number(row.couponAmount) > 0 ? `-${row.couponAmount}钻石` : '0' }}
                      </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                      <span class="shrink-0 text-[#969799]">实际支付</span>
                      <span class="text-right text-[14px] font-bold text-[#FF4D4F]">{{ row.actualAmount }}钻石</span>
                    </div>
                  </div>

                  <div class="flex flex-col gap-2 text-[12px] md:pl-2">
                    <div v-if="row.payTime" class="flex justify-end gap-2">
                      <span class="shrink-0 text-[#969799]">付款时间</span>
                      <span class="text-right text-[#333]">{{ row.payTime }}</span>
                    </div>
                    <div v-if="row.acceptTime" class="flex justify-end gap-2">
                      <span class="shrink-0 text-[#969799]">接单时间</span>
                      <span class="text-right text-[#333]">{{ row.acceptTime }}</span>
                    </div>
                    <div v-if="row.startTime" class="flex justify-end gap-2">
                      <span class="shrink-0 text-[#969799]">开始时间</span>
                      <span class="text-right text-[#333]">{{ row.startTime }}</span>
                    </div>
                    <div v-if="row.completeTime" class="flex justify-end gap-2">
                      <span class="shrink-0 text-[#969799]">完成时间</span>
                      <span class="text-right text-[#333]">{{ row.completeTime }}</span>
                    </div>
                    <div v-if="row.cancelTime" class="flex justify-end gap-2">
                      <span class="shrink-0 text-[#969799]">取消时间</span>
                      <span class="text-right text-[#333]">{{ row.cancelTime }}</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-end gap-2">
              <template v-for="(btn, bidx) in actionButtons(row)" :key="`${row.id}-${bidx}-${btn.key}`">
                <el-button :class="btn.primary
                  ? '!rounded-[10px] !border-0 !min-w-[120px] !h-10'
                  : '!rounded-[10px] !min-w-[120px] !h-10'
                  " :type="btn.primary ? 'primary' : 'default'"
                  :style="btn.primary ? { backgroundColor: '#59A3FF' } : {}" @click.stop="btn.run()">
                  {{ btn.label }}
                </el-button>
              </template>
            </div>
          </div>
        </div>

        <div class="flex items-center justify-center py-4 text-[13px] text-[#969799]">
          <span v-if="loading">加载中...</span>
          <span v-else-if="silentLoading">更新订单列表...</span>
          <span v-else-if="noMore && filteredCards.length === 0">暂无订单</span>
          <span v-else-if="noMore">没有更多了</span>
        </div>
      </div>
    </div>

    <AfterSaleDialog v-model="afterSaleVisible" :order-id="dialogOrderId" :order-no="dialogOrderNo"
      @success="onAfterSaleSuccess" />
    <EarlyEndDialog v-model="earlyEndVisible" :order="dialogOrder" :role="props.role" @success="onEarlyEndSuccess" />
    <ReviewDialog v-model="reviewVisible" :order="dialogOrder" @success="onReviewSuccess" />
    <FinishScreenshotDialog v-model="finishVisible" :order="dialogOrder" @success="onFinishSuccess" />
  </div>
</template>

<script setup lang="ts">
import { Search } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, onActivated, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  accept_order,
  agree_early_end,
  cancel_after_sale,
  cancel_order,
  confirm_complete,
  delete_after_sale,
  delete_order,
  get_my_after_sale_list,
  get_order_list,
  reject_early_end,
  start_service
} from '@/api/order'
import { useOrdersStoreForRole } from '@/composables/useOrdersStoreForRole'
import { useUserStore } from '@/stores/user'
import { checkLogin } from '@/utils/common'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import AfterSaleDialog from '@/views/order/components/AfterSaleDialog.vue'
import EarlyEndDialog from '@/views/order/components/EarlyEndDialog.vue'
import FinishScreenshotDialog from '@/views/order/components/FinishScreenshotDialog.vue'
import ReviewDialog from '@/views/order/components/ReviewDialog.vue'
import { buildOrderAcceptPushNotification } from '@/utils/im-push-notification'
import { createImCustomMessage, sendImMessage } from '@/utils/goeasy'
import {
  buildAcceptNotifyImTo,
  canShowUserMerchantChat,
  canShowUserOrderGroupChat,
  getAccompanyOrderChatButtonText,
  getUserOrderChatButtonText,
  navigateOrderChat
} from '@/utils/orderChat'
import { canShowUserOrderReorder, navigateUserOrderReorder } from '@/utils/orderReorder'
import { navigateOrderContactService } from '@/utils/openImChat'
import {
  apiOrderStatus,
  buildOrderCardView,
  orderStatusClass,
  resolveOrderId,
  type OrderCardView
} from '@/views/order/utils'
import type { OrderRoleType } from '@/stores/orderTypes'

const props = defineProps<{
  role: OrderRoleType
}>()

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()
const ordersStore = useOrdersStoreForRole(props.role)
const isAccompanyRole = computed(() => props.role === 'accompany')

const scrollRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRef, `order-list-${props.role}`)
const keyword = ref('')
const loading = ref(false)
const silentLoading = ref(false)
const noMore = ref(false)
const page = ref(1)
const pageSize = 10
const list = ref<any[]>([])

const afterSaleVisible = ref(false)
const earlyEndVisible = ref(false)
const reviewVisible = ref(false)
const finishVisible = ref(false)
const dialogOrder = ref<Record<string, any> | null>(null)
const dialogOrderId = ref('')
const dialogOrderNo = ref('')

const normalizeImg = (u?: string) => _normalizeImg(u || '')

const statusFilter = computed(() => String(route.query.status ?? ''))
const isAfterSale = computed(() => statusFilter.value === 'after_sales')

const cardRows = computed(() => list.value.map(item => buildOrderCardView(item, props.role, isAfterSale.value)))

const filteredCards = computed(() => {
  const q = keyword.value.trim().toLowerCase()
  if (!q) return cardRows.value
  return cardRows.value.filter(row => {
    const blob = [row.orderNo, row.nickname, row.gameName, row.skillTag].join(' ').toLowerCase()
    return blob.includes(q)
  })
})

async function fetchPage(reset: boolean, opts?: { silent?: boolean }) {
  if (!checkLogin()) return
  const silent = Boolean(opts?.silent)
  if (silent) silentLoading.value = true
  else loading.value = true
  try {
    let chunk: any[] = []
    if (isAfterSale.value) {
      const data = await get_my_after_sale_list({
        page: page.value,
        limit: pageSize,
        user_type: 'user'
      })
      chunk = Array.isArray(data?.list) ? data.list : []
    } else {
      const statusParam = apiOrderStatus(statusFilter.value, props.role)
      const data = await get_order_list({
        page: page.value,
        limit: pageSize,
        user_type: props.role,
        order_status: statusParam || undefined
      })
      chunk = Array.isArray(data?.list) ? data.list : []
    }
    if (reset) list.value = chunk
    else list.value.push(...chunk)
    noMore.value = chunk.length < pageSize
  } catch {
    if (reset) list.value = []
    noMore.value = true
  } finally {
    if (silent) silentLoading.value = false
    else loading.value = false
  }
}

function reload() {
  page.value = 1
  noMore.value = false
  void fetchPage(true)
}

function loadMore() {
  if (loading.value || silentLoading.value || noMore.value) return
  page.value += 1
  void fetchPage(false)
}

const SCROLL_LOAD_DISTANCE = 120
function onListScroll(e: Event) {
  const el = e.target as HTMLElement
  if (el.scrollHeight - el.scrollTop - el.clientHeight > SCROLL_LOAD_DISTANCE) return
  loadMore()
}

watch(
  () => route.fullPath,
  () => {
    reload()
  }
)

watch(
  () => props.role,
  () => {
    reload()
  }
)

watch(
  () => [props.role, statusFilter.value] as const,
  ([role, status]) => {
    if (role === 'accompany' && status === 'after_sales') {
      router.replace({ path: '/order', query: { status: 'after_sales' } }).catch(() => { })
    }
  },
  { immediate: true }
)

let listSilentTimer: ReturnType<typeof setTimeout> | null = null
function scheduleSilentListReload() {
  if (listSilentTimer) clearTimeout(listSilentTimer)
  listSilentTimer = setTimeout(() => {
    listSilentTimer = null
    if (!checkLogin()) return
    page.value = 1
    noMore.value = false
    void fetchPage(true, { silent: true })
  }, 200)
}

watch(
  () => ordersStore.listVersion,
  () => {
    scheduleSilentListReload()
  }
)

function applyUpdatedOrderPatch() {
  const updated = ordersStore.updatedOrder
  if (!updated) {
    ordersStore.clearUpdatedOrder()
    return
  }
  const targetId = String(updated.id ?? updated.order_id ?? updated.after_sale_id ?? '').trim()
  if (!targetId) {
    ordersStore.clearUpdatedOrder()
    return
  }

  if (isAfterSale.value) {
    const idx = list.value.findIndex(x => String(x.id ?? x.after_sale_id ?? '') === targetId)
    if (idx > -1) {
      if (updated._delete) list.value.splice(idx, 1)
      else Object.assign(list.value[idx], updated)
    }
    ordersStore.clearUpdatedOrder()
    return
  }

  const idx = list.value.findIndex(x => resolveOrderId(x) === targetId)
  if (idx > -1) {
    if (updated._delete) {
      list.value.splice(idx, 1)
    } else {
      const item = list.value[idx]
      if (updated.early_end) {
        item.early_end = { ...(item.early_end || {}), ...updated.early_end }
        const { early_end: _ee, ...rest } = updated
        Object.assign(item, rest)
      } else {
        Object.assign(item, updated)
      }
    }
  }
  ordersStore.clearUpdatedOrder()
}

onActivated(() => {
  applyUpdatedOrderPatch()
})

onMounted(async () => {
  await userStore.getUser()
  reload()
})

function goCardDetail(row: OrderCardView) {
  if (row.isAfterSale) {
    ElMessage.info('售后详情开发中')
    return
  }
  const detailName = props.role === 'accompany' ? 'accompany-order-detail' : 'service-order-detail'
  router
    .push({
      name: detailName,
      params: { orderId: row.id },
      query: { ...route.query }
    })
    .catch(() => { })
}

function pushCompanionDetail(accompanyId: string | number | undefined) {
  const id = accompanyId != null && String(accompanyId).trim() !== '' ? String(accompanyId).trim() : ''
  if (!id) {
    ElMessage.info('消息功能暂未开放')
    return
  }
  router.push({ name: 'home-companion-detail', params: { id } }).catch(() => { })
}

function goChatOrReorder(raw: any, mode: 'chat' | 'reorder') {
  if (mode === 'chat') {
    if (!navigateOrderChat(router, raw, 'user')) {
      ElMessage.warning('暂无法进入聊天')
    }
    return
  }
  navigateUserOrderReorder(router, raw)
}

function addUserOrderChatButtons(btns: ActionBtn[], raw: any, primary = false) {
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

function openAfterSale(raw: any) {
  const id = resolveOrderId(raw)
  if (!id) return
  dialogOrderId.value = id
  dialogOrderNo.value = String(raw.order_no || '')
  afterSaleVisible.value = true
}

function onAfterSaleSuccess() {
  dialogOrderId.value = ''
  dialogOrderNo.value = ''
  ordersStore.touchList()
}

function onEarlyEndSuccess() {
  dialogOrder.value = null
  ordersStore.touchList()
}

function onReviewSuccess() {
  dialogOrder.value = null
  ordersStore.touchList()
}

function onFinishSuccess() {
  dialogOrder.value = null
  ordersStore.touchList()
}

async function confirmDeleteOrder(raw: any) {
  try {
    await ElMessageBox.confirm('确定要删除该订单吗？', '提示', { type: 'warning' })
    await delete_order({
      order_id: resolveOrderId(raw),
      user_type: props.role
    })
    ElMessage.success('删除成功')
    ordersStore.setUpdatedOrder({ order_id: resolveOrderId(raw), _delete: true })
    ordersStore.touchList()
    const idx = list.value.findIndex(x => resolveOrderId(x) === resolveOrderId(raw))
    if (idx > -1) list.value.splice(idx, 1)
  } catch {
    /* cancel */
  }
}

async function confirmCancelOrder(raw: any) {
  try {
    await ElMessageBox.confirm('确定要取消该订单吗？', '提示', { type: 'warning' })
    await cancel_order({ order_id: resolveOrderId(raw), user_type: 'user' })
    ElMessage.success('订单已取消')
    ordersStore.setUpdatedOrder({ order_id: resolveOrderId(raw), order_status: 'cancelled' })
    ordersStore.touchList()
    patchLocalOrder(raw, { order_status: 'cancelled' })
  } catch {
    /* cancel */
  }
}

function patchLocalOrder(raw: any, partial: Record<string, any>) {
  const id = resolveOrderId(raw)
  const idx = list.value.findIndex(x => resolveOrderId(x) === id)
  if (idx > -1) Object.assign(list.value[idx], partial)
}

async function onAcceptOrder(raw: any) {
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
      /* ignore */
    }
    ElMessage.success('接单成功')
    ordersStore.setUpdatedOrder({ order_id: resolveOrderId(raw), order_status: 'accepted' })
    ordersStore.touchList()
    patchLocalOrder(raw, { order_status: 'accepted' })
  } catch {
    /* cancel */
  }
}

async function onStartService(raw: any) {
  try {
    await ElMessageBox.confirm('确定要开始服务吗？开始后订单将进入服务中', '温馨提示', { type: 'warning' })
    await start_service({ order_id: resolveOrderId(raw) })
    ElMessage.success('服务已开始')
    ordersStore.setUpdatedOrder({ order_id: resolveOrderId(raw), order_status: 'playing' })
    ordersStore.touchList()
    patchLocalOrder(raw, { order_status: 'playing' })
  } catch {
    /* cancel */
  }
}

async function onAgreeEarlyEnd(raw: any) {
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
    patchLocalOrder(raw, { order_status: 'completed', early_end: { ...raw.early_end, status: 'agreed' } })
  } catch {
    /* cancel */
  }
}

async function onRejectEarlyEnd(raw: any) {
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
    patchLocalOrder(raw, { early_end: { ...raw.early_end, status: 'rejected' } })
  } catch {
    /* cancel */
  }
}

async function onConfirmComplete(raw: any) {
  try {
    await ElMessageBox.confirm('确定订单已完成吗？', '确认完成', { type: 'warning' })
    await confirm_complete({ order_id: resolveOrderId(raw) })
    ElMessage.success('已确认完成')
    ordersStore.setUpdatedOrder({ order_id: resolveOrderId(raw), order_status: 'completed' })
    ordersStore.touchList()
    patchLocalOrder(raw, { order_status: 'completed' })
  } catch {
    /* cancel */
  }
}

async function onCancelAfterSale(raw: any) {
  try {
    await ElMessageBox.confirm('确定要取消售后申请吗？', '提示', { type: 'warning' })
    await cancel_after_sale({ after_sale_id: raw.id })
    ElMessage.success('售后已取消')
    ordersStore.setUpdatedOrder({ id: raw.id, status: 'cancelled' })
    ordersStore.touchList()
    const idx = list.value.findIndex(x => String(x.id) === String(raw.id))
    if (idx > -1) Object.assign(list.value[idx], { status: 'cancelled' })
  } catch {
    /* cancel */
  }
}

async function onDeleteAfterSale(raw: any) {
  try {
    await ElMessageBox.confirm('确定要删除该售后记录吗？', '提示', { type: 'warning' })
    await delete_after_sale({ after_sale_id: raw.id })
    ElMessage.success('售后已删除')
    ordersStore.touchList()
    const idx = list.value.findIndex(x => String(x.id) === String(raw.id))
    if (idx > -1) list.value.splice(idx, 1)
  } catch {
    /* cancel */
  }
}

type ActionBtn = { key: string; label: string; primary?: boolean; run: () => void }

function actionButtons(row: OrderCardView): ActionBtn[] {
  const raw = row.raw
  const btns: ActionBtn[] = []

  if (row.isAfterSale) {
    const st = String(raw.status || '')
    if (st === 'processing') {
      btns.push({
        key: 'detail',
        label: '查看详情',
        run: () => ElMessage.info('售后详情开发中')
      })
      btns.push({
        key: 'cancel_as',
        label: '取消售后',
        run: () => onCancelAfterSale(raw)
      })
    } else if (st === 'processed' || st === 'cancelled') {
      btns.push({
        key: 'detail',
        label: '查看详情',
        run: () => ElMessage.info('售后详情开发中')
      })
      btns.push({
        key: 'del_as',
        label: '删除售后',
        run: () => onDeleteAfterSale(raw)
      })
    }
    return btns
  }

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
      btns.push({
        key: 'accept',
        label: '立即接单',
        primary: true,
        run: () => onAcceptOrder(raw)
      })
    }
    if (s === 'accepted') {
      btns.push({
        key: 'start',
        label: '开始服务',
        primary: true,
        run: () => onStartService(raw)
      })
    }
    if (s === 'playing') {
      const ee = raw.early_end
      if (ee && ee.status === 'pending' && ee.applicant_type === 'user') {
        btns.push({
          key: 'reject_end',
          label: '拒绝结束',
          run: () => onRejectEarlyEnd(raw)
        })
        btns.push({
          key: 'agree_end',
          label: '同意结束',
          primary: true,
          run: () => onAgreeEarlyEnd(raw)
        })
      } else if (!ee || ee.status !== 'pending') {
        btns.push({
          key: 'early_end',
          label: '提前结束',
          run: () => {
            dialogOrder.value = raw
            earlyEndVisible.value = true
          }
        })
        btns.push({
          key: 'finish',
          label: '结束订单',
          primary: true,
          run: () => {
            dialogOrder.value = raw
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
      btns.push({
        key: 'cs',
        label: '联系客服',
        run: () => {
          navigateOrderContactService(router, raw)
        }
      })
    }
    if (s === 'completed') {
      btns.push({
        key: 'cs',
        label: '联系客服',
        run: () => {
          navigateOrderContactService(router, raw)
        }
      })
      btns.push({
        key: 'delete',
        label: '删除订单',
        run: () => confirmDeleteOrder(raw)
      })
    }
    if (s === 'cancelled') {
      btns.push({
        key: 'cs',
        label: '联系客服',
        run: () => {
          navigateOrderContactService(router, raw)
        }
      })
      btns.push({
        key: 'delete',
        label: '删除订单',
        run: () => confirmDeleteOrder(raw)
      })
    }
    return btns
  }

  /* USER */
  const s = String(raw.order_status || '')
  if (s === 'pending') {
    btns.push({
      key: 'cancel',
      label: '取消订单',
      run: () => confirmCancelOrder(raw)
    })
  }
  if (s === 'accepted') {
    if (!raw.has_processing_after_sale) {
      btns.push({
        key: 'complaint',
        label: '投诉售后',
        run: () => openAfterSale(raw)
      })
    }
    addUserOrderChatButtons(btns, raw, true)
  }
  if (s === 'playing' || s === 'waiting_confirmation') {
    if (!raw.has_processing_after_sale) {
      btns.push({
        key: 'complaint',
        label: '投诉售后',
        run: () => openAfterSale(raw)
      })
    }
    if (s === 'waiting_confirmation') {
      btns.push({
        key: 'confirm_done',
        label: '确认完成',
        primary: true,
        run: () => onConfirmComplete(raw)
      })
    } else if (raw.order_type !== 'game_zone') {
      const ee = raw.early_end
      if (ee && ee.status === 'pending' && ee.applicant_type === 'accompany') {
        btns.push({
          key: 'agree_end',
          label: '同意结束',
          run: () => onAgreeEarlyEnd(raw)
        })
        btns.push({
          key: 'reject_end',
          label: '拒绝结束',
          run: () => onRejectEarlyEnd(raw)
        })
      } else if (!ee || ee.status !== 'pending') {
        btns.push({
          key: 'early_end',
          label: '提前结束',
          run: () => {
            dialogOrder.value = raw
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
    addUserOrderChatButtons(btns, raw, s !== 'waiting_confirmation')
  }
  if (s === 'completed') {
    btns.push({
      key: 'delete',
      label: '删除订单',
      run: () => confirmDeleteOrder(raw)
    })
    if (!raw.has_processing_after_sale) {
      btns.push({
        key: 'complaint',
        label: '投诉售后',
        run: () => openAfterSale(raw)
      })
    }
    if (canShowUserOrderReorder(raw)) {
      btns.push({
        key: 'reorder',
        label: '再来一单',
        run: () => goChatOrReorder(raw, 'reorder')
      })
    }
    if (Number(raw.is_reviewed) !== 1) {
      btns.push({
        key: 'review',
        label: '评价',
        primary: true,
        run: () => {
          dialogOrder.value = raw
          reviewVisible.value = true
        }
      })
    }
  }
  if (s === 'cancelled') {
    btns.push({
      key: 'delete',
      label: '删除订单',
      run: () => confirmDeleteOrder(raw)
    })
  }
  return btns
}
</script>

<style scoped>
.order-team-collapse :deep(.el-collapse-item__header) {
  height: auto;
  min-height: 40px;
  line-height: 1.4;
  background: transparent;
  border: none;
  font-size: 14px;
  font-weight: 600;
  color: #333;
  padding-bottom: 0;
}

.order-team-collapse :deep(.el-collapse-item__wrap) {
  background: transparent;
  border: none;
}

.order-team-collapse :deep(.el-collapse-item__content) {
  padding: 0;
  padding-bottom: 4px;
}

.order-team-collapse :deep(.el-collapse-item__arrow) {
  color: #969799;
}

.order-zone-icon {
  border-radius: 10px;
}
</style>
