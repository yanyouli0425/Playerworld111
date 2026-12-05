import { computed, onActivated, onBeforeUnmount, onDeactivated, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElNotification } from 'element-plus'
import { close_withhold_order, create_withhold_order } from '@/api/withhold'
import {
  getGoEasyInstance,
  IM_EVENT,
  IM_SCENE,
  loadImHistory,
  markImMessageAsRead
} from '@/utils/goeasy'
import {
  clearZoneWithholdDispatchSession,
  clearZoneWithholdDispatchStateOnly,
  loadZoneWithholdPlayers,
  loadZoneWithholdState,
  saveZoneOrderConfirm,
  saveZoneWithholdForm,
  saveZoneWithholdPlayers,
  saveZoneWithholdState,
  type ZoneInfoSnapshot,
  type ZoneWithholdPlayer
} from '@/utils/zoneWithholdSession'
import { useWithholdDispatchStore } from '@/stores/withholdDispatch'
import { assertCanStartZoneWithhold } from '@/utils/withholdDispatchGuard'

const WITHHOLD_IM_PEER = 'withhold_response'

export function parseMinAccompanyCount(val: unknown): number {
  const n = parseInt(String(val ?? ''), 10)
  return Number.isFinite(n) && n > 0 ? n : 1
}

export function getWithholdItemKey(item: Record<string, any>): string {
  if (!item) return ''
  const accompanyId = item.accompany_user_id ?? item.accompany_id ?? item.user_id
  if (accompanyId != null && accompanyId !== '' && String(accompanyId) !== '0') {
    return `u_${accompanyId}`
  }
  const cardId = item.game_card_id
  if (cardId != null && cardId !== '' && String(cardId) !== '0') {
    return `c_${cardId}`
  }
  const rowId = item.id ?? item.withhold_response_id ?? item.response_id
  if (rowId != null && rowId !== '' && String(rowId) !== '0') {
    return `r_${rowId}`
  }
  return ''
}

export function normalizeZoneWithholdItem(raw: Record<string, any>, zoneInfo: ZoneInfoSnapshot): ZoneWithholdPlayer {
  const normalized: ZoneWithholdPlayer = {
    ...raw,
    game_card_id: raw?.game_card_id ?? raw?.game_card?.id ?? '',
    response_id: raw?.response_id ?? raw?.withhold_response_id ?? raw?.id ?? '',
    accompany_user_id: raw?.accompany_user_id ?? raw?.user_id ?? raw?.accompany_id,
    nickname: raw?.nickname ?? raw?.accompany_nickname ?? raw?.user_nickname ?? '陪玩',
    avatar: raw?.avatar ?? raw?.accompany_avatar ?? raw?.user_avatar ?? '',
    game_card_price: zoneInfo.price,
    price_unit: raw?.price_unit ?? zoneInfo.price_unit ?? 'hour',
    game_name: raw?.game_name ?? zoneInfo.title ?? '',
    game_icon: raw?.game_icon ?? raw?.game?.icon ?? '',
    game_card_type_name: raw?.game_card_type_name ?? raw?.type_name ?? '',
    game_card_level_name: raw?.game_card_level_name ?? raw?.level_name ?? '',
    game_card_rank_tag: raw?.game_card_rank_tag ?? raw?.rank_tag ?? '',
    game_card_intro: raw?.game_card_intro ?? raw?.intro ?? raw?.description ?? '',
    game_card_voice_intro: raw?.game_card_voice_intro ?? raw?.voice_intro ?? '',
    game_card_voice_intro_duration: raw?.game_card_voice_intro_duration ?? raw?.voice_intro_duration ?? 0,
    rating: raw?.rating ?? raw?.score ?? '--',
    age: raw?.age ?? raw?.user_age ?? '--',
    gender: raw?.gender ?? raw?.user_gender ?? 0,
    game_id: raw?.game_id ?? ''
  }
  const dedupeKey = getWithholdItemKey(normalized)
  normalized._dedupeKey = dedupeKey || `fb_${normalized.nickname}_${Date.now()}`
  normalized._listKey = normalized._dedupeKey
  return normalized
}

