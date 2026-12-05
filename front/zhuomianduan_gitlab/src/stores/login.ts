import { defineStore } from 'pinia'
import { login_by_code, login_by_password, logout } from '@/api/user'
import { disconnectGoEasy } from '@/utils/goeasy'
import { useUserStore } from './user'
import { useChatStore } from './chat'

const AUTH_TOKEN_KEY = 'pw_token'

export const useLoginStore = defineStore('login', {
  state: () => ({
    token: (localStorage.getItem(AUTH_TOKEN_KEY) || '') as string
  }),
  getters: {
    isLogin: state => !!state.token
  },
  actions: {
    setToken(token: string) {
      this.token = token || ''
      if (this.token) localStorage.setItem(AUTH_TOKEN_KEY, this.token)
      else localStorage.removeItem(AUTH_TOKEN_KEY)
    },
    clearAuth() {
      this.setToken('')
    },
    async login(payload: { mobile: string; password?: string; captcha?: string; loginType: 1 | 2; keep?: 1 | 0 }) {
      let data: any
      if (payload.loginType === 1) data = await login_by_password(payload)
      else data = await login_by_code(payload)

      const userInfo = data?.userInfo || data?.userinfo || data?.data?.userInfo || {}
      const token = userInfo?.token || data?.token || ''
      this.setToken(String(token || ''))

      const userStore = useUserStore()
      userStore.getUser(true)
      return data
    },
    async logout(goServer = false) {
      if (goServer) {
        try {
          await logout()
        } catch {}
      }
      this.clearAuth()
      const userStore = useUserStore()
      userStore.clearUser()
      useChatStore().setTotalUnreadCount(0)
      await disconnectGoEasy()
    }
  },
  persist: true
})
