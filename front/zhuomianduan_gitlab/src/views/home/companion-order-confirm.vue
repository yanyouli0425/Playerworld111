<template>
  <div class="h-full w-full rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6 overflow-hidden">
    <div class="flex h-full min-h-0 w-full flex-col gap-4 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div class="grid min-h-0 flex-1 gap-4 grid-cols-[1fr_320px] lg:grid-cols-[1fr_320px] xl:grid-cols-[1fr_420px]">
        <div class="min-h-0 overflow-y-auto rounded-[20px] border border-[#ECF4FF] bg-white p-6 shadow-sm">
          <div class="flex gap-5">
            <div class="size-[154px] shrink-0 overflow-hidden rounded-[14px] bg-[#EFF6FF]">
              <img class="h-full w-full object-cover" :src="coverSrc" alt="" />
            </div>
            <div class="min-w-0 flex-1">
              <div class="text-[18px] font-semibold leading-snug text-[#333]">
                {{ service.nickname || '陪玩' }}
              </div>
              <div v-if="serviceRankTag" class="mt-3 flex min-w-0 items-center gap-2">
                <div
                  class="h-6 max-w-full rounded-full border border-solid border-[#59A3FF] bg-white text-[#59A3FF] text-[12px] flex items-center overflow-hidden min-w-0">
                  <div class="bg-[#59A3FF] text-white h-full px-2 flex items-center justify-center shrink-0">
                    {{ serviceRating }}分
                  </div>
                  <div class="flex-1 px-2 truncate min-w-0">{{ serviceRankTag }}</div>
                </div>
              </div>
              <div class="mt-3 truncate text-[14px] text-[#969799]">{{ service.intro || '暂无简介' }}</div>

              <div class="mt-2 flex flex-wrap items-center gap-2">
                <div class="h-7 px-3 rounded-[10px] bg-[#F4F9FF] text-[#969799] text-[12px] flex items-center gap-1.5">
                  <img class="w-4 h-4" :src="genderIcon(service.gender)" alt="" />
                  {{ serviceAgeText }}
                </div>
                <div v-if="serviceTypeText || serviceLevelText"
                  class="h-7 px-3 rounded-[10px] bg-[#F4F9FF] text-[#59A3FF] text-[12px] flex items-center truncate max-w-full">
                  {{ serviceTypeText }} {{ serviceLevelText }}
                </div>
              </div>
            </div>
          </div>

          <div class="mt-8 border-t border-[#F0F0F0] pt-6">
            <div class="flex flex-col gap-5">
              <div class="flex flex-col gap-2">
                <div class="text-[16px] text-[#333]">游戏类型</div>
                <div
                  class="flex h-9 w-full max-w-[280px] items-center rounded-[8px] bg-[#F5F5F5] px-4 text-[14px] text-[#333]">
                  {{ service.gameName || '—' }}
                </div>
              </div>

              <div v-if="isReserve" class="flex flex-col gap-2">
                <div class="text-[16px] text-[#333]">预约时间</div>
                <div
                  class="flex h-10 w-full max-w-[320px] cursor-pointer items-center justify-between rounded-[8px] border border-[#ECF4FF] bg-[#FAFCFF] px-4 text-[14px]"
                  role="button" tabindex="0" @click="openTimePicker">
                  <span :class="appointmentText ? 'text-[#333]' : 'text-[#969799]'">
                    {{ appointmentText || '请选择预约时间' }}
                  </span>
                  <span class="text-[#969799]">›</span>
                </div>
              </div>

              <div class="flex flex-col gap-2">
                <div class="text-[14px] text-[#333]">服务单价</div>
                <div
                  class="flex h-9 w-full max-w-[280px] items-center justify-center rounded-[8px] bg-[#F5F5F5] text-[14px] text-[#999999]">
                  {{ service.unitPrice || 0 }} 钻石 / {{ unitLabel }}
                </div>
              </div>

              <div class="flex flex-col gap-2">
                <div class="text-[14px] text-[#333]">服务时长</div>
                <custom-positive-integer-stepper v-model="duration" />
              </div>
            </div>
          </div>

          <div class="mt-6">
            <div class="text-[14px] text-[#333]">其他要求</div>
            <el-input v-model="remark" class="mt-2" type="textarea" :rows="4" maxlength="200" show-word-limit
              placeholder="如果有其他要求请输入" />
          </div>

          <div class="mt-6 flex items-center justify-between">
            <span class="text-[14px] text-[#333]">组队金额</span>
            <span class="text-[14px] text-[#333]">{{ service.unitPrice }} 钻石/{{ unitLabel }} × {{ duration }}</span>
          </div>

          <custom-order-coupon-accordion filled :order-amount="subtotal" :selected-id="selectedCouponId"
            :selected-name="selectedCouponName" :selected-deduct="selectedDeduct" @select="selectCoupon" />

          <div class="mt-6 flex items-end justify-end border-t border-[#F0F0F0] pt-4">
            <span class="text-[15px] text-[#333]">合计</span>
            <span class="ml-3 text-[22px] font-bold text-[#FF4D4F]">{{ totalPay.toFixed(2) }} 钻石</span>
          </div>
        </div>

        <div class="flex min-h-0 flex-col gap-4">
          <div class="rounded-[20px] border border-[#ECF4FF] bg-white p-6 shadow-sm">
            <div class="text-[16px] font-semibold text-[#333]">支付方式</div>
            <div class="mt-5 flex flex-col gap-4 lg:flex-row lg:items-start">
              <div class="flex h-[132px] min-w-0 flex-1 flex-col justify-between py-3">
                <div v-for="pm in payMethods" :key="pm.value"
                  class="flex cursor-pointer items-center justify-between gap-3 rounded-[12px] transition" role="button"
                  tabindex="0" @click="payType = pm.value">
                  <div class="flex items-center gap-3">
                    <img class="size-[24px] object-contain" :src="pm.icon" alt="" />
                    <div>
                      <div class="text-[14px] font-medium text-[#333]">{{ pm.label }}</div>
                      <div v-if="pm.value === 'balance'" class="text-[12px] text-[#969799]">
                        钻石：{{ userDiamond }}
                      </div>
                    </div>
                  </div>
                  <img :src="payType === pm.value ? radiusCheckedActiveIcon : radiusCheckedIcon"
                    class="size-[18px] shrink-0 object-contain" alt="" />
                </div>
              </div>
            </div>
            <div
              class="mt-5 flex h-12 cursor-pointer select-none items-center justify-center rounded-[12px] text-[15px] font-semibold text-white shadow-md transition hover:opacity-95"
              :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }" role="button"
              tabindex="0" @click="handleSubmit">
              {{ submitting ? '提交中…' : submitButtonText }}
            </div>
          </div>
        </div>
      </div>
    </div>

    <el-dialog v-model="timeDialogVisible" title="选择预约时间" width="520px" destroy-on-close @closed="onTimeDialogClosed">
      <div class="flex gap-4" style="min-height: 320px">
        <div class="w-[120px] shrink-0 border-r border-[#F0F0F0] pr-2">
          <div v-for="(day, idx) in deliveryOptions" :key="day.date"
            class="mb-2 cursor-pointer rounded-[8px] px-3 py-3 text-center text-[13px] transition"
            :class="deliveryCurrent === idx ? 'bg-[#59A3FF] text-white' : 'text-[#666] hover:bg-[#F4F9FF]'"
            @click="onSelectDate(idx)">
            <div class="font-medium">{{ day.labelTop }}</div>
            <div class="mt-1 text-[12px] opacity-90">{{ day.labelSub }}</div>
          </div>
        </div>
        <div v-loading="timeLoading" class="min-w-0 flex-1">
          <div v-if="!currentDayTimes.length" class="py-12 text-center text-[13px] text-[#969799]">暂无可用时间</div>
          <div v-else class="grid grid-cols-3 gap-2">
            <button v-for="(t, tidx) in currentDayTimes" :key="tidx" type="button"
              class="rounded-[8px] border px-2 py-2 text-[13px] transition" :class="t.disabled
                ? 'cursor-not-allowed border-[#eee] bg-[#fafafa] text-[#ccc]'
                : appointmentTime === t.value
                  ? 'border-[#59A3FF] bg-[#E6F1FF] text-[#59A3FF]'
                  : 'border-transparent bg-[#F7F8FA] text-[#333] hover:border-[#59A3FF]/40'
                " :disabled="t.disabled" @click="onSelectTime(t)">
              {{ t.label }}
            </button>
          </div>
        </div>
      </div>
      <template #footer>
        <el-button @click="timeDialogVisible = false">取消</el-button>
        <el-button type="primary" :disabled="!appointmentTime" @click="confirmAppointment">确定</el-button>
      </template>
    </el-dialog>

    <PaymentPasswordDialog v-model="payPwdVisible" title="请输入交易密码" tips="请输入 6 位交易密码" :amount="totalPay"
      verify-on-confirm :loading="submitting" @confirm="onPaymentPasswordConfirm" />

    <recharge-qr-pay-dialog v-model="qrVisible" :qr-src="qrSrc" :order-no="qrOrderNo" :pay-type="qrPayType"
      :biz-type="qrBizType" @success="onQrPaySuccess" />
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'HomeCompanionOrderConfirm' })

