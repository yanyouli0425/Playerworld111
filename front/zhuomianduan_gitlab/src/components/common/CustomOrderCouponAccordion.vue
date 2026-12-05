<template>
  <div class="mt-4 overflow-hidden rounded-[12px]" :class="filled ? 'border border-[#ECF4FF]' : ''">
    <div
      class="flex cursor-pointer items-center justify-between transition"
      :class="filled ? 'bg-[#FAFCFF] px-4 py-3 hover:bg-[#F4F9FF]' : 'py-1'"
      role="button"
      tabindex="0"
      @click="toggle">
      <span class="text-[14px] font-semibold text-[#333]">优惠券</span>
      <div class="flex items-center gap-2">
        <span :class="selectedName ? 'text-[#FF4D4F]' : 'text-[#969799]'">
          {{ selectedName || '请选择优惠券' }}
        </span>
        <span v-if="selectedName" class="font-semibold text-[#FF4D4F]">-{{ selectedDeduct }} 钻石</span>
        <span class="inline-block text-[#969799] transition-transform duration-200" :class="open ? 'rotate-90' : ''">
          ›
        </span>
      </div>
    </div>

    <div
      v-show="open"
      class="pw-order-coupon-panel border-t border-[#ECF4FF]"
      :class="filled ? 'pw-order-coupon-panel--filled bg-[#FAFCFF]/60 px-4 py-3' : 'pw-order-coupon-panel--plain pt-3'">
      <div v-if="loading" class="py-8 text-center text-[13px] text-[#969799]">加载中…</div>
      <div v-else-if="!list.length" class="py-8 text-center text-[14px] text-[#969799]">暂无可用优惠券</div>
      <div v-else class="grid max-h-[320px] grid-cols-1 gap-3 overflow-y-auto xl:grid-cols-1 2xl:grid-cols-2">
        <article
          v-for="item in list"
          :key="String(item.id)"
          class="pw-coupon-ticket relative flex min-h-[118px] cursor-pointer overflow-hidden rounded-[14px] bg-white shadow-[0_6px_18px_rgba(16,24,40,0.08)] transition"
          :class="selectedId === item.id ? 'ring-2 ring-[#59A3FF]' : ''"
          @click="onSelect(item)">
          <div
            class="relative flex w-[132px] shrink-0 flex-col items-center justify-center bg-gradient-to-b from-[#59A3FF] to-[#92C3FF] px-3 py-4 text-white">
            <div class="flex items-end gap-0.5">
              <span class="text-[28px] font-bold leading-none">{{ formatAmount(item.deduct_amount) }}</span>
              <span class="pb-0.5 text-[14px] leading-none">钻石</span>
            </div>
            <div class="mt-2 text-center text-[12px] leading-tight opacity-95">
              {{ conditionText(item) }}
            </div>
          </div>

          <div
            class="pw-coupon-notch-bg pointer-events-none absolute left-[124px] top-0 z-[1] h-4 w-4 -translate-y-1/2 rounded-full" />
          <div
            class="pw-coupon-notch-bg pointer-events-none absolute bottom-0 left-[124px] z-[1] h-4 w-4 translate-y-1/2 rounded-full" />

          <div
            class="relative z-0 flex min-w-0 flex-1 flex-col justify-between border-l border-dashed border-[#E8E8E8] px-4 py-3 pl-5">
            <div class="min-w-0">
              <div class="truncate text-[15px] font-bold text-[#333]">{{ item.coupon_name || '优惠券' }}</div>
              <div class="mt-1 line-clamp-2 text-[12px] text-[#969799]">
                {{ sublineText(item) }}
              </div>
            </div>
            <div class="mt-2 text-[12px] text-[#969799]">{{ expireText(item) }}</div>
          </div>
        </article>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'CustomOrderCouponAccordion' })

import { ref, watch } from 'vue'
import { get_available_order_coupons } from '@/api/accompany'
import { checkLogin } from '@/utils/common'

type CouponRow = {
  id?: string | number
  deduct_amount?: number | string
  condition_amount?: number | string
  type?: string
  coupon_name?: string
  coupon_code?: string
  expire_time?: number
  remark?: string
  desc?: string
  scope?: string
}

const props = withDefaults(
  defineProps<{
    orderAmount: number
    selectedId?: number
    selectedName?: string
    selectedDeduct?: number
    filled?: boolean
  }>(),
  {
    selectedId: 0,
    selectedName: '',
    selectedDeduct: 0,
    filled: false
  }
)

const emit = defineEmits<{
  select: [item: Record<string, any>]
}>()

const open = ref(false)
const loading = ref(false)
const list = ref<CouponRow[]>([])

function formatAmount(v: unknown) {
  const n = Number(v)
  return Number.isFinite(n) ? n : 0
}

function conditionText(row: CouponRow) {
  if (row.type === 'no_threshold') return '无门槛'
  const c = formatAmount(row.condition_amount)
  return c > 0 ? `满${c}可用` : '无门槛'
}

function expireText(row: CouponRow) {
  const t = Number(row.expire_time || 0)
  if (!t) return '永久有效'
  const ms = t < 1e12 ? t * 1000 : t
  const d = new Date(ms)
  if (!Number.isFinite(d.getTime())) return ''
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `有效期至${y}-${m}-${day}`
}

function sublineText(row: CouponRow) {
  const extra = row.scope || row.desc || row.remark
  if (extra) return String(extra)
  return `核销码：${row.coupon_code || '—'}`
}

async function loadCoupons() {
  if (!checkLogin()) return false
  loading.value = true
  try {
    const data: any = await get_available_order_coupons({ order_amount: props.orderAmount })
    list.value = Array.isArray(data?.list) ? data.list : []
  } catch {
    list.value = []
  } finally {
    loading.value = false
  }
  return true
}

async function toggle() {
  if (!open.value) {
    const ok = await loadCoupons()
    if (!ok) return
    open.value = true
    return
  }
  open.value = false
}

function onSelect(item: CouponRow) {
  emit('select', item)
}

watch(
  () => props.orderAmount,
  () => {
    if (open.value) void loadCoupons()
  }
)

defineExpose({ reload: loadCoupons })
</script>

<style scoped lang="scss">
.pw-order-coupon-panel--filled .pw-coupon-notch-bg {
  background-color: #f4f9ff;
}

.pw-order-coupon-panel--plain .pw-coupon-notch-bg {
  background-color: #fff;
}
</style>
