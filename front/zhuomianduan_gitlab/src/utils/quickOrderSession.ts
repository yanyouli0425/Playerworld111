/** 快速下单本地缓存 key（与手机端 quick-order 对齐） */
export const QUICK_ORDER_STORAGE = {
  FORM: 'quick_order_form_data',
  STATE: 'quick_order_state',
  PLAYERS: 'quick_order_players',
  CONFIRM: 'quick_order_confirm_payload'
} as const

export type QuickOrderState = {
  isOrderCreated: boolean
  withholdId: string | number
  autoCloseTime: number
  expire_time?: number
}

export type QuickOrderConfirmPayload = {
  withholdId?: string | number | null
  players: Record<string, unknown>[]
  gameName: string
  duration: number
  remark: string
}

export function loadQuickOrderState(): QuickOrderState | null {
  try {
    const raw = localStorage.getItem(QUICK_ORDER_STORAGE.STATE)
    if (!raw) return null
    const data = JSON.parse(raw) as QuickOrderState
    return data?.isOrderCreated ? data : null
  } catch {
    return null
  }
}

export function saveQuickOrderState(state: QuickOrderState) {
  localStorage.setItem(QUICK_ORDER_STORAGE.STATE, JSON.stringify(state))
}

export function loadQuickOrderPlayers(): Record<string, unknown>[] {
  try {
    const raw = localStorage.getItem(QUICK_ORDER_STORAGE.PLAYERS)
    if (!raw) return []
    const list = JSON.parse(raw)
    return Array.isArray(list) ? list : []
  } catch {
    return []
  }
}

export function saveQuickOrderPlayers(list: Record<string, unknown>[]) {
  localStorage.setItem(QUICK_ORDER_STORAGE.PLAYERS, JSON.stringify(list))
}

export function loadQuickOrderConfirm(): QuickOrderConfirmPayload | null {
  try {
    const raw = sessionStorage.getItem(QUICK_ORDER_STORAGE.CONFIRM)
    if (!raw) return null
    return JSON.parse(raw) as QuickOrderConfirmPayload
  } catch {
    return null
  }
}

export function saveQuickOrderConfirm(payload: QuickOrderConfirmPayload) {
  sessionStorage.setItem(QUICK_ORDER_STORAGE.CONFIRM, JSON.stringify(payload))
}

/** 仅清理派单状态（保留本地陪玩列表，用于关闭扣单后仍展示响应列表） */
export function clearQuickOrderDispatchStateOnly() {
  localStorage.removeItem(QUICK_ORDER_STORAGE.STATE)
  sessionStorage.removeItem(QUICK_ORDER_STORAGE.CONFIRM)
}

/** 支付成功或主动关闭扣单后清理派单会话（保留表单草稿） */
export function clearQuickOrderDispatchSession() {
  clearQuickOrderDispatchStateOnly()
  localStorage.removeItem(QUICK_ORDER_STORAGE.PLAYERS)
}
