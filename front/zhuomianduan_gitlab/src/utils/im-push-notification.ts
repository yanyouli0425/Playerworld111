/**
 * GoEasy IM 消息 notification 配置（推送到手机系统通知栏 / 厂商通道）
 *
 * 与 App 端保持一致：
 * - 私聊 IM：pages/message/privateChat.vue
 * - 订单类：orderNotification、applyEarlyEnd、accompany/detail 等
 *
 * 发送消息时在 createTextMessage / createCustomMessage 传入 notification 字段。
 */

export type ImPushChannel = 'im' | 'order'

/** 私聊类厂商通道（小米 channel_id: 150487） */
const VENDOR_OPTIONS_IM = {
  huawei: { category: 'IM' as const },
  oppo: { category: 'IM' as const },
  xiaomi: { channel_id: '150487' },
  vivo: { classification: 1, category: 'IM' as const },
  honor: { importance: 'NORMAL' as const }
}

/** 订单类厂商通道（小米 channel_id: 150488，华为 EXPRESS） */
const VENDOR_OPTIONS_ORDER = {
  huawei: { category: 'EXPRESS' as const },
  oppo: { category: 'IM' as const },
  xiaomi: { channel_id: '150488' },
  vivo: { classification: 1, category: 'ORDER' as const },
  honor: { importance: 'NORMAL' as const }
}

export type GoEasyPushNotification = {
  title: string
  body: string
  sound: string
  badge: string
  vendorOptions: typeof VENDOR_OPTIONS_IM | typeof VENDOR_OPTIONS_ORDER
}

/** 组装 notification 对象（title/body 自定义，channel 决定厂商分类） */
export function buildGoEasyPushNotification(
  title: string,
  body: string,
  channel: ImPushChannel = 'im'
): GoEasyPushNotification {
  return {
    title,
    body,
    sound: 'message',
    badge: '+1',
    vendorOptions: channel === 'order' ? VENDOR_OPTIONS_ORDER : VENDOR_OPTIONS_IM
  }
}

/** 私聊文字（与 App privateChat sendTextMessage 一致） */
export function buildImTextPushNotification(nickname: string, text: string): GoEasyPushNotification {
  let body = text
  if (body.length >= 50) {
    body = body.substring(0, 30) + '...'
  }
  return buildGoEasyPushNotification(`${nickname}发来一段文字`, body, 'im')
}

/** 私聊图片 */
export function buildImImagePushNotification(nickname: string): GoEasyPushNotification {
  return buildGoEasyPushNotification(`${nickname}发来一张图片`, '[图片消息]', 'im')
}

/** 陪玩接单自定义消息 */
export function buildOrderAcceptPushNotification(): GoEasyPushNotification {
  return buildGoEasyPushNotification('陪玩已接单', '陪玩已接单，请问什么时候开始？', 'order')
}

/** 陪玩申请提前结束 */
export function buildOrderEarlyEndAccompanyPushNotification(): GoEasyPushNotification {
  return buildGoEasyPushNotification('陪玩申请提前结束订单', '[订单消息]', 'order')
}

/** 用户申请提前结束 */
export function buildOrderEarlyEndUserPushNotification(): GoEasyPushNotification {
  return buildGoEasyPushNotification('用户申请提前结束订单', '[订单消息]', 'order')
}

/** 陪玩结束服务 */
export function buildOrderFinishServicePushNotification(): GoEasyPushNotification {
  return buildGoEasyPushNotification('陪玩已结束订单', '服务已结束，请确认', 'order')
}

/** 提前结束处理结果 */
export function buildTerminateResultPushNotification(status: string, reason = ''): GoEasyPushNotification {
  if (status === 'agreed') {
    return buildGoEasyPushNotification('对方同意了提前结束', '已同意提前结束订单', 'order')
  }
  return buildGoEasyPushNotification('对方拒绝了提前结束', reason ? `拒绝原因：${reason}` : '已拒绝提前结束订单', 'order')
}
