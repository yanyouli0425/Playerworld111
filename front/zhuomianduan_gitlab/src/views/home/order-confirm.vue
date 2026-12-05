<template>
  <div class="h-full w-full rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6 overflow-hidden">
    <div class="flex h-full min-h-0 w-full flex-col gap-4 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div class="grid min-h-0 flex-1 gap-4 grid-cols-[1fr_320px] xl:grid-cols-[1fr_420px]">
        <div class="min-h-0 overflow-y-auto rounded-[20px] border border-[#ECF4FF] bg-white p-6 shadow-sm">
          <div class="mb-4 flex items-center gap-2">
            <span class="text-[16px] font-semibold text-[#333]">陪玩信息（{{ players.length }}人）</span>
            <span v-if="players.length > 1" class="rounded-full bg-[#EFF6FF] px-2 py-0.5 text-[12px] text-[#59A3FF]">
              组队单
            </span>
          </div>
          <div v-for="(player, idx) in players" :key="player.game_card_id"
            class="flex gap-4 rounded-[14px] bg-[#F4F9FF] p-4" :class="{ 'mt-4': idx > 0 }">
            <el-avatar :size="72" :src="normalizeImg(player.avatar)" shape="square" />
            <div class="min-w-0 flex-1">
              <div class="flex items-center justify-between gap-3">
                <span class="truncate text-[16px] font-semibold text-[#333]">{{ player.nickname }}</span>
                <span class="shrink-0 text-[14px] text-[#333]">
                  {{ player.game_card_price }} × {{ duration }}{{ unitLabel }}
                </span>
              </div>

              <div v-if="playerRankTag(player)" class="mt-2 flex min-w-0 items-center gap-2">
                <div
                  class="h-6 max-w-full rounded-full border border-solid border-[#59A3FF] bg-white text-[#59A3FF] text-[12px] flex items-center overflow-hidden min-w-0">
                  <div class="bg-[#59A3FF] text-white h-full px-2 flex items-center justify-center shrink-0">
                    {{ playerRating(player) }}分
                  </div>
                  <div class="flex-1 px-2 truncate min-w-0">{{ playerRankTag(player) }}</div>
                </div>
              </div>

              <div class="mt-2 flex flex-wrap items-center gap-2">
                <div class="h-7 px-3 rounded-[10px] bg-white text-[#969799] text-[12px] flex items-center gap-1.5">
                  <img class="w-4 h-4" :src="genderIcon(Number(player.gender || 0))" alt="" />
                  {{ playerAgeText(player) }}
                </div>
                <div v-if="playerTypeText(player) || playerLevelText(player)"
                  class="h-7 px-3 rounded-[10px] bg-white text-[#59A3FF] text-[12px] flex items-center truncate max-w-full">
                  {{ playerTypeText(player) }} {{ playerLevelText(player) }}
                </div>
              </div>

              <div class="mt-2 flex items-center justify-between gap-3 text-[13px] text-[#969799]">
                <span class="flex min-w-0 items-center gap-1 truncate">
                  <img v-if="gameIconSrc(player)" :src="gameIconSrc(player)"
                    class="size-4 shrink-0 rounded object-cover" alt="" />
                  {{ player.game_name || gameName }}
                </span>
                <span class="shrink-0 font-semibold text-[#FF4D4F]">{{ lineTotal(player) }} 钻石</span>
              </div>
            </div>
          </div>

          <div class="mt-8 border-t border-[#F0F0F0] pt-6 space-y-5">
            <div>
              <div class="text-[14px] text-[#333] mb-2">游戏类型</div>
              <div class="h-9 max-w-[280px] rounded-[8px] bg-[#F5F5F5] px-4 flex items-center text-[14px] text-[#333]">
                {{ gameName || '—' }}
              </div>
            </div>
            <div>
              <div class="text-[14px] text-[#333] mb-2">{{ players.length > 1 ? '单价合计' : '服务单价' }}</div>
              <div class="text-[16px] font-semibold text-[#FF4D4F]">{{ totalUnitPrice }} 钻石 / {{ unitLabel }}</div>
            </div>
            <div>
              <div class="text-[14px] text-[#333] mb-2">服务时长</div>
              <custom-positive-integer-stepper v-model="duration" />
            </div>
            <div>
              <div class="text-[14px] text-[#333] mb-2">其他要求</div>
              <el-input v-model="remark" type="textarea" :rows="4" maxlength="200" show-word-limit
                placeholder="如果有其他要求请输入" />
            </div>
            <div class="flex items-center justify-between border-t border-[#F0F0F0] pt-4">
              <span class="text-[15px] text-[#333]">组队金额</span>
              <span class="text-[22px] font-bold text-[#FF4D4F]">{{ teamAmount }} 钻石</span>
            </div>
          </div>

          <custom-order-coupon-accordion class="mt-6" filled :order-amount="teamAmount" :selected-id="selectedCouponId"
            :selected-name="selectedCouponName" :selected-deduct="selectedDeduct" @select="selectCoupon" />

          <div class="mt-4 flex items-end justify-end border-t border-[#F0F0F0] pt-4">
            <span class="text-[15px] text-[#333]">合计</span>
            <span class="ml-3 text-[22px] font-bold text-[#FF4D4F]">{{ totalPay.toFixed(2) }} 钻石</span>
          </div>
        </div>

        <div class="rounded-[20px] border border-[#ECF4FF] bg-white p-6 shadow-sm">
          <div class="text-[16px] font-semibold text-[#333]">支付方式</div>
          <div class="mt-5 flex flex-col gap-4">
            <div v-for="pm in payMethods" :key="pm.value"
              class="flex cursor-pointer items-center justify-between rounded-[12px] px-2 py-2"
              @click="payType = pm.value">
              <div class="flex items-center gap-3">
                <img class="size-6 object-contain" :src="pm.icon" alt="" />
                <div>
                  <div class="text-[14px] font-medium text-[#333]">{{ pm.label }}</div>
                  <div v-if="pm.value === 'balance'" class="text-[12px] text-[#969799]">钻石：{{ userDiamond }}</div>
                </div>
              </div>
              <img :src="payType === pm.value ? radiusCheckedActiveIcon : radiusCheckedIcon" class="size-[18px]"
                alt="" />
            </div>
          </div>
          <el-button type="primary" class="!mt-6 !w-full !h-12 !rounded-[12px]" :loading="submitting"
            @click="handleSubmit">
            立即下单
          </el-button>
        </div>
      </div>
    </div>

    <PaymentPasswordDialog v-model="payPwdVisible" title="请输入交易密码" tips="请输入 6 位交易密码" :amount="totalPay"
      verify-on-confirm :loading="submitting" @confirm="onPaymentPasswordConfirm" />

    <recharge-qr-pay-dialog v-model="qrVisible" :qr-src="qrSrc" :order-no="qrOrderNo" :pay-type="qrPayType"
      :biz-type="qrBizType" @success="onQrPaySuccess" />
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'HomeOrderConfirm' })

