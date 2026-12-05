// src/stores/router.ts
import { defineStore } from 'pinia'

export const useRouterStore = defineStore('router', {
  state: () => ({
    lastRoute: null as string | null,
    scrollTops: {} as Record<string, number>
  }),
  actions: {
    setLastRoute(path: string) {
      this.lastRoute = path
    },
    setScrollTop(key: string, top: number) {
      if (!key) return
      const val = Number(top || 0)
      this.scrollTops[key] = val < 0 ? 0 : val
    },
    getScrollTop(key: string) {
      return Number(this.scrollTops[key] || 0)
    }
  },
  persist: true // 使用持久化插件
})
