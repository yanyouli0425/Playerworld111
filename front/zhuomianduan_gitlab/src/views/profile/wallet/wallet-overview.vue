<template>
  <div class="h-full w-full overflow-hidden rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6">
    <div class="flex h-full min-h-0 flex-col rounded-[20px] bg-[#F4F9FF] p-6">
      <div class="flex min-h-0 flex-1 flex-col overflow-hidden w-[900px] lg:w-full xl:w-[840px]">
        <div class="shrink-0">
          <div class="grid grid-cols-3 gap-4">
            <div
              class="relative min-h-[168px] overflow-hidden rounded-[24px] bg-[#FAFCFF] px-5 py-7 shadow-sm"
              :class="
                variant === 'diamond'
                  ? 'border-2 border-solid border-[#00FF7B] ring-1 ring-[#52C41A]/25'
                  : 'border border-[#C9E5FF]'
              "
              :style="{ backgroundImage: `url(${diamondBg})`, backgroundSize: 'cover', backgroundPosition: 'right' }">
              <div class="relative z-[1] flex h-full flex-col justify-between gap-4 pr-[72px]">
                <div class="text-[20px] font-bold leading-none text-[#fff]">{{ diamondAmount }}</div>
                <div class="text-[16px] font-semibold text-[#fff]">我的钻石</div>
                <el-button
                  type="primary"
                  native-type="button"
                  class="!h-[36px] w-fit !rounded-full !border-0 !bg-[#ffffff] !px-5 !text-[#59A3FF]"
                  @click="openRecharge">
                  充值
                </el-button>
              </div>
            </div>

            <div
              class="relative min-h-[168px] overflow-hidden rounded-[24px] bg-[#FAFCFF] px-5 py-7 shadow-sm"
              :class="
                variant === 'points'
                  ? 'border-2 border-solid border-[#00FF7B] ring-1 ring-[#52C41A]/25'
                  : 'border border-[#C9E5FF]'
              "
              :style="{ backgroundImage: `url(${pointsBg})`, backgroundSize: 'cover', backgroundPosition: 'right' }">
              <div class="relative z-[1] flex h-full flex-col justify-between gap-4 pr-[72px]">
                <div class="text-[20px] font-bold leading-none text-[#fff]">{{ pointsAmount }}</div>
                <div class="text-[16px] font-semibold text-[#fff]">我的积分</div>
                <el-button
                  native-type="button"
                  plain
                  class="!h-[36px] w-fit !rounded-full !border-0 !bg-[#ffffff] !px-5 !text-[#59A3FF]"
                  @click="goPointsShop">
                  兑换
                </el-button>
              </div>
            </div>

            <div
              class="relative min-h-[168px] overflow-hidden rounded-[24px] bg-[#FAFCFF] px-5 py-7 shadow-sm"
              :class="
                variant === 'earnings'
                  ? 'border-2 border-solid border-[#00FF7B] ring-1 ring-[#52C41A]/25'
                  : 'border border-[#C9E5FF]'
              "
              :style="{ backgroundImage: `url(${earningsBg})`, backgroundSize: 'cover', backgroundPosition: 'right' }">
              <div class="relative z-[1] flex h-full flex-col justify-between gap-4 pr-[72px]">
                <div class="text-[20px] font-bold leading-none text-[#fff]">{{ incomeAmount }}</div>
                <div class="text-[16px] font-semibold text-[#fff]">我的收益</div>
                <el-button
                  native-type="button"
                  plain
                  class="!h-[36px] w-fit !rounded-full !border-0 !bg-[#ffffff] !px-5 !text-[#59A3FF]"
                  @click="openIncomeWithdraw">
                  提现
                </el-button>
              </div>
            </div>
          </div>

          <div v-if="variant === 'earnings'" class="pt-5">
            <div class="mb-4 text-[16px] font-semibold text-[#333]">功能服务</div>
            <div class="flex items-center gap-3">
              <button
                type="button"
                class="flex cursor-pointer items-center gap-3 rounded-[12px] border-0 bg-[#FAFCFF] px-4 py-3 text-left transition hover:border-[#59A3FF]/40 hover:bg-[#F8FBFF]"
                @click="openPaymentAccounts">
                <img src="@/assets/profile/account.png" alt="" class="size-6" />
                <span class="text-[14px] font-medium text-[#333]">收款账户</span>
              </button>
              <button
                type="button"
                class="flex cursor-pointer items-center gap-3 rounded-[12px] border-0 bg-[#FAFCFF] px-4 py-3 text-left transition hover:border-[#59A3FF]/40 hover:bg-[#F8FBFF]"
                @click="openTradePassword">
                <img src="@/assets/profile/password.png" alt="" class="size-6" />
                <span class="text-[14px] font-medium text-[#333]">交易密码</span>
              </button>
            </div>
          </div>

          <div class="mb-5 flex flex-wrap items-center gap-2 mt-5">
            <span class="text-[16px] font-semibold text-[#333]">{{ logSectionTitle }}</span>
            <button
              type="button"
              class="inline-flex size-8 cursor-pointer items-center justify-center rounded-full border-0 bg-[#FAFCFF] text-[#59A3FF] transition hover:bg-[#EFF6FF]"
              :disabled="refreshing"
              aria-label="刷新"
              @click="refreshSection">
              <el-icon class="text-[18px]" :class="{ 'animate-spin': refreshing }">
                <Refresh />
              </el-icon>
            </button>
          </div>

          <div v-if="variant === 'earnings'" class="mb-5 flex flex-wrap gap-5">
            <button
              v-for="tab in logTabs"
              :key="tab.value"
              type="button"
              class="cursor-pointer rounded-full border-0 px-5 py-2 text-[13px] font-medium transition"
              :class="
                activeLogTab === tab.value
                  ? 'bg-[#59A3FF] text-white shadow-sm'
                  : 'bg-[#FAFCFF] text-[#59A3FF] hover:border-[#59A3FF]/50'
              "
              @click="onLogTabClick(tab.value)">
              {{ tab.label }}
            </button>
          </div>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto pr-1" @scroll.passive="onScroll">
          <div class="flex flex-col gap-3">
            <div
              v-for="(item, idx) in logList"
              :key="idx"
              class="flex items-start justify-between gap-4 rounded-[12px] border border-solid border-[#ECF4FF] bg-[#FAFCFF] px-4 py-3">
              <div class="min-w-0 flex-1">
                <div class="text-[15px] font-medium text-[#333]">{{ rowTitle(item) }}</div>
                <div class="mt-1 flex flex-wrap gap-x-3 text-[13px] text-[#969799]">
                  <span>{{ formatLogTime(item.create_time) }}</span>
                  <span>{{ rowBalance(item) }}</span>
                </div>
              </div>
              <div class="shrink-0 text-[16px] font-semibold" :class="rowAmountClass(item)">
                {{ rowAmountText(item) }}
              </div>
            </div>
          </div>

          <div v-if="!loading && !logList.length" class="py-10 text-center text-[14px] text-[#969799]">
            {{ emptyHint }}
          </div>

          <div v-if="loading && logList.length" class="py-4 text-center text-[13px] text-[#969799]">加载中...</div>
          <div v-if="!hasMore && logList.length && !loading" class="pb-4 text-center text-[12px] text-[#969799]">
            没有更多了
          </div>
        </div>
      </div>
    </div>

    <custom-diamond-recharge ref="rechargeRef" class="!hidden" />
    <trade-password-set-dialog v-model="tradePwdVisible" />

    <withdraw-apply-dialog
      ref="withdrawRef"
      mode="income"
      :available-balance="incomeAmount"
      balance-label="可提现金额"
      :target-type="withdrawTargetType"
      :target-id="withdrawTargetId"
      require-agree
      @success="onWithdrawSuccess" />

    <payment-account-manage-dialog ref="accountManageRef" />
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'ProfileWalletOverview' })

