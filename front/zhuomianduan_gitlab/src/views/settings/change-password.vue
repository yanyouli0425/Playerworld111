<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 min-h-0 overflow-hidden">
      <div class="flex items-center justify-between gap-4 shrink-0">
        <div class="min-w-0 flex-1">
          <div
            v-if="step === 2"
            class="h-12 w-fit px-4 flex-center gap-1 bg-white rounded-[10px] text-[#333] text-[16px] font-medium cursor-pointer"
            @click="backToVerify">
            <el-icon><ArrowLeft /></el-icon>
            返回
          </div>
        </div>
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div class="flex-1 min-h-0 flex items-center justify-center overflow-auto pr-1 bg-[#F4F9FF] rounded-xl">
        <!-- 步骤一：身份验证 -->
        <div
          v-if="step === 1"
          class="w-full max-w-[420px] rounded-[16px] bg-white border border-[#ECF4FF] p-8 shadow-[0_8px_24px_rgba(16,24,40,0.06)]">
          <p class="text-center text-[15px] text-[#333] leading-relaxed">为了确认您的身份，需验证手机号</p>

          <div class="mt-8 flex justify-center gap-3">
            <el-input
              v-for="(_, i) in 6"
              :key="i"
              :ref="el => setOtpRef(el, i)"
              v-model="otpDigits[i]"
              class="!w-14 otp-cell"
              maxlength="1"
              input-style="text-align: center; font-size: 18px;"
              @input="val => onOtpInput(i, val)"
              @keydown="(e: Event) => onOtpKeydown(i, e as KeyboardEvent)"
              @paste="onOtpPaste" />
          </div>

          <div class="mt-6 text-center">
            <el-button link type="primary" :disabled="!!countdown || sending" @click="sendSms">
              {{ countdown ? `${countdown}s 后重新获取` : '获取验证码' }}
            </el-button>
          </div>

          <el-button
            class="!mt-8 !w-full !h-11 !rounded-[10px] !border-0 !text-white"
            :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
            @click="goStep2">
            下一步
          </el-button>
        </div>

        <!-- 步骤二：设置新密码 -->
        <div
          v-else
          class="w-full max-w-[480px] rounded-[16px] bg-white border border-[#ECF4FF] p-8 shadow-[0_8px_24px_rgba(16,24,40,0.06)]">
          <div class="flex items-center gap-2">
            <img src="@/assets/common/checked_active.png" alt="success" class="w-4 h-4" />
            <span class="text-[16px] text-[#333]">身份验证成功</span>
          </div>
          <h2 class="mt-4 text-[22px] font-bold text-[#333]">请设置新密码</h2>

          <div class="mt-6 flex-col">
            <span class="text-[#969799] text-[16px]">账号：</span>
            <span class="text-[#333] text-[22px]">{{ maskedMobile }}</span>
          </div>

          <el-form ref="formRef" class="mt-6" :model="pwdForm" :rules="pwdRules" label-position="top">
            <el-form-item label="新密码：" prop="newPassword">
              <el-input
                v-model="pwdForm.newPassword"
                type="password"
                show-password
                placeholder="请输入新密码"
                class="el-input-radius-14 custom-input"
                size="large" />
            </el-form-item>
            <el-form-item label="确认密码：" prop="confirmPassword">
              <el-input
                v-model="pwdForm.confirmPassword"
                type="password"
                show-password
                placeholder="请再次输入新密码"
                class="el-input-radius-14 custom-input"
                size="large" />
            </el-form-item>
          </el-form>

          <el-button
            class="!mt-4 !w-full !h-11 !rounded-[10px] !border-0 !text-white"
            :loading="submitting"
            :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
            @click="submitChange">
            确定
          </el-button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'SettingsPassword' })

import { ArrowLeft } from '@element-plus/icons-vue'
import type { FormInstance, FormRules, InputInstance } from 'element-plus'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { change_password, send_code } from '@/api/user'
import { useLoginStore } from '@/stores/login'
import { useUserStore } from '@/stores/user'

const router = useRouter()
const userStore = useUserStore()
const loginStore = useLoginStore()

const step = ref<1 | 2>(1)
const otpDigits = ref<string[]>(Array.from({ length: 6 }, () => ''))
const otpRefs = ref<(InputInstance | null)[]>([])
const countdown = ref(0)
const sending = ref(false)
const submitting = ref(false)

const pwdForm = reactive({
  newPassword: '',
  confirmPassword: ''
})
const formRef = ref<FormInstance>()

const mobile = computed(() => String(userStore.userinfo?.mobile || ''))

const maskedMobile = computed(() => {
  const m = mobile.value
  if (!m || m.length < 11) return m || '—'
  return m.replace(/(\d{3})\d{4}(\d{4})/, '$1****$2')
})

const captcha = computed(() => otpDigits.value.join(''))

const pwdRules: FormRules = {
  newPassword: [{ required: true, message: '请输入新密码', trigger: 'blur' }],
  confirmPassword: [
    { required: true, message: '请再次输入新密码', trigger: 'blur' },
    {
      validator: (_r, v: string, cb) => {
        if (v !== pwdForm.newPassword) {
          cb(new Error('两次输入的密码不一致'))
          return
        }
        cb()
      },
      trigger: 'blur'
    }
  ]
}

const backToVerify = () => {
  step.value = 1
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
const startCountdown = () => {
  countdown.value = 60
  timer = setInterval(() => {
    countdown.value -= 1
    if (countdown.value <= 0 && timer) {
      clearInterval(timer)
      timer = null
    }
  }, 1000)
}

const sendSms = async () => {
  if (!mobile.value) {
    ElMessage.warning('未获取到手机号，请重新登录')
    return
  }
  if (countdown.value > 0 || sending.value) return
  sending.value = true
  try {
    await send_code({
      mobile: mobile.value,
      template_code: 'user_change_password'
    })
    ElMessage.success('验证码已发送')
    startCountdown()
  } catch {
  } finally {
    sending.value = false
  }
}

const goStep2 = () => {
  if (captcha.value.length !== 6) {
    ElMessage.warning('请输入6位验证码')
    return
  }
  step.value = 2
}

const submitChange = async () => {
  await formRef.value?.validate().catch(() => Promise.reject())
  if (!mobile.value) {
    ElMessage.warning('未获取到手机号')
    return
  }
  submitting.value = true
  try {
    await change_password({
      mobile: mobile.value,
      newPassword: pwdForm.newPassword,
      captcha: captcha.value
    })
    await ElMessageBox.alert('密码修改成功，请重新登录', '提示', {
      confirmButtonText: '确定',
      type: 'success'
    })
    await loginStore.logout(true)
    router.replace('/login')
  } catch {
  } finally {
    submitting.value = false
  }
}

onMounted(async () => {
  await userStore.getUser(true)
})
</script>

<style scoped>
:deep(.otp-cell .el-input__wrapper) {
  border-radius: 10px !important;
  background-color: #f4f9ff;
}

:deep(.custom-input .el-input__wrapper) {
  background-color: #f4f9ff;
}
</style>
