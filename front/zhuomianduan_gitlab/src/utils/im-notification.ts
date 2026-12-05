/**
 * =============================================================================
 * IM 桌面通知（修改通知样式 / 文案请主要改本文件）
 * =============================================================================
 *
 * 调用链：
 *   App.vue → useGoEasyLifecycle()（src/composables/useGoEasy.ts）
 *     → 收到 GoEasy 私聊/客服消息 → showImPrivateMessageNotification()
 *
 * 展示策略：
 *   - 窗口最小化 / 切到后台：走系统级通知（Electron 主进程 或 浏览器 Notification）
 *   - 窗口在前台：额外弹出 Element Plus 应用内通知（右下角）
 *
 * Electron 主进程通知：electron/main.cjs（desktop:show-notification）
 * 预加载桥接：electron/preload.cjs（window.desktop.showNotification）
 * =============================================================================
 */

import { ElNotification } from 'element-plus'
import type { Router } from 'vue-router'
import { lastMessagePreview } from '@/utils/im-format'
import { isActivityImPeer } from '@/utils/activityAnnouncementIm'
import { navigateFromImNotification, resolveMessagePaneFromPeer } from '@/utils/imNotificationNav'
import { useChatStore } from '@/stores/chat'

export type ImNotificationPayload = {
  /** 发送方用户 ID，用于点击通知后跳转私聊 */
  peerId: string
  /** 原始 GoEasy 消息对象（解析昵称用） */
  message: Record<string, any>
}

/** 从 GoEasy 消息里解析发送方昵称（与 App connect 时 data.name 一致） */
export function resolveSenderNickname(message: Record<string, any>): string {
  const chatStore = useChatStore()
  const senderId = String(message?.senderId ?? '')
  const teamId = String(message?.teamId ?? '')
  const senderData = message?.senderData || message?.sender?.data || message?.data || {}

  const fromMessage =
    senderData.name ||
    senderData.nickname ||
    message?.senderNickname ||
    message?.nickname ||
    ''

  if (fromMessage) return String(fromMessage)

  if (senderId && chatStore.peerDisplayNames[senderId]) {
    return chatStore.peerDisplayNames[senderId]
  }
  if (teamId && chatStore.peerDisplayNames[teamId]) {
    return chatStore.peerDisplayNames[teamId]
  }

  return senderId || '用户'
}

/** 通知正文第二行：消息预览（文字 / [图片] 等） */
export function resolveMessagePreview(message: Record<string, any>): string {
  return lastMessagePreview(message) || '您有一条新消息'
}

/**
 * 组装通知展示文案
 * - title：通知标题（一般为发送方昵称）
 * - body：通知正文（消息预览，仅一行内容）
 */
export function buildNotificationTexts(message: Record<string, any>) {
  const nickname = resolveSenderNickname(message)
  const preview = resolveMessagePreview(message)
  return { nickname, preview, body: preview }
}

function navigateToPrivateChat(router: Router, peerId: string) {
  navigateFromImNotification(router, peerId)
}

/** 应用内通知（仅窗口可见时；最小化时用户看不到） */
function showInAppNotification(nickname: string, preview: string, onClick: () => void) {
  ElNotification({
    title: nickname,
    message: preview,
    duration: 5000,
    position: 'bottom-right',
    customClass: 'im-desktop-notification',
    onClick
  })
}

/** 浏览器 / Chromium 系统通知（部分环境最小化后仍可见） */
function showWebSystemNotification(title: string, body: string, onClick: () => void) {
  if (typeof window === 'undefined' || !('Notification' in window)) return
  if (Notification.permission !== 'granted') return
  try {
    const n = new Notification(title, { body })
    n.onclick = () => {
      onClick()
      n.close()
    }
  } catch {
    /* ignore */
  }
}

/** Electron 主进程系统通知（最小化、托盘后台时仍弹出） */
async function showElectronSystemNotification(
  title: string,
  body: string,
  peerId: string,
  onClick: () => void
) {
  const desktop = window.desktop
  if (!desktop?.showNotification) return false
  try {
    await desktop.showNotification({ title, body, peerId })
    return true
  } catch {
    return false
  }
}

/**
 * 展示 IM 私聊新消息通知（入口函数）
 * @param payload.peerId 发送方 ID
 * @param payload.message GoEasy 消息体
 * @param router 用于点击通知跳转 /message?peer=
 */
export async function showImPrivateMessageNotification(
  payload: ImNotificationPayload,
  router: Router
) {
  const { peerId, message } = payload
  const isActivity = isActivityImPeer(peerId)
  const orderPane = resolveMessagePaneFromPeer(peerId)
  const { nickname, body } = isActivity
    ? { nickname: '活动公告', body: '您有新的活动或公告通知' }
    : orderPane === 'order_withhold'
      ? { nickname: '扣单通知', body: resolveMessagePreview(message) }
      : orderPane === 'order_accept'
        ? { nickname: '接单通知', body: resolveMessagePreview(message) }
        : buildNotificationTexts(message)
  const onClick = () => navigateToPrivateChat(router, peerId)

  const isElectron = !!window.desktop?.showNotification
  // 注意：窗口最小化时 document.visibilityState 仍可能为 visible，Electron 必须用主进程 Notification

  if (isElectron) {
    // Electron 始终走操作系统通知（最小化、托盘后台也能看到）
    await showElectronSystemNotification(nickname, body, peerId, onClick)
  } else {
    const pageVisible = typeof document !== 'undefined' && document.visibilityState === 'visible'
    showWebSystemNotification(nickname, body, onClick)
    if (pageVisible) {
      showInAppNotification(nickname, body, onClick)
    }
  }
}

/** 申请浏览器通知权限（Web 回退用；Electron 主进程通知不依赖此项） */
export function requestWebNotificationPermission() {
  if (typeof window === 'undefined' || !('Notification' in window)) return
  if (Notification.permission === 'default') {
    void Notification.requestPermission()
  }
}

/** 从会话列表同步昵称缓存，供 senderData 缺失时回退 */
export function syncPeerDisplayNamesFromConversations(conversations: any[]) {
  const map: Record<string, string> = {}
  for (const c of conversations || []) {
    const name = c?.data?.name || c?.data?.nickname
    if (!name) continue
    const uid = String(c?.userId ?? c?.id ?? '')
    if (uid) map[uid] = String(name)
    if (c?.type === 'cs' && c?.id) map[String(c.id)] = String(name)
  }
  if (Object.keys(map).length) {
    useChatStore().mergePeerDisplayNames(map)
  }
}
