<template>
  <div class="flex h-screen w-full flex-col overflow-hidden" :style="{
    backgroundImage: `url(${bgProject})`,
    backgroundRepeat: 'no-repeat',
    backgroundSize: 'cover'
  }">
    <div class="min-h-0 flex-1 overflow-hidden">
      <router-view />
    </div>
    <realname-auth-dialog />
  </div>
</template>
<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue'
import RealnameAuthDialog from '@/components/realname-auth-dialog/realname-auth-dialog.vue'
import { handleAliyunRealnameReturn } from '@/utils/realnameReturnHandler'
import { useRouter } from 'vue-router'
import { useModalStore } from '@/stores/modal'
import { useLoginStore } from '@/stores/login'
import { useUserStore } from '@/stores/user'
/** GoEasy 连接与 IM 通知，通知文案见 src/utils/im-notification.ts */
import { useGoEasyLifecycle } from '@/composables/useGoEasy'
import bgProject from '@/assets/common/bg_project.jpg'

const router = useRouter()
const modalStore = useModalStore()
const loginStore = useLoginStore()
const userStore = useUserStore()

useGoEasyLifecycle()

const onUnauthorized = (e: Event) => {
  const detail = (e as CustomEvent).detail || {}
  if (router.currentRoute.value.path === '/login' || router.currentRoute.value.path.startsWith('/login/')) return
  loginStore.clearAuth()
  userStore.clearUser()
  modalStore.openLoginRequired(detail?.redirect || router.currentRoute.value.fullPath)
}

onMounted(() => {
  window.addEventListener('pw-unauthorized', onUnauthorized as EventListener)
  if (router.currentRoute.value.path !== '/realname/callback') {
    void handleAliyunRealnameReturn()
  }
  /** 持久化登录恢复后，陪玩账号续跑心跳（与 App 一致） */
  if (loginStore.isLogin) {
    userStore.syncHeartbeatFromUserInfo()
  }
})

onUnmounted(() => {
  window.removeEventListener('pw-unauthorized', onUnauthorized as EventListener)
})
</script>
<style lang="scss">
.pw-auth-message-box {
  border-radius: 22px !important;
  padding-left: 20px !important;
  padding-right: 20px !important;
  border: 1px solid rgba(236, 244, 255, 1) !important;
}
</style>
