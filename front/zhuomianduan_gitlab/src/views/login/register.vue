<template>
  <div class="min-h-screen w-full flex items-center justify-center p-10">
    <div
      class="w-[1160px] max-w-[calc(100vw-60px)] h-[620px] rounded-[18px] overflow-hidden bg-white/90 backdrop-blur border border-white/70 shadow-[0_18px_60px_rgba(16,24,40,0.18)] flex">
      <div class="w-[560px] relative overflow-hidden" :style="{
        backgroundImage: `url(${leftBg})`,
        backgroundRepeat: 'no-repeat',
        backgroundPosition: 'center',
        backgroundSize: 'cover'
      }"></div>

      <div class="flex-1 min-w-0 relative flex-col flex-center px-24 py-12">
        <div
          class="absolute top-5 right-5 size-8 rounded-full bg-[#F3F4F6] flex items-center justify-center cursor-pointer select-none"
          role="button" tabindex="0" @click="onClose">
          <el-icon size="16" color="#6B7280">
            <Close />
          </el-icon>
        </div>

        <div class="text-[22px] text-[#333] w-full font-semibold">
          {{ pageType === 'register' ? '用户注册' : '忘记密码' }}
        </div>
        <div class="mt-2 text-[13px] text-[#969799] w-full">
          {{ pageType === 'register' ? '请填写以下信息完成注册' : '请填写以下信息完成重置密码' }}
        </div>

        <div class="mt-6 flex flex-col w-full gap-4">
          <el-input v-model="form.mobile" class="el-input-height-48 el-input-radius-14" placeholder="请输入手机号"
            maxlength="11" @keyup.enter="onSubmit" />

          <el-input v-model="form.captcha" class="el-input-height-48 el-input-radius-14" placeholder="请输入验证码"
            maxlength="6" @keyup.enter="onSubmit">
            <template #suffix>
              <div
                class="h-8 px-4 rounded-[8px] bg-[#59A3FF] text-white text-[12px] flex items-center justify-center cursor-pointer select-none"
                :class="countdown > 0 ? 'opacity-60 pointer-events-none' : ''" role="button" tabindex="0"
                @click="onSendCode">
                {{ countdown > 0 ? `${countdown}s` : '获取验证码' }}
              </div>
            </template>
          </el-input>

          <el-input v-model="form.password" class="el-input-height-48 el-input-radius-14" placeholder="请输入新密码"
            type="password" show-password @keyup.enter="onSubmit" />

          <el-input v-model="form.passwordConfirm" class="el-input-height-48 el-input-radius-14" placeholder="请再次输入新密码"
            type="password" show-password @keyup.enter="onSubmit" />

          <el-input v-if="pageType === 'register'" v-model="form.inviteCode"
            class="el-input-height-48 el-input-radius-14" placeholder="请输入推荐码（选填）" @keyup.enter="onSubmit" />
        </div>

        <div class="mt-8 w-full">
          <div
            class="h-11 w-full rounded-[10px] text-white flex items-center justify-center cursor-pointer select-none bg-[#59A3FF]"
            :class="submitting ? 'opacity-60 pointer-events-none' : ''" role="button" tabindex="0" @click="onSubmit">
            {{ submitting ? '提交中...' : pageType === 'register' ? '注册并登录' : '确认重置' }}
          </div>

          <div
            class="mt-4 h-11 w-full rounded-[10px] bg-white border border-[#59A3FF] text-[#59A3FF] flex items-center justify-center cursor-pointer select-none"
            role="button" tabindex="0" @click="goLogin">
            返回登录
          </div>
        </div>

        <div v-if="pageType === 'register'" class="mt-6 flex w-full items-center justify-center">
          <custom-protocol ref="protocolRef" v-model="agreed" @open-service="onOpenService"
            @open-privacy="onOpenPrivacy" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { Close } from '@element-plus/icons-vue'
