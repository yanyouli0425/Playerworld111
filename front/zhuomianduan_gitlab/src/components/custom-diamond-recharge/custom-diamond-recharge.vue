<template>
  <div class="inline-flex" v-bind="$attrs">
    <el-button class="!h-12 !px-4 !rounded-[10px] !border-0 !text-white"
      :style="{ backgroundImage: 'linear-gradient(360deg, #59A3FF 0%, #4ACEF9 100%)' }" @click="openDialog">
      <img :src="diamondIcon" alt="" class="size-6" />
      <div class="text-[16px] pl-2">钻石充值</div>
    </el-button>

    <el-dialog v-model="visible" :show-close="false" align-center width="520px" class="pw-diamond-dialog"
      :append-to-body="true" @open="onDialogOpen">
      <div class="px-2 pt-1 pb-2" v-loading="packagesLoading">
        <div class="flex items-center justify-between">
          <div class="text-[22px] font-semibold text-[#333]">钻石充值</div>
          <div class="flex size-7 cursor-pointer select-none items-center justify-center" role="button" tabindex="0"
            @click="visible = false">
            <img :src="dialogCloseIcon" class="size-6 object-contain" alt="关闭" />
          </div>
        </div>

        <div class="mt-4 text-[16px] text-[#969799]">选择充值额度</div>

        <div v-if="!packages.length && !packagesLoading" class="py-8 text-center text-[14px] text-[#999]">
          暂无充值套餐
        </div>

        <div v-else class="mt-3 grid grid-cols-2 gap-4">
          <div v-for="opt in displayOptions" :key="String(opt.id)"
            class="rounded-[10px] overflow-hidden border cursor-pointer select-none"
            :class="String(selectedId) === String(opt.id) ? 'border-[#59A3FF]' : 'border-[#ECF4FF]'"
            @click="selectedId = opt.id" role="button" tabindex="0">
            <div class="h-[56px] bg-white flex items-center justify-center gap-2 relative">
              <div class="text-[16px] text-[#333]">{{ opt.diamond_amount }}钻石</div>
              <img :src="diamondIcon" alt="" class="size-6" />
              <span v-if="Number(opt.bonus_diamond) > 0"
                class="absolute right-0 top-0 rounded-bl-lg rounded-tr-lg bg-[#59A3FF] px-2 py-0.5 text-[10px] text-white">
                赠{{ opt.bonus_diamond }}
              </span>
            </div>
            <div class="h-[30px] flex items-center justify-center text-white text-[14px]" :class="String(selectedId) === String(opt.id)
              ? 'bg-[#59A3FF]'
              : 'bg-[linear-gradient(180deg,_#59A3FF_0%,_#92C3FF_100%)]'
              ">
              ¥ {{ opt.pay_amount }}
            </div>
          </div>
        </div>

        <div class="mt-3 rounded-[12px] border border-[#ECF4FF] bg-white p-3 flex flex-col gap-3">
          <div class="text-[14px] text-[#969799]">选择支付方式</div>
          <div class="flex gap-3">
            <!-- <div
            class="w-[110px] h-[110px] rounded-[8px] border border-[#D8D8D8] overflow-hidden bg-[#F8FBFF] flex items-center justify-center text-[12px] text-[#999] text-center px-2">
            确认充值后展示二维码
          </div> -->

            <div class="flex-1 min-w-0 flex flex-col justify-center gap-4">
              <div class="flex items-center justify-between cursor-pointer select-none" @click="payMethod = 'wechat'"
                role="button" tabindex="0">
                <div class="flex items-center gap-2">
                  <img class="size-6 object-contain" :src="wechatIcon" alt="微信支付" />
                  <div class="text-[14px] text-[#333]">微信支付</div>
                </div>
                <div class="size-4 rounded-full border flex items-center justify-center"
                  :class="payMethod === 'wechat' ? 'border-[#59A3FF]' : 'border-[#D8D8D8]'">
                  <div v-if="payMethod === 'wechat'" class="size-2 rounded-full bg-[#59A3FF]" />
                </div>
              </div>

              <div v-if="showAlipayPay" class="flex items-center justify-between cursor-pointer select-none"
                @click="payMethod = 'alipay'" role="button" tabindex="0">
                <div class="flex items-center gap-2">
                  <img class="size-6 object-contain" :src="aliIcon" alt="支付宝支付" />
                  <div class="text-[14px] text-[#333]">支付宝支付</div>
                </div>
                <div class="size-4 rounded-full border flex items-center justify-center"
                  :class="payMethod === 'alipay' ? 'border-[#59A3FF]' : 'border-[#D8D8D8]'">
                  <div v-if="payMethod === 'alipay'" class="size-2 rounded-full bg-[#59A3FF]" />
                </div>
              </div>
            </div>
          </div>
        </div>

        <label class="mt-4 flex cursor-pointer items-center gap-2 text-[13px] text-[#666]">
          <el-checkbox v-model="agreed" />
          <span>
            请阅读并同意
            <router-link class="text-[#59A3FF] hover:underline" to="/help/recharge-protocol" @click.stop>
              《充值协议》
            </router-link>
          </span>
        </label>

        <div
          class="mt-4 h-[44px] rounded-[10px] text-white flex items-center justify-center cursor-pointer select-none bg-[linear-gradient(180deg,_#59A3FF_0%,_#92C3FF_100%)]"
          :class="submitting || !packages.length ? 'opacity-60 pointer-events-none' : ''" @click="onConfirm"
          role="button" tabindex="0">
          {{ submitting ? '提交中…' : '确认充值' }}
        </div>
      </div>
    </el-dialog>

    <recharge-qr-pay-dialog v-model="qrVisible" :qr-src="qrSrc" :order-no="qrOrderNo" :pay-type="qrPayType"
      :biz-type="qrBizType" @success="onPaySuccess" />
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'CustomDiamondRecharge', inheritAttrs: false })

