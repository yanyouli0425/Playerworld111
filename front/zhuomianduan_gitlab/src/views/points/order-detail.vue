<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 min-h-0 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div v-if="loading" class="flex flex-1 items-center justify-center text-[14px] text-[#969799]">加载中...</div>

      <div v-else class="min-h-0 flex-1 pr-1 flex-col">
        <div class="flex-1 min-h-0 overflow-y-auto">
          <div class="flex flex-col gap-4 pb-6">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
              <div class="rounded-[16px] border border-solid border-[#ECF4FF] bg-white p-5 flex gap-4 items-start">
                <div class="flex items-center gap-2">
                  <img class="size-7 shrink-0 object-contain" :src="statusIcon" alt="" />
                  <div class="text-[16px] font-semibold text-[#59A3FF]">{{ statusText(order.order_status) }}</div>
                </div>
              </div>
              <div class="rounded-[16px] border border-solid border-[#ECF4FF] bg-white p-5">
                <div class="text-[16px] font-semibold text-[#333]">收货地址</div>
                <div class="mt-3 text-[16px] text-[#333]">
                  <span class="font-medium">{{ order.receiver_name }}</span>
                  <span class="ml-3">{{ order.receiver_mobile }}</span>
                </div>
                <div class="mt-2 text-[14px] leading-6 text-[#666]">{{ fullAddress }}</div>
              </div>
            </div>

            <div class="rounded-[16px] border border-solid border-[#ECF4FF] bg-white p-5">
              <div class="text-[15px] font-semibold text-[#333]">商品信息</div>
              <div class="mt-4 flex gap-4 cursor-pointer" @click="goGoods">
                <img
                  class="size-[140px] shrink-0 rounded-[12px] object-cover bg-[#EFF6FF]"
                  :src="normalizeImg(order.goods_image)"
                  alt="" />
                <div class="min-w-0 flex-1">
                  <div class="text-[18px] font-bold leading-snug text-[#333]">{{ order.goods_name }}</div>
                  <div class="mt-2 text-[16px] text-[#969799]">{{ order.spec_info }}</div>
                  <div class="mt-3 flex items-center justify-between">
                    <span class="text-[16px] font-semibold text-[#333]">{{ order.price }}积分</span>
                    <span class="text-[14px] text-[#969799]">x{{ order.quantity ?? 1 }}</span>
                  </div>
                </div>
              </div>
              <div class="mt-4 border-t border-[#F5F5F5] pt-3 text-[16px] text-[#333]">
                共{{ order.quantity ?? 1 }}件商品 合计：{{ goodsScoreSum }}积分
              </div>
            </div>

            <div
              class="rounded-[16px] border border-solid border-[#ECF4FF] bg-white px-5 py-4 flex flex-wrap justify-between gap-2 text-[14px]">
              <span class="text-[#666]">备注</span>
              <span class="text-right text-[#333]">{{ order.remark || '--' }}</span>
            </div>

            <div class="rounded-[16px] border border-solid border-[#ECF4FF] bg-white p-5 space-y-3 text-[14px]">
              <div class="flex justify-between">
                <span class="text-[#666]">商品价格</span>
                <span>{{ goodsScoreSum }}积分</span>
              </div>
              <div class="flex justify-between">
                <span class="text-[#666]">运费</span>
                <span>¥ {{ freightFmt }}</span>
              </div>
              <div class="flex justify-between border-t border-[#F5F5F5] pt-3">
                <span class="font-medium text-[#333]">合计</span>
                <span class="font-semibold text-[#FF4D4F]">{{ order.total_score }}积分 + ¥ {{ freightFmt }}</span>
              </div>
            </div>

            <div class="rounded-[16px] border border-solid border-[#ECF4FF] bg-white p-5 space-y-3 text-[14px]">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-[#666]">订单编号</span>
                <span class="flex items-center gap-2">
                  <span class="text-[#333]">{{ order.order_no }}</span>
                  <button
                    type="button"
                    class="cursor-pointer border-0 bg-transparent p-0 text-[#59A3FF]"
                    @click="copyNo(order.order_no)">
                    复制
                  </button>
                </span>
              </div>
              <div class="flex justify-between">
                <span class="text-[#666]">创建时间</span>
                <span>{{ order.create_time || '—' }}</span>
              </div>
              <div v-if="order.pay_time" class="flex justify-between">
                <span class="text-[#666]">支付时间</span>
                <span>{{ order.pay_time }}</span>
              </div>
              <div v-if="order.ship_time || order.send_time" class="flex justify-between">
                <span class="text-[#666]">发货时间</span>
                <span>{{ order.ship_time || order.send_time }}</span>
              </div>
              <div v-if="order.receive_time || order.confirm_time" class="flex justify-between">
                <span class="text-[#666]">收货时间</span>
                <span>{{ order.receive_time || order.confirm_time }}</span>
              </div>
            </div>

            <div
              v-if="order.express_no && order.express_company_name"
              class="rounded-[16px] border border-solid border-[#ECF4FF] bg-white p-5 space-y-3 text-[14px]">
              <div class="font-medium text-[#333]">{{ order.express_company_name }}</div>
              <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-[#666]">快递单号</span>
                <span class="flex items-center gap-2">
                  {{ order.express_no }}
                  <button
                    type="button"
                    class="cursor-pointer border-0 bg-transparent p-0 text-[#59A3FF]"
                    @click="copyNo(order.express_no)">
                    复制
                  </button>
                </span>
              </div>
            </div>
          </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <div class="flex justify-end gap-2 pt-2">
            <template v-if="order.order_status === 'unpaid'">
              <el-button class="!rounded-[10px] !w-[140px] !h-[44px]" @click="openCancel">取消订单</el-button>
              <el-button
                type="primary"
                class="!rounded-[10px] !border-0"
                :style="{ backgroundColor: '#59A3FF' }"
                @click="goPay">
                立即支付
              </el-button>
            </template>
            <template v-else-if="order.order_status === 'pending'">
              <el-button class="!rounded-[10px] !w-[140px] !h-[44px]" @click="openRefund">申请退款</el-button>
            </template>
            <template v-else-if="order.order_status === 'shipped'">
              <el-button
                type="primary"
                class="!rounded-[10px] !border-0 !w-[140px] !h-[44px]"
                :style="{ backgroundColor: '#59A3FF' }"
                @click="openConfirmReceive">
                确认收货
              </el-button>
            </template>
            <template v-else-if="order.order_status === 'completed' || order.order_status === 'cancelled'">
              <el-button class="!rounded-[10px] !w-[140px] !h-[44px]" @click="openDelete">删除订单</el-button>
            </template>
          </div>
        </div>
      </div>
    </div>

    <el-dialog v-model="refundVisible" title="申请退款" width="420px" destroy-on-close @close="refundReason = ''">
      <el-input
        v-model="refundReason"
        type="textarea"
        :rows="4"
        maxlength="100"
        show-word-limit
        placeholder="请输入退款原因" />
      <template #footer>
        <el-button @click="refundVisible = false">取消</el-button>
        <el-button type="primary" :loading="refundLoading" @click="submitRefund">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'PointsOrderDetail' })

