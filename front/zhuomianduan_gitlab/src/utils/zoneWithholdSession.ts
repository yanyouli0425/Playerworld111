/** 玩法专区扣单本地缓存（对齐 App zone-withhold-order） */
export const ZONE_WITHHOLD_STORAGE = {
  FORM: 'zone_withhold_order_form',
  STATE: 'zone_withhold_order_state',
  PLAYERS: 'zone_withhold_order_players',
  CONFIRM: 'zone_withhold_order_confirm_payload'
} as const

export type ZoneInfoSnapshot = {
  zone_id: string
  title: string
  price: string
  price_unit: string
  image: string
  description: string
  gender_requirement: string
  merchant_id: string
  required_accompany_count: number
}

export type ZoneWithholdFormSnapshot = {
  gender_requirement: string
  duration: number
  remark: string
  zoneInfo: ZoneInfoSnapshot
}

export type ZoneWithholdState = {
  isOrderCreated: boolean
  withholdId: string | number
  autoCloseTime: number
  expire_time?: number
  zone_id: string
}

export type ZoneWithholdPlayer = Record<string, unknown> & {
  _listKey?: string
  _dedupeKey?: string
  response_id?: string | number
  game_card_id?: string | number
  accompany_user_id?: string | number
  nickname?: string
  avatar?: string
}

export type ZoneOrderConfirmPayload = {
  withholdId: string | number
  zoneInfo: ZoneInfoSnapshot
  players: ZoneWithholdPlayer[]
  duration: number
  remark: string
}

export function loadZoneWithholdState(): ZoneWithholdState | null {
  try {
    const raw = localStorage.getItem(ZONE_WITHHOLD_STORAGE.STATE)
    if (!raw) return null
    const data = JSON.parse(raw) as ZoneWithholdState
    return data?.isOrderCreated ? data : null
  } catch {
    return null
  }
}

export function saveZoneWithholdState(state: ZoneWithholdState) {
  localStorage.setItem(ZONE_WITHHOLD_STORAGE.STATE, JSON.stringify(state))
}

export function loadZoneWithholdForm(): ZoneWithholdFormSnapshot | null {
  try {
    const raw = localStorage.getItem(ZONE_WITHHOLD_STORAGE.FORM)
    if (!raw) return null
    return JSON.parse(raw) as ZoneWithholdFormSnapshot
  } catch {
    return null
  }
}

export function saveZoneWithholdForm(form: ZoneWithholdFormSnapshot) {
  localStorage.setItem(ZONE_WITHHOLD_STORAGE.FORM, JSON.stringify(form))
}

export function loadZoneWithholdPlayers(): ZoneWithholdPlayer[] {
  try {
    const raw = localStorage.getItem(ZONE_WITHHOLD_STORAGE.PLAYERS)
    if (!raw) return []
    const list = JSON.parse(raw)
    return Array.isArray(list) ? list : []
  } catch {
    return []
  }
}

export function saveZoneWithholdPlayers(list: ZoneWithholdPlayer[]) {
  localStorage.setItem(ZONE_WITHHOLD_STORAGE.PLAYERS, JSON.stringify(list))
}

export function loadZoneOrderConfirm(): ZoneOrderConfirmPayload | null {
  try {
    const raw = sessionStorage.getItem(ZONE_WITHHOLD_STORAGE.CONFIRM)
    if (!raw) return null
    return JSON.parse(raw) as ZoneOrderConfirmPayload
  } catch {
    return null
  }
}

export function saveZoneOrderConfirm(payload: ZoneOrderConfirmPayload) {
  sessionStorage.setItem(ZONE_WITHHOLD_STORAGE.CONFIRM, JSON.stringify(payload))
}

/** 仅清理派单状态（保留本地陪玩列表，用于关闭扣单后仍展示响应列表） */
export function clearZoneWithholdDispatchStateOnly() {
  localStorage.removeItem(ZONE_WITHHOLD_STORAGE.STATE)
  sessionStorage.removeItem(ZONE_WITHHOLD_STORAGE.CONFIRM)
}

export function clearZoneWithholdDispatchSession() {
  clearZoneWithholdDispatchStateOnly()
  localStorage.removeItem(ZONE_WITHHOLD_STORAGE.PLAYERS)
}
