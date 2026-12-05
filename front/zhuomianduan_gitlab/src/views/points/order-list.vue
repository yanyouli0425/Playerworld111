<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 min-h-0 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <el-input v-model="keyword" class="!w-[360px] el-input-height-48 el-input-radius-14" size="large"
          placeholder="请输入商品名称/订单编号" clearable @keyup.enter="reload">
          <template #prefix>
            <el-icon class="text-[#969799]">
              <Search />
            </el-icon>
          </template>
        </el-input>
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div ref="scrollRef" class="min-h-0 flex-1 overflow-y-auto pr-1" v-infinite-scroll="loadMore"
        :infinite-scroll-disabled="loading || silentLoading || noMore" :infinite-scroll-distance="120">
        <div class="grid grid-cols-1 4xl:grid-cols-2 gap-4 pb-4">
          <div v-for="(item, idx) in filteredList" :key="resolveOrderId(item) || `row-${idx}`"
            class="cursor-pointer rounded-[16px] border border-solid border-[#ECF4FF] bg-white p-5 shadow-[0_6px_18px_rgba(16,24,40,0.06)] transition hover:border-[#59A3FF]/40"
            role="button" tabindex="0" @click="goDetail(item)">
            <div class="flex flex-wrap items-start justify-between gap-2 border-b border-[#F5F5F5] pb-3">
              <div class="text-[16px] text-[#666]">订单编号：{{ item.order_no }}</div>
              <div class="flex flex-col items-end gap-1">
                <span class="text-[16px] font-medium" :class="statusTextClass(item.order_status)">
                  {{ statusText(item.order_status) }}
                </span>
                <span v-if="expireHint(item)" class="text-[12px] text-[#FF9800]">{{ expireHint(item) }}</span>
              </div>
            </div>

            <div class="mt-4 flex gap-4">
              <img class="size-[140px] shrink-0 rounded-[12px] object-cover bg-[#EFF6FF]"
                :src="normalizeImg(item.goods_image)" alt="" @click.stop="goGoods(item)" />
              <div class="min-w-0 flex-1">
                <div
                  class="text-[18px] font-bold leading-snug text-[#333] [display:-webkit-box] [-webkit-line-clamp:2] [-webkit-box-orient:vertical] overflow-hidden">
                  {{ item.goods_name }}
                </div>
                <div class="mt-2 text-[12px] text-[#969799]">{{ item.spec_info || ' ' }}</div>
                <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                  <span class="text-[16px] font-semibold text-[#333]">{{ item.price }}积分</span>
                  <span class="text-[14px] text-[#969799]">x{{ item.quantity ?? 1 }}</span>
                </div>
              </div>
            </div>

            <div v-if="item.express_no && item.express_company_name"
              class="mt-3 flex flex-wrap items-center justify-between gap-2 text-[13px] text-[#333]">
              <span>{{ item.express_company_name }}</span>
              <span class="flex items-center gap-2">
                {{ item.express_no }}
                <button type="button" class="cursor-pointer border-0 bg-transparent p-0 text-[#59A3FF]"
                  @click.stop="copyNo(item.express_no)">
                  复制
                </button>
              </span>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[#F5F5F5] pt-4">
              <div class="text-[14px] text-[#333]">
                <template v-if="item.order_status === 'unpaid'">
                  需支付：
                  <span class="font-semibold text-[#FF4D4F]">{{ item.total_score }}积分</span>
                  <span v-if="Number(item.freight) > 0" class="font-semibold text-[#FF4D4F]">
                    +￥{{ item.freight }}
                  </span>
                </template>
                <template v-else>
                  实付款：
                  <span class="font-semibold text-[#333]">{{ item.total_score }}积分</span>
                  <span v-if="Number(item.freight) > 0" class="font-semibold text-[#333]">+￥{{ item.freight }}</span>
                </template>
              </div>
              <div class="flex flex-wrap justify-end gap-2">
                <template v-if="item.order_status === 'unpaid'">
                  <el-button class="!rounded-[10px] !w-[140px] !h-[40px]" @click.stop="openCancel(item)">
                    取消订单
                  </el-button>
                  <el-button type="primary" class="!rounded-[10px] !border-0 !w-[140px] !h-[40px]"
                    :style="{ backgroundColor: '#59A3FF' }" @click.stop="goPay(item)">
                    立即支付
                  </el-button>
                </template>
                <template v-else-if="item.order_status === 'pending'">
                  <el-button class="!rounded-[10px] !w-[140px] !h-[40px]" @click.stop="openRefund(item)">
                    申请退款
                  </el-button>
                </template>
                <template v-else-if="item.order_status === 'shipped'">
                  <el-button type="primary" class="!rounded-[10px] !border-0 !w-[140px] !h-[40px]"
                    :style="{ backgroundColor: '#59A3FF' }" @click.stop="openConfirmReceive(item)">
                    确认收货
                  </el-button>
                </template>
                <template v-else-if="item.order_status === 'completed' || item.order_status === 'cancelled'">
                  <el-button class="!rounded-[10px] !w-[140px] !h-[40px]" @click.stop="openDelete(item)">
                    删除订单
                  </el-button>
                </template>
              </div>
            </div>
          </div>
        </div>

        <div class="flex items-center justify-center py-4 text-[13px] text-[#969799]">
          <span v-if="loading">加载中...</span>
          <span v-else-if="silentLoading">更新订单列表...</span>
          <span v-else-if="noMore && filteredList.length === 0">暂无订单</span>
          <span v-else-if="noMore">没有更多了</span>
        </div>
      </div>
    </div>

    <el-dialog v-model="refundVisible" title="申请退款" width="420px" destroy-on-close @close="refundReason = ''">
      <el-input v-model="refundReason" type="textarea" :rows="4" maxlength="100" show-word-limit
        placeholder="请输入退款原因" />
      <template #footer>
        <el-button @click="refundVisible = false">取消</el-button>
        <el-button type="primary" :loading="refundLoading" @click="submitRefund">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'PointsOrderList' })

