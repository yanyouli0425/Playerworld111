<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 min-h-0 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div
        class="flex flex-1 flex-col items-center justify-center rounded-[20px] border border-solid border-[#ECF4FF] bg-white px-8 py-12">
        <div v-if="isSuccess" class="relative flex size-[140px] items-center justify-center">
          <span class="absolute inset-0 rounded-full bg-[#59A3FF]/15" />
          <span class="absolute inset-3 rounded-full bg-[#59A3FF]/25" />
          <img class="relative z-[1] w-[100px] object-contain drop-shadow-sm" :src="successImg" alt="" />
        </div>
        <div v-else class="text-[72px] leading-none text-[#FF4D4F]">!</div>

        <div class="mt-8 text-[22px] font-semibold text-[#333]">{{ titleText }}</div>
        <div class="mt-3 text-center text-[14px] text-[#969799]">
          <template v-if="isSuccess">
            <div v-if="paySummaryLine">{{ paySummaryLine }}</div>
            <div class="mt-1">订单处理成功</div>
            <div v-if="amountNum > 0 && !paySummaryLine" class="mt-1">已支付运费：￥{{ amountNum.toFixed(2) }}</div>
          </template>
          <template v-else>
            {{ failMsg }}
          </template>
        </div>

        <div class="mt-10 flex w-full max-w-[320px] flex-col items-center gap-4">
          <el-button class="!h-11 !w-full !rounded-[10px] !border-0 !text-white"
            :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }" @click="viewOrder">
            查看订单
          </el-button>
          <el-button class="!h-11 !w-full !rounded-[10px] !border-[#59A3FF] !text-[#59A3FF] !ml-0" plain
            @click="toPointsList">
            返回商城主页
          </el-button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'PointsOrderPaymentResult' })

import { computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import successImg from '@/assets/common/success.png'
import { useUserStore } from '@/stores/user'
import { usePointsOrdersStore } from '@/stores/pointsOrders'

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()
const ordersStore = usePointsOrdersStore()

const isSuccess = computed(() => route.query.status !== 'fail')
const orderId = computed(() => String(route.query.orderId || ''))
const amountNum = computed(() => Number(route.query.amount || 0))
const failMsg = computed(() => String(route.query.msg || '请稍后重试'))
const payTypeQuery = computed(() => String(route.query.pay_type || ''))

const titleText = computed(() => {
  if (!isSuccess.value) return '操作失败'
  return amountNum.value > 0 ? '支付成功' : '下单成功'
})

const paySummaryLine = computed(() => {
  if (!isSuccess.value || amountNum.value <= 0) return ''
  const label = payTypeQuery.value === 'alipay' ? '支付宝支付' : '微信支付'
  return `${label}：￥${amountNum.value.toFixed(2)}`
})

const breadcrumbItems = computed(() => [
  { label: '首页', path: '/home/companion' },
  { label: '积分商城', path: '/points/shop' },
  { label: '提交订单', path: '/points/order/confirm' },
  { label: titleText.value, path: '' }
])

function viewOrder() {
  ordersStore.touchList()
  if (orderId.value) {
    router.replace({ name: 'points-order-detail', params: { orderId: orderId.value } }).catch(() => { })
  } else {
    router.replace({ name: 'points-order-list' }).catch(() => { })
  }
}

function toPointsList() {
  router.replace('/points/shop')
}

onMounted(() => {
  userStore.getUser(true)
})
</script>