import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import {
  apply_score_mall_refund,
  cancel_score_mall_order,
  confirm_score_mall_receive,
  delete_score_mall_order,
  get_score_mall_order_detail
} from '@/api/points'
import { checkLogin, copyText } from '@/utils/common'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { usePointsOrdersStore } from '@/stores/pointsOrders'

import iconUnpaid from '@/assets/common/pending-pay.png'
import iconPending from '@/assets/common/shipped.png'
import iconShipped from '@/assets/common/received.png'
import iconCompleted from '@/assets/common/completed.png'
import iconCancelled from '@/assets/common/canceled.png'

const route = useRoute()
const router = useRouter()
const ordersStore = usePointsOrdersStore()

const orderId = computed(() => String(route.params.orderId || ''))
const loading = ref(true)
const order = ref<Record<string, any>>({})

const normalizeImg = (u?: string) => _normalizeImg(u || '')

const freightFmt = computed(() => {
  const f = Number(order.value.freight ?? 0)
  return Number.isFinite(f) ? f.toFixed(2) : '0.00'
})

const goodsScoreSum = computed(() => {
  const p = Number(order.value.price ?? 0)
  const q = Number(order.value.quantity ?? 1)
  const t = p * q
  return Number.isFinite(t) ? t : 0
})

const fullAddress = computed(() => String(order.value.receiver_address || ''))

