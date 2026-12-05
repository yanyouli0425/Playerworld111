import { defineStore } from 'pinia'
import { get_user_info, get_user_vip, presence_heartbeat } from '@/api/user'

type UserInfo = Record<string, any>
type VipInfo = Record<string, any> | null

const AUTH_TOKEN_KEY = 'pw_token'

let heartbeatTimer: ReturnType<typeof setTimeout> | null = null

function clearHeartbeatTimer() {
  if (heartbeatTimer) {
    clearTimeout(heartbeatTimer)
    heartbeatTimer = null
  }
}

export const useUserStore = defineStore('user', {
  state: () => ({
    userinfo: {} as UserInfo,
    vipinfo: null as VipInfo
  }),
  actions: {
    /** 与 App `user.js`：仅陪玩开启心跳；已存在定时器时不重复起 */
    startHeartbeat() {
      const token = localStorage.getItem(AUTH_TOKEN_KEY)
      if (!token) return
      if (Number(this.userinfo?.is_accompany) !== 1) return
      if (heartbeatTimer) return

      const tick = async () => {
        try {
          const res: any = await presence_heartbeat({ type: 'accompany' })
          let sec = Number(res?.heartbeat_interval ?? res?.data?.heartbeat_interval) || 60
          if (!sec || sec === 0) sec = 60
          if (sec < 30) sec = 30
          clearHeartbeatTimer()
          heartbeatTimer = setTimeout(tick, sec * 1000)
        } catch {
          clearHeartbeatTimer()
          heartbeatTimer = setTimeout(tick, 60000)
        }
      }
      tick()
    },

    stopHeartbeat() {
      clearHeartbeatTimer()
    },

    /** 登录态 + 用户信息变化时同步心跳；未登录或非陪玩则停止 */
    syncHeartbeatFromUserInfo() {
      const token = localStorage.getItem(AUTH_TOKEN_KEY)
      if (!token) {
        clearHeartbeatTimer()
        return
      }
      if (Number(this.userinfo?.is_accompany) === 1) {
        this.startHeartbeat()
      } else {
        clearHeartbeatTimer()
      }
    },

    setUserInfo(payload: UserInfo) {
      this.userinfo = payload || {}
      this.syncHeartbeatFromUserInfo()
    },
    clearUser() {
      clearHeartbeatTimer()
      this.userinfo = {}
      this.vipinfo = null
    },
    normalizeVipInfo(data: Record<string, any> | null) {
      if (!data || typeof data !== 'object') return null
      const consume = data.user_consume || {}
      const consumeLevel = consume.consume_level ?? data.consume_level
      return {
        ...consume,
        ...data,
        user_consume: consume,
        consume_level: consumeLevel,
        consume_level_id: consume.consume_level_id ?? consumeLevel?.id ?? data.consume_level_id,
        next_level: data.next_level ?? consume.next_level,
        cumulative_consumed_diamonds:
          data.cumulative_consumed_diamonds ?? consume.cumulative_consumed_diamonds,
        vip_name: consume.consume_level?.name ?? consumeLevel?.name ?? ''
      }
    },
    setVipInfo(payload: VipInfo) {
      this.vipinfo =
        payload && typeof payload === 'object' ? this.normalizeVipInfo(payload) : null
    },
    async getUser(force = false) {
      if (!force && this.userinfo && Object.keys(this.userinfo).length) return this.userinfo
      const res: any = await get_user_info()
      const data = res?.data || res || {}
      this.userinfo = data?.userInfo || data?.info || data || {}
      this.syncHeartbeatFromUserInfo()
      return this.userinfo
    },
    async getUserVip(force = false) {
      if (!force && this.vipinfo) return this.vipinfo
      const res: any = await get_user_vip()
      const data = res?.data ?? res ?? null
      this.setVipInfo(data && typeof data === 'object' ? data : null)
      return this.vipinfo
    },
    /** 刷新用户 + VIP（钻石 money、积分 score 在 userinfo 内） */
    async refreshSession(force = true) {
      await this.getUser(force)
      try {
        await this.getUserVip(force)
      } catch {
        /* VIP 接口失败不阻断页面 */
      }
    }
  },
  persist: true
})