import { Refresh } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import CustomDiamondRecharge from '@/components/custom-diamond-recharge/custom-diamond-recharge.vue'
import TradePasswordSetDialog from '@/components/trade-password-set-dialog/trade-password-set-dialog.vue'
import WithdrawApplyDialog from '@/components/withdraw/WithdrawApplyDialog.vue'
import PaymentAccountManageDialog from '@/components/withdraw/PaymentAccountManageDialog.vue'
import { useSessionRefresh } from '@/composables/useSessionRefresh'
import {
  get_diamond_log_list,
  get_income_log_list,
  get_income_stats,
  get_score_log_list,
  type IncomeStats
} from '@/api/income'
import { useUserStore } from '@/stores/user'
import { checkLogin } from '@/utils/common'
import diamondBg from '@/assets/profile/diamond_bg.png'
import pointsBg from '@/assets/profile/points_bg.png'
import earningsBg from '@/assets/profile/earnings_bg.png'

type WalletVariant = 'earnings' | 'diamond' | 'points'

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()

const rechargeRef = ref<InstanceType<typeof CustomDiamondRecharge> | null>(null)
const withdrawRef = ref<InstanceType<typeof WithdrawApplyDialog> | null>(null)
const accountManageRef = ref<InstanceType<typeof PaymentAccountManageDialog> | null>(null)
const tradePwdVisible = ref(false)
const hasTradePassword = computed(() => Number(userStore.userinfo?.has_trade_password) === 1)