import { computed, ref } from 'vue'
import { ElMessage } from 'element-plus'
import diamondIcon from '@/assets/common/diamond.png'
import dialogCloseIcon from '@/assets/common/dialog_close.png'
import wechatIcon from '@/assets/common/wechat.png'
import aliIcon from '@/assets/common/ali.png'
import { get_diamond_package_list, type DiamondPackage } from '@/api/recharge'
import RechargeQrPayDialog from '@/components/recharge-qr-pay-dialog/recharge-qr-pay-dialog.vue'
import { useDesktopRechargePay } from '@/composables/useDesktopRechargePay'
import { useUserStore } from '@/stores/user'
import { checkLogin } from '@/utils/common'
import { promptRealnameAuth } from '@/utils/realnameGate'
import { getDefaultThirdPartyPayType, isThirdPartyPayHidden } from '@/utils/payPlatformFilter'

const userStore = useUserStore()
const showAlipayPay = !isThirdPartyPayHidden('alipay')
const { qrVisible, qrSrc, qrOrderNo, qrPayType, qrBizType, submitting, submitRechargeOrder } = useDesktopRechargePay()

const visible = ref(false)
const packagesLoading = ref(false)
const packages = ref<DiamondPackage[]>([])
const selectedId = ref<string | number | null>(null)
const payMethod = ref<'wechat' | 'alipay'>(getDefaultThirdPartyPayType())
const agreed = ref(false)

const displayOptions = computed(() => packages.value)

const loadPackages = async () => {
  packagesLoading.value = true
  try {
    const res = await get_diamond_package_list()
    const list = (res as { list?: DiamondPackage[] })?.list ?? (Array.isArray(res) ? res : [])
    packages.value = Array.isArray(list) ? list : []
    if (packages.value.length) {
      selectedId.value = packages.value[0].id
    }
  } catch (e: any) {
    ElMessage.error(e?.message || '加载套餐失败')
    packages.value = []
  } finally {
    packagesLoading.value = false
  }
}

const onDialogOpen = () => {
  if (!packages.value.length) void loadPackages()
}

const openDialog = () => {
  if (!checkLogin()) return
  visible.value = true
}

const onConfirm = async () => {
  if (submitting.value || !selectedId.value) return
  if (!checkLogin()) return
  if (!(await promptRealnameAuth())) return
  if (!agreed.value) {
    ElMessage.warning('请先阅读并同意充值协议')
    return
  }

  const ok = await submitRechargeOrder({
    recharge_type: 'diamond',
    pay_type: payMethod.value,
    package_id: Number(selectedId.value)
  })
  if (ok && qrVisible.value) {
    visible.value = false
  }
}

const onPaySuccess = async () => {
  ElMessage.success('充值成功')
  await userStore.getUser(true)
}

defineExpose({
  open: openDialog
})
</script>

<style lang="scss" scoped></style>