import { Search } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, onActivated, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  apply_score_mall_refund,
  cancel_score_mall_order,
  confirm_score_mall_receive,
  delete_score_mall_order,
  get_score_mall_order_list
} from '@/api/points'
import { checkLogin, copyText } from '@/utils/common'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { usePointsOrdersStore } from '@/stores/pointsOrders'

const route = useRoute()
const router = useRouter()
const ordersStore = usePointsOrdersStore()
const scrollRef = ref<HTMLElement | null>(null)
const keyword = ref('')
const loading = ref(false)
const silentLoading = ref(false)
const noMore = ref(false)
const page = ref(1)
const pageSize = 10
const list = ref<any[]>([])

const statusFilter = computed(() => String(route.query.status || ''))

const tabTitle = computed(() => {
  const m: Record<string, string> = {
    '': '全部订单',
    unpaid: '待支付',
    pending: '待发货',
    shipped: '待收货',
    completed: '已完成',
    cancelled: '已取消'
  }
  return m[statusFilter.value] ?? '全部订单'
})

const breadcrumbItems = computed(() => [
  { label: '积分商城', path: '/points/shop' },
  { label: tabTitle.value, path: '' }
])

const normalizeImg = (u?: string) => _normalizeImg(u || '')

/** 与 App 列表一致：接口可能返回 id 或 order_id */
function resolveOrderId(row: any): string {
  const v = row?.id ?? row?.order_id
  if (v == null || v === '') return ''
  return String(v).trim()
}

const filteredList = computed(() => {
  const q = keyword.value.trim().toLowerCase()
  if (!q) return list.value
  return list.value.filter(
    row =>
      String(row.goods_name || '')
        .toLowerCase()
        .includes(q) ||
      String(row.order_no || '')
        .toLowerCase()
        .includes(q)
  )
})

function statusText(s: string) {
  const map: Record<string, string> = {
    unpaid: '待支付',
    pending: '待发货',
    shipped: '待收货',
    completed: '已完成',
    cancelled: '已取消',
    refunding: '退款中'
  }
  return map[s] || s || ''
}

function statusTextClass(s: string) {
  switch (s) {
    case 'unpaid':
      return 'text-[#FF841E]'
    case 'pending':
      return 'text-[#59A3FF]'
    case 'shipped':
      return 'text-[#FF9800]'
    case 'completed':
      return 'text-[#333]'
    case 'cancelled':
      return 'text-[#969799]'
    default:
      return 'text-[#333]'
  }
}

