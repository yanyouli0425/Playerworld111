<template>
  <el-dialog
    v-model="visible"
    :show-close="false"
    align-center
    width="520px"
    class="pw-add-account-dialog"
    :append-to-body="true"
    @open="onDialogOpen">
    <div class="relative px-1 pb-2">
      <button
        type="button"
        class="absolute right-0 top-0 flex size-8 cursor-pointer items-center justify-center border-0 bg-transparent p-0"
        aria-label="关闭"
        @click="visible = false">
        <img :src="dialogCloseIcon" class="size-6 object-contain" alt="" />
      </button>

      <div class="pr-10">
        <div class="text-[22px] font-semibold text-[#333]">{{ pageTitle }}</div>
        <p class="mt-2 text-[14px] text-[#969799]">{{ tipText }}</p>
        <p v-if="isAlipay && userMobile" class="mt-1 text-[14px] text-[#666]">支付宝 ({{ maskMobile(userMobile) }})</p>
      </div>

      <div class="mt-5 space-y-4">
        <!-- 微信 -->
        <template v-if="isWechat">
          <div class="pw-form-row">
            <label class="pw-form-label">真实姓名</label>
            <el-input v-model="form.real_name" placeholder="请输入真实姓名" class="pw-form-input" />
          </div>
          <div class="pw-form-row">
            <label class="pw-form-label">手机号</label>
            <el-input v-model="form.mobile" placeholder="请输入" maxlength="11" class="pw-form-input" />
          </div>
          <div>
            <div class="text-[14px] text-[#333] mb-2">上传收款码</div>
            <custom-upload v-model="form.qr_code" :limit="1" :multiple="false" />
          </div>
        </template>

        <!-- 支付宝 -->
        <template v-else-if="isAlipay">
          <div class="pw-form-row">
            <label class="pw-form-label">真实姓名</label>
            <el-input v-model="form.real_name" placeholder="请输入真实姓名" class="pw-form-input" />
          </div>
          <div class="pw-form-row">
            <label class="pw-form-label">支付宝账户</label>
            <el-input v-model="form.account" placeholder="请输入本人支付宝账号" class="pw-form-input" />
          </div>
          <div class="pw-form-row">
            <label class="pw-form-label">再次输入</label>
            <el-input v-model="form.account_confirm" placeholder="请再次输入" class="pw-form-input" />
          </div>
        </template>

        <!-- 银行卡 -->
        <template v-else>
          <div class="pw-form-row">
            <label class="pw-form-label">持卡人姓名</label>
            <el-input
              v-model="form.real_name"
              placeholder="请输入"
              class="pw-form-input"
              :readonly="!!maskedRealName" />
          </div>
          <div class="pw-form-row">
            <label class="pw-form-label">银行账号</label>
            <el-input v-model="form.bank_account" placeholder="请输入" class="pw-form-input" />
          </div>
          <div>
            <div class="text-[14px] text-[#333] mb-3">所属银行</div>
            <div class="flex flex-wrap gap-2">
              <button
                v-for="name in BANK_OPTIONS"
                :key="name"
                type="button"
                class="px-4 py-2 rounded-[8px] text-[14px] border transition"
                :class="
                  form.bank_name === name
                    ? 'border-[#59A3FF] bg-[#59A3FF] text-white'
                    : 'border-[#E8E8E8] bg-white text-[#333] hover:border-[#59A3FF]'
                "
                @click="form.bank_name = name">
                {{ name }}
              </button>
            </div>
          </div>
        </template>
      </div>

      <div
        class="mt-6 h-[44px] rounded-[10px] text-white text-[16px] font-medium flex items-center justify-center cursor-pointer select-none bg-[#59A3FF] hover:bg-[#4A94F0]"
        :class="submitting ? 'opacity-60 pointer-events-none' : ''"
        @click="submit">
        {{ submitting ? '提交中…' : '提交' }}
      </div>

      <p class="mt-4 text-[12px] leading-[20px] text-[#999]">
        <span class="text-[#59A3FF]">提醒：</span>
        {{ reminderText }}
      </p>
    </div>
  </el-dialog>
</template>

<script setup lang="ts">
defineOptions({ name: 'AddPaymentAccountDialog' })

import { computed, reactive, ref } from 'vue'
import { ElMessage } from 'element-plus'
import dialogCloseIcon from '@/assets/common/dialog_close.png'
import CustomUpload from '@/components/custom-upload/custom-upload.vue'
import { add_payment_account, edit_payment_account } from '@/api/income'
import { useUserStore } from '@/stores/user'
import { maskMobile, maskRealName, type PaymentAccountItem } from '@/utils/paymentAccount'

const BANK_OPTIONS = ['中国银行', '建设银行', '农业银行', '工商银行', '交通银行', '民生银行', '浦发银行']

const emit = defineEmits<{
  success: []
}>()

const userStore = useUserStore()

const visible = ref(false)
const accountType = ref<'wechat' | 'alipay' | 'bank'>('alipay')
const editId = ref<string | number | null>(null)
const submitting = ref(false)

const form = reactive({
  real_name: '',
  account: '',
  account_confirm: '',
  mobile: '',
  bank_name: '中国银行',
  bank_account: '',
  qr_code: [] as string[]
})