import { mobile_register, retrieve_password, send_code } from '@/api/user'
import { useLoginStore } from '@/stores/login'
import { useUserStore } from '@/stores/user'
import { isMobileValid } from '@/utils/common'
import leftBg from '@/assets/login/login.jpg'

type PageType = 'register' | 'forget'

const route = useRoute()
const router = useRouter()
const loginStore = useLoginStore()
const userStore = useUserStore()

const redirect = computed(() => String(route.query.redirect || ''))
const pageType = computed<PageType>(() => (route.query.type === 'forget' ? 'forget' : 'register'))

const agreed = ref(false)
const submitting = ref(false)
const protocolRef = ref<{ open?: () => Promise<boolean> } | null>(null)

const form = reactive({
  mobile: '',
  captcha: '',
  password: '',
  passwordConfirm: '',
  inviteCode: ''
})

let timer: number | null = null
const countdown = ref(0)

const onOpenService = () => {
  router.push('/login/protocol/1')
}

const onOpenPrivacy = () => {
  router.push('/login/protocol/2')
}

const startCountdown = (seconds: number) => {
  countdown.value = seconds
  if (timer) window.clearInterval(timer)
  timer = window.setInterval(() => {
    countdown.value -= 1
    if (countdown.value <= 0 && timer) {
      window.clearInterval(timer)
      timer = null
    }
  }, 1000)
}

const smsTemplateCode = computed(() => (pageType.value === 'forget' ? 'user_retrieve_pwd' : 'user_register'))

const onSendCode = async () => {
  if (!isMobileValid(form.mobile)) {
    ElMessage.error('请输入正确手机号')
    return
  }
  if (countdown.value > 0) return
  await send_code({ mobile: form.mobile.trim(), template_code: smsTemplateCode.value })
  ElMessage.success('验证码已发送')
  startCountdown(60)
}

const validateForm = () => {
  if (!isMobileValid(form.mobile)) {
    ElMessage.error('请输入正确手机号')
    return false
  }
  if (!String(form.captcha || '').trim()) {
    ElMessage.error('请输入验证码')
    return false
  }
  if (!String(form.password || '').trim()) {
    ElMessage.error('请输入密码')
    return false
  }
  if (form.password !== form.passwordConfirm) {
    ElMessage.error('两次输入的密码不一致')
    return false
  }
  return true
}

const doRegister = async () => {
  const data: any = await mobile_register({
    mobile: form.mobile.trim(),
    password: form.password,
    captcha: form.captcha.trim(),
    invite_code: form.inviteCode.trim() || undefined
  })
  const userInfo = data?.userInfo || data?.userinfo || data?.data?.userInfo || {}
  const token = userInfo?.token || data?.token || ''
  loginStore.setToken(String(token || ''))
  await userStore.getUser(true)
  ElMessage.success('注册成功')
  router.replace(redirect.value || '/home/companion')
}

const doResetPassword = async () => {
  await retrieve_password({
    type: 'mobile',
    account: form.mobile.trim(),
    captcha: form.captcha.trim(),
    password: form.password
  })
  ElMessage.success('密码重置成功')
  router.replace({ path: '/login', query: redirect.value ? { redirect: redirect.value } : {} })
}

const doSubmit = async () => {
  if (submitting.value) return
  submitting.value = true
  try {
    if (pageType.value === 'forget') await doResetPassword()
    else await doRegister()
  } finally {
    submitting.value = false
  }
}

const onSubmit = async () => {
  if (!validateForm()) return

  if (pageType.value === 'register' && !agreed.value) {
    const ok = await protocolRef.value?.open?.()
    if (!ok) return
  }

  await doSubmit()
}

const goLogin = () => {
  router.replace({ path: '/login', query: redirect.value ? { redirect: redirect.value } : {} })
}

const onClose = () => {
  router.replace('/home/companion')
}

onBeforeUnmount(() => {
  if (timer) window.clearInterval(timer)
  timer = null
})
</script>
