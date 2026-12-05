import { computed, onActivated, onBeforeUnmount, onDeactivated, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElNotification } from 'element-plus'
import { close_withhold_order } from '@/api/withhold'
import {
  getGoEasyInstance,
  IM_EVENT,
  IM_SCENE,
  loadImHistory,
  markImMessageAsRead
} from '@/utils/goeasy'
import {
  clearQuickOrderDispatchSession,
  clearQuickOrderDispatchStateOnly,
  loadQuickOrderPlayers,
  loadQuickOrderState,
  saveQuickOrderPlayers,
  saveQuickOrderState,
  type QuickOrderState
} from '@/utils/quickOrderSession'
import { useWithholdDispatchStore } from '@/stores/withholdDispatch'

export type WithholdPlayer = Record<string, any>

const WITHHOLD_IM_PEER = 'withhold_response'

export function useQuickWithholdOrder() {
  const router = useRouter()
  const withholdDispatchStore = useWithholdDispatchStore()

  const isOrderCreated = ref(false)
  const isOrderExpired = ref(false)
  const withholdId = ref<string | number | null>(null)
  const autoCloseTime = ref(0)
  const expireAt = ref(0)
  const isSubmitting = ref(false)
  const isClosing = ref(false)
  const showCloseModal = ref(false)
  const isCloseModalLoading = ref(false)
  const showReorderModal = ref(false)

  let expireTimer: ReturnType<typeof setTimeout> | null = null

  const list = ref<WithholdPlayer[]>([])
  const selectedMap = ref<Record<string, WithholdPlayer>>({})
  const listPanelRef = ref<HTMLElement | null>(null)

  const selectedCount = computed(() => Object.keys(selectedMap.value).length)

  const expireCountdownText = computed(() => {
    if (!expireAt.value || isOrderExpired.value) return ''
    const diff = expireAt.value - Math.floor(Date.now() / 1000)
    if (diff <= 0) return ''
    const min = Math.ceil(diff / 60)
    return min > 0 ? `${min} 分钟` : '不足 1 分钟'
  })

  function clearExpireTimer() {
    if (expireTimer) {
      clearTimeout(expireTimer)
      expireTimer = null
    }
  }

  function scheduleExpire(expireTime: number) {
    clearExpireTimer()
    expireAt.value = expireTime
    if (!expireTime) return
    const now = Math.floor(Date.now() / 1000)
    const diff = expireTime - now
    if (diff <= 0) {
      isOrderExpired.value = true
      stopListening()
      clearQuickOrderDispatchSession()
      return
    }
    expireTimer = setTimeout(() => {
      isOrderExpired.value = true
      stopListening()
      clearQuickOrderDispatchSession()
      ElMessage.info('派单已结束，可重新下单')
    }, diff * 1000)
  }

  function persistState() {
    if (!isOrderCreated.value || !withholdId.value) return
    const state: QuickOrderState = {
      isOrderCreated: true,
      withholdId: withholdId.value,
      autoCloseTime: autoCloseTime.value,
      expire_time: expireAt.value || undefined
    }
    saveQuickOrderState(state)
  }

  function persistPlayers() {
    if (!isOrderCreated.value) return
    saveQuickOrderPlayers(list.value)
  }

  function mergePlayer(payload: WithholdPlayer) {
    if (!payload?.game_card_id) return false
    const id = String(payload.game_card_id)
    if (list.value.some(x => String(x.game_card_id) === id)) return false
    list.value = [...list.value, payload]
    persistPlayers()
    withholdDispatchStore.refresh()
    ElNotification({
      title: '有新陪玩响应',
      message: String(payload.nickname || '陪玩') + ' 已接单，可前往选择',
      type: 'success',
      duration: 3500
    })
    void scrollListToLatest()
    return true
  }

  async function scrollListToLatest() {
    await new Promise(r => requestAnimationFrame(r))
    const el = listPanelRef.value
    if (!el) return
    el.scrollTo({ top: el.scrollHeight, behavior: 'smooth' })
  }

  async function markWithholdRead() {
    try {
      await markImMessageAsRead(WITHHOLD_IM_PEER, IM_SCENE.PRIVATE)
    } catch {
      /* ignore */
    }
  }

  function onMessageReceived(message: any) {
    if (String(message.senderId) !== WITHHOLD_IM_PEER) return
    void markWithholdRead()
    mergePlayer(message.payload || {})
  }

  function startListening() {
    const goEasy = getGoEasyInstance()
    goEasy?.im?.off(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived)
    goEasy?.im?.on(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived)
  }

  function stopListening() {
    try {
      getGoEasyInstance()?.im?.off(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived)
    } catch {
      /* ignore */
    }
  }

  /** 恢复派单中时，从 IM 历史 + 本地缓存重建陪玩列表 */
  async function syncPlayersFromHistory() {
    const cached = loadQuickOrderPlayers()
    const map = new Map<string, WithholdPlayer>()
    cached.forEach(p => {
      if (p?.game_card_id) map.set(String(p.game_card_id), p)
    })

    try {
      const messages = await loadImHistory({
        id: WITHHOLD_IM_PEER,
        type: IM_SCENE.PRIVATE,
        limit: 50
      })
      ;(messages || []).forEach((msg: any) => {
        if (String(msg.senderId) !== WITHHOLD_IM_PEER) return
        const payload = msg.payload
        if (payload?.game_card_id) map.set(String(payload.game_card_id), payload)
      })
    } catch {
      /* IM 未连接时仅用本地缓存 */
    }

    if (map.size) {
      list.value = Array.from(map.values())
      persistPlayers()
    }
    void markWithholdRead()
  }

  async function closeWithholdSilently() {
    if (!withholdId.value) return
    try {
      await close_withhold_order({ withhold_id: withholdId.value })
    } catch {
      /* ignore */
    }
  }

  function resetOrderState(options?: { keepForm?: boolean; keepPlayers?: boolean }) {
    isOrderCreated.value = false
    isOrderExpired.value = false
    withholdId.value = null
    autoCloseTime.value = 0
    expireAt.value = 0
    if (!options?.keepPlayers) {
      list.value = []
    }
    clearSelection()
    stopListening()
    clearExpireTimer()
    if (options?.keepPlayers) {
      clearQuickOrderDispatchStateOnly()
    } else {
      clearQuickOrderDispatchSession()
    }
    withholdDispatchStore.refresh()
  }

  async function applyCreatedResult(res: any) {
    const wid = res?.withhold_id ?? res?.data?.withhold_id
    if (!wid) {
      ElMessage.error('下单失败')
      return false
    }

    ElMessage.success('下单成功')
    isOrderCreated.value = true
    isOrderExpired.value = false
    clearSelection()
    list.value = []
    saveQuickOrderPlayers([])
    withholdId.value = wid
    autoCloseTime.value = Number(res?.auto_close_time ?? res?.data?.auto_close_time ?? 0)
    const expireTime = Number(res?.expire_time ?? res?.data?.expire_time ?? 0)
    saveQuickOrderState({
      isOrderCreated: true,
      withholdId: wid,
      autoCloseTime: autoCloseTime.value,
      expire_time: expireTime || undefined
    })
    scheduleExpire(expireTime)
    startListening()
    withholdDispatchStore.refresh()
    return true
  }

  function resumeDispatchSession() {
    if (!loadQuickOrderState()) {
      if (isOrderCreated.value) resetOrderState()
      return
    }
    if (!isOrderCreated.value || isOrderExpired.value) return
    void syncPlayersFromHistory()
    startListening()
  }

  async function restoreDispatchSession() {
    const saved = loadQuickOrderState()
    if (!saved) {
      if (isOrderCreated.value) resetOrderState()
      else if (!list.value.length) {
        const cached = loadQuickOrderPlayers()
        if (cached.length) list.value = cached as WithholdPlayer[]
      }
      withholdDispatchStore.refresh()
      return
    }

    if (isOrderCreated.value) {
      resumeDispatchSession()
      return
    }

    const now = Math.floor(Date.now() / 1000)
    if (saved.expire_time && saved.expire_time <= now) {
      clearQuickOrderDispatchSession()
      isOrderExpired.value = true
      return
    }

    isOrderCreated.value = true
    withholdId.value = saved.withholdId
    autoCloseTime.value = saved.autoCloseTime
    scheduleExpire(saved.expire_time || 0)
    await syncPlayersFromHistory()
    startListening()
    withholdDispatchStore.refresh()
  }

  async function handleCloseConfirm() {
    isCloseModalLoading.value = true
    try {
      await closeWithholdSilently()
      ElMessage.success('扣单已关闭')
      resetOrderState({ keepPlayers: true })
      showCloseModal.value = false
    } catch (e: any) {
      ElMessage.error(e?.message || '关闭失败')
    } finally {
      isCloseModalLoading.value = false
    }
  }

  function onReorder() {
    showReorderModal.value = true
  }

  function handleReorderConfirm() {
    resetOrderState({ keepPlayers: true })
    showReorderModal.value = false
  }

  function isSelected(gameCardId: string | number) {
    return !!selectedMap.value[String(gameCardId)]
  }

  function toggleSelect(item: WithholdPlayer) {
    if (!isOrderCreated.value || isOrderExpired.value) return
    const id = String(item.game_card_id)
    if (!id) return
    const next = { ...selectedMap.value }
    if (next[id]) delete next[id]
    else next[id] = item
    selectedMap.value = next
  }

  function clearSelection() {
    selectedMap.value = {}
  }

  function onDetail(item: WithholdPlayer) {
    const uid = item.accompany_user_id
    if (!uid) return
    router.push({
      name: 'home-companion-detail',
      params: { id: String(uid) },
      query: item.game_id ? { gameId: String(item.game_id) } : undefined
    })
  }

  function buildConfirmPayload(form: {
    gameName: string
    duration: number
    remark: string
  }) {
    const items = Object.values(selectedMap.value)
    return {
      withholdId: withholdId.value,
      players: items.map(i => ({
        game_card_id: i.game_card_id,
        nickname: i.nickname,
        avatar: i.avatar,
        game_card_price: i.game_card_price,
        price_unit: i.price_unit,
        accompany_user_id: i.accompany_user_id,
        game_name: i.game_name,
        game_icon: i.game_icon ?? i.game?.icon,
        game_id: i.game_id,
        rating: i.rating,
        game_card_rank_tag: i.game_card_rank_tag ?? i.rank_tag,
        gender: i.gender,
        age: i.age,
        game_card_type_name: i.game_card_type_name ?? i.type_name,
        game_card_level_name: i.game_card_level_name ?? i.level_name
      })),
      gameName: form.gameName || items[0]?.game_name || '',
      duration: form.duration,
      remark: form.remark
    }
  }

  /** 支付成功后关闭扣单并清理派单态 */
  async function finishDispatchAfterPaid() {
    await closeWithholdSilently()
    resetOrderState()
  }

  watch(list, () => persistPlayers(), { deep: true })

  onActivated(() => {
    resumeDispatchSession()
  })

  onDeactivated(() => {
    stopListening()
  })

  onBeforeUnmount(() => {
    stopListening()
    clearExpireTimer()
  })

  return {
    listPanelRef,
    isOrderCreated,
    isOrderExpired,
    withholdId,
    autoCloseTime,
    expireCountdownText,
    isSubmitting,
    isClosing,
    showCloseModal,
    isCloseModalLoading,
    showReorderModal,
    list,
    selectedMap,
    selectedCount,
    applyCreatedResult,
    restoreDispatchSession,
    resumeDispatchSession,
    handleCloseConfirm,
    onReorder,
    handleReorderConfirm,
    isSelected,
    toggleSelect,
    clearSelection,
    onDetail,
    buildConfirmPayload,
    finishDispatchAfterPaid,
    resetOrderState,
  }
}