import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import PaymentPasswordDialog from '@/components/payment-password-dialog/payment-password-dialog.vue'
import RechargeQrPayDialog from '@/components/recharge-qr-pay-dialog/recharge-qr-pay-dialog.vue'
import { pay_accompany_order, place_accompany_order } from '@/api/accompany'
import { close_withhold_order } from '@/api/withhold'
import { clearQuickOrderDispatchSession, loadQuickOrderConfirm } from '@/utils/quickOrderSession'
import { useUserStore } from '@/stores/user'
import { checkLogin } from '@/utils/common'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { promptRealnameAuth } from '@/utils/realnameGate'
import { buildPcPayPayload } from '@/utils/rechargePay'
import { filterPayMethods, resolveThirdPartyPayType } from '@/utils/payPlatformFilter'
import { resolveGameIconSrc } from '@/utils/gameDisplay'
import { useDesktopOrderPay } from '@/composables/useDesktopOrderPay'
import wechatIcon from '@/assets/common/wechat.png'
import aliIcon from '@/assets/common/ali.png'
import balanceIcon from '@/assets/common/diamond.png'
import radiusCheckedIcon from '@/assets/common/radius_checked.png'
import radiusCheckedActiveIcon from '@/assets/common/radius_checked_active.png'
import genderImg from '@/assets/common/gender.png'
import nanImg from '@/assets/common/nan.png'
import nvImg from '@/assets/common/nv.png'

type PlayerRow = {
  game_card_id: string | number
  nickname?: string
  avatar?: string
  game_card_price?: string | number
  price_unit?: string
  game_name?: string
  game_icon?: string
  rating?: string | number
  game_card_rank_tag?: string
  rank_tag?: string
  gender?: string | number
  age?: string | number
  game_card_type_name?: string
  type_name?: string
  game_card_level_name?: string
  level_name?: string
}

const router = useRouter()
const userStore = useUserStore()

const normalizeImg = (u?: string) => _normalizeImg(u || '')

const players = ref<PlayerRow[]>([])
const gameName = ref('')
const duration = ref(1)
const remark = ref('')
const withholdId = ref<string | number | null>(null)

const selectedCouponId = ref(0)
const selectedCouponName = ref('')
const selectedDeduct = ref(0)
const payType = ref('balance')
const submitting = ref(false)

const allPayMethods = [
  { label: '微信支付', value: 'wechat', icon: wechatIcon },
  { label: '支付宝', value: 'alipay', icon: aliIcon },
  { label: '钻石支付', value: 'balance', icon: balanceIcon }
]

const payMethods = computed(() => filterPayMethods(allPayMethods))

const breadcrumbItems = [
  { label: '首页', to: '/home/companion' },
  { label: '快速下单', to: '/home/order' },
  { label: '确认订单' }
]

const userDiamond = computed(() => String(userStore.userinfo?.money ?? '0'))

const unitLabel = computed(() => {
  const u = players.value[0]?.price_unit
  return u === 'game' ? '局' : '小时'
})

const totalUnitPrice = computed(() =>
  players.value.reduce((sum, p) => sum + Number(p.game_card_price || 0), 0)
)

const teamAmount = computed(() => totalUnitPrice.value * duration.value)

