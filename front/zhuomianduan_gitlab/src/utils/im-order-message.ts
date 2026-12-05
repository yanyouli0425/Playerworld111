/**
 * 订单相关 IM 自定义消息（含 notification，供手机端系统通知栏展示）
 * 逻辑对齐 App：applyEarlyEnd.vue、accompany/detail.vue
 */
import {
  buildOrderEarlyEndAccompanyPushNotification,
  buildOrderEarlyEndUserPushNotification,
  buildOrderFinishServicePushNotification,
  buildTerminateResultPushNotification
} from '@/utils/im-push-notification'
import {
  createImCustomMessage,
  ensureGoEasyConnected,
  IM_SCENE,
  sendImMessage
} from '@/utils/goeasy'
import { buildOrderImMessageTo } from '@/utils/orderChat'
import { useUserStore } from '@/stores/user'
import type { OrderRoleType } from '@/stores/orderTypes'

type ImMessageTarget = {
  id: string
  type: typeof IM_SCENE.PRIVATE | typeof IM_SCENE.GROUP
  data: Record<string, string>
}

async function ensureImConnected() {
  const userStore = useUserStore()
  const u = userStore.userinfo
  if (!u?.id) return false
  await ensureGoEasyConnected({
    id: u.id,
    nickname: u.nickname,
    avatar: u.avatar
  })
  return true
}

function buildTerminatePayload(order: Record<string, any>, applicantType: OrderRoleType) {
  return {
    id: order.id ?? order.order_id,
    applicant_type: applicantType,
    order_no: order.order_no,
    game_icon: order.game_icon ?? order.game?.icon,
    game_name: order.game_name ?? order.game?.name,
    unit_price: order.unit_price,
    duration: order.duration,
    price_unit: order.price_unit,
    pay_amount: order.pay_amount,
    reason: order.reason,
    refund_amount: order.refund_amount,
    status: order.order_status ?? order.status
  }
}

function payloadReason(order: Record<string, any>) {
  return order.reason ?? order.early_end?.reason ?? ''
}

/** 申请提前结束后通知对方（type: terminate） */
export async function sendEarlyEndImMessage(
  order: Record<string, any>,
  role: OrderRoleType,
  extra?: { reason?: string; refund_amount?: string }
) {
  if (!(await ensureImConnected())) return

  const payload = {
    ...buildTerminatePayload(order, role),
    reason: extra?.reason ?? payloadReason(order),
    refund_amount: extra?.refund_amount ?? order.refund_amount
  }

  const to = buildOrderImMessageTo(order, role)
  if (!to.id) return

  const notification =
    role === 'accompany'
      ? buildOrderEarlyEndAccompanyPushNotification()
      : buildOrderEarlyEndUserPushNotification()

  const msg = await createImCustomMessage({
    type: 'terminate',
    payload,
    to,
    notification
  })
  await sendImMessage(msg)
}

/** 陪玩结束服务后通知用户/订单群聊（type: terminate_result） */
export async function sendFinishServiceImMessage(order: Record<string, any>) {
  if (!(await ensureImConnected())) return

  const to = buildOrderImMessageTo(order, 'accompany')
  if (!to.id) return

  const msg = await createImCustomMessage({
    type: 'terminate_result',
    payload: {
      order_id: order.id ?? order.order_id,
      order_no: order.order_no,
      status: 'completed',
      reason: '',
      applicant_type: 'accompany'
    },
    to,
    notification: buildOrderFinishServicePushNotification()
  })
  await sendImMessage(msg)
}

/** 同意/拒绝提前结束后通知对方（type: terminate_result） */
export async function sendTerminateResultImMessage(
  target: ImMessageTarget,
  payload: {
    order_id: string | number
    order_no?: string
    status: 'agreed' | 'rejected' | 'completed'
    reason?: string
    applicant_type: string
  }
) {
  if (!(await ensureImConnected())) return
  if (!target.id) return

  const msg = await createImCustomMessage({
    type: 'terminate_result',
    payload: {
      order_id: payload.order_id,
      order_no: payload.order_no,
      status: payload.status,
      reason: payload.reason || '',
      applicant_type: payload.applicant_type
    },
    to: target,
    notification: buildTerminateResultPushNotification(payload.status, payload.reason)
  })
  await sendImMessage(msg)
}
