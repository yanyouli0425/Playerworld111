/**
 * 陪玩订单/售后：统一解析多陪玩 participants，兼容旧版单人字段（对齐 App utils/orderParticipants.js）
 */

export type AccompanyParticipant = {
  id?: string | number
  accompany_user_id?: string | number
  accompany_avatar?: string
  accompany_nickname?: string
  avatar?: string
  nickname?: string
  unit_price?: string | number
  duration?: string | number
  price_unit?: string
  total_amount?: string | number
  pay_amount?: string | number
}

export function getAccompanyParticipants(source?: Record<string, any> | null): AccompanyParticipant[] {
  if (!source) return []
  if (Array.isArray(source.participants) && source.participants.length) {
    return source.participants as AccompanyParticipant[]
  }
  if (Array.isArray(source.order_info?.participants) && source.order_info.participants.length) {
    return source.order_info.participants as AccompanyParticipant[]
  }
  const oi = source.order_info
  if (oi && (oi.accompany_nickname || oi.accompany_avatar || oi.accompany_user_id)) {
    return [
      {
        id: oi.accompany_user_id || oi.accompany_id || 'legacy-order-info',
        accompany_user_id: oi.accompany_user_id,
        accompany_avatar: oi.accompany_avatar,
        accompany_nickname: oi.accompany_nickname,
        unit_price: oi.unit_price,
        duration: oi.duration,
        price_unit: oi.price_unit,
        total_amount: oi.pay_amount ?? oi.total_amount
      }
    ]
  }
  const ou = source.accompanyUser
  if (ou || source.accompany_user_id) {
    return [
      {
        id: source.accompany_user_id || ou?.id || 'legacy',
        accompany_user_id: source.accompany_user_id || ou?.id,
        accompany_avatar: ou?.avatar,
        accompany_nickname: ou?.nickname,
        unit_price: source.unit_price,
        duration: source.duration,
        price_unit: source.price_unit,
        total_amount: source.total_amount ?? source.pay_amount
      }
    ]
  }
  return []
}

export function getOrderGameName(source?: Record<string, any>): string {
  return String(source?.game?.name || source?.order_info?.game_name || '')
}

export function getZoneTitle(source?: Record<string, any>): string {
  return String(source?.zone_title || source?.gameZone?.title || source?.order_info?.zone_title || '')
}

export function isGameZoneOrder(source?: Record<string, any>): boolean {
  return source?.order_type === 'game_zone'
}

export function hasOrderParticipants(source?: Record<string, any>): boolean {
  return getAccompanyParticipants(source).length > 0
}

export function getGameZoneIcon(source?: Record<string, any>): string {
  return String(source?.game?.icon || source?.order_info?.game_icon || '')
}

export function getGameZoneOrderAmount(source?: Record<string, any>): string | number {
  return source?.total_amount ?? source?.pay_amount ?? source?.order_info?.pay_amount ?? ''
}

export function formatGameZonePriceSpec(source?: Record<string, any>): string {
  const oi = source?.order_info
  const unit = source?.unit_price ?? oi?.unit_price
  const duration = source?.duration ?? oi?.duration
  const priceUnit = source?.price_unit ?? oi?.price_unit
  if (unit == null || unit === '') return ''
  const unitLabel = priceUnit === 'hour' ? '小时' : '局'
  return `${unit}*${duration}${unitLabel}`
}

export function normalizeOrderTags(val: unknown): string[] {
  if (val == null || val === '') return []
  if (Array.isArray(val)) {
    return val
      .map(t => {
        if (t == null || t === '') return ''
        if (typeof t === 'string') return t.trim()
        return String((t as Record<string, unknown>).name || (t as Record<string, unknown>).label || (t as Record<string, unknown>).title || '').trim()
      })
      .filter(Boolean)
  }
  if (typeof val === 'string') {
    return val
      .split(/[,|/]/)
      .map(s => s.trim())
      .filter(Boolean)
  }
  return []
}

export function resolveOrderZoneId(source?: Record<string, any> | null): string {
  if (!source) return ''
  const candidates = [source.zone_id, source.game_zone_id, source.gameZone?.id, source.order_info?.zone_id]
  for (const c of candidates) {
    if (c != null && String(c).trim() !== '') return String(c).trim()
  }
  return ''
}

