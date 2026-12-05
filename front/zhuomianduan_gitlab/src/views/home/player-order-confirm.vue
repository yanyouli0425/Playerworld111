<template>
  <div class="h-full w-full rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6 overflow-hidden">
    <div class="flex h-full min-h-0 w-full flex-col gap-4 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div class="grid min-h-0 flex-1 gap-4 grid-cols-[1fr_320px] xl:grid-cols-[1fr_420px]">
        <div class="min-h-0 overflow-y-auto rounded-[20px] border border-[#ECF4FF] bg-white p-6 shadow-sm">
          <div class="flex gap-5">
            <div class="h-[154px] w-[154px] shrink-0 overflow-hidden rounded-[14px] bg-[#EFF6FF]">
              <img class="h-full w-full object-cover" :src="coverSrc" alt="" />
            </div>
            <div class="min-w-0 flex-1">
              <div class="text-[18px] font-semibold leading-snug text-[#333]">{{ service.title }}</div>
              <div class="mt-3 text-[14px] leading-7 text-[#969799]">{{ service.description || '暂无描述' }}</div>
              <div class="mt-4 text-[16px] font-semibold text-[#333]">
                {{ service.unitPrice }} 钻石 / {{ unitLabel }}
              </div>
            </div>
          </div>

          <div v-if="selectedPlayers.length" class="mt-8 border-t border-[#F0F0F0] pt-6">
            <div class="mb-4 text-[16px] font-semibold text-[#333]">
              陪玩信息（已选 {{ selectedPlayers.length }} 人，至少 {{ minAccompanyCount }} 人）
            </div>
            <div v-for="(player, idx) in selectedPlayers" :key="player.game_card_id || player.accompany_user_id || idx"
              class="mb-3 flex gap-3 rounded-[12px] bg-[#F4F9FF] p-3" :class="{ 'mt-0': idx === 0 }">
              <el-avatar :size="48" :src="normalizeImg(String(player.avatar))" />
              <div class="min-w-0 flex-1 flex items-center">
                <span class="truncate text-[15px] font-medium text-[#333]">{{ player.nickname }}</span>
              </div>
            </div>
          </div>

          <div class="mt-8 space-y-5 border-t border-[#F0F0F0] pt-6">
            <div>
              <div class="text-[14px] text-[#333] mb-2">服务时长</div>
              <custom-positive-integer-stepper v-model="duration" />
            </div>
            <div>
              <div class="text-[14px] text-[#333] mb-2">其他要求</div>
              <el-input v-model="remark" type="textarea" :rows="4" maxlength="200" show-word-limit
                placeholder="可备注游戏ID等" />
            </div>
          </div>

          <custom-order-coupon-accordion class="mt-6" filled :order-amount="goodsAmount" :selected-id="selectedCouponId"
            :selected-name="selectedCouponName" :selected-deduct="selectedDeduct" @select="selectCoupon" />

          <div class="mt-6 flex items-end justify-end border-t border-[#F0F0F0] pt-4">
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
              <img :src="payType === pm.value ? radiusCheckedActiveIcon : radiusCheckedIcon"
                class="size-[18px] shrink-0" alt="" />
            </div>
          </div>
          <el-button type="primary" class="!mt-6 !w-full !h-12 !rounded-[12px]" :loading="submitting"
            @click="handleSubmit">
            提交订单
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
defineOptions({ name: 'HomePlayerOrderConfirm' })

import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import PaymentPasswordDialog from '@/components/payment-password-dialog/payment-password-dialog.vue'
import RechargeQrPayDialog from '@/components/recharge-qr-pay-dialog/recharge-qr-pay-dialog.vue'
import { create_game_zone_order, pay_game_zone_order } from '@/api/accompany'
import { useDesktopOrderPay } from '@/composables/useDesktopOrderPay'
import { parseMinAccompanyCount } from '@/composables/useZoneWithholdOrder'
import { useUserStore } from '@/stores/user'
import { checkLogin } from '@/utils/common'
import { buildPcPayPayload } from '@/utils/rechargePay'
import { filterPayMethods, resolveThirdPartyPayType } from '@/utils/payPlatformFilter'
import { promptRealnameAuth } from '@/utils/realnameGate'
import {
  clearZoneWithholdDispatchSession,
  loadZoneOrderConfirm,
  type ZoneWithholdPlayer
} from '@/utils/zoneWithholdSession'
import { close_withhold_order } from '@/api/withhold'
import avatarFallback from '@/assets/common/avatar.png'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import wechatIcon from '@/assets/common/wechat.png'
import aliIcon from '@/assets/common/ali.png'
import balanceIcon from '@/assets/common/diamond.png'
import radiusCheckedIcon from '@/assets/common/radius_checked.png'
import radiusCheckedActiveIcon from '@/assets/common/radius_checked_active.png'

const router = useRouter()
const userStore = useUserStore()

const normalizeImg = (u?: string) => _normalizeImg(u || '', avatarFallback)

const withholdId = ref<string | number>('')
const minAccompanyCount = ref(1)
const selectedPlayers = ref<ZoneWithholdPlayer[]>([])

const service = ref({
  zoneId: '',
  title: '',
  description: '',
  image: '',
  unitPrice: 0,
  priceUnit: 'hour'
})

const duration = ref(1)
const remark = ref('')
const payType = ref<'wechat' | 'alipay' | 'balance'>('balance')
const submitting = ref(false)
const payPwdVisible = ref(false)

const selectedCouponId = ref(0)
const selectedCouponName = ref('')
const selectedDeduct = ref(0)