function statusText(s: string) {
  const map: Record<string, string> = {
    unpaid: '待支付',
    pending: '待发货',
    shipped: '待收货',
    completed: '已完成',
    cancelled: '已取消',
    refunding: '退款中'
  }
  return map[s] || ''
}

const statusIcon = computed(() => {
  switch (order.value.order_status) {
    case 'unpaid':
      return iconUnpaid
    case 'pending':
      return iconPending
    case 'shipped':
      return iconShipped
    case 'completed':
      return iconCompleted
    case 'cancelled':
      return iconCancelled
    default:
      return iconPending
  }
})

const statusSub = computed(() => {
  switch (order.value.order_status) {
    case 'unpaid':
      return expireHint(order.value) || '请尽快完成支付'
    case 'pending':
      return '订单将在2个工作日内进行发货'
    case 'shipped':
      return '商品已发货，请及时查收'
    case 'completed':
      return '订单已完成'
    case 'cancelled':
      return '订单已取消'
    default:
      return ''
  }
})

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

const listTabLabel = computed(() => {
  const m: Record<string, string> = {
    unpaid: '待支付',
    pending: '待发货',
    shipped: '待收货',
    completed: '已完成',
    cancelled: '已取消'
  }
  return m[order.value.order_status] || '全部订单'
})

const breadcrumbItems = computed(() => [
  { label: '积分商城', path: '/points/shop' },
  { label: '全部订单', path: '/points/orders' },
  { label: listTabLabel.value, path: '' }
])

async function load() {
  if (!checkLogin() || !orderId.value) return
  loading.value = true
  try {
    const raw: any = await get_score_mall_order_detail({ order_id: orderId.value })
    /** 与 App getScoreMallOrderDetail：data / info / 根对象 */
    const data = raw?.info ?? raw?.data ?? raw
    order.value = data && typeof data === 'object' ? data : {}
  } catch {
    order.value = {}
    ElMessage.error('加载订单失败')
  } finally {
    loading.value = false
  }
}

watch(orderId, () => load(), { immediate: true })

function goGoods() {
  if (order.value.goods_id) {
    router.push({ name: 'points-shop-detail', params: { id: String(order.value.goods_id) } }).catch(() => {})
  }
}

function goPay() {
  router.push({ name: 'points-order-confirm', query: { order_id: orderId.value } }).catch(() => {})
}

function copyNo(t?: string) {
  if (t) copyText(t)
}

async function openCancel() {
  try {
    await ElMessageBox.confirm('确定要取消该订单吗？', '提示', { type: 'warning' })
    await cancel_score_mall_order({ order_id: orderId.value })
    ElMessage.success('取消成功')
    ordersStore.touchList()
    await load()
  } catch {
    /* */
  }
}

async function openDelete() {
  try {
    await ElMessageBox.confirm('确定要删除该订单吗？', '提示', { type: 'warning' })
    await delete_score_mall_order({ order_id: orderId.value })
    ElMessage.success('删除成功')
    ordersStore.touchList()
    router.replace({ name: 'points-order-list' })
  } catch {
    /* */
  }
}

async function openConfirmReceive() {
  try {
    await ElMessageBox.confirm('确认已收到商品吗？', '提示', { type: 'warning' })
    await confirm_score_mall_receive({ order_id: orderId.value })
    ElMessage.success('确认收货成功')
    ordersStore.touchList()
    await load()
  } catch {
    /* */
  }
}

const refundVisible = ref(false)
const refundReason = ref('')
const refundLoading = ref(false)

function openRefund() {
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
    await apply_score_mall_refund({ order_id: orderId.value, reason: refundReason.value.trim() })
    ElMessage.success('申请成功')
    refundVisible.value = false
    ordersStore.touchList()
    await load()
  } finally {
    refundLoading.value = false
  }
}
</script>