function expireHint(row: any): string {
  const ts = row.pay_end_time ?? row.order_pay_end_time ?? row.pay_expire_time
  if (!ts) return ''
  const end = typeof ts === 'number' ? ts * (ts < 1e12 ? 1000 : 1) : new Date(String(ts).replace(/-/g, '/')).getTime()
  if (!Number.isFinite(end)) return ''
  const left = end - Date.now()
  if (left <= 0) return ''
  const h = Math.floor(left / 3600000)
  const m = Math.floor((left % 3600000) / 60000)
  return `${h}时${m}分后订单将关闭`
}

async function fetchPage(reset: boolean, opts?: { silent?: boolean }) {
  if (!checkLogin()) return
  const silent = Boolean(opts?.silent)
  if (silent) silentLoading.value = true
  else loading.value = true
  try {
    const data = await get_score_mall_order_list({
      page: page.value,
      limit: pageSize,
      order_status: statusFilter.value || undefined
    })
    const chunk = Array.isArray(data?.list) ? data.list : []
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
  fetchPage(true)
}

function loadMore() {
  if (loading.value || silentLoading.value || noMore.value) return
  page.value += 1
  fetchPage(false)
}

watch(statusFilter, () => {
  reload()
  scrollRef.value?.scrollTo({ top: 0 })
})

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

/** 从详情等页返回时静默对齐列表（与 App onShow 拉列表一致） */
const firstListActivate = ref(true)
onActivated(() => {
  if (firstListActivate.value) {
    firstListActivate.value = false
    return
  }
  scheduleSilentListReload()
})

function goDetail(row: any) {
  const id = resolveOrderId(row)
  if (!id) {
    ElMessage.warning('订单信息异常')
    return
  }
  router.push({ name: 'points-order-detail', params: { orderId: id } }).catch(() => { })
}

function goGoods(row: any) {
  if (row.goods_id) router.push({ name: 'points-shop-detail', params: { id: String(row.goods_id) } }).catch(() => { })
}

function goPay(row: any) {
  const id = resolveOrderId(row)
  if (!id) return
  router.push({ name: 'points-order-confirm', query: { order_id: id } }).catch(() => { })
}

function copyNo(text: string) {
  copyText(text)
}

const refundVisible = ref(false)
const refundReason = ref('')
const refundLoading = ref(false)
const refundTarget = ref<any>(null)

function openRefund(row: any) {
  refundTarget.value = row
  refundReason.value = ''
  refundVisible.value = true
}

async function submitRefund() {
  if (!refundReason.value.trim()) {
    ElMessage.warning('请输入退款原因')
    return
  }
  refundLoading.value = true
  try {
    await apply_score_mall_refund({
      order_id: resolveOrderId(refundTarget.value),
      reason: refundReason.value.trim()
    })
    ElMessage.success('申请成功')
    refundVisible.value = false
    ordersStore.touchList()
  } finally {
    refundLoading.value = false
  }
}

async function openCancel(row: any) {
  try {
    await ElMessageBox.confirm('确定要取消该订单吗？', '提示', { type: 'warning' })
    await cancel_score_mall_order({ order_id: resolveOrderId(row) })
    ElMessage.success('取消成功')
    ordersStore.touchList()
  } catch {
    /* cancel */
  }
}

async function openDelete(row: any) {
  try {
    await ElMessageBox.confirm('确定要删除该订单吗？', '提示', { type: 'warning' })
    await delete_score_mall_order({ order_id: resolveOrderId(row) })
    ElMessage.success('删除成功')
    ordersStore.touchList()
  } catch {
    /* cancel */
  }
}

async function openConfirmReceive(row: any) {
  try {
    await ElMessageBox.confirm('确认已收到商品吗？', '提示', { type: 'warning' })
    await confirm_score_mall_receive({ order_id: resolveOrderId(row) })
    ElMessage.success('确认收货成功')
    ordersStore.touchList()
  } catch {
    /* cancel */
  }
}

onMounted(() => reload())
</script>
