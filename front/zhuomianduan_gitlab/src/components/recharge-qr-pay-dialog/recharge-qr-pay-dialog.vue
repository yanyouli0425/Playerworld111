<template>
  <el-dialog
    :model-value="modelValue"
    width="420px"
    align-center
    :show-close="false"
    class="pw-recharge-qr-dialog"
    :append-to-body="true"
    @update:model-value="onVisibleChange">
    <div class="relative">
      <button
        type="button"
        class="absolute right-0 top-0 flex size-8 cursor-pointer items-center justify-center border-0 bg-transparent p-0"
        aria-label="关闭"
        @click="onCancel">
        <img :src="dialogCloseIcon" class="size-6 object-contain" alt="" />
      </button>

      <div class="pr-10">
        <div class="text-[18px] font-semibold text-[#333]">扫码支付</div>
        <div class="mt-1 text-[13px] text-[#969799]">
          {{ qrSrc ? `请使用${payLabel}扫描下方二维码` : '请在新页面完成支付' }}
        </div>
      </div>

      <div class="mt-5 flex flex-col items-center pb-2">
        <div
          class="size-[260px] rounded-[12px] border border-[#ECF4FF] bg-[#F8FBFF] flex items-center justify-center p-3">
          <img v-if="qrSrc" :src="qrSrc" class="max-h-full max-w-full object-contain" alt="支付二维码" />
          <p v-else class="px-4 text-center text-[14px] text-[#666]">支付页面已打开，正在确认支付结果…</p>
        </div>
        <p v-if="orderNo" class="mt-3 text-[12px] text-[#999] break-all text-center">订单号：{{ orderNo }}</p>
        <div class="mt-4 flex items-center gap-2 text-[14px] text-[#666]">
          <span
            v-if="polling"
            class="inline-block size-4 animate-spin rounded-full border-2 border-[#59A3FF]/30 border-t-[#59A3FF]" />
          <span>{{ statusText }}</span>
        </div>
      </div>
    </div>

    <template #footer>
      <button
        type="button"
        class="pw-recharge-qr-dialog__cancel h-11 w-full rounded-full border border-[#59A3FF] bg-white text-[15px] font-medium text-[#59A3FF] transition hover:bg-[#EFF6FF]"
        @click="onCancel">
        取消支付
      </button>
    </template>
  </el-dialog>
</template>

<script setup lang="ts">
defineOptions({ name: 'RechargeQrPayDialog' })

import { computed, onUnmounted, ref, watch } from 'vue'
import { sync_pay_status } from '@/api/pay'
import { isSyncPayStatusSuccess } from '@/utils/rechargePay'
import dialogCloseIcon from '@/assets/common/dialog_close.png'

const props = defineProps<{
  modelValue: boolean
  qrSrc: string
  orderNo: string
  payType: string
  bizType: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  success: []
}>()

const polling = ref(false)
const statusText = ref('等待扫码支付…')

const POLL_MS = 2500
const MAX_POLL_MS = 5 * 60 * 1000

let timer: ReturnType<typeof setInterval> | null = null
let startedAt = 0

const payLabel = computed(() => (props.payType === 'alipay' ? '支付宝' : '微信'))

const stopPoll = () => {
  if (timer) {
    clearInterval(timer)
    timer = null
  }
  polling.value = false
}

const checkOnce = async () => {
  if (!props.orderNo) return
  if (Date.now() - startedAt > MAX_POLL_MS) {
    statusText.value = '支付超时，请关闭后重新下单'
    stopPoll()
    return
  }
  try {
    const res = await sync_pay_status({
      biz_type: props.bizType,
      order_no: props.orderNo,
      pay_type: props.payType
    })
    if (isSyncPayStatusSuccess(res)) {
      stopPoll()
      statusText.value = '支付成功'
      emit('success')
      emit('update:modelValue', false)
    } else {
      statusText.value = '等待扫码支付…'
    }
  } catch {
    statusText.value = '等待扫码支付…'
  }
}

const startPoll = () => {
  stopPoll()
  startedAt = Date.now()
  polling.value = true
  statusText.value = '等待扫码支付…'
  void checkOnce()
  timer = setInterval(() => void checkOnce(), POLL_MS)
}

const onCancel = () => {
  stopPoll()
  emit('update:modelValue', false)
}

const onVisibleChange = (v: boolean) => {
  if (!v) onCancel()
  else emit('update:modelValue', v)
}

watch(
  () => props.modelValue,
  open => {
    if (open && props.orderNo) startPoll()
    else stopPoll()
  }
)

onUnmounted(stopPoll)
</script>

<style lang="scss">
.pw-recharge-qr-dialog.el-dialog {
  border-radius: 16px;
}
.pw-recharge-qr-dialog .el-dialog__header {
  display: none;
}
.pw-recharge-qr-dialog .el-dialog__footer {
  padding-top: 4px;
}
</style>
