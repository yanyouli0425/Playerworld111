<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 min-h-0 overflow-hidden">
      <div class="flex items-center justify-end gap-4 shrink-0">
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div class="flex-1 min-h-0 flex flex-col rounded-[20px] bg-white border border-[#ECF4FF] overflow-hidden">
        <div class="shrink-0 px-6 md:px-8 pt-6 border-b border-[#F0F0F0]">
          <h2 class="text-[16px] font-semibold text-[#333]">注销须知</h2>
        </div>

        <div class="flex-1 min-h-0 overflow-y-auto px-6 md:px-8 py-4">
          <div v-if="loading" class="text-center text-[#969799] py-12">加载中...</div>
          <div v-else class="protocol-rich text-[14px] text-[#333] leading-relaxed" v-html="richTxt" />
        </div>

        <div class="shrink-0 px-6 md:px-8 py-4 border-t border-[#F0F0F0] flex flex-col gap-4">
          <label class="flex items-center gap-2 cursor-pointer select-none">
            <el-checkbox v-model="isAgreed" />
            <span class="text-[13px] text-[#666]">我已阅读并同意《注销协议》</span>
          </label>

          <div class="flex gap-4">
            <el-button class="!flex-1 !h-11 !rounded-[10px]" plain @click="onConfirmCancelClick">确认注销</el-button>
            <el-button
              class="!flex-1 !h-11 !rounded-[10px] !border-0 !text-white"
              :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
              @click="onThinkAgain">
              再考虑一下
            </el-button>
          </div>
        </div>
      </div>
    </div>

    <el-dialog
      v-model="showVerify"
      title="安全验证"
      width="540px"
      align-center
      destroy-on-close
      class="pw-dialog-cancel"
      @closed="resetOtp">
      <p class="text-[13px] text-[#666] text-center">为了您的账号安全，请进行验证</p>
      <p class="text-center text-[18px] font-semibold text-[#333] mt-3">{{ maskPhone(mobile) }}</p>

      <div class="mt-8 flex flex-nowrap justify-center items-center gap-2">
        <el-input
          v-for="(_, i) in 6"
          :key="i"
          :ref="el => setOtpRef(el, i)"
          v-model="otpDigits[i]"
          class="otp-cell shrink-0"
          maxlength="1"
          input-style="text-align: center; font-size: 18px;"
          @input="val => onOtpInput(i, val)"
          @keydown="(e: Event) => onOtpKeydown(i, e as KeyboardEvent)"
          @paste="onOtpPaste" />
      </div>

      <div class="mt-6 text-center">
        <el-button link type="primary" :disabled="!!cd || sending" @click="sendSms">
          {{ cd ? `${cd}s 后重新获取` : '获取验证码' }}
        </el-button>
      </div>

      <template #footer>
        <el-button @click="showVerify = false">取消</el-button>
        <el-button type="danger" :loading="canceling" @click="handleConfirmCancel">确认注销</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'SettingsCancelAccount' })

import type { InputInstance } from 'element-plus'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { cancel_account, get_agreement_detail, send_code } from '@/api/user'
import { useLoginStore } from '@/stores/login'
import { useUserStore } from '@/stores/user'

/** 与手机端 cancel-account 一致：注销须知协议 id */
const CANCEL_PROTOCOL_ID = 5

const router = useRouter()
const userStore = useUserStore()
const loginStore = useLoginStore()

const richTxt = ref('')
const loading = ref(true)
const isAgreed = ref(false)
const showVerify = ref(false)
const otpDigits = ref<string[]>(Array.from({ length: 6 }, () => ''))
const otpRefs = ref<(InputInstance | null)[]>([])
const captcha = computed(() => otpDigits.value.join(''))
const cd = ref(0)
const sending = ref(false)
const canceling = ref(false)

const mobile = computed(() => String(userStore.userinfo?.mobile || ''))

const maskPhone = (phone: string) => {
  if (!phone || phone.length < 11) return phone || '—'
  return phone.replace(/(\d{3})\d{4}(\d{4})/, '$1****$2')
}

const resetOtp = () => {
  otpDigits.value = Array.from({ length: 6 }, () => '')
}