/** 与 App withdraw.vue：target_type 为角色，target_id 为用户 id */
const withdrawTargetType = computed(() => (Number(userStore.userinfo?.is_accompany) === 1 ? 'accompany' : 'user'))
const withdrawTargetId = computed(() => userStore.userinfo?.id ?? '')

const variant = computed<WalletVariant>(() => {
  const v = route.meta.walletVariant as WalletVariant | undefined
  return v === 'diamond' || v === 'points' ? v : 'earnings'
})

const stats = ref<IncomeStats>({})
const logList = ref<Record<string, unknown>[]>([])
const activeLogTab = ref<'all' | 'income' | 'withdraw'>('all')
const page = ref(1)
const limit = 20
const hasMore = ref(false)
const loading = ref(false)
const refreshing = ref(false)

const logTabs = [
  { label: '全部记录', value: 'all' as const },
  { label: '收入记录', value: 'income' as const },
  { label: '提现记录', value: 'withdraw' as const }
]

const logSectionTitle = computed(() => (variant.value === 'earnings' ? '收益记录' : '交易记录'))

const emptyHint = computed(() => {
  if (variant.value === 'diamond') return '暂无交易记录'
  if (variant.value === 'points') return '暂无积分记录'
  return '暂无收益记录'
})

const diamondAmount = computed(() => String(userStore.userinfo?.money ?? '0'))
const pointsAmount = computed(() => String(userStore.userinfo?.score ?? '0'))
const incomeAmount = computed(() => String(stats.value?.income_amount ?? '0'))

