<template>
  <div class="w-[420px] max-w-[calc(100vw-40px)] rounded-2xl bg-white/80 backdrop-blur-sm border border-white/70 p-6">
    <div class="text-[22px] font-bold text-[rgba(47,58,74,0.92)]">
      {{ scene === 'register' ? '注册登录后查看最新设计稿' : '欢迎回来' }}
    </div>

    <div class="mt-5 flex items-center gap-2 text-sm">
      <div
        class="h-9 px-4 rounded-full cursor-pointer select-none flex items-center justify-center"
        :class="mode === 'code' ? 'bg-[#2f7dff] text-white' : 'bg-black/5 text-[rgba(47,58,74,0.75)] hover:bg-black/10'"
        @click="setMode('code')"
      >
        验证码登录
      </div>
      <div
        v-if="allowSSO"
        class="h-9 px-4 rounded-full cursor-pointer select-none flex items-center justify-center"
        :class="mode === 'sso' ? 'bg-[#2f7dff] text-white' : 'bg-black/5 text-[rgba(47,58,74,0.75)] hover:bg-black/10'"
        @click="setMode('sso')"
      >
        SSO登录
      </div>
    </div>

    <div class="mt-6">
      <div v-if="mode === 'code'" class="space-y-4">
        <div>
          <div class="text-sm font-semibold text-[rgba(47,58,74,0.9)]">手机号</div>
          <input
            v-model="form.account"
            class="mt-2 w-full h-11 px-3 rounded-xl border border-[rgba(47,58,74,0.15)] bg-white/90 outline-none focus:border-[rgba(47,125,255,0.6)]"
            placeholder="请输入手机号"
            inputmode="tel"
            autocomplete="tel"
          />
        </div>

        <div>
          <div class="text-sm font-semibold text-[rgba(47,58,74,0.9)]">验证码</div>
          <div class="mt-2 flex gap-2">
            <input
              v-model="form.code"
              class="flex-1 h-11 px-3 rounded-xl border border-[rgba(47,58,74,0.15)] bg-white/90 outline-none focus:border-[rgba(47,125,255,0.6)]"
              placeholder="请输入验证码"
              inputmode="numeric"
              autocomplete="one-time-code"
            />
            <div
              class="h-11 px-4 rounded-xl bg-black/5 text-[rgba(47,58,74,0.75)] flex items-center justify-center cursor-pointer select-none active:opacity-80"
              :class="countdown > 0 ? 'opacity-60 pointer-events-none' : ''"
              @click="onSendCode"
            >
              {{ countdown > 0 ? `${countdown}s` : '获取验证码' }}
            </div>
          </div>
        </div>

        <div class="flex items-center justify-end">
          <div class="text-xs text-[#2f7dff] cursor-pointer select-none" @click="emit('forgot-password')">忘记密码</div>
        </div>
      </div>

      <div v-else class="space-y-3">
        <div class="text-sm font-semibold text-[rgba(47,58,74,0.9)]">选择登录方式</div>
        <div class="grid grid-cols-1 gap-2">
          <div
            class="h-11 rounded-xl bg-black/5 hover:bg-black/10 text-[rgba(47,58,74,0.8)] flex items-center justify-center cursor-pointer select-none"
            @click="onSsoClick('wechat')"
          >
            企业微信
          </div>
          <div
            class="h-11 rounded-xl bg-black/5 hover:bg-black/10 text-[rgba(47,58,74,0.8)] flex items-center justify-center cursor-pointer select-none"
            @click="onSsoClick('dingtalk')"
          >
            钉钉
          </div>
        </div>
      </div>
    </div>

    <div class="mt-5">
      <custom-protocol v-model="agreed" @open-service="emit('open-service')" @open-privacy="emit('open-privacy')" />
      <div v-if="errorText" class="mt-2 text-xs text-[#ff3b30]">{{ errorText }}</div>
    </div>

    <div class="mt-5">
      <div
        class="h-11 w-full rounded-xl bg-[#2f7dff] text-white flex items-center justify-center font-semibold cursor-pointer select-none active:opacity-90"
        :class="submitting ? 'opacity-60 pointer-events-none' : ''"
        @click="onSubmit"
      >
        {{ submitting ? '处理中...' : scene === 'register' ? '注册/登录' : '登录' }}
      </div>
    </div>

    <div class="mt-4 flex items-center justify-between text-sm">
      <div class="text-[rgba(47,58,74,0.7)]">
        <template v-if="scene === 'register'">
          <span>已有账号?</span>
          <span class="ml-1 text-[#2f7dff] cursor-pointer select-none" @click="emit('login')">立即登录</span>
        </template>
        <template v-else>
          <template v-if="allowRegister">
            <span>还没有账号?</span>
            <span class="ml-1 text-[#2f7dff] cursor-pointer select-none" @click="emit('register')">前往注册</span>
          </template>
        </template>
      </div>
      <div class="text-[rgba(47,58,74,0.6)] cursor-pointer select-none" @click="emit('change-locale')">
        {{ localeLabel }}
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, reactive, ref } from 'vue'
import { props as panelProps } from './props.js'

type LoginMode = 'code' | 'sso'
type Scene = 'login' | 'register'

const props = defineProps(panelProps)
const emit = defineEmits<{
  (e: 'submit', payload: { mode: LoginMode; account?: string; code?: string }): void
  (e: 'register'): void
  (e: 'login'): void
  (e: 'forgot-password'): void
  (e: 'open-service'): void
  (e: 'open-privacy'): void
  (e: 'change-locale'): void
  (e: 'sso', payload: { provider: string }): void
}>()

const localeLabel = computed(() => props.localeLabel)
const allowSSO = computed(() => props.allowSSO)
const allowRegister = computed(() => props.allowRegister)
const scene = computed<Scene>(() => (props.scene === 'register' ? 'register' : 'login'))

const mode = ref<LoginMode>(props.defaultMode === 'sso' ? 'sso' : 'code')
const submitting = ref(false)
const agreed = ref(false)
const errorText = ref('')

const form = reactive({
  account: '',
  code: ''
})

let timer: number | null = null
const countdown = ref(0)

const setMode = (m: LoginMode) => {
  mode.value = m
  errorText.value = ''
}

const onSendCode = () => {
  if (!form.account.trim()) {
    errorText.value = '请输入手机号'
    return
  }
  errorText.value = ''
  countdown.value = 60
  if (timer) window.clearInterval(timer)
  timer = window.setInterval(() => {
    countdown.value -= 1
    if (countdown.value <= 0 && timer) {
      window.clearInterval(timer)
      timer = null
    }
  }, 1000)
}

const onSsoClick = (provider: string) => {
  errorText.value = ''
  emit('sso', { provider })
}

const onSubmit = async () => {
  errorText.value = ''
  if (!agreed.value) {
    errorText.value = '请先阅读并同意服务协议与隐私协议'
    return
  }

  if (mode.value === 'code') {
    if (!form.account.trim()) {
      errorText.value = '请输入手机号'
      return
    }
    if (!form.code.trim()) {
      errorText.value = '请输入验证码'
      return
    }
  }

  submitting.value = true
  try {
    emit('submit', {
      mode: mode.value,
      account: form.account.trim(),
      code: form.code.trim()
    })
  } finally {
    submitting.value = false
  }
}

onBeforeUnmount(() => {
  if (timer) window.clearInterval(timer)
  timer = null
})
</script>
