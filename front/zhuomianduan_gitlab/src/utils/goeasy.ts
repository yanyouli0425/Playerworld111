import GoEasy from 'goeasy'
import { GOEASY_APPKEY, GOEASY_HOST } from '@/config/im'
import type { GoEasyPushNotification } from '@/utils/im-push-notification'
import { clearSubscribedGroupCache } from '@/utils/goeasyGroupCache'

export const IM_EVENT = GoEasy.IM_EVENT
export const IM_SCENE = GoEasy.IM_SCENE

export type GoEasyUser = {
  id: string | number
  nickname?: string
  avatar?: string
}

let goEasy = GoEasy.getInstance({
  host: GOEASY_HOST,
  appkey: GOEASY_APPKEY,
  modules: ['im'],
  allowNotification: false
})

let connectedUserId = ''
let connecting = false

/** GoEasy IM 调试日志，控制台筛选 [GoEasy IM] */
export function imDebugLog(tag: string, payload?: unknown) {
  console.log(`[GoEasy IM] ${tag}`, payload ?? '')
}

export function getGoEasyInstance() {
  return goEasy
}

export function getGoEasyConnectionStatus(): string {
  try {
    return goEasy.getConnectionStatus?.() || 'disconnected'
  } catch {
    return 'disconnected'
  }
}

export function disconnectGoEasy(): Promise<void> {
  return new Promise(resolve => {
    try {
      clearSubscribedGroupCache()
      const status = getGoEasyConnectionStatus()
      if (status === 'disconnected') {
        connectedUserId = ''
        resolve()
        return
      }
      goEasy.disconnect({
        onSuccess: () => {
          connectedUserId = ''
          resolve()
        },
        onFailed: () => {
          connectedUserId = ''
          resolve()
        }
      })
    } catch {
      connectedUserId = ''
      resolve()
    }
  })
}

export function connectGoEasy(user: GoEasyUser): Promise<boolean> {
  return new Promise(resolve => {
    const id = user?.id != null ? String(user.id) : ''
    if (!id) {
      void disconnectGoEasy().then(() => resolve(false))
      return
    }
    if (connecting) {
      resolve(false)
      return
    }
    const status = getGoEasyConnectionStatus()
    if (status === 'connected' && connectedUserId === id) {
      resolve(true)
      return
    }

    connecting = true
    void disconnectGoEasy().then(() => {
      goEasy.connect({
        id,
        data: {
          name: user.nickname || '',
          avatar: user.avatar || ''
        },
        onSuccess: () => {
          connectedUserId = id
          connecting = false
          resolve(true)
        },
        onFailed: () => {
          connecting = false
          resolve(false)
        }
      })
    })
  })
}

export async function ensureGoEasyConnected(user: GoEasyUser | null): Promise<void> {
  if (!user?.id) {
    await disconnectGoEasy()
    return
  }
  await connectGoEasy(user)
}

export function latestConversations(): Promise<any> {
  return new Promise((resolve, reject) => {
    goEasy.im.latestConversations({
      onSuccess: (result: any) => {
        const content = result?.content ?? result
        imDebugLog('latestConversations 会话列表', content)
        resolve(content)
      },
      onFailed: (error: any) => {
        imDebugLog('latestConversations 失败', error)
        reject(error)
      }
    })
  })
}

export function markImMessageAsRead(id: string, type: string): Promise<void> {
  return new Promise((resolve, reject) => {
    goEasy.im.markMessageAsRead({
      id,
      type,
      onSuccess: () => resolve(),
      onFailed: (e: any) => reject(e)
    })
  })
}

export function loadImHistory(params: {
  id: string
  type: string
  lastTimestamp?: number
  limit?: number
}): Promise<any[]> {
  return new Promise((resolve, reject) => {
    goEasy.im.history({
      id: params.id,
      type: params.type,
      lastTimestamp: params.lastTimestamp,
      limit: params.limit ?? 20,
      onSuccess: (result: any) => {
        const list = result?.content ?? result?.messages ?? []
        const rows = Array.isArray(list) ? list : []
        imDebugLog('history 历史消息', { id: params.id, type: params.type, count: rows.length, list: rows })
        resolve(rows)
      },
      onFailed: (e: any) => {
        imDebugLog('history 失败', { id: params.id, type: params.type, error: e })
        reject(e)
      }
    })
  })
}

export function sendImMessage(message: any): Promise<void> {
  imDebugLog('sendMessage 发送', message)
  return new Promise((resolve, reject) => {
    goEasy.im.sendMessage({
      message,
      onSuccess: () => {
        imDebugLog('sendMessage 成功', message)
        resolve()
      },
      onFailed: (e: any) => {
        imDebugLog('sendMessage 失败', { message, error: e })
        reject(e)
      }
    })
  })
}

export function createImTextMessage(params: {
  text: string
  to: { id: string; type: string; data?: Record<string, unknown> }
  /** 厂商推送配置，见 src/utils/im-push-notification.ts */
  notification?: GoEasyPushNotification
}): Promise<any> {
  return new Promise((resolve, reject) => {
    goEasy.im.createTextMessage({
      text: params.text,
      to: params.to,
      notification: params.notification,
      onSuccess: (message: any) => {
        imDebugLog('createTextMessage 成功', message)
        resolve(message)
      },
      onFailed: (e: any) => {
        imDebugLog('createTextMessage 失败', e)
        reject(e)
      }
    })
  })
}

export function createImImageMessage(params: {
  file: File | Blob
  to: { id: string; type: string; data?: Record<string, unknown> }
  notification?: GoEasyPushNotification
}): Promise<any> {
  return new Promise((resolve, reject) => {
    goEasy.im.createImageMessage({
      file: params.file,
      to: params.to,
      notification: params.notification,
      onSuccess: (message: any) => resolve(message),
      onFailed: (e: any) => reject(e)
    })
  })
}

export function createImCustomMessage(params: {
  type: string
  payload: Record<string, unknown>
  to: { id: string; type: string; data?: Record<string, unknown> }
  /** 订单/私聊推送必填，否则手机端收不到系统通知 */
  notification?: GoEasyPushNotification
}): Promise<any> {
  return new Promise((resolve, reject) => {
    goEasy.im.createCustomMessage({
      type: params.type,
      payload: params.payload,
      to: params.to,
      notification: params.notification,
      onSuccess: (message: any) => resolve(message),
      onFailed: (e: any) => reject(e)
    })
  })
}