const isWechat = computed(() => accountType.value === 'wechat')
const isAlipay = computed(() => accountType.value === 'alipay')
const isBank = computed(() => accountType.value === 'bank')

const pageTitle = computed(() => {
  if (isWechat.value) return '添加微信收款账号'
  if (isBank.value) return '添加银行卡收款账号'
  return '添加支付宝收款账号'
})

const tipText = computed(() => {
  if (isWechat.value) return '请绑定本人微信账号'
  if (isBank.value) return '请绑定本人银行卡'
  return '请绑定本人支付宝账号'
})

const reminderText = computed(() => {
  if (isBank.value) {
    return '请确保添加的银行卡账号真实姓名与展示的真实姓名一致，否则将影响您的提现到账情况'
  }
  if (isWechat.value) {
    return '请确保添加的微信账号真实姓名与展示的真实姓名一致，否则将影响您的提现到账情况'
  }
  return '请确保添加的支付宝账号真实姓名与展示的真实姓名一致，否则将影响您的提现到账情况'
})

const userMobile = computed(() => String(userStore.userinfo?.mobile || ''))

const maskedRealName = computed(() => {
  const n = String(userStore.userinfo?.real_name || userStore.userinfo?.nickname || '').trim()
  return n ? maskRealName(n) : ''
})

const resetForm = () => {
  form.real_name = maskedRealName.value || ''
  form.account = ''
  form.account_confirm = ''
  form.mobile = userMobile.value || ''
  form.bank_name = '中国银行'
  form.bank_account = ''
  form.qr_code = []
}

const fillEdit = (item: PaymentAccountItem) => {
  form.real_name = String(item.real_name || '')
  form.account = String(item.account || '')
  form.account_confirm = form.account
  form.mobile = String(item.mobile || '')
  form.bank_name = String(item.bank_name || '中国银行')
  form.bank_account = String(item.bank_account || '')
  const qr = item.qr_code
  form.qr_code = qr ? (Array.isArray(qr) ? (qr as string[]) : [String(qr)]) : []
}

const onDialogOpen = () => {
  if (!editId.value) resetForm()
}

const validate = (): boolean => {
  if (!form.real_name.trim()) {
    ElMessage.warning('请输入真实姓名')
    return false
  }
  if (isWechat.value) {
    if (!/^1[3-9]\d{9}$/.test(form.mobile.trim())) {
      ElMessage.warning('请输入正确手机号')
      return false
    }
    if (!form.qr_code.length) {
      ElMessage.warning('请上传收款码')
      return false
    }
    return true
  }
  if (isAlipay.value) {
    if (!form.account.trim()) {
      ElMessage.warning('请输入支付宝账号')
      return false
    }
    if (form.account.trim() !== form.account_confirm.trim()) {
      ElMessage.warning('两次输入的支付宝账号不一致')
      return false
    }
    return true
  }
  if (!form.bank_account.trim()) {
    ElMessage.warning('请输入银行账号')
    return false
  }
  if (!/^\d{10,30}$/.test(form.bank_account.replace(/\s/g, ''))) {
    ElMessage.warning('银行账号格式不正确')
    return false
  }
  if (!form.bank_name) {
    ElMessage.warning('请选择所属银行')
    return false
  }
  return true
}

const submit = async () => {
  if (submitting.value || !validate()) return

  const params: Record<string, unknown> = {
    type: accountType.value,
    real_name: form.real_name.trim(),
    is_default: 0
  }
  if (editId.value != null) params.account_id = editId.value

  if (isBank.value) {
    params.bank_name = form.bank_name
    params.bank_account = form.bank_account.replace(/\s/g, '')
  } else if (isWechat.value) {
    params.mobile = form.mobile.trim()
    params.qr_code = form.qr_code[0]
  } else {
    params.account = form.account.trim()
  }

  submitting.value = true
  try {
    if (editId.value != null) {
      await edit_payment_account(params)
      ElMessage.success('编辑成功')
    } else {
      await add_payment_account(params)
      ElMessage.success('绑定成功')
    }
    visible.value = false
    emit('success')
  } finally {
    submitting.value = false
  }
}

const open = (type: 'wechat' | 'alipay' | 'bank', item?: PaymentAccountItem) => {
  accountType.value = type
  editId.value = item?.id ?? null
  if (item) fillEdit(item)
  else resetForm()
  visible.value = true
}

defineExpose({ open })
</script>

<style lang="scss">
.pw-add-account-dialog.el-dialog {
  border-radius: 16px;
}
.pw-add-account-dialog .el-dialog__header {
  display: none;
}
.pw-add-account-dialog .pw-form-row {
  display: flex;
  align-items: center;
  gap: 12px;
}
.pw-add-account-dialog .pw-form-label {
  width: 88px;
  flex-shrink: 0;
  font-size: 14px;
  color: #333;
  text-align: left;
}
.pw-add-account-dialog .pw-form-input {
  flex: 1;
}
.pw-add-account-dialog .pw-form-input .el-input__wrapper {
  border-radius: 8px;
  background: #f7f8fa;
  box-shadow: none !important;
}
</style>
