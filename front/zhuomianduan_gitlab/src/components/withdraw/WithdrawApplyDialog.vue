<template>
  <el-dialog
    v-model="visible"
    :show-close="false"
    align-center
    width="520px"
    class="pw-withdraw-apply-dialog"
    :append-to-body="true"
    @open="onOpen">
    <div class="relative px-1 pb-1">
      <button
        type="button"
        class="absolute right-0 top-0 z-10 flex size-8 cursor-pointer items-center justify-center border-0 bg-transparent p-0"
        aria-label="关闭"
        @click="visible = false">
        <img :src="dialogCloseIcon" class="size-6 object-contain" alt="" />
      </button>

      <div class="pr-10">
        <div class="text-[22px] font-semibold text-[#333]">申请提现</div>
      </div>

      <div class="mt-5">
        <div class="text-[14px] text-[#969799] mb-2">提现金额</div>
        <div class="flex items-center border-b border-[#ECF4FF] pb-3">
          <span class="text-[28px] font-bold text-[#333] mr-2">¥</span>
          <input
            v-model="amount"
            type="text"
            inputmode="decimal"
            class="flex-1 min-w-0 border-0 bg-transparent text-[28px] font-bold text-[#333] outline-none placeholder:font-normal placeholder:text-[#ccc] placeholder:text-[16px]"
            placeholder="请输入提现金额" />
        </div>
        <div class="mt-2 flex items-center justify-between text-[13px]">
          <div class="text-[#969799]">
            {{ balanceLabel }}
            <span class="text-[#333] font-medium tabular-nums">¥ {{ availableBalance }}</span>
            <button type="button" class="ml-2 text-[#59A3FF] hover:underline" @click="fillAll">全部提现</button>
          </div>
          <span v-if="showFee" class="text-[#969799] tabular-nums">手续费：¥ {{ feeText }}</span>
        </div>
      </div>

      <div class="mt-6">
        <div class="text-[14px] text-[#333] font-medium mb-3">选择提现账户</div>
        <div class="rounded-[10px] border border-[#E8E8E8] overflow-hidden max-h-[220px] overflow-y-auto bg-white">
          <template v-if="accountList.length">
            <div
              v-for="item in accountList"
              :key="String(item.id)"
              class="flex items-center justify-between px-4 py-3 border-b border-[#F5F5F5] last:border-b-0 cursor-pointer hover:bg-[#FAFCFF]"
              @click="selectedAccountId = item.id">
              <div class="flex items-center gap-3 min-w-0">
                <img v-if="isWechatType(item.type)" :src="wechatIcon" class="size-9 shrink-0" alt="" />
                <img v-else-if="isAlipayType(item.type)" :src="aliIcon" class="size-9 shrink-0" alt="" />
                <span
                  v-else
                  class="size-9 shrink-0 rounded-full bg-[#FFB020] text-white text-[12px] font-bold flex items-center justify-center">
                  银
                </span>
                <div class="min-w-0">
                  <div class="text-[14px] text-[#333] truncate">
                    {{ getPaymentTypeName(item.type) }}
                    <span v-if="item.real_name" class="text-[#999]">({{ maskRealName(item.real_name) }})</span>
                  </div>
                  <div class="text-[12px] text-[#999] mt-0.5 truncate">
                    <template v-if="isBankType(item.type) && item.bank_name">{{ item.bank_name }}</template>
                    {{ maskAccountInfo(item.bank_account || item.account || item.mobile) }}
                  </div>
                </div>
              </div>
              <span
                class="size-4 shrink-0 rounded-full border-2 flex items-center justify-center transition"
                :class="
                  String(selectedAccountId) === String(item.id)
                    ? 'border-[#59A3FF] bg-[#59A3FF]'
                    : 'border-[#D8D8D8] bg-white'
                ">
                <span v-if="String(selectedAccountId) === String(item.id)" class="size-1.5 rounded-full bg-white" />
              </span>
            </div>
          </template>
          <div v-else class="py-10 text-center text-[14px] text-[#999]">暂无提现账户</div>
        </div>

        <button
          type="button"
          class="mt-4 w-full h-10 rounded-[8px] border border-[#59A3FF] bg-[#EFF6FF] text-[14px] font-medium text-[#59A3FF] transition hover:bg-[#E0EFFF]"
          @click="openAccountManage">
          管理提现账户
        </button>
      </div>

      <label v-if="requireAgree" class="mt-5 flex cursor-pointer items-center gap-2 text-[13px] text-[#666]">
        <el-checkbox v-model="agreed" />
        <span>
          请阅读并同意
          <router-link class="text-[#59A3FF] hover:underline" to="/help/withdraw-notice" @click.stop>
            《提现须知》
          </router-link>
        </span>
      </label>

      <div
        class="mt-6 h-[44px] rounded-[10px] text-white text-[16px] font-medium flex items-center justify-center cursor-pointer select-none bg-[linear-gradient(180deg,_#59A3FF_0%,_#92C3FF_100%)]"
        :class="!canSubmit || submitting ? 'opacity-60 pointer-events-none' : ''"
        @click="onSubmit">
        {{ submitting ? '提交中…' : '确认提现' }}
      </div>
    </div>
  </el-dialog>

  <payment-account-manage-dialog ref="accountManageRef" @changed="loadAccounts" />

  <payment-password-dialog
    v-model="pwdVisible"
    title="确认提现"
    tips="请输入 6 位交易密码"
    :verify-on-confirm="false"
    :loading="submitting"
    @confirm="onPasswordConfirm" />
