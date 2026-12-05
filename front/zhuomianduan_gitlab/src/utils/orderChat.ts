import type { Router } from 'vue-router'
import { IM_SCENE } from '@/utils/goeasy'
import { buildGroupChatTitle } from '@/utils/groupAvatarComposite'
import { getAccompanyParticipants } from '@/utils/orderParticipants'

export function isMultiAccompanyOrder(order?: Record<string, any>): boolean {
  return Number(order?.is_multi_accompany) === 1
}

export function getOrderChatGroupId(order?: Record<string, any>): string {
  const id = order?.chat_group_id
  if (id == null || id === '') return ''
  return String(id)
}

export function canShowUserOrderGroupChat(order?: Record<string, any>): boolean {
  return isMultiAccompanyOrder(order) && Boolean(getOrderChatGroupId(order))
}

export const canShowOrderGroupChat = canShowUserOrderGroupChat

export function canShowUserMerchantChat(order?: Record<string, any>): boolean {
  return order?.order_type === 'game_zone' && Boolean(order.merchant_id)
}

export function getUserOrderChatButtonText(item?: Record<string, any>): string {
  if (canShowUserOrderGroupChat(item)) return '订单群聊'
  if (item?.order_type === 'game_zone') return '联系店铺'
  return '私聊陪玩'
}

export function getAccompanyOrderChatButtonText(item?: Record<string, any>): string {
  if (canShowUserOrderGroupChat(item)) return '订单群聊'
  return '私聊老板'
}

/** 订单群聊展示用头像（逗号拼接，供 GroupCompositeAvatar 解析） */
export function getOrderGroupAvatars(order?: Record<string, any>): string {
  const preset = String(order?.chat_group_avatar || '').trim()
  if (preset.includes(',')) return preset
  if (preset) return preset

  const avatars: string[] = []
  const userAvatar = order?.user?.avatar || order?.user_avatar
  if (userAvatar) avatars.push(String(userAvatar))
  getAccompanyParticipants(order).forEach(p => {
    const av = p.accompany_avatar || p.avatar
    if (av) avatars.push(String(av))
  })
  return avatars.join(',')
}

/** GoEasy createCustomMessage 的 to（组队单发群聊，否则私聊） */
export function buildOrderImMessageTo(order: Record<string, any>, senderRole: 'user' | 'accompany' = 'user') {
  if (isMultiAccompanyOrder(order) && getOrderChatGroupId(order)) {
    return {
      id: getOrderChatGroupId(order),
      type: IM_SCENE.GROUP,
      data: {
        name: buildGroupChatTitle({ order_no: order.order_no }),
        avatar: getOrderGroupAvatars(order)
      }
    }
  }

  if (senderRole === 'user') {
    const participants = getAccompanyParticipants(order)
    const uid = order.accompany_user_id ?? order.accompanyUser?.id ?? participants[0]?.accompany_user_id
    return {
      id: String(uid ?? ''),
      type: IM_SCENE.PRIVATE,
      data: {
        name: String(order.accompanyUser?.nickname ?? participants[0]?.accompany_nickname ?? '陪玩'),
        avatar: String(order.accompanyUser?.avatar ?? participants[0]?.accompany_avatar ?? '')
      }
    }
  }

  const uid = order.user_id ?? order.user?.id
  return {
    id: String(uid ?? ''),
    type: IM_SCENE.PRIVATE,
    data: {
      name: String(order.user?.nickname ?? '用户'),
      avatar: String(order.user?.avatar ?? '')
    }
  }
}

/** 接单通知列表项 → GoEasy to（陪玩发用户/群） */
export function buildAcceptNotifyImTo(item: Record<string, any>) {
  return buildOrderImMessageTo(
    {
      ...item,
      user: item.user ?? {
        id: item.user_id,
        nickname: item.user_nickname,
        avatar: item.user_avatar
      }
    },
    'accompany'
  )
}

/** 桌面端：进入订单聊天（群聊 / 店铺客服 / 私聊） */
export function navigateOrderChat(router: Router, order: Record<string, any>, role: 'user' | 'accompany' = 'user'): boolean {
  if (!order) return false

  if (getOrderChatGroupId(order) && isMultiAccompanyOrder(order)) {
    const groupId = getOrderChatGroupId(order)
    void router
      .push({
        path: '/message',
        query: {
          groupId,
          title: buildGroupChatTitle({ order_no: order.order_no }),
          groupAvatars: getOrderGroupAvatars(order)
        }
      })
      .catch(() => {})
    return true
  }

  if (role === 'user' && order.order_type === 'game_zone' && order.merchant_id) {
    void router
      .push({
        path: '/message',
        query: {
          peer: String(order.merchant_id),
          chatType: 'cs',
          title: order.merchant?.club_name || '店铺客服'
        }
      })
      .catch(() => {})
    return true
  }

  if (role === 'user') {
    const participants = getAccompanyParticipants(order)
    const to =
      order.accompany_user_id ||
      order.accompanyUser?.id ||
      participants[0]?.accompany_user_id
    if (!to) return false
    void router
      .push({
        path: '/message',
        query: {
          peer: String(to),
          chatType: 'private',
          title: order.accompanyUser?.nickname || participants[0]?.accompany_nickname || '陪玩',
          avatar: order.accompanyUser?.avatar || participants[0]?.accompany_avatar || ''
        }
      })
      .catch(() => {})
    return true
  }

  const uid = order.user_id || order.user?.id
  if (!uid) return false
  void router
    .push({
      path: '/message',
      query: {
        peer: String(uid),
        chatType: 'private',
        title: order.user?.nickname || '用户',
        avatar: order.user?.avatar || ''
      }
    })
    .catch(() => {})
  return true
}