const allPayMethods = [
  { value: 'wechat' as const, label: '微信支付', icon: wechatIcon },
  { value: 'alipay' as const, label: '支付宝支付', icon: aliIcon },
  { value: 'balance' as const, label: '钻石支付', icon: balanceIcon }
]

const payMethods = computed(() => filterPayMethods(allPayMethods))

const unitLabel = computed(() => (service.value.priceUnit === 'hour' ? '小时' : '局'))
const coverSrc = computed(() => normalizeImg(service.value.image))
const userDiamond = computed(() => String(userStore.userinfo?.money ?? '0'))

/** 玩法单价 × 时长（与手机一致，不按陪玩个人定价累加） */
const goodsAmount = computed(() => Number(service.value.unitPrice || 0) * Number(duration.value || 1))

const totalPay = computed(() => {
  const t = goodsAmount.value - selectedDeduct.value
  return t <= 0 ? 1 : t
})

const breadcrumbItems = computed(() => [
  { label: '玩法列表', path: '/home/player' },
  {
    label: service.value.title ? `玩法详情（${service.value.title}）` : '玩法详情',
    path: `/home/player/${service.value.zoneId}`
  },
  { label: '玩法下单', path: `/home/player/${service.value.zoneId}/withhold` },
  { label: '订单确认', path: '' }
])

const { qrVisible, qrSrc, qrOrderNo, qrPayType, qrBizType, processThirdPartyPay, onQrPaySuccess } =
  useDesktopOrderPay()

function selectCoupon(item: { id?: string | number; coupon_name?: string; deduct_amount?: string | number }) {
  selectedCouponId.value = Number(item.id) || 0
  selectedCouponName.value = String(item.coupon_name || '')
  selectedDeduct.value = Number(item.deduct_amount || 0)
}

function extractOrderId(res: Record<string, any> | null | undefined): string {
  if (!res || typeof res !== 'object') return ''
  return String(res.order_id ?? res.id ?? '').trim()
}

async function finishAfterPaid() {
  if (withholdId.value) {
    try {
      await close_withhold_order({ withhold_id: withholdId.value })
    } catch {
      /* ignore */
    }
  }
  clearZoneWithholdDispatchSession()
}

async function afterPaySuccessNavigate(orderId: string) {
  await finishAfterPaid()
  await router.replace({
    name: 'home-player-order-result',
    query: {
      status: 'success',
      orderId,
      zone_id: service.value.zoneId,
      amount: totalPay.value.toFixed(2),
      pay_type: payType.value
    }
  })
}

async function executeFlow(password: string) {
  if (selectedPlayers.value.length < minAccompanyCount.value) {
    ElMessage.warning(
      `至少选择 ${minAccompanyCount.value} 位陪玩（当前已选 ${selectedPlayers.value.length} 人）`
    )
    return
  }

  const responseIds = selectedPlayers.value
    .map(p => p.response_id)
    .filter(id => id != null && id !== '')

  if (!responseIds.length) {
    ElMessage.warning('扣单响应信息异常，请返回重新选择陪玩')
    return
  }

  submitting.value = true
  try {
    const orderRes = (await create_game_zone_order({
      withhold_id: withholdId.value,
      response_ids: responseIds,
      coupon_id: selectedCouponId.value || 0,
      remark: remark.value.trim(),
      duration: duration.value
    })) as Record<string, any>

    const orderId = extractOrderId(orderRes)
    if (!orderId) {
      ElMessage.error('下单失败')
      return
    }

    const payRes = (await pay_game_zone_order({
      order_id: orderId,
      pay_type: payType.value,
      ...(password ? { password } : {}),
      ...(payType.value !== 'balance' ? buildPcPayPayload('#/home/player-order/result') : {})
    })) as Record<string, any>

    if (payType.value === 'balance') {
      await afterPaySuccessNavigate(orderId)
      return
    }

    const started = processThirdPartyPay(payRes, {
      bizType: 'game_zone',
      payType: payType.value,
      orderId,
      onSuccess: () => afterPaySuccessNavigate(orderId)
    })
    if (!started) {
      await afterPaySuccessNavigate(orderId)
    }
  } catch (e: any) {
    await router.replace({
      name: 'home-player-order-result',
      query: { status: 'fail', msg: e?.message || '支付失败' }
    })
  } finally {
    submitting.value = false
  }
}

async function handleSubmit() {
  if (!checkLogin()) return
  if (!withholdId.value) {
    ElMessage.warning('扣单信息异常，请返回重新选陪玩')
    return
  }
  if (!(await promptRealnameAuth())) return
  if (!payType.value) {
    ElMessage.warning('请选择支付方式')
    return
  }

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

watch(payType, v => {
  if (v === 'wechat' || v === 'alipay') {
    const resolved = resolveThirdPartyPayType(v)
    if (resolved !== v) payType.value = resolved
  }
})

onMounted(async () => {
  if (!checkLogin()) {
    router.replace('/home/player')
    return
  }
  const payload = loadZoneOrderConfirm()
  if (!payload?.withholdId || !payload.players?.length) {
    ElMessage.warning('请先完成派单并选择陪玩')
    router.replace('/home/player')
    return
  }

  withholdId.value = payload.withholdId
  selectedPlayers.value = payload.players
  duration.value = Math.max(1, Number(payload.duration) || 1)
  remark.value = String(payload.remark || '')

  const zi = payload.zoneInfo
  service.value = {
    zoneId: zi.zone_id,
    title: zi.title,
    description: zi.description,
    image: zi.image,
    unitPrice: parseFloat(String(zi.price)) || 0,
    priceUnit: zi.price_unit || 'hour'
  }
  minAccompanyCount.value = parseMinAccompanyCount(zi.required_accompany_count)
})
</script>
