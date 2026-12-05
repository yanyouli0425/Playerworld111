import { defineStore } from 'pinia'
import { ElMessageBox } from 'element-plus'
import router from '@/router'

export const useModalStore = defineStore('modal', {
  state: () => ({
    loginRequiredVisible: false,
    loginRedirect: '' as string
  }),
  actions: {
    openLoginRequired(redirect?: string) {
      this.loginRedirect = redirect || ''
      this.loginRequiredVisible = true
      
      ElMessageBox.confirm(
        '当前功能属于登录后服务，请先完成登录。',
        '温馨提示',
        {
          confirmButtonText: '去登录',
          cancelButtonText: '取消',
          customClass: 'pw-auth-message-box',
          showClose: true,
          closeOnClickModal: true,
          confirmButtonClass: '!border-0',
        }
      )
        .then(() => {
          this.closeLoginRequired()
          const currentRedirect = this.loginRedirect || router.currentRoute.value.fullPath
          router.push({ path: '/login', query: { redirect: currentRedirect } })
        })
        .catch(() => {
          this.closeLoginRequired()
        })
    },
    closeLoginRequired() {
      this.loginRequiredVisible = false
    }
  },
  persist: false
})

