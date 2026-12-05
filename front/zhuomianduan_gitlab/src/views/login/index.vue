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
          {{ mode === 'captcha' ? '验证码登录' : '密码登录' }}
        </div>

        <div class="mt-8 flex flex-col w-full gap-6">
          <el-input v-model="form.mobile" class="el-input-height-48 el-input-radius-14" placeholder="请输入手机号"
            maxlength="11" @keyup.enter="onSubmit" />

          <div class="flex flex-col gap-2">
            <el-input v-if="mode === 'captcha'" v-model="form.captcha" class="el-input-height-48 el-input-radius-14"
              placeholder="请输入验证码" maxlength="6" @keyup.enter="onSubmit">
              <template #suffix>
                <div
                  class="h-8 px-4 rounded-[8px] bg-[#59A3FF] text-white text-[12px] flex items-center justify-center cursor-pointer select-none"
                  :class="countdown > 0 ? 'opacity-60 pointer-events-none' : ''" role="button" tabindex="0"
                  @click="onSendCode">
                  {{ countdown > 0 ? `${countdown}s` : '获取验证码' }}
                </div>
              </template>
            </el-input>

            <el-input v-else v-model="form.password" class="el-input-height-48 el-input-radius-14" placeholder="请输入密码"
              type="password" show-password @keyup.enter="onSubmit" />

            <div class="h-4 flex items-center justify-end">
              <div v-if="mode === 'password'" class="text-[12px] text-[#59A3FF] cursor-pointer select-none"
                role="button" tabindex="0" @click="goForgotPassword">
                忘记密码？
              </div>
              <div v-else class="text-[12px] opacity-0 select-none">忘记密码？</div>
            </div>
          </div>
        </div>

        <div class="mt-10 w-full">
          <div
            class="h-11 w-full rounded-[10px] text-white flex items-center justify-center cursor-pointer select-none bg-[#59A3FF]"
            :class="submitting ? 'opacity-60 pointer-events-none' : ''" role="button" tabindex="0" @click="onSubmit">
            {{ submitting ? '登录中...' : '立即登录' }}
          </div>

          <div
            class="mt-4 h-11 w-full rounded-[10px] bg-white border border-[#59A3FF] text-[#59A3FF] flex items-center justify-center cursor-pointer select-none"
            :class="submitting ? 'opacity-60 pointer-events-none' : ''" role="button" tabindex="0" @click="toggleMode">
            {{ mode === 'captcha' ? '密码登录' : '验证码登录' }}
          </div>

          <div class="mt-6 flex items-center justify-center gap-2 text-[12px] text-[#969799]">
            <div>还没账号？</div>
            <div class="text-[#59A3FF] cursor-pointer select-none" role="button" tabindex="0" @click="goRegister">
              立即注册
            </div>
          </div>
        </div>

        <div class="mt-8 flex w-full items-center justify-center">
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
import { useLoginStore } from '@/stores/login'
import { isMobileValid } from '@/utils/common'
import { send_code } from '@/api/user'
import leftBg from '@/assets/login/login.jpg'

const route = useRoute()
const router = useRouter()

const redirect = computed(() => String(route.query.redirect || ''))
const loginStore = useLoginStore()

type LoginMode = 'captcha' | 'password'

const mode = ref<LoginMode>('captcha')
const agreed = ref(false)
const submitting = ref(false)
const protocolRef = ref<{ open?: () => Promise<boolean> } | null>(null)

const form = reactive({
  mobile: '',
  captcha: '',
  password: ''
})

let timer: number | null = null
const countdown = ref(0)

const onOpenService = () => {
  router.push('/login/protocol/1')
}

const onOpenPrivacy = () => {
  router.push('/login/protocol/2')
}

const authQuery = () => (redirect.value ? { redirect: redirect.value } : {})

const goRegister = () => {
  router.push({ path: '/login/register', query: { type: 'register', ...authQuery() } })
}

const goForgotPassword = () => {
  router.push({ path: '/login/register', query: { type: 'forget', ...authQuery() } })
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

const onSendCode = async () => {
  if (!isMobileValid(form.mobile)) {
    ElMessage.error('请输入正确手机号')
    return
  }
  if (countdown.value > 0) return
  await send_code({ mobile: form.mobile.trim(), template_code: 'user_login' })
  ElMessage.success('验证码已发送')
  startCountdown(60)
}

const toggleMode = () => {
  mode.value = mode.value === 'captcha' ? 'password' : 'captcha'
  form.captcha = ''
  form.password = ''
}

const doLogin = async () => {
  if (submitting.value) return
  submitting.value = true
  try {
    await loginStore.login({
      mobile: form.mobile.trim(),
      loginType: mode.value === 'password' ? 1 : 2,
      ...(mode.value === 'password' ? { password: form.password } : { captcha: form.captcha }),
      keep: 1
    })
    ElMessage.success('登录成功')
    router.replace(redirect.value || '/home/companion')
  } finally {
    submitting.value = false
  }
}

const onSubmit = async () => {
  if (!isMobileValid(form.mobile)) {
    ElMessage.error('请输入正确手机号')
    return
  }

  if (mode.value === 'captcha') {
    if (!String(form.captcha || '').trim()) {
      ElMessage.error('请输入验证码')
      return
    }
  } else {
    if (!String(form.password || '').trim()) {
      ElMessage.error('请输入密码')
      return
    }
  }

  if (!agreed.value) {
    const ok = await protocolRef.value?.open?.()
    if (ok) await doLogin()
    return
  }

  await doLogin()
}

const onClose = () => {
  router.replace('/home/companion')
}

onBeforeUnmount(() => {
  if (timer) window.clearInterval(timer)
  timer = null
})
</script>