</template>

<script setup lang="ts">
defineOptions({ name: 'WithdrawApplyDialog' })

import { computed, ref } from 'vue'
import { ElMessage } from 'element-plus'
import dialogCloseIcon from '@/assets/common/dialog_close.png'
import wechatIcon from '@/assets/common/wechat.png'
import aliIcon from '@/assets/common/ali.png'
import PaymentAccountManageDialog from '@/components/withdraw/PaymentAccountManageDialog.vue'
import PaymentPasswordDialog from '@/components/payment-password-dialog/payment-password-dialog.vue'
import { apply_withdraw_deposit } from '@/api/deposit'
import { apply_withdraw, get_payment_account_list, get_withdraw_config } from '@/api/income'
import { checkLogin } from '@/utils/common'
import {
  getPaymentTypeName,
  isAlipayType,
  isBankType,
  isWechatType,
  maskAccountInfo,
  maskRealName,
  parsePaymentAccountList,
  type PaymentAccountItem
} from '@/utils/paymentAccount'

const props = withDefaults(
  defineProps<{
    /** deposit 保证金提现；income 收益提现 */
    mode?: 'deposit' | 'income'
    /** 可提现余额（元） */
    availableBalance?: string | number
    /** 余额文案前缀 */
    balanceLabel?: string
    /** 收益提现 target_type（与 App roleStore.role 一致） */
    targetType?: string
    targetId?: number | string
    /** 收益提现需勾选提现须知 */
    requireAgree?: boolean
  }>(),
  {
    mode: 'deposit',
    availableBalance: '0.00',
    balanceLabel: '可提现金额',
    targetType: 'user',
    targetId: '',
    requireAgree: false
  }
)

const emit = defineEmits<{
  success: []
}>()

const visible = ref(false)
const agreed = ref(false)
const amount = ref('')
const selectedAccountId = ref<string | number | null>(null)
const accountList = ref<PaymentAccountItem[]>([])
const submitting = ref(false)
const pwdVisible = ref(false)
const accountManageRef = ref<InstanceType<typeof PaymentAccountManageDialog> | null>(null)

const withdrawConfig = ref({
  fee_rate: 0,
  min_amount: 0,
  max_amount: 0,
  daily_limit: 0
})

const availableBalance = computed(() => {
  const n = parseFloat(String(props.availableBalance ?? 0))
  return Number.isFinite(n) ? n.toFixed(2) : '0.00'
})

