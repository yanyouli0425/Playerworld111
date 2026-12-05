<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 min-h-0 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <template v-if="existingOrderMode">
        <div class="mb-4 shrink-0 rounded-[16px] border border-[#ECF4FF] bg-[#FAFCFF] p-4">
          <div class="text-[15px] font-semibold text-[#333]">收货信息</div>
          <div class="mt-2 text-[14px] text-[#333]">
            <span class="font-medium">{{ receiver.name }}</span>
            <span class="ml-3">{{ receiver.mobile }}</span>
          </div>
          <div class="mt-2 text-[13px] leading-6 text-[#666]">{{ receiver.address }}</div>
        </div>
      </template>

      <div class="flex min-h-0 flex-1 flex-col overflow-hidden">
        <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden pr-1">
          <div class="flex min-w-0 flex-col gap-3 pb-2">
            <template v-if="!existingOrderMode">
              <div class="flex gap-3 overflow-x-auto pb-2">
                <div v-for="addr in addressList" :key="String(addr.id)"
                  class="flex w-[440px] shrink-0 flex-col gap-3 rounded-[14px] border p-4 text-left transition" :class="String(selectedAddress?.id) === String(addr.id)
                    ? 'border-[#59A3FF] bg-white shadow-sm ring-1 ring-[#59A3FF]/30'
                    : 'border-[#ECF4FF] bg-[#FAFCFF]'
                    ">
                  <div class="cursor-pointer select-none flex-col gap-3.5" role="button" tabindex="0"
                    @click="selectedAddress = addr">
                    <div class="text-[20px] font-semibold text-[#3D3D3D]">
                      {{ addr.receiver_name }}
                    </div>
                    <span class="text-[18px] font-semibold text-[#666]">{{ addr.receiver_mobile }}</span>
                    <div class="w-full truncate text-[18px] leading-5 text-[#333]">
                      {{ (addr.city_text || '').replace(/,/g, '') + (addr.address || '') }}
                    </div>
                  </div>

                  <div class="flex items-center gap-2 pt-3">
                    <button type="button" class="flex items-center gap-2 border-0 bg-transparent p-0"
                      @click.stop="selectedAddress = addr">
                      <img class="size-5 shrink-0 object-contain"
                        :src="String(selectedAddress?.id) === String(addr.id) ? checkedActiveImg : checkedImg" alt="" />
                    </button>
                    <span class="text-[12px] font-semibold text-[#333]"
                      :class="Number(addr.is_default) !== 1 ? 'cursor-pointer select-none' : ''" role="button"
                      tabindex="0" @click.stop="onSetDefaultAddress(addr)">
                      {{ Number(addr.is_default) === 1 ? '默认地址' : '设为默认' }}
                    </span>
                  </div>
                </div>
              </div>
              <div v-if="!addressList.length"
                class="rounded-[14px] border border-dashed border-[#ffffff] py-10 text-center text-[14px] text-[#969799]">
                暂无收货地址，请先新增
              </div>

              <div class="flex shrink-0 flex-wrap gap-2">
                <el-button type="primary" native-type="button"
                  class="!h-[44px] !rounded-[10px] !border-0 !bg-[#59A3FF] !text-white" @click.stop="goManageAddress">
                  管理收货地址
                </el-button>
                <el-button native-type="button" plain
                  class="!h-[44px] !rounded-[10px] !border !border-solid !border-[#59A3FF] !text-[#59A3FF]"
                  @click.stop.prevent="goAddAddressFromConfirm">
                  +新增收货地址
                </el-button>
              </div>
            </template>

            <!-- 商品 -->
            <div class="mb-6 rounded-[16px] border border-[#ECF4FF] bg-white p-4">
              <div class="flex gap-4">
                <img class="size-[120px] shrink-0 rounded-[12px] object-cover bg-[#EFF6FF]"
                  :src="normalizeImg(goods.image)" alt="" />
                <div class="min-w-0 flex-1">
                  <div class="text-[18px] font-medium text-[#333]">{{ goods.name }}</div>
                  <div class="mt-2 text-[14px] text-[#969799]">已选：{{ goods.sku_name || '默认' }}</div>
                  <div class="mt-3 flex flex-wrap items-baseline gap-2 text-[18px] font-semibold text-[#333]">
                    <span>{{ goods.price }}积分</span>
                    <template v-if="freightAmount > 0">
                      <span class="font-normal text-[#969799]">+</span>
                      <span>¥ {{ freightFmt }}</span>
                    </template>
                  </div>
                </div>
              </div>

              <div class="mt-5 pt-5 border-t border-[#D8D8D8]">
                <div class="mb-2 text-[16px] text-[#333]">备注</div>
                <el-input v-if="!existingOrderMode" v-model="remark" type="textarea" :rows="3" maxlength="50"
                  show-word-limit placeholder="请输入要备注的内容" />
                <div v-else class="min-h-[72px] rounded-[8px] bg-[#FAFCFF] px-4 py-3 text-[14px] leading-6 text-[#666]">
                  {{ remark || '无' }}
                </div>
              </div>
              <div class="mb-5 mt-5 pt-5 border-t flex items-center justify-between border-[#D8D8D8]">
                <div class="text-[16px] text-[#333]">合计</div>
                <div>
                  <span class="font-semibold text-[#FF4D4F]">{{ goods.price }}积分</span>
                  <template v-if="freightAmount > 0">
                    <span class="font-semibold text-[#FF4D4F]">+ ¥ {{ freightFmt }}</span>
                  </template>
                </div>
              </div>
              <div v-if="needsFreightPay" class="mb-6">
                <div class="mb-3 text-[15px] font-semibold text-[#333]">支付方式</div>
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
                  <div class="flex flex-1 flex-col gap-3">
                    <button v-for="pm in payMethods" :key="pm.value" type="button"
                      class="flex w-full items-center justify-between rounded-[12px] border px-4 py-3 text-left transition"
                      :class="payType === pm.value ? 'border-[#59A3FF] bg-[#F4F9FF]' : 'border-[#ECF4FF] bg-white'"
                      @click="payType = pm.value">
                      <span class="flex items-center gap-3">
                        <img class="size-8 object-contain" :src="pm.icon" alt="" />
                        <span class="text-[14px] text-[#333]">{{ pm.label }}</span>
                      </span>
                      <span class="inline-flex size-5 items-center justify-center rounded-full border-2"
                        :class="payType === pm.value ? 'border-[#59A3FF] bg-[#59A3FF]' : 'border-[#D8D8D8]'">
                        <span v-if="payType === pm.value" class="size-2 rounded-full bg-white" />
                      </span>
                    </button>
                  </div>
                </div>
              </div>

              <div class="flex flex-wrap items-center justify-end gap-4 border-t border-[#F0F4FA] pt-6">
                <el-button class="!h-12 !min-w-[200px] !rounded-[10px] !border-0 !px-10 !text-white !text-[16px]"
                  :loading="submitting"
                  :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }" @click="onSubmit">
                  {{ existingOrderMode ? '立即支付' : '立即兑换' }}
                </el-button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <recharge-qr-pay-dialog v-model="qrVisible" :qr-src="qrSrc" :order-no="qrOrderNo" :pay-type="qrPayType"
      :biz-type="qrBizType" @success="onQrPaySuccess" />
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'PointsOrderConfirm' })