const totalPay = computed(() => {
  const t = teamAmount.value - selectedDeduct.value
  return t <= 0 ? 1 : t
})

const { qrVisible, qrSrc, qrOrderNo, qrPayType, qrBizType, processThirdPartyPay, onQrPaySuccess } =
  useDesktopOrderPay()
const payPwdVisible = ref(false)

function lineTotal(player: PlayerRow) {
  return (Number(player.game_card_price || 0) * duration.value).toFixed(2)
}

function genderIcon(gender: number) {
  if (gender === 1) return nanImg
  if (gender === 2) return nvImg
  return genderImg
}

function playerRankTag(player: PlayerRow) {
  return String(player.game_card_rank_tag ?? player.rank_tag ?? '').trim()
}

function playerRating(player: PlayerRow) {
  const v = Number(player.rating ?? 0)
  return v || '--'
}

function playerAgeText(player: PlayerRow) {
  const age = Number(player.age || 0)
  return age ? `${age}岁` : '未知'
}

function playerTypeText(player: PlayerRow) {
  const typeName = String(player.game_card_type_name ?? player.type_name ?? '')
  if (typeName.includes('技术')) return '技术陪'
  if (typeName.includes('娱乐')) return '娱乐陪'
  return typeName
}

function playerLevelText(player: PlayerRow) {
  return String(player.game_card_level_name ?? player.level_name ?? '').trim()
}

function gameIconSrc(player: PlayerRow) {
  return resolveGameIconSrc(player as Record<string, unknown>)
}

function selectCoupon(item: { id?: string | number; coupon_name?: string; deduct_amount?: string | number }) {
  selectedCouponId.value = Number(item.id) || 0
  selectedCouponName.value = String(item.coupon_name || '')
  selectedDeduct.value = Number(item.deduct_amount || 0)
}

function extractOrderId(res: Record<string, any> | null | undefined): string {
  if (!res || typeof res !== 'object') return ''
  return String(res.order_id ?? res.id ?? '').trim()
}

async function finishDispatchAfterPaid() {
  if (withholdId.value) {
    try {
      await close_withhold_order({ withhold_id: withholdId.value })
    } catch {
      /* 订单已创建时扣单可能已由服务端关闭 */
    }
  }
  clearQuickOrderDispatchSession()
}

async function afterPaySuccessNavigate(orderId: string) {
  await finishDispatchAfterPaid()
  await router.replace({
    name: 'home-order-payment-result',
    query: {
      status: 'success',
      orderId,
      amount: totalPay.value.toFixed(2),
      pay_type: payType.value
    }
  })
}

async function handleSubmit() {
  if (!checkLogin()) return
  if (!players.value.length) {
    ElMessage.warning('请选择陪玩')
    return
  }
  if (!(await promptRealnameAuth())) return

  if (payType.value === 'balance') {
    const balance = parseFloat(String(userStore.userinfo?.money ?? 0))
    if (balance < totalPay.value) {
      ElMessage.warning('钻石不足，请充值或选择其他支付方式')
      return
    }
    payPwdVisible.value = true
    return
  }

  await executeFlow('')
}

async function onPaymentPasswordConfirm(password: string) {
  await executeFlow(password)
}

async function executeFlow(password: string) {
  submitting.value = true
  try {
    const placeRes = (await place_accompany_order({
      game_card_ids: players.value.map(p => p.game_card_id),
      duration: duration.value,
      coupon_id: selectedCouponId.value || 0,
      customer_requirement: remark.value.trim()
    })) as Record<string, any>

    const orderId = extractOrderId(placeRes)
    if (!orderId) {
      ElMessage.error('下单失败')
      return
    }

    const payRes = (await pay_accompany_order({
      order_id: orderId,
      pay_type: payType.value,
      ...(password ? { password } : {}),
      ...(payType.value !== 'balance' ? buildPcPayPayload('#/home/order/result') : {})
    })) as Record<string, any>

    if (payType.value === 'balance') {
      await afterPaySuccessNavigate(orderId)
      return
    }

    const started = processThirdPartyPay(payRes, {
      bizType: 'team',
      payType: payType.value,
      orderId,
      onSuccess: () => afterPaySuccessNavigate(orderId)
    })
    if (!started) {
      await afterPaySuccessNavigate(orderId)
    }
  } catch (e: any) {
    await router.replace({
      name: 'home-order-payment-result',
      query: { status: 'fail', msg: e?.message || '支付失败' }
    })
  } finally {
    submitting.value = false
  }
}

watch(payType, v => {
  if (v === 'wechat' || v === 'alipay') {
    const resolved = resolveThirdPartyPayType(v)
    if (resolved !== v) payType.value = resolved
  }
})

onMounted(() => {
  if (!checkLogin()) {
    router.replace('/home/order')
    return
  }
  const data = loadQuickOrderConfirm()
  if (!data?.players?.length) {
    router.replace('/home/order')
    return
  }
  players.value = data.players as PlayerRow[]
  gameName.value = data.gameName || ''
  duration.value = Number(data.duration) > 0 ? Number(data.duration) : 1
  remark.value = data.remark || ''
  withholdId.value = data.withholdId ?? null
})
</script>