export function useZoneWithholdOrder(zoneInfo: { value: ZoneInfoSnapshot }) {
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

  const list = ref<ZoneWithholdPlayer[]>([])
  const selectedMap = ref<Record<string, ZoneWithholdPlayer>>({})
  const listPanelRef = ref<HTMLElement | null>(null)

  const minAccompanyCount = computed(() => parseMinAccompanyCount(zoneInfo.value.required_accompany_count))

  const selectedList = computed(() => Object.values(selectedMap.value))
  const selectedCount = computed(() => selectedList.value.length)

  const canConfirmOrder = computed(() => selectedCount.value >= minAccompanyCount.value)

  const confirmOrderBtnText = computed(() => {
    const min = minAccompanyCount.value
    const cur = selectedCount.value
    if (cur >= min) return `确认下单（已选${cur}人）`
    return `确认下单（已选${cur}人，至少${min}人）`
  })

  const expireCountdownText = computed(() => {
    if (!expireAt.value || isOrderExpired.value) return ''
    const diff = expireAt.value - Math.floor(Date.now() / 1000)
    if (diff <= 0) return ''
    const min = Math.ceil(diff / 60)
    return min > 0 ? `${min} 分钟` : '不足 1 分钟'
  })

  const accompanyCountTip = computed(() => {
    const n = minAccompanyCount.value
    if (n === 1) return '本玩法至少选择 1 位陪玩，派单后可多选，选满后确认下单'
    return `本玩法至少选择 ${n} 位陪玩，可多选更多陪玩，达到最少人数后即可确认下单`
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
      clearZoneWithholdDispatchSession()
      return
    }
    expireTimer = setTimeout(() => {
      isOrderExpired.value = true
      stopListening()
      clearZoneWithholdDispatchSession()
      ElMessage.info('派单已结束，可重新下单')
    }, diff * 1000)
  }

  function persistPlayers() {
    if (!isOrderCreated.value) return
    saveZoneWithholdPlayers(list.value)
  }

  function appendWithholdPlayer(raw: Record<string, any>) {
    const content = normalizeZoneWithholdItem(raw, zoneInfo.value)
    const key = content._dedupeKey
    if (!key || list.value.some(x => x._dedupeKey === key)) return false
    list.value = [...list.value, content]
    persistPlayers()
    withholdDispatchStore.refresh()
    ElNotification({
      title: '有新陪玩响应',
      message: `${content.nickname || '陪玩'} 已报名`,
      type: 'success',
      duration: 3500
    })
    void scrollListToLatest()
    return true
  }

  async function scrollListToLatest() {
    await new Promise(r => requestAnimationFrame(r))
    const el = listPanelRef.value
    if (el) el.scrollTo({ top: el.scrollHeight, behavior: 'smooth' })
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
    const payload = message.payload
    if (payload && typeof payload === 'object') appendWithholdPlayer(payload)
  }

  function startListening() {
    getGoEasyInstance()?.im?.off(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived)
    getGoEasyInstance()?.im?.on(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived)
  }

  function stopListening() {
    try {
      getGoEasyInstance()?.im?.off(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived)
    } catch {
      /* ignore */
    }
  }

  async function syncPlayersFromHistory() {
    const map = new Map<string, ZoneWithholdPlayer>()
    loadZoneWithholdPlayers().forEach(p => {
      if (p._dedupeKey) map.set(String(p._dedupeKey), p)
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
        if (payload && typeof payload === 'object') {
          const n = normalizeZoneWithholdItem(payload, zoneInfo.value)
          if (n._dedupeKey) map.set(String(n._dedupeKey), n)
        }
      })
    } catch {
      /* ignore */
    }
    if (map.size) {
      list.value = Array.from(map.values())
      persistPlayers()
    }
    void markWithholdRead()
  }

  function getSelectKey(item: ZoneWithholdPlayer) {
    return item._dedupeKey || item._listKey || getWithholdItemKey(item)
  }

  function isSelected(item: ZoneWithholdPlayer) {
    const key = getSelectKey(item)
    return key ? !!selectedMap.value[key] : false
  }

  function toggleSelect(item: ZoneWithholdPlayer) {
    if (!isOrderCreated.value || isOrderExpired.value) return
    const key = getSelectKey(item)
    if (!key) {
      ElMessage.warning('陪玩数据异常，无法选择')
      return
    }
    const next = { ...selectedMap.value }
    if (next[key]) delete next[key]
    else next[key] = item
    selectedMap.value = next
  }

  function clearSelection() {
    selectedMap.value = {}
  }

  function resetOrderState(options?: { keepPlayers?: boolean }) {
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
      clearZoneWithholdDispatchStateOnly()
    } else {
      clearZoneWithholdDispatchSession()
    }
    withholdDispatchStore.refresh()
  }

  async function closeWithholdSilently() {
    if (!withholdId.value) return
    try {
      await close_withhold_order({ withhold_id: withholdId.value })
    } catch {
      /* ignore */
    }
  }

  async function restoreDispatchSession() {
    const saved = loadZoneWithholdState()
    if (!saved || saved.zone_id !== zoneInfo.value.zone_id) {
      if (isOrderCreated.value) resetOrderState()
      else if (!list.value.length) {
        const cached = loadZoneWithholdPlayers()
        if (cached.length) list.value = cached
      }
      withholdDispatchStore.refresh()
      return
    }

    const now = Math.floor(Date.now() / 1000)
    if (saved.expire_time && saved.expire_time <= now) {
      clearZoneWithholdDispatchSession()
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

  async function submitWithhold(form: { gender_requirement: string; duration: number; remark: string }) {
    if (!zoneInfo.value.zone_id) {
      ElMessage.warning('玩法信息异常')
      return
    }
    const blockMsg = assertCanStartZoneWithhold()
    if (blockMsg) {
      ElMessage.warning(blockMsg)
      return
    }
    isSubmitting.value = true
    try {
      saveZoneWithholdForm({ ...form, zoneInfo: { ...zoneInfo.value } })
      const res = await create_withhold_order({
        kind: 'game_zone',
        zone_id: zoneInfo.value.zone_id,
        gender_requirement: form.gender_requirement,
        requirement: form.remark,
        duration: form.duration
      })
      const wid = res?.withhold_id
      if (!wid) {
        ElMessage.error('下单失败')
        return
      }
      ElMessage.success('下单成功')
      isOrderCreated.value = true
      isOrderExpired.value = false
      clearSelection()
      list.value = []
      saveZoneWithholdPlayers([])
      withholdId.value = wid
      autoCloseTime.value = Number(res?.auto_close_time ?? 0)
      const expireTime = Number(res?.expire_time ?? 0)
      saveZoneWithholdState({
        isOrderCreated: true,
        withholdId: wid,
        autoCloseTime: autoCloseTime.value,
        expire_time: expireTime || undefined,
        zone_id: zoneInfo.value.zone_id
      })
      scheduleExpire(expireTime)
      startListening()
      withholdDispatchStore.refresh()
    } catch (e: any) {
      ElMessage.error(e?.message || '玩法扣单失败')
    } finally {
      isSubmitting.value = false
    }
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

  function onDetail(item: ZoneWithholdPlayer) {
    const uid = item.accompany_user_id
    if (!uid) return
    router.push({
      name: 'home-companion-detail',
      params: { id: String(uid) },
      query: item.game_id ? { gameId: String(item.game_id) } : undefined
    })
  }

  function goConfirmOrder(form: { duration: number; remark: string }) {
    const min = minAccompanyCount.value
    if (selectedCount.value < min) {
      ElMessage.warning(`至少选择 ${min} 位陪玩（当前已选 ${selectedCount.value} 人）`)
      return
    }
    if (!withholdId.value) {
      ElMessage.warning('扣单信息异常')
      return
    }
    saveZoneOrderConfirm({
      withholdId: withholdId.value!,
      zoneInfo: { ...zoneInfo.value },
      players: selectedList.value,
      duration: form.duration,
      remark: form.remark
    })
    router.push({ name: 'home-player-order-confirm' })
  }

  function resumeDispatchSession() {
    const saved = loadZoneWithholdState()
    if (!saved || saved.zone_id !== zoneInfo.value.zone_id) {
      if (isOrderCreated.value) resetOrderState()
      return
    }
    if (!isOrderCreated.value || isOrderExpired.value) return
    void syncPlayersFromHistory()
    startListening()
  }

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
    autoCloseTime,
    expireCountdownText,
    isSubmitting,
    isClosing,
    showCloseModal,
    isCloseModalLoading,
    showReorderModal,
    list,
    selectedCount,
    selectedList,
    canConfirmOrder,
    confirmOrderBtnText,
    accompanyCountTip,
    minAccompanyCount,
    restoreDispatchSession,
    resumeDispatchSession,
    submitWithhold,
    handleCloseConfirm,
    onReorder,
    handleReorderConfirm,
    isSelected,
    toggleSelect,
    onDetail,
    goConfirmOrder,
    closeWithholdSilently,
    resetOrderState
  }
}