import { computed, onActivated, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { create_score_mall_order, get_score_mall_order_detail, pay_score_mall_order } from '@/api/points'
import { get_user_address_list, set_default_address, type UserAddressItem } from '@/api/address'
import checkedImg from '@/assets/common/checked.png'
import checkedActiveImg from '@/assets/common/checked_active.png'
import { checkLogin } from '@/utils/common'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { useUserStore } from '@/stores/user'
import { promptRealnameAuth } from '@/utils/realnameGate'
import { buildPcPayPayload } from '@/utils/rechargePay'
import { filterPayMethods, getDefaultThirdPartyPayType, resolveThirdPartyPayType } from '@/utils/payPlatformFilter'
import { useDesktopOrderPay } from '@/composables/useDesktopOrderPay'
import RechargeQrPayDialog from '@/components/recharge-qr-pay-dialog/recharge-qr-pay-dialog.vue'

import wechatIcon from '@/assets/common/wechat.png'
import aliIcon from '@/assets/common/ali.png'

const CHECKOUT_KEY = 'pw_points_checkout'

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()

type CheckoutPayload = {
  goodsId: string
  goodsName: string
  goodsImage: string
  freight: number
  quantity: number
  skuCode: string
  specInfo: string
  price: number | string
}

const existingOrderMode = computed(() => Boolean(route.query.order_id))

const breadcrumbItems = computed(() => [
  { label: '积分商城', path: '/points/shop' },
  { label: '商城主页', path: '/points/shop' },
  { label: '商品详情', path: goods.value.id ? `/points/shop/${goods.value.id}` : '/points/shop' },
  { label: '提交订单', path: '' }
])

const addressList = ref<UserAddressItem[]>([])
const selectedAddress = ref<UserAddressItem | null>(null)
const remark = ref('')
const payType = ref<'wechat' | 'alipay'>(getDefaultThirdPartyPayType())
const submitting = ref(false)

const { qrVisible, qrSrc, qrOrderNo, qrPayType, qrBizType, processThirdPartyPay, onQrPaySuccess } = useDesktopOrderPay()

const allPayMethods = [
  { value: 'wechat' as const, label: '微信支付', icon: wechatIcon },
  { value: 'alipay' as const, label: '支付宝支付', icon: aliIcon }
]

const payMethods = computed(() => filterPayMethods(allPayMethods))

watch(payType, v => {
  const resolved = resolveThirdPartyPayType(v)
  if (resolved !== v) payType.value = resolved
})

const goods = ref({
  id: '',
  name: '',
  image: '',
  sku_name: '',
  price: '' as string | number,
  num: 1,
  freight: 0,
  sku_code: ''
})

const receiver = ref({ name: '', mobile: '', address: '' })

const normalizeImg = (u?: string) => _normalizeImg(u || '')

const freightAmount = computed(() => Number(goods.value.freight || 0))
const freightFmt = computed(() => freightAmount.value.toFixed(2))
const needsFreightPay = computed(() => freightAmount.value > 0)

function ensurePayType(): boolean {
  if (!needsFreightPay.value) return true
  if (payType.value !== 'alipay' && payType.value !== 'wechat') {
    ElMessage.warning('请选择支付方式')
    return false
  }
  return true
}

async function loadAddresses() {
  try {
    const data = await get_user_address_list()
    addressList.value = Array.isArray(data?.list) ? data.list : []
    if (!selectedAddress.value?.id && addressList.value.length) {
      selectedAddress.value = addressList.value.find(a => Number(a.is_default) === 1) || addressList.value[0] || null
    }
  } catch {
    addressList.value = []
  }
}

function goManageAddress() {
  if (!checkLogin()) return
  router.push({ name: 'points-address' }).catch(() => { })
}

function goAddAddressFromConfirm() {
  if (!checkLogin()) return
  router
    .push({
      name: 'points-address-edit',
      query: {
        from: 'confirm',
        goodsId: String(goods.value.id || ''),
        return: encodeURIComponent(route.fullPath)
      }
    })
    .catch(() => { })
}

async function onSetDefaultAddress(addr: UserAddressItem) {
  if (!addr?.id || Number(addr.is_default) === 1) return
  if (!checkLogin()) return
  try {
    await set_default_address({ id: addr.id })
    ElMessage.success('已设为默认地址')
    await loadAddresses()
  } catch {
    /* 拦截器已提示 */
  }
}

function readCheckout(): CheckoutPayload | null {
  try {
    const raw = sessionStorage.getItem(CHECKOUT_KEY)
    if (!raw) return null
    return JSON.parse(raw) as CheckoutPayload
  } catch {
    return null
  }
}

async function loadExistingOrder(id: string) {
  const raw: any = await get_score_mall_order_detail({ order_id: id })
  const detail = raw?.info ?? raw?.data ?? raw ?? {}
  receiver.value = {
    name: String(detail.receiver_name ?? ''),
    mobile: String(detail.receiver_mobile ?? ''),
    address: String(detail.receiver_address ?? '')
  }
  goods.value = {
    id: String(detail.goods_id ?? ''),
    name: String(detail.goods_name ?? ''),
    image: normalizeImg(String(detail.goods_image ?? '')),
    sku_name: String(detail.spec_info ?? ''),
    price: detail.price ?? '',
    num: Number(detail.quantity ?? 1),
    freight: Number(detail.freight ?? 0),
    sku_code: ''
  }
  remark.value = String(detail.remark ?? detail.customer_remark ?? '')
}

/** 每次进入页面都执行（含 keep-alive 激活），避免 session 已更新仍显示旧商品 */
async function refreshFromRoute() {
  if (!checkLogin()) return
  if (existingOrderMode.value) {
    await loadExistingOrder(String(route.query.order_id))
    return
  }
  const payload = readCheckout()
  if (!payload?.goodsId) {
    ElMessage.warning('请先选择商品')
    router.replace('/points/shop')
    return
  }
  goods.value = {
    id: payload.goodsId,
    name: payload.goodsName,
    image: normalizeImg(payload.goodsImage),
    sku_name: payload.specInfo,
    price: payload.price,
    num: payload.quantity,
    freight: Number(payload.freight || 0),
    sku_code: payload.skuCode || ''
  }
  const prevId = selectedAddress.value?.id
  await loadAddresses()
  if (prevId && addressList.value.some(a => String(a.id) === String(prevId))) {
    selectedAddress.value = addressList.value.find(a => String(a.id) === String(prevId)) || selectedAddress.value
  }
}

async function ensureRealname() {
  return promptRealnameAuth()
}

async function afterPayNavigate(orderId: string, amount: number) {
  try {
    sessionStorage.removeItem(CHECKOUT_KEY)
  } catch {
    /* ignore */
  }
  /** 与 App `order-payment-result`：支付/下单成功后进入结果页 */
  router.replace({
    name: 'points-order-result',
    query: {
      status: 'success',
      orderId,
      amount: String(amount),
      pay_type: amount > 0 ? payType.value : ''
    }
  })
}

async function handlePayExisting(orderId: string) {
  if (!ensurePayType()) return
  if (!(await ensureRealname())) return
  submitting.value = true
  try {
    const payData = (await pay_score_mall_order({
      order_id: orderId,
      pay_type: payType.value,
      ...buildPcPayPayload('#/points/order/result')
    })) as Record<string, any>

    const started = processThirdPartyPay(payData, {
      bizType: 'score_mall',
      payType: payType.value,
      orderId,
      onSuccess: () => afterPayNavigate(orderId, freightAmount.value)
    })
    if (!started) {
      await afterPayNavigate(orderId, freightAmount.value)
    }
  } catch (e: any) {
    router.replace({
      name: 'points-order-result',
      query: { status: 'fail', msg: e?.message || '支付异常' }
    })
  } finally {
    submitting.value = false
  }
}

/** 与 App `createScoreMallOrder` 返回：order_id 可能在 data 根或嵌套 */
function extractNewOrderId(res: Record<string, unknown> | null | undefined): string {
  if (!res || typeof res !== 'object') return ''
  const r = res as Record<string, any>
  return String(r.order_no ?? '')
}

async function handleCreateOrder() {
  if (!selectedAddress.value?.id) {
    ElMessage.warning('请选择收货地址')
    return
  }
  if (needsFreightPay.value) {
    if (!ensurePayType()) return
    if (!(await ensureRealname())) return
  }
  /** 与 App `confirm-order.vue`：goods_id、quantity、address_id、remark、sku_code */
  const params: Record<string, unknown> = {
    goods_id: goods.value.id,
    quantity: goods.value.num,
    address_id: selectedAddress.value.id,
    remark: remark.value.trim()
  }
  if (goods.value.sku_code) params.sku_code = goods.value.sku_code

  submitting.value = true
  try {
    const res = (await create_score_mall_order(params)) as Record<string, unknown>
    const newOrderId = extractNewOrderId(res)
    if (!newOrderId) {
      ElMessage.error('下单失败')
      return
    }
    if (freightAmount.value > 0) {
      /** 有运费：先 payOrder（与 App），成功后跳转结果页；桌面端顺带唤起支付链接/表单 */
      const payData = (await pay_score_mall_order({
        order_id: newOrderId,
        pay_type: payType.value,
        ...buildPcPayPayload('#/points/order/result')
      })) as Record<string, any>

      const started = processThirdPartyPay(payData, {
        bizType: 'score_mall',
        payType: payType.value,
        orderId: newOrderId,
        onSuccess: () => afterPayNavigate(newOrderId, freightAmount.value)
      })
      if (!started) {
        await afterPayNavigate(newOrderId, freightAmount.value)
      }
    } else {
      /** 包邮：仅创建订单即成功（与 App） */
      await afterPayNavigate(newOrderId, 0)
    }
  } catch (e: any) {
    router.replace({
      name: 'points-order-result',
      query: { status: 'fail', msg: e?.message || '下单失败' }
    })
  } finally {
    submitting.value = false
  }
}

async function onSubmit() {
  if (!checkLogin()) return
  if (existingOrderMode.value) {
    await handlePayExisting(String(route.query.order_id))
    return
  }
  await handleCreateOrder()
}

onActivated(() => {
  void refreshFromRoute()
})
</script>