const setOtpRef = (el: unknown, i: number) => {
  if (el) otpRefs.value[i] = el as InputInstance
}

const onOtpInput = (index: number, val: string) => {
  const v = val.replace(/\D/g, '').slice(-1)
  otpDigits.value[index] = v
  if (v && index < 5) {
    nextTick(() => otpRefs.value[index + 1]?.focus?.())
  }
}

const onOtpKeydown = (index: number, e: KeyboardEvent) => {
  if (e.key === 'Backspace' && !otpDigits.value[index] && index > 0) {
    otpRefs.value[index - 1]?.focus?.()
  }
}

const onOtpPaste = (e: ClipboardEvent) => {
  const text = e.clipboardData?.getData('text')?.replace(/\D/g, '').slice(0, 6) || ''
  if (!text) return
  e.preventDefault()
  text.split('').forEach((c, i) => {
    if (i < 6) otpDigits.value[i] = c
  })
}

let timer: ReturnType<typeof setInterval> | null = null
const startCd = () => {
  cd.value = 60
  timer = setInterval(() => {
    cd.value -= 1
    if (cd.value <= 0 && timer) {
      clearInterval(timer)
      timer = null
    }
  }, 1000)
}

const loadProtocol = async () => {
  loading.value = true
  try {
    const res: any = await get_agreement_detail({ id: CANCEL_PROTOCOL_ID })
    const data = res?.content != null || res?.title != null ? res : res?.data || {}
    richTxt.value = String(data?.content ?? '')
  } catch {
    richTxt.value = ''
  } finally {
    loading.value = false
  }
}

const onConfirmCancelClick = () => {
  if (!isAgreed.value) {
    ElMessage.warning('请先同意注销协议')
    return
  }
  ElMessageBox({
    title: '温馨提示',
    message: '注销后账号将无法恢复，请确认您已了解相关风险。点击「同意」后将进入手机验证环节以完成注销。',
    showCancelButton: true,
    confirmButtonText: '同意',
    cancelButtonText: '不同意',
    customClass: 'pw-protocol-message-box',
    confirmButtonClass: '!border-0'
  })
    .then(() => {
      showVerify.value = true
    })
    .catch(() => {})
}

const onThinkAgain = () => {
  router.push('/home/companion')
}

const sendSms = async () => {
  if (!mobile.value) {
    ElMessage.warning('未获取到手机号')
    return
  }
  if (cd.value > 0 || sending.value) return
  sending.value = true
  try {
    await send_code({
      mobile: mobile.value,
      template_code: 'user_cancel_account'
    })
    ElMessage.success('验证码已发送')
    startCd()
  } catch {
  } finally {
    sending.value = false
  }
}

const handleConfirmCancel = async () => {
  if (captcha.value.length !== 6) {
    ElMessage.warning('请输入6位验证码')
    return
  }
  canceling.value = true
  try {
    await cancel_account({ captcha: captcha.value })
    showVerify.value = false
    ElMessage.success('注销成功')
    setTimeout(async () => {
      await loginStore.logout(true)
      router.replace('/login')
    }, 800)
  } catch {
  } finally {
    canceling.value = false
  }
}

onMounted(async () => {
  await userStore.getUser(true)
  await loadProtocol()
})

onBeforeUnmount(() => {
  if (timer) clearInterval(timer)
})
</script>

<style scoped>
.protocol-rich :deep(img) {
  max-width: 100%;
  height: auto;
}
.protocol-rich :deep(p) {
  margin: 0.35em 0;
}

:deep(.otp-cell) {
  width: 44px;
  flex: 0 0 44px;
}
:deep(.otp-cell .el-input__wrapper) {
  border-radius: 10px !important;
  background-color: #f4f9ff;
}
</style>

<style lang="scss">
/* 与登录页 custom-protocol 协议弹窗一致（MessageBox 挂载在 body） */
.pw-protocol-message-box {
  border-radius: 18px !important;
  padding-left: 20px !important;
  padding-right: 20px !important;
  border: 1px solid rgba(236, 244, 255, 1) !important;
}
</style>
