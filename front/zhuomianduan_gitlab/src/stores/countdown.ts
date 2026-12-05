// stores/countdown.ts
import { defineStore } from 'pinia'

export const useCountdownStore = defineStore('countdown', {
  state: () => ({
    endTime: 0,
    timer: null as any
  }),
  actions: {
    start(duration: number) {
      this.endTime = Date.now() + duration * 1000
      this.timer = setInterval(() => {
        this.endTime--
        if (this.endTime <= 0) {
          clearInterval(this.timer)
          this.clear()
        }
      }, 1000)
    },
    clear() {
      this.endTime = 0
    }
  },
  persist: true
})