import { computed, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import PaymentPasswordDialog from '@/components/payment-password-dialog/payment-password-dialog.vue'
import { get_appointment_time_list, pay_accompany_order, place_accompany_order } from '@/api/accompany'
import { useUserStore } from '@/stores/user'
import { checkLogin } from '@/utils/common'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { promptRealnameAuth } from '@/utils/realnameGate'
import { buildPcPayPayload } from '@/utils/rechargePay'
import { filterPayMethods, getDefaultThirdPartyPayType, resolveThirdPartyPayType } from '@/utils/payPlatformFilter'
import { useDesktopOrderPay } from '@/composables/useDesktopOrderPay'
import RechargeQrPayDialog from '@/components/recharge-qr-pay-dialog/recharge-qr-pay-dialog.vue'
import avatarFallback from '@/assets/common/avatar.png'
import wechatIcon from '@/assets/common/wechat.png'
import aliIcon from '@/assets/common/ali.png'
import balanceIcon from '@/assets/common/diamond.png'
import radiusCheckedIcon from '@/assets/common/radius_checked.png'
import radiusCheckedActiveIcon from '@/assets/common/radius_checked_active.png'
import genderImg from '@/assets/common/gender.png'
import nanImg from '@/assets/common/nan.png'
import nvImg from '@/assets/common/nv.png'

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()

const normalizeImg = (u?: string) => _normalizeImg(u || '', avatarFallback)

const orderType = computed(() => (String(route.query.type || 'now') === 'reserve' ? 'reserve' : 'now'))
const isReserve = computed(() => orderType.value === 'reserve')
const pageTitle = computed(() => (isReserve.value ? '预约下单' : '立即下单'))
const submitButtonText = computed(() => pageTitle.value)

const service = reactive({
  accompanyId: '',
  userId: '',
  gameCardId: '',
  gameName: '',
  nickname: '',
  avatar: '',
  intro: '',
  typeName: '',
  levelName: '',
  rating: '' as string | number,
  rankTag: '',
  gender: 0,
  age: 0,
  unitPrice: 0,
  priceUnit: 'hour' as string
})

const duration = ref(1)
const remark = ref('')
const payType = ref<'wechat' | 'alipay' | 'balance'>(getDefaultThirdPartyPayType())
const submitting = ref(false)

const { qrVisible, qrSrc, qrOrderNo, qrPayType, qrBizType, processThirdPartyPay, onQrPaySuccess } = useDesktopOrderPay()
const payPwdVisible = ref(false)

const selectedCouponId = ref<number>(0)
const selectedCouponName = ref('')
const selectedDeduct = ref(0)

const appointmentTime = ref<number | string>(0)
const appointmentText = ref('')
const timeDialogVisible = ref(false)
const timeLoading = ref(false)
const deliveryCurrent = ref(0)
const deliveryOptions = ref<{ date: string; labelTop: string; labelSub: string; times: TimeSlot[]; loaded: boolean }[]>(
  []
)

type TimeSlot = { label: string; value: number | string; disabled: boolean }

const allPayMethods = [
  { value: 'wechat' as const, label: '微信支付', icon: wechatIcon },
  { value: 'alipay' as const, label: '支付宝支付', icon: aliIcon },
  { value: 'balance' as const, label: '钻石支付', icon: balanceIcon }
]

const payMethods = computed(() => filterPayMethods(allPayMethods))

const unitLabel = computed(() => (service.priceUnit === 'hour' ? '小时' : '局'))
const coverSrc = computed(() => normalizeImg(service.avatar))
const subtotal = computed(() => Number(service.unitPrice || 0) * Number(duration.value || 1))
const totalPay = computed(() => {
  const t = subtotal.value - selectedDeduct.value
  return t <= 0 ? 1 : t
})
const userDiamond = computed(() => String(userStore.userinfo?.money ?? '0'))
const currentDayTimes = computed(() => deliveryOptions.value[deliveryCurrent.value]?.times || [])

const serviceRankTag = computed(() => String(service.rankTag || '').trim())
const serviceRating = computed(() => {
  const v = Number(service.rating || 0)
  return v || '--'
})
const serviceAgeText = computed(() => {
  const age = Number(service.age || 0)
  return age ? `${age}岁` : '未知'
})
const serviceTypeText = computed(() => {
  const typeName = String(service.typeName || '')
  if (typeName.includes('技术')) return '技术陪'
  if (typeName.includes('娱乐')) return '娱乐陪'
  return typeName
})
const serviceLevelText = computed(() => String(service.levelName || '').trim())

function genderIcon(gender: number) {
  if (gender === 1) return nanImg
  if (gender === 2) return nvImg
  return genderImg
}

const breadcrumbItems = computed(() => {
  const detailPath = service.userId ? `/home/companion/${service.userId}` : '/home/companion'
  return [
    { label: '首页', path: '/home/companion' },
    { label: '陪玩列表', path: '/home/companion' },
    {
      label: service.nickname ? `陪玩主页（${service.nickname}）` : '陪玩主页',
      path: detailPath
    },
    { label: pageTitle.value, path: '' }
  ]
})

function pad2(n: number) {
  return String(n).padStart(2, '0')
}

function syncFromRoute() {
  const q = route.query
  service.accompanyId = String(q.accompany_id || '').trim()
  service.userId = String(q.user_id || '').trim()
  service.gameCardId = String(q.game_card_id || '').trim()
  service.gameName = String(q.game_name || '').trim()
  service.nickname = String(q.nickname || '').trim()
  service.avatar = String(q.avatar || '').trim()
  service.intro = String(q.intro || '').trim()
  service.typeName = String(q.type_name || '').trim()
  service.levelName = String(q.level_name || '').trim()
  service.rating = q.rating != null && q.rating !== '' ? Number(q.rating) || String(q.rating) : ''
  service.rankTag = String(q.rank_tag || q.game_card_rank_tag || '').trim()
  service.gender = Number(q.gender || 0)
  service.age = Number(q.age || 0)
  service.unitPrice = Number(q.price || 0) || 0
  service.priceUnit = String(q.price_unit || 'hour') || 'hour'
  duration.value = Math.max(1, parseInt(String(q.duration || '1'), 10) || 1)
  remark.value = String(q.remark || '').trim()
  appointmentTime.value = 0
  appointmentText.value = ''
}

watch(payType, v => {
  if (v === 'wechat' || v === 'alipay') {
    const resolved = resolveThirdPartyPayType(v)
    if (resolved !== v) payType.value = resolved
  }
})

watch(() => route.query, syncFromRoute, { immediate: true })

function buildDeliveryDates() {
  const list: typeof deliveryOptions.value = []
  const now = new Date()
  const weekNames = ['今天', '明天', '后天']
  for (let i = 0; i < 3; i++) {
    const d = new Date(now.getTime() + i * 86400000)
    const dateStr = `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`
    list.push({
      date: dateStr,
      labelTop: `${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`,
      labelSub: weekNames[i] || '',
      times: [],
      loaded: false
    })
  }
  deliveryOptions.value = list
  deliveryCurrent.value = 0
}

async function fetchTimeList(index: number) {
  const item = deliveryOptions.value[index]
  if (!item || !service.accompanyId) return
  timeLoading.value = true
  try {
    const data: any = await get_appointment_time_list({
      accompany_id: service.accompanyId,
      date: item.date
    })
    const rows = Array.isArray(data?.list) ? data.list : []
    item.times = rows.map((t: any) => ({
      label: String(t.time_text || t.label || ''),
      value: t.time,
      disabled: !t.is_available
    }))
    item.loaded = true
  } catch {
    item.times = []
    ElMessage.error('获取预约时间失败')
  } finally {
    timeLoading.value = false
  }
}

function openTimePicker() {
  if (!service.accompanyId) {
    ElMessage.warning('陪玩信息异常')
    return
  }
  buildDeliveryDates()
  timeDialogVisible.value = true
  void fetchTimeList(0)
}

function onSelectDate(idx: number) {
  deliveryCurrent.value = idx
  const item = deliveryOptions.value[idx]
  if (item && !item.loaded) void fetchTimeList(idx)
}

function onSelectTime(t: TimeSlot) {
  if (t.disabled) return
  appointmentTime.value = t.value
}

function confirmAppointment() {
  if (!appointmentTime.value) {
    ElMessage.warning('请选择预约时间')
    return
  }
  const day = deliveryOptions.value[deliveryCurrent.value]
  const slot = day?.times.find(x => String(x.value) === String(appointmentTime.value))
  appointmentText.value = day && slot ? `${day.date} ${slot.label}` : String(appointmentTime.value)
  timeDialogVisible.value = false
}

function onTimeDialogClosed() {
  timeLoading.value = false
}

function selectCoupon(item: any) {
  selectedCouponId.value = Number(item.id) || 0
  selectedCouponName.value = String(item.coupon_name || '')
  selectedDeduct.value = parseFloat(String(item.deduct_amount || 0)) || 0
}

async function ensureRealname() {
  return promptRealnameAuth()
}

function extractOrderId(res: Record<string, any> | null | undefined): string {
  if (!res || typeof res !== 'object') return ''
  return String(res.order_id ?? res.id ?? '').trim()
}

async function afterPaySuccessNavigate(orderId: string) {
  await router.replace({
    name: 'home-companion-order-result',
    query: {
      status: 'success',
      orderId,
      user_id: service.userId,
      amount: totalPay.value.toFixed(2),
      pay_type: payType.value
    }
  })
}

async function handleSubmit() {
  if (!checkLogin()) return
  if (!service.gameCardId) {
    ElMessage.warning('陪玩信息异常，请返回重试')
    return
  }
  if (isReserve.value && !appointmentTime.value) {
    ElMessage.warning('请选择预约时间')
    return
  }
  if (!(await ensureRealname())) return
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

async function executeFlow(password: string) {
  submitting.value = true
  try {
    const placeRes = (await place_accompany_order({
      game_card_id: service.gameCardId,
      duration: duration.value,
      coupon_id: selectedCouponId.value || 0,
      customer_requirement: remark.value.trim(),
      appointment_time: isReserve.value ? appointmentTime.value : 0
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
      ...(payType.value !== 'balance' ? buildPcPayPayload('#/home/companion/order/result') : {})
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
      name: 'home-companion-order-result',
      query: {
        status: 'fail',
        msg: e?.message || '支付失败',
        user_id: service.userId
      }
    })
  } finally {
    submitting.value = false
  }
}
</script>
