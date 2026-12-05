import { defineStore } from 'pinia'
import type { RouteLocationNormalizedLoaded } from 'vue-router'
import router from '@/router/index'
import {
  getGoEasyConnectionStatus,
  getGoEasyInstance,
  IM_EVENT,
  IM_SCENE,
  markImMessageAsRead
} from '@/utils/goeasy'
import {
  loadQuickOrderPlayers,
  loadQuickOrderState,
  saveQuickOrderPlayers,
  type QuickOrderState
} from '@/utils/quickOrderSession'
import {
  normalizeZoneWithholdItem
} from '@/composables/useZoneWithholdOrder'
import {
  loadZoneWithholdForm,
  loadZoneWithholdPlayers,
  loadZoneWithholdState,
  saveZoneWithholdPlayers,
  type ZoneWithholdState
} from '@/utils/zoneWithholdSession'

const WITHHOLD_IM_PEER = 'withhold_response'

type DispatchKind = 'quick' | 'zone' | null

function isStateNonExpired(state: QuickOrderState | ZoneWithholdState | null): boolean {
  if (!state?.isOrderCreated) return false
  const now = Math.floor(Date.now() / 1000)
  if (state.expire_time && state.expire_time <= now) return false
  return true
}

function isOnQuickOrderPage(route: RouteLocationNormalizedLoaded): boolean {
  return route.name === 'home-order'
}

function isOnZoneWithholdPage(route: RouteLocationNormalizedLoaded, zoneId: string): boolean {
  if (route.name !== 'home-player-withhold-order') return false
  const rid = String(route.params.id || route.query.zone_id || '')
  return Boolean(zoneId) && rid === zoneId
}

function mergeQuickPlayer(payload: Record<string, unknown>): boolean {
  if (!payload?.game_card_id) return false
  const id = String(payload.game_card_id)
  const list = loadQuickOrderPlayers()
  if (list.some(x => String(x.game_card_id) === id)) return false
  saveQuickOrderPlayers([...list, payload])
  return true
}

function mergeZonePlayer(payload: Record<string, unknown>, zoneId: string): boolean {
  const form = loadZoneWithholdForm()
  const zoneInfo = form?.zoneInfo
  if (!zoneInfo || String(zoneInfo.zone_id) !== String(zoneId)) return false
  const normalized = normalizeZoneWithholdItem(payload, zoneInfo)
  const key = normalized._dedupeKey
  if (!key) return false
  const list = loadZoneWithholdPlayers()
  if (list.some(x => x._dedupeKey === key)) return false
  saveZoneWithholdPlayers([...list, normalized])
  return true
}

export const useWithholdDispatchStore = defineStore('withholdDispatch', {
  state: () => ({
    kind: null as DispatchKind,
    zoneId: '',
    playerCount: 0,
    showFloatingBall: false,
    _layoutHookStarted: false,
    _imListenerBound: false
  }),
  actions: {
    refresh() {
      const route = router.currentRoute.value
      const quickState = loadQuickOrderState()
      const zoneState = loadZoneWithholdState()

      if (isStateNonExpired(quickState)) {
        this.kind = 'quick'
        this.zoneId = ''
        this.playerCount = loadQuickOrderPlayers().length
        this.showFloatingBall = !isOnQuickOrderPage(route)
        return
      }

      if (isStateNonExpired(zoneState)) {
        this.kind = 'zone'
        this.zoneId = String(zoneState!.zone_id || '')
        this.playerCount = loadZoneWithholdPlayers().length
        this.showFloatingBall = !isOnZoneWithholdPage(route, this.zoneId)
        return
      }

      this.kind = null
      this.zoneId = ''
      this.playerCount = 0
      this.showFloatingBall = false
    },

    setActiveFromStorage() {
      this.refresh()
    },

    navigateToDispatch() {
      if (this.kind === 'quick') {
        void router.push({ name: 'home-order' })
        return
      }
      if (this.kind === 'zone') {
        const state = loadZoneWithholdState()
        const form = loadZoneWithholdForm()
        const zoneId = String(state?.zone_id || form?.zoneInfo?.zone_id || this.zoneId || '')
        if (!zoneId) {
          void router.push({ name: 'home-player' })
          return
        }
        const info = form?.zoneInfo
        void router.push({
          name: 'home-player-withhold-order',
          params: { id: zoneId },
          query: {
            zone_id: zoneId,
            title: info?.title || '',
            price: info?.price || '',
            price_unit: info?.price_unit || 'hour',
            image: info?.image || '',
            description: info?.description || '',
            gender_requirement: info?.gender_requirement || 'none',
            merchant_id: info?.merchant_id || '',
            required_accompany_count: String(info?.required_accompany_count ?? 1)
          }
        })
      }
    },

    startGlobalListener() {
      if (!this._layoutHookStarted) {
        this._layoutHookStarted = true
        router.afterEach(() => {
          this.refresh()
        })
      }
      this.refresh()
      this.bindImListener()
    },

    /** GoEasy 已连接后再绑定 IM 监听，避免未连接时抛错阻断路由 */
    bindImListener() {
      if (this._imListenerBound) return
      if (getGoEasyConnectionStatus() !== 'connected') return
      const im = getGoEasyInstance()?.im
      if (!im) return
      try {
        im.on(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, this.onGlobalMessage)
        this._imListenerBound = true
      } catch {
        /* GoEasy 未就绪时忽略 */
      }
    },

    unbindImListener() {
      if (!this._imListenerBound) return
      try {
        getGoEasyInstance()?.im?.off(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, this.onGlobalMessage)
      } catch {
        /* ignore */
      }
      this._imListenerBound = false
    },

    stopGlobalListener() {
      this.unbindImListener()
    },

    onGlobalMessage(message: any) {
      if (String(message.senderId) !== WITHHOLD_IM_PEER) return

      void markImMessageAsRead(WITHHOLD_IM_PEER, IM_SCENE.PRIVATE).catch(() => {})

      const payload = message.payload
      if (!payload || typeof payload !== 'object') return

      let changed = false
      const quickState = loadQuickOrderState()
      if (isStateNonExpired(quickState) && mergeQuickPlayer(payload)) {
        changed = true
      }

      const zoneState = loadZoneWithholdState()
      if (isStateNonExpired(zoneState) && mergeZonePlayer(payload, String(zoneState!.zone_id))) {
        changed = true
      }

      if (changed) this.refresh()
    }
  }
})
