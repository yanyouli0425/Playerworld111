<template>
  <div class="h-full w-full rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6 overflow-hidden">
    <div class="flex h-full min-h-0 w-full flex-col gap-4 overflow-hidden">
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
          </template>
          <template v-else>
            {{ failMsg }}
          </template>
        </div>

        <div class="mt-10 flex w-full max-w-[320px] flex-col items-center gap-4">
          <el-button
            class="!h-11 !w-full !rounded-[10px] !border-0 !text-white"
            :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
            @click="viewOrder">
            查看订单
          </el-button>
          <el-button
            class="!h-11 !w-full !rounded-[10px] !border-[#59A3FF] !text-[#59A3FF] !ml-0"
            plain
            @click="toPlayerList">
            返回陪玩列表
          </el-button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'HomePlayerOrderPaymentResult' })

import { computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import successImg from '@/assets/common/success.png'
import CustomBreadcrumb from '@/components/common/CustomBreadcrumb.vue'
import { useUserStore } from '@/stores/user'
import { useUserOrdersStore } from '@/stores/userOrders'

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()
const userOrdersStore = useUserOrdersStore()

const isSuccess = computed(() => route.query.status !== 'fail')
const orderId = computed(() => String(route.query.orderId || ''))
const amountStr = computed(() => String(route.query.amount || ''))
const payTypeQuery = computed(() => String(route.query.pay_type || ''))

const titleText = computed(() => (isSuccess.value ? '支付成功' : '操作失败'))

const paySummaryLine = computed(() => {
  if (!isSuccess.value || !amountStr.value || Number(amountStr.value) <= 0) return ''
  const label =
    payTypeQuery.value === 'alipay' ? '支付宝支付' : payTypeQuery.value === 'balance' ? '钻石支付' : '微信支付'
  return `${label}：${amountStr.value} 钻石`
})

const failMsg = computed(() => String(route.query.msg || '请稍后重试'))

const zoneIdForBreadcrumb = computed(() => String(route.query.zone_id || ''))

const breadcrumbItems = computed(() => {
  const detailPath = zoneIdForBreadcrumb.value ? `/home/player/${zoneIdForBreadcrumb.value}` : '/home/player'
  return [
    { label: '首页', path: '/home/companion' },
    { label: '玩法列表', path: '/home/player' },
    { label: '玩法详情', path: detailPath },
    { label: titleText.value, path: '' }
  ]
})

function viewOrder() {
  userOrdersStore.touchList()
  router.replace({ name: 'service-order-list', query: { status: '' } }).catch(() => {})
}

function toPlayerList() {
  router.replace({ path: '/home/player' }).catch(() => {})
}

onMounted(() => {
  userStore.getUser(true)
})
</script>
