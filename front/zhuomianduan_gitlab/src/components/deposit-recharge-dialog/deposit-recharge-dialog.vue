<template>
  <el-dialog v-model="visible" :show-close="false" align-center width="480px" class="pw-deposit-dialog"
    :append-to-body="true">
    <div class="relative px-2 pt-1 pb-2">
      <button type="button"
        class="absolute right-0 top-0 flex size-8 cursor-pointer items-center justify-center border-0 bg-transparent p-0"
        aria-label="关闭" @click="visible = false">
        <img :src="dialogCloseIcon" class="size-6 object-contain" alt="" />
      </button>

      <div class="pr-10">
        <div class="text-[22px] font-semibold text-[#333]">保证金充值</div>
        <p class="mt-2 text-[14px] text-[#969799] leading-relaxed">
          保证金用于保障交易安全，充值金额固定为 ¥{{ DEPOSIT_RECHARGE_AMOUNT }}。
        </p>
      </div>

      <div class="mt-5 rounded-[12px] border border-[#ECF4FF] bg-[#F8FBFF] px-4 py-6 text-center">
        <div class="text-[14px] text-[#969799]">本次充值金额（元）</div>
        <div class="mt-2 flex items-end justify-center gap-1">
          <span class="pb-1 text-xl font-bold text-[#ff5050]">¥</span>
          <span class="text-[40px] font-bold leading-none text-[#ff5050] tabular-nums">
            {{ DEPOSIT_RECHARGE_AMOUNT }}
          </span>
        </div>
      </div>

      <div class="mt-4 rounded-[12px] border border-[#ECF4FF] bg-white p-3">
        <div class="text-[14px] text-[#969799] mb-3">选择支付方式（桌面端扫码支付）</div>
        <div class="flex flex-col gap-3">
          <div class="flex items-center justify-between cursor-pointer select-none" @click="payMethod = 'wechat'">
            <div class="flex items-center gap-2">
              <img class="size-6" :src="wechatIcon" alt="" />
              <span class="text-[14px] text-[#333]">微信支付</span>
            </div>
            <div class="size-4 rounded-full border flex items-center justify-center"
              :class="payMethod === 'wechat' ? 'border-[#59A3FF]' : 'border-[#D8D8D8]'">
              <div v-if="payMethod === 'wechat'" class="size-2 rounded-full bg-[#59A3FF]" />
            </div>
          </div>
          <div v-if="showAlipayPay" class="flex items-center justify-between cursor-pointer select-none"
            @click="payMethod = 'alipay'">
            <div class="flex items-center gap-2">
              <img class="size-6" :src="aliIcon" alt="" />
              <span class="text-[14px] text-[#333]">支付宝支付</span>
            </div>
            <div class="size-4 rounded-full border flex items-center justify-center"
              :class="payMethod === 'alipay' ? 'border-[#59A3FF]' : 'border-[#D8D8D8]'">
              <div v-if="payMethod === 'alipay'" class="size-2 rounded-full bg-[#59A3FF]" />
            </div>
          </div>
        </div>
      </div>

      <label class="mt-4 flex cursor-pointer items-center gap-2 text-[13px] text-[#666]">
        <el-checkbox v-model="agreed" />
        <span>请阅读并同意保证金充值说明</span>
      </label>

      <div
        class="mt-4 h-[44px] rounded-[10px] text-white flex items-center justify-center cursor-pointer select-none bg-[linear-gradient(180deg,_#59A3FF_0%,_#92C3FF_100%)]"
        :class="submitting ? 'opacity-60 pointer-events-none' : ''" @click="onConfirm">
        {{ submitting ? '提交中…' : '确认充值保证金' }}
      </div>
    </div>
  </el-dialog>

  <recharge-qr-pay-dialog v-model="qrVisible" :qr-src="qrSrc" :order-no="qrOrderNo" :pay-type="qrPayType"
    :biz-type="qrBizType" @success="onPaySuccess" />
</template>

<script setup lang="ts">
defineOptions({ name: 'DepositRechargeDialog' })

import { ref } from 'vue'
import { ElMessage } from 'element-plus'
import dialogCloseIcon from '@/assets/common/dialog_close.png'
import wechatIcon from '@/assets/common/wechat.png'
import aliIcon from '@/assets/common/ali.png'
import RechargeQrPayDialog from '@/components/recharge-qr-pay-dialog/recharge-qr-pay-dialog.vue'
import { useDesktopRechargePay } from '@/composables/useDesktopRechargePay'
import { useUserStore } from '@/stores/user'
import { checkLogin } from '@/utils/common'
import { promptRealnameAuth } from '@/utils/realnameGate'
import { DEPOSIT_RECHARGE_AMOUNT } from '@/constants/deposit'
import { getDefaultThirdPartyPayType, isThirdPartyPayHidden } from '@/utils/payPlatformFilter'

const showAlipayPay = !isThirdPartyPayHidden('alipay')

const emit = defineEmits<{
  success: []
}>()

const userStore = useUserStore()
const { qrVisible, qrSrc, qrOrderNo, qrPayType, qrBizType, submitting, submitRechargeOrder } = useDesktopRechargePay()

const visible = ref(false)
const payMethod = ref<'wechat' | 'alipay'>(getDefaultThirdPartyPayType())
const agreed = ref(false)

const open = () => {
  if (!checkLogin()) return
  agreed.value = false
  visible.value = true
}

const onConfirm = async () => {
  if (submitting.value) return
  if (!checkLogin()) return
  if (!(await promptRealnameAuth())) return
  if (!agreed.value) {
    ElMessage.warning('请先阅读并同意保证金充值说明')
    return
  }

  const ok = await submitRechargeOrder({
    recharge_type: 'deposit_accompany',
    pay_type: payMethod.value,
    amount: DEPOSIT_RECHARGE_AMOUNT
  })
  if (ok && qrVisible.value) {
    visible.value = false
  }
}

const onPaySuccess = async () => {
  ElMessage.success('保证金充值成功')
  await userStore.getUser(true)
  emit('success')
}

defineExpose({ open })
</script>

<style lang="scss">
.pw-deposit-dialog.el-dialog {
  border-radius: 16px;
}

.pw-deposit-dialog .el-dialog__header {
  display: none;
}
</style>