function formatLogTime(t: unknown): string {
  if (t == null || t === '') return ''
  const n = Number(t)
  if (!Number.isFinite(n)) return String(t)
  const ms = n > 1e12 ? n : n * 1000
  const d = new Date(ms)
  if (Number.isNaN(d.getTime())) return String(t)
  const pad = (x: number) => String(x).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`
}

function num(v: unknown): number {
  const n = Number(v)
  return Number.isFinite(n) ? n : NaN
}

function rowTitle(item: Record<string, unknown>) {
  const memo = item.memo != null ? String(item.memo) : ''
  if (memo) return memo
  if (variant.value === 'diamond') return '交易'
  if (variant.value === 'points') return '积分变动'
  const typ = String(item.type ?? '')
  return typ === 'withdraw' ? '提现' : '收入'
}

function rowBalance(item: Record<string, unknown>) {
  if (variant.value === 'points') return `积分：${item.after ?? ''}`
  const unit = variant.value === 'diamond' ? '钻石' : '余额'
  return `${unit}：${item.before ?? ''}`
}

function rowAmountText(item: Record<string, unknown>) {
  let v: unknown = item.amount
  if (variant.value === 'diamond') v = item.money
  if (variant.value === 'points') v = item.score
  const n = num(v)
  if (!Number.isFinite(n)) return String(v ?? '')
  const prefix = n > 0 ? '+' : ''
  return `${prefix}${n}`
}

function rowAmountClass(item: Record<string, unknown>) {
  let v: unknown = item.amount
  if (variant.value === 'diamond') v = item.money
  if (variant.value === 'points') v = item.score
  const n = num(v)
  if (!Number.isFinite(n)) return 'text-[#333]'
  return n > 0 ? 'text-[#59A3FF]' : 'text-[#333]'
}

function logTypeParam() {
  if (activeLogTab.value === 'all') return ''
  return activeLogTab.value
}

async function loadStats() {
  try {
    stats.value = (await get_income_stats()) || {}
  } catch {
    stats.value = {}
  }
}

async function fetchListPage(p: number) {
  if (variant.value === 'earnings') {
    const type = logTypeParam()
    return get_income_log_list({
      page: p,
      limit,
      ...(type ? { type } : {})
    })
  }
  if (variant.value === 'diamond') {
    return get_diamond_log_list({ page: p, limit })
  }
  return get_score_log_list({ page: p, limit })
}

async function loadLogs(append: boolean) {
  if (loading.value) return
  loading.value = true
  try {
    const p = append ? page.value : 1
    const data = await fetchListPage(p)
    const list = Array.isArray(data?.list) ? data.list : []
    const rows = list.map(x => (x && typeof x === 'object' ? (x as Record<string, unknown>) : {}))
    if (append) logList.value.push(...rows)
    else logList.value = rows
    hasMore.value = list.length >= limit
    page.value = hasMore.value ? p + 1 : p
  } catch {
    if (!append) logList.value = []
    hasMore.value = false
  } finally {
    loading.value = false
  }
}

function reloadLogs() {
  page.value = 1
  hasMore.value = false
  return loadLogs(false)
}

function loadMore() {
  if (!hasMore.value || loading.value) return
  void loadLogs(true)
}

function onScroll(ev: Event) {
  const el = ev.target as HTMLElement
  if (!hasMore.value || loading.value) return
  const threshold = 100
  if (el.scrollHeight - el.scrollTop - el.clientHeight < threshold) loadMore()
}

async function refreshWalletData() {
  if (variant.value === 'earnings') await loadStats()
  await reloadLogs()
}

async function refreshSection() {
  if (refreshing.value) return
  refreshing.value = true
  try {
    await userStore.refreshSession(true)
    await refreshWalletData()
  } finally {
    refreshing.value = false
  }
}

async function initWalletPage() {
  if (!checkLogin()) return
  if (variant.value === 'earnings') activeLogTab.value = 'all'
  await userStore.refreshSession(true)
  await refreshWalletData()
}

useSessionRefresh(refreshWalletData)

function onLogTabClick(v: 'all' | 'income' | 'withdraw') {
  activeLogTab.value = v
  void reloadLogs()
}

watch(
  variant,
  () => {
    void initWalletPage()
  },
  { immediate: true }
)

function openRecharge() {
  rechargeRef.value?.open?.()
}

function goPointsShop() {
  router.push('/points/shop').catch(() => {})
}

async function ensureTradePassword(): Promise<boolean> {
  await userStore.refreshSession(true)
  if (hasTradePassword.value) return true
  try {
    await ElMessageBox.confirm('您还没有设置交易密码，是否前往设置？', '温馨提示', {
      confirmButtonText: '去设置',
      cancelButtonText: '取消',
      type: 'info'
    })
    tradePwdVisible.value = true
  } catch {
    /* cancel */
  }
  return false
}

async function openIncomeWithdraw() {
  if (!checkLogin()) return
  if (variant.value !== 'earnings') return
  const bal = parseFloat(String(stats.value?.income_amount ?? 0))
  if (!Number.isFinite(bal) || bal <= 0) {
    ElMessage.warning('暂无可提现金额')
    return
  }
  if (!(await ensureTradePassword())) return
  await loadStats()
  withdrawRef.value?.open?.()
}

function onWithdrawSuccess() {
  void refreshSection()
}

function openPaymentAccounts() {
  if (!checkLogin()) return
  accountManageRef.value?.open?.()
}

async function openTradePassword() {
  if (!checkLogin()) return
  await userStore.refreshSession(true)
  if (!hasTradePassword.value) {
    try {
      await ElMessageBox.confirm('您还没有设置交易密码，是否前往设置？', '温馨提示', {
        confirmButtonText: '去设置',
        cancelButtonText: '取消',
        type: 'info'
      })
    } catch {
      return
    }
  }
  tradePwdVisible.value = true
}
</script>
