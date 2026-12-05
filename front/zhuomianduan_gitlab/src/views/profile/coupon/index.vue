<template>
  <div class="h-full w-full overflow-hidden rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6">
    <div
      class="flex h-full min-h-0 flex-col overflow-hidden rounded-[20px] border border-solid border-[#ECF4FF] bg-[#F4F9FF] p-6">
      <div class="mb-5 flex shrink-0 items-center justify-between gap-4">
        <h1 class="text-[20px] font-bold text-[#333]">优惠券</h1>
        <el-button type="primary" class="!h-9 !min-w-[88px] !rounded-[10px] !border-0"
          :style="{ background: '#59A3FF' }" @click="exchangeOpen = true">
          兑换
        </el-button>
      </div>

      <div class="mb-5 flex flex-wrap gap-2">
        <button v-for="tab in tabItems" :key="tab.key" type="button"
          class="h-12 min-w-[100px] rounded-full border-none px-3 text-[18px] font-medium transition cursor-pointer"
          :class="activeTab === tab.key ? ' bg-[#59A3FF] text-white shadow-sm' : ' bg-white text-[#969799] '"
          @click="activeTab = tab.key">
          {{ tab.label }} {{ tab.count }}
        </button>
      </div>

      <div v-loading="loading" class="min-h-0 flex-1 overflow-y-auto pr-1">
        <div v-if="displayList.length"
          class="grid grid-cols-1 gap-4 xl:grid-cols-2 2xl:grid-cols-3 4xl:grid-cols-4 5xl:grid-cols-5">
          <article v-for="(item, idx) in displayList" :key="`${idx}-${item.id ?? item.coupon_code ?? idx}`"
            class="pw-coupon-ticket relative flex min-h-[118px] overflow-hidden rounded-[14px] bg-white shadow-[0_6px_18px_rgba(16,24,40,0.08)]"
            :class="itemUi(item).muted ? 'opacity-75' : ''">
            <!-- 左侧面值 -->
            <div
              class="relative flex w-[132px] shrink-0 flex-col items-center justify-center bg-gradient-to-b from-[#59A3FF] to-[#92C3FF] px-3 py-4 text-white">
              <div class="flex items-end gap-0.5">
                <span class="text-[28px] font-bold leading-none">{{ formatAmount(item.deduct_amount) }}</span>
                <span class="pb-0.5 text-[14px] leading-none">{{ amountUnit }}</span>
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
              <div class="mt-2 flex items-end justify-between gap-2">
                <div class="text-[12px] text-[#969799]">{{ expireText(item) }}</div>
                <div v-if="itemUi(item).action === 'use'" class="shrink-0">
                  <el-button type="primary" size="small" class="!h-8 !min-w-[72px] !rounded-[8px] !border-0 !px-3"
                    :style="{ background: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }" @click="goUse">
                    去使用
                  </el-button>
                </div>
                <div v-else-if="itemUi(item).action === 'used'"
                  class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full border-2 border-dashed border-[#C8C9CC] text-[11px] font-bold text-[#C8C9CC] -rotate-12">
                  已使用
                </div>
                <div v-else-if="itemUi(item).action === 'expired'"
                  class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full border-2 border-dashed border-[#C8C9CC] text-[11px] font-bold text-[#C8C9CC] -rotate-12">
                  已过期
                </div>
              </div>
            </div>
          </article>
        </div>
        <el-empty v-else description="暂无优惠券" class="py-16" />
      </div>
    </div>

    <el-dialog v-model="exchangeOpen" title="优惠券兑换码" width="420px" append-to-body destroy-on-close @closed="cdk = ''">
      <el-input v-model="cdk" maxlength="64" placeholder="请输入优惠券兑换码" clearable />
      <template #footer>
        <el-button @click="exchangeOpen = false">取消</el-button>
        <el-button type="primary" :loading="exchanging" @click="onExchangeConfirm">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'ProfileCoupon' })

import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { get_coupon_list, exchange_coupon } from '@/api/coupon'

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
  __st?: 'unused' | 'used' | 'expired'
}

const router = useRouter()

const loading = ref(false)
const exchanging = ref(false)
const exchangeOpen = ref(false)
const cdk = ref('')

/** 与 App 一致：unused / used / expired */
const unusedList = ref<CouponRow[]>([])
const usedList = ref<CouponRow[]>([])
const expiredList = ref<CouponRow[]>([])

type TabKey = 'all' | 'unused' | 'used' | 'expired'
const activeTab = ref<TabKey>('all')

const tabItems = computed(() => [
  { key: 'all' as const, label: '全部', count: totalCount.value },
  { key: 'unused' as const, label: '待使用', count: unusedList.value.length },
  { key: 'used' as const, label: '已使用', count: usedList.value.length },
  { key: 'expired' as const, label: '已过期', count: expiredList.value.length }
])

const totalCount = computed(() => unusedList.value.length + usedList.value.length + expiredList.value.length)

/** 设计稿为「元」；若后端返回钻石券可自行改为「钻石」 */
const amountUnit = '元'

const displayList = computed(() => {
  if (activeTab.value === 'unused') return unusedList.value
  if (activeTab.value === 'used') return usedList.value
  if (activeTab.value === 'expired') return expiredList.value
  return [
    ...unusedList.value.map(r => ({ ...r, __st: 'unused' as const }) satisfies CouponRow),
    ...usedList.value.map(r => ({ ...r, __st: 'used' as const }) satisfies CouponRow),
    ...expiredList.value.map(r => ({ ...r, __st: 'expired' as const }) satisfies CouponRow)
  ]
})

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
  const d = new Date(t * 1000)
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

function resolveStatus(row: CouponRow): 'unused' | 'used' | 'expired' {
  if (row.__st) return row.__st
  if (activeTab.value === 'unused') return 'unused'
  if (activeTab.value === 'used') return 'used'
  if (activeTab.value === 'expired') return 'expired'
  return 'unused'
}

function itemUi(row: CouponRow) {
  const st = resolveStatus(row)
  if (st === 'used') return { action: 'used' as const, muted: true }
  if (st === 'expired') return { action: 'expired' as const, muted: true }
  return { action: 'use' as const, muted: false }
}

async function fetchOne(status: 'unused' | 'used' | 'expired') {
  const raw: any = await get_coupon_list({ status })
  const list = Array.isArray(raw?.list) ? raw.list : []
  return list as CouponRow[]
}

async function loadAll() {
  loading.value = true
  try {
    const [u, s, e] = await Promise.all([fetchOne('unused'), fetchOne('used'), fetchOne('expired')])
    unusedList.value = u
    usedList.value = s
    expiredList.value = e
  } finally {
    loading.value = false
  }
}

function goUse() {
  router.push('/home/companion')
}

async function onExchangeConfirm() {
  const code = cdk.value.trim()
  if (!code) {
    ElMessage.warning('请输入兑换码')
    return
  }
  exchanging.value = true
  try {
    await exchange_coupon({ cdk: code })
    ElMessage.success('兑换成功')
    exchangeOpen.value = false
    cdk.value = ''
    await loadAll()
  } finally {
    exchanging.value = false
  }
}

onMounted(() => {
  loadAll()
})
</script>

<style scoped lang="scss">
.pw-coupon-notch-bg {
  background-color: #f4f9ff;
}
</style>
