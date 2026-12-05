import type { Router } from 'vue-router'
import { checkLogin } from '@/utils/common'

/** 订单关联俱乐部 id（merchant.id / merchant_id） */
export function getOrderMerchantId(order?: Record<string, any>): string {
  if (!order) return ''
  const id = order.merchant?.id ?? order.merchant_id
  if (id == null || id === '' || String(id) === '0') return ''
  return String(id).trim()
}

/** 打开平台在线客服（对齐 App message/index cs:platform） */
export function openPlatformCsChat(router: Router) {
  if (!checkLogin()) return
  router
    .push({
      path: '/message',
      query: {
        peer: 'platform',
        chatType: 'cs',
        title: '平台客服'
      }
    })
    .catch(() => {})
}

/** 订单「联系客服」：有俱乐部则俱乐部客服，否则平台客服 */
export function navigateOrderContactService(router: Router, order?: Record<string, any>): boolean {
  if (!checkLogin()) return false
  const merchantId = getOrderMerchantId(order)
  if (merchantId) {
    openClubCsChat(router, merchantId, {
      title: order?.merchant?.club_name ? `${order.merchant.club_name}客服` : '俱乐部客服',
      avatar: order?.merchant?.logo ? String(order.merchant.logo) : undefined
    })
    return true
  }
  openPlatformCsChat(router)
  return true
}

/** 打开用户私聊（对齐订单/玩法页 /message?peer=&chatType=private） */
export function openPrivateChat(
  router: Router,
  userId: string,
  opts?: { title?: string; avatar?: string }
) {
  const id = String(userId || '').trim()
  if (!id) return
  if (!checkLogin()) return
  router
    .push({
      path: '/message',
      query: {
        peer: id,
        chatType: 'private',
        title: opts?.title || '用户',
        ...(opts?.avatar ? { avatar: opts.avatar } : {})
      }
    })
    .catch(() => {})
}

/** 打开俱乐部在线客服会话（对齐 App privateChat type=cs） */
export function openClubCsChat(
  router: Router,
  merchantId: string,
  opts?: { title?: string; avatar?: string }
) {
  if (!merchantId) return
  if (!checkLogin()) return
  router
    .push({
      path: '/message',
      query: {
        peer: merchantId,
        chatType: 'cs',
        title: opts?.title || '店铺客服',
        ...(opts?.avatar ? { avatar: opts.avatar } : {})
      }
    })
    .catch(() => {})
}

/** 打开订单群聊（独立群聊页） */
export function openOrderGroupChat(
  router: Router,
  groupId: string,
  opts?: { title?: string; avatar?: string }
) {
  if (!groupId) return
  if (!checkLogin()) return
  router
    .push({
      name: 'message-group-chat',
      params: { groupId },
      query: {
        title: opts?.title || '订单群聊',
        ...(opts?.avatar ? { avatar: opts.avatar } : {})
      }
    })
    .catch(() => {})
}