const showFee = computed(() => props.mode === 'income')

const feeText = computed(() => {
  if (!amount.value) return '0.00'
  const val = Number(amount.value)
  if (!Number.isFinite(val)) return '0.00'
  const rate = Number(withdrawConfig.value.fee_rate) || 0
  return ((val * rate) / 100).toFixed(2)
})

const canSubmit = computed(() => {
  const val = Number(amount.value)
  return val > 0 && selectedAccountId.value != null
})

const loadAccounts = async () => {
  try {
    const data = await get_payment_account_list()
    accountList.value = parsePaymentAccountList(data)
    if (!accountList.value.length) {
      selectedAccountId.value = null
      return
    }
    if (selectedAccountId.value == null) {
      const def = accountList.value.find(i => Number(i.is_default) === 1)
      selectedAccountId.value = def?.id ?? accountList.value[0].id
    }
  } catch {
    accountList.value = []
  }
}

const loadWithdrawConfig = async () => {
  if (props.mode !== 'income') return
  try {
    const data = await get_withdraw_config()
    if (data && typeof data === 'object') {
      withdrawConfig.value = { ...withdrawConfig.value, ...(data as object) }
    }
  } catch {
    /* ignore */
  }
}

const requireAgree = computed(() => props.requireAgree || props.mode === 'income')

const onOpen = () => {
  amount.value = ''
  agreed.value = false
  void loadAccounts()
  void loadWithdrawConfig()
}

const fillAll = () => {
  let val = parseFloat(availableBalance.value)
  const { daily_limit, max_amount } = withdrawConfig.value
  if (props.mode === 'income') {
    if (daily_limit > 0 && val > daily_limit) val = daily_limit
    if (max_amount > 0 && val > max_amount) val = max_amount
  }
  amount.value = String(val)
}

const openAccountManage = () => {
  accountManageRef.value?.open?.()
}

const onSubmit = () => {
  if (!checkLogin()) return
  if (requireAgree.value && !agreed.value) {
    ElMessage.warning('请先阅读并同意提现须知')
    return
  }
  const val = Number(amount.value)
  if (!val || val <= 0) {
    ElMessage.warning('请输入提现金额')
    return
  }
  if (val > parseFloat(availableBalance.value)) {
    ElMessage.warning(props.mode === 'deposit' ? '保证金余额不足' : '余额不足')
    return
  }
  if (props.mode === 'income') {
    const min = withdrawConfig.value.min_amount || 100
    if (val < min) {
      ElMessage.warning(`最低提现金额${min}元`)
      return
    }
    if (withdrawConfig.value.max_amount > 0 && val > withdrawConfig.value.max_amount) {
      ElMessage.warning(`单笔最高提现金额${withdrawConfig.value.max_amount}元`)
      return
    }
  }
  if (!selectedAccountId.value) {
    ElMessage.warning('请选择提现账户')
    return
  }
  pwdVisible.value = true
}

const onPasswordConfirm = async (password: string) => {
  submitting.value = true
  try {
    if (props.mode === 'deposit') {
      await apply_withdraw_deposit({
        amount: parseFloat(amount.value),
        payment_account_id: selectedAccountId.value!,
        trade_password: password
      })
    } else {
      await apply_withdraw({
        target_type: props.targetType,
        target_id: props.targetId,
        amount: amount.value,
        payment_account_id: selectedAccountId.value!,
        trade_password: password
      })
    }
    ElMessage.success('申请提现成功')
    visible.value = false
    pwdVisible.value = false
    emit('success')
  } finally {
    submitting.value = false
  }
}

const open = () => {
  if (!checkLogin()) return
  visible.value = true
}

defineExpose({ open })
</script>

<style lang="scss">
.pw-withdraw-apply-dialog.el-dialog {
  border-radius: 16px;
}
.pw-withdraw-apply-dialog .el-dialog__header {
  display: none;
}
</style>
