/** 陪玩在线状态：online 在线 / busy 接单中 / offline 离线 */

export type OnlineStatusKey = 'online' | 'busy' | 'offline'

export interface OnlineStatusStyle {
  label: string
  textClass: string
  dotClass: string
}

const STATUS_STYLES: Record<OnlineStatusKey, OnlineStatusStyle> = {
  online: { label: '在线', textClass: 'text-[#12D18E]', dotClass: 'bg-[#12D18E]' },
  busy: { label: '接单中', textClass: 'text-[#ff8000]', dotClass: 'bg-[#ff8000]' },
  offline: { label: '离线', textClass: 'text-[#969799]', dotClass: 'bg-[#D8D8D8]' }
}

/** 从 online_state 或历史布尔字段解析 */
export function resolveOnlineStatus(
  state?: string | boolean | null,
  legacyOnline?: boolean | null
): OnlineStatusKey {
  if (state === true || legacyOnline === true) return 'online'
  if (state === false) return 'offline'
  if (state != null && state !== '') {
    const s = String(state).toLowerCase()
    if (s === 'online' || s === 'busy' || s === 'offline') return s
  }
  return 'offline'
}

export function getOnlineStatusStyle(
  state?: string | boolean | null,
  legacyOnline?: boolean | null
): OnlineStatusStyle {
  return STATUS_STYLES[resolveOnlineStatus(state, legacyOnline)]
}

/** 详情顶栏半透明徽标：在线/离线白字，接单中橙色 */
export function getOnlineStatusGlassTextClass(state?: string | boolean | null, legacyOnline?: boolean | null) {
  const key = resolveOnlineStatus(state, legacyOnline)
  if (key === 'busy') return 'text-[#ff8000]'
  return 'text-white'
}