export function resolveReorderAccompanyId(source?: Record<string, any> | null): string {
  if (!source) return ''
  const direct = source.accompany_id || source.accompany_user_id || source.accompanyUser?.id
  if (direct != null && String(direct).trim() !== '') return String(direct).trim()
  const parts = getAccompanyParticipants(source)
  const first = parts[0]?.accompany_user_id || parts[0]?.id
  if (first != null && String(first).trim() !== '') return String(first).trim()
  return ''
}

export function getGameZoneOrderTags(source?: Record<string, any>): string[] {
  const tags: string[] = []
  const gameName = getOrderGameName(source)
  if (gameName) tags.push(gameName)

  const gender = source?.gender_requirement || source?.order_info?.gender_requirement
  const genderText = formatGenderRequirement(gender)
  if (genderText && genderText !== '不限') tags.push(genderText)

  tags.push(...normalizeOrderTags(source?.zone_tags))
  tags.push(...normalizeOrderTags(source?.game_zone_tags))
  tags.push(...normalizeOrderTags(source?.gameZone?.tags))
  tags.push(...normalizeOrderTags(source?.game?.tags))
  tags.push(...normalizeOrderTags(source?.order_info?.zone_tags))

  if (source?.zone_tag) tags.push(String(source.zone_tag))
  if (source?.play_type_name) tags.push(String(source.play_type_name))

  return [...new Set(tags.filter(Boolean))]
}

export function getOrderUserTags(source?: Record<string, any>): string[] {
  const user = source?.user || {}
  const tags: string[] = []

  tags.push(...normalizeOrderTags(user.tags))
  tags.push(...normalizeOrderTags(user.tag_list))
  tags.push(...normalizeOrderTags(source?.user_tags))

  if (user.user_label) tags.push(String(user.user_label))
  if (user.rank_tag) tags.push(String(user.rank_tag))
  if (user.gender === 1) tags.push('男')
  else if (user.gender === 2) tags.push('女')

  return [...new Set(tags.filter(Boolean))]
}

export const ACCOMPANY_LIST_PREVIEW_COUNT = 3

export function getAccompanyParticipantsPreview(source?: Record<string, any> | null): AccompanyParticipant[] {
  return getAccompanyParticipants(source).slice(0, ACCOMPANY_LIST_PREVIEW_COUNT)
}

export function getAccompanyParticipantsMore(source?: Record<string, any> | null): AccompanyParticipant[] {
  const list = getAccompanyParticipants(source)
  return list.length > ACCOMPANY_LIST_PREVIEW_COUNT ? list.slice(ACCOMPANY_LIST_PREVIEW_COUNT) : []
}

export function shouldCollapseAccompanyParticipants(source?: Record<string, any> | null): boolean {
  return getAccompanyParticipants(source).length > ACCOMPANY_LIST_PREVIEW_COUNT
}

export function getZoneTagList(source?: Record<string, any>): string[] {
  const tags = getGameZoneOrderTags(source)
  if (tags.length) return tags
  const title = getZoneTitle(source)
  return title ? [title] : []
}

export function isGameZoneTeamOrder(source?: Record<string, any>): boolean {
  if (source?.order_type !== 'game_zone') return false
  return Number(source?.is_multi_accompany) === 1 || getAccompanyParticipants(source).length > 1
}

function formatGenderRequirement(gender: unknown): string {
  const map: Record<string, string> = { none: '不限', male: '男', female: '女' }
  const key = String(gender ?? '')
  return map[key] || key
}

export function formatServiceDuration(source?: Record<string, any>): string {
  const oi = source?.order_info
  const duration = source?.duration ?? oi?.duration
  const priceUnit = source?.price_unit ?? oi?.price_unit
  if (duration == null || duration === '') return ''
  const unitLabel = priceUnit === 'hour' ? '小时' : '局'
  return `${Number(duration)}${unitLabel}`
}

export function participantLinePrice(p: AccompanyParticipant): string {
  const unit = p.price_unit === 'hour' ? '小时' : '局'
  return `${p.unit_price ?? ''}*${p.duration ?? ''}${unit}`
}

export function participantTotal(p: AccompanyParticipant): string | number {
  return p.total_amount ?? p.pay_amount ?? ''
}
