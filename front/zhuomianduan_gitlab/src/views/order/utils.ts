import type { OrderRoleType } from '@/stores/orderTypes'
import { isMultiAccompanyOrder } from '@/utils/orderChat'
import {
  formatGameZonePriceSpec,
  getAccompanyParticipants,
  getAccompanyParticipantsMore,
  getAccompanyParticipantsPreview,
  getGameZoneIcon,
  getGameZoneOrderAmount,
  getGameZoneOrderTags,
  getOrderGameName,
  getOrderUserTags,
  getZoneTagList,
  getZoneTitle,
  isGameZoneTeamOrder,
  shouldCollapseAccompanyParticipants,
  type AccompanyParticipant
} from '@/utils/orderParticipants'

function buildParticipantListFields(source: any) {
  const participants = getAccompanyParticipants(source)
  return {
    participants,
    participantsPreview: getAccompanyParticipantsPreview(source),
    participantsMore: getAccompanyParticipantsMore(source),
    participantsCollapsible: shouldCollapseAccompanyParticipants(source)
  }
}

export function resolveOrderId(row: any): string {
  const v = row?.id ?? row?.order_id
  if (v == null || v === '') return ''
  return String(v).trim()
}

export function formatOrderTime(ts: any): string {
  if (ts == null || ts === '') return ''
  if (typeof ts === 'number') {
    const ms = ts < 1e12 ? ts * 1000 : ts
    const d = new Date(ms)
    if (!Number.isFinite(d.getTime())) return ''
    return formatDate(d)
  }
  const s = String(ts).trim()
  if (!s) return ''
  const d = new Date(s.includes('-') ? s.replace(/-/g, '/') : s)
  if (!Number.isFinite(d.getTime())) return s
  return formatDate(d)
}

function formatDate(d: Date) {
  const p = (n: number) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())} ${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`
}

export function priceUnitLabel(unit?: string) {
  return unit === 'hour' ? '小时' : '局'
}

export function formatDiamondAmount(val: unknown): string {
  if (val == null || val === '') return '—'
  return `${val}钻石`
}

export function orderStatusText(status: string, isAfterSale = false) {
  if (isAfterSale) {
    const m: Record<string, string> = {
      processing: '处理中',
      processed: '已处理',
      cancelled: '已取消'
    }
    return m[status] || status || ''
  }
  const m: Record<string, string> = {
    pending: '待接单',
    accepted: '待服务',
    playing: '服务中',
    waiting_confirmation: '待确认',
    completed: '已完成',
    cancelled: '已取消'
  }
  return m[status] || status || ''
}

export function orderStatusClass(status: string, _isAfterSale = false) {
  const map: Record<string, string> = {
    pending: 'text-[#EA0018]',
    accepted: 'text-[#59A3FF]',
    playing: 'text-[#FF8D28]',
    waiting_confirmation: 'text-[#FF8D28]',
    completed: 'text-[#999999]',
    cancelled: 'text-[#999999]',
    processing: 'text-[#FF8D28]',
    processed: 'text-[#59A3FF]'
  }
  return map[status] || 'text-[#333]'
}

export function apiOrderStatus(statusFilter: string, role: OrderRoleType) {
  if (!statusFilter || statusFilter === 'after_sales') return statusFilter
  if (statusFilter === 'playing' && role === 'user') return 'playing,waiting_confirmation'
  return statusFilter
}

export type OrderCardView = {
  id: string
  orderNo: string
  status: string
  statusLabel: string
  avatar: string
  nickname: string
  gameName: string
  skillTag: string
  priceLine: string
  paidLine: string
  payableAmount: string
  couponAmount: string
  actualAmount: string
  payTime: string
  acceptTime: string
  completeTime: string
  cancelTime: string
  startTime: string
  appointmentTime: string
  orderType: string
  raw: any
  isAfterSale: boolean
  isMultiAccompany: boolean
  isGameZone: boolean
  zoneTitle: string
  zoneIcon: string
  zoneTagList: string[]
  zoneTags: string[]
  userTags: string[]
  isGameZoneTeam: boolean
  participants: AccompanyParticipant[]
  participantsPreview: AccompanyParticipant[]
  participantsMore: AccompanyParticipant[]
  participantsCollapsible: boolean
}

export function buildOrderCardView(item: any, role: OrderRoleType, isAfterSale: boolean): OrderCardView {
  if (isAfterSale) {
    const info = item.order_info || {}
    const unit = priceUnitLabel(info.price_unit)
    return {
      id: resolveOrderId(item),
      orderNo: String(item.order_no || info.order_no || ''),
      status: String(item.status || ''),
      statusLabel: orderStatusText(String(item.status || ''), true),
      avatar: String(info.accompany_avatar || info.game_icon || ''),
      nickname: String(info.accompany_nickname || info.zone_title || ''),
      gameName: String(info.game_name || ''),
      skillTag: '',
      priceLine: `${info.unit_price ?? ''}*${info.duration ?? ''}${unit}`,
      paidLine: `已付 ${info.pay_amount ?? ''}钻石`,
      payableAmount: String(info.total_amount ?? info.pay_amount ?? ''),
      couponAmount: String(info.coupon_amount ?? '0'),
      actualAmount: String(info.pay_amount ?? ''),
      payTime: formatOrderTime(item.create_time),
      acceptTime: '',
      completeTime: formatOrderTime(item.process_time),
      cancelTime: '',
      startTime: '',
      appointmentTime: formatOrderTime(info.appointment_time || item.appointment_time),
      orderType: String(item.order_type || 'accompany'),
      raw: item,
      isAfterSale: true,
      isMultiAccompany: false,
      isGameZone: String(item.order_type || '') === 'game_zone',
      zoneTitle: getZoneTitle(item),
      zoneIcon: String(getGameZoneIcon(item) || item.game?.icon || info.game_icon || ''),
      zoneTagList: getZoneTagList(item),
      zoneTags: getGameZoneOrderTags(item),
      userTags: getOrderUserTags(item),
      isGameZoneTeam: isGameZoneTeamOrder(item),
      ...buildParticipantListFields(item)
    }
  }

  const isAccompany = role === 'accompany'
  const isZone = item.order_type === 'game_zone'
  const participantFields = buildParticipantListFields(item)
  const participants = participantFields.participants
  const isMulti = !isZone && isMultiAccompanyOrder(item) && participants.length > 0

  const avatar = isAccompany
    ? String(item.user?.avatar || '')
    : String(
        isZone
          ? getGameZoneIcon(item) || item.game?.icon
          : isMulti
            ? participants[0]?.accompany_avatar || ''
            : item.accompanyUser?.avatar || participants[0]?.accompany_avatar || ''
      )
  let nickname = isAccompany
    ? String(item.user?.nickname || '无')
    : String(isZone ? getZoneTitle(item) || item.gameZone?.title : item.accompanyUser?.nickname || '')
  if (!isAccompany && !isZone && isMulti) {
    nickname = participants.length > 1 ? `组队单 · ${participants.length}人` : String(participants[0]?.accompany_nickname || nickname)
  }
  const gameName = getOrderGameName(item) || String(item.game?.name || '')
  const unit = priceUnitLabel(item.price_unit)
  const payAmount = isZone ? getGameZoneOrderAmount(item) : item.pay_amount ?? item.total_amount ?? ''
  const coupon = Number(item.coupon_amount ?? 0)
  const total = Number(isZone ? getGameZoneOrderAmount(item) : item.total_amount ?? payAmount ?? 0)
  const priceLine = isZone
    ? formatGameZonePriceSpec(item) || `${item.unit_price ?? ''}*${item.duration ?? ''}${unit}`
    : `${item.unit_price ?? ''}*${item.duration ?? ''}${unit}`

  return {
    id: resolveOrderId(item),
    orderNo: String(item.order_no || ''),
    status: String(item.order_status || ''),
    statusLabel: orderStatusText(String(item.order_status || '')),
    avatar,
    nickname,
    gameName,
    skillTag: isZone ? '' : String(item.skill_name || item.accompany_type_name || item.play_type_name || ''),
    priceLine,
    paidLine: `已付 ${payAmount}钻石`,
    payableAmount: String(total || payAmount || ''),
    couponAmount: coupon > 0 ? String(coupon) : '0',
    actualAmount: String(payAmount ?? ''),
    payTime: formatOrderTime(item.pay_time || item.create_time),
    acceptTime: formatOrderTime(item.accept_time),
    completeTime: formatOrderTime(item.complete_time || item.finish_time),
    cancelTime: formatOrderTime(item.cancel_time || item.cancelled_at || item.cancel_at),
    startTime: formatOrderTime(item.start_time),
    appointmentTime: formatOrderTime(item.appointment_time),
    orderType: String(item.order_type || 'accompany'),
    raw: item,
    isAfterSale: false,
    isMultiAccompany: isMulti,
    isGameZone: isZone,
    zoneTitle: isZone ? getZoneTitle(item) : '',
    zoneIcon: isZone ? String(getGameZoneIcon(item) || item.game?.icon || '') : '',
    zoneTagList: isZone ? getZoneTagList(item) : [],
    zoneTags: isZone ? getGameZoneOrderTags(item) : [],
    userTags: isZone && isAccompany ? getOrderUserTags(item) : [],
    isGameZoneTeam: isZone ? isGameZoneTeamOrder(item) : false,
    ...participantFields
  }
}
