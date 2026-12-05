/**
 * GoEasy IM 连接与消息监听
 *
 * 【桌面通知入口】收到私聊/客服消息时调用 showImPrivateMessageNotification()
 * 具体通知 UI、标题、正文格式见：src/utils/im-notification.ts
 */
import { watch } from 'vue'
import { useRouter } from 'vue-router'
import {
  disconnectGoEasy,
  ensureGoEasyConnected,
  getGoEasyInstance,
  IM_EVENT,
  imDebugLog,
  latestConversations
} from '@/utils/goeasy'
import {
  requestWebNotificationPermission,
  showImPrivateMessageNotification,
  syncPeerDisplayNamesFromConversations
} from '@/utils/im-notification'
import { navigateFromImNotification, shouldSuppressImDesktopNotification } from '@/utils/imNotificationNav'
import { syncImUnreadFromConversations } from '@/utils/activityAnnouncementIm'
import {
  bindGoEasyGroupCreatedAutoJoin,
  bindGoEasyGroupMessageAutoSubscribe,
  ensureGroupChatReadyFromImContent,
  unbindGoEasyGroupCreatedAutoJoin,
  unbindGoEasyGroupMessageAutoSubscribe
} from '@/utils/goeasyGroup'
import { useChatStore } from '@/stores/chat'
import { useAnnouncementStore } from '@/stores/announcement'
import { useLoginStore } from '@/stores/login'
import { useUserStore } from '@/stores/user'
import { useWithholdDispatchStore } from '@/stores/withholdDispatch'

let conversationListenerBound = false
let messageListenerBound = false
let notificationClickBound = false

async function refreshUnread() {
  try {
    const content = await latestConversations()
    syncImUnreadFromConversations(content)
    syncPeerDisplayNamesFromConversations(content?.conversations || [])
    void ensureGroupChatReadyFromImContent(content, useUserStore().userinfo)
  } catch {
    /* ignore */
  }
}

function bindConversationListener() {
  const goEasy = getGoEasyInstance()
  if (!goEasy?.im) return
  try {
    goEasy.im.off(IM_EVENT.CONVERSATIONS_UPDATED, onConversationsUpdated)
  } catch {
    /* ignore */
  }
  goEasy.im.on(IM_EVENT.CONVERSATIONS_UPDATED, onConversationsUpdated)
  conversationListenerBound = true
}

function onConversationsUpdated(content: any) {
  syncImUnreadFromConversations(content)
  syncPeerDisplayNamesFromConversations(content?.conversations || [])
  void ensureGroupChatReadyFromImContent(content, useUserStore().userinfo)
}

function bindMessageListener() {
  const goEasy = getGoEasyInstance()
  if (!goEasy?.im || messageListenerBound) return
  goEasy.im.on(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onPrivateMessage)
  goEasy.im.on(IM_EVENT.CS_MESSAGE_RECEIVED, onPrivateMessage)
  messageListenerBound = true
}

let routerRef: ReturnType<typeof useRouter> | null = null

/** GoEasy 私聊/客服消息回调 → 触发桌面通知（实现见 im-notification.ts） */
function onPrivateMessage(message: any) {
  const chatStore = useChatStore()
  const router = routerRef
  if (!router) return

  const senderId = String(message?.senderId ?? '')
  const teamId = String(message?.teamId ?? '')
  const peerId = teamId || senderId
  const peerKey = peerId || String(message?.type ?? '')

  if (shouldSuppressImDesktopNotification(peerId, message)) {
    void refreshUnread()
    return
  }

  if (chatStore.activePeerKey && chatStore.activePeerKey === peerKey) return

  imDebugLog('useGoEasy 收到私聊/客服消息', message)
  void showImPrivateMessageNotification({ peerId, message }, router)
  void refreshUnread()
}

function bindElectronNotificationClick() {
  if (notificationClickBound || typeof window === 'undefined') return
  const desktop = window.desktop
  if (!desktop?.onNotificationClick) return
  desktop.onNotificationClick(({ peerId }) => {
    if (!routerRef || !peerId) return
    navigateFromImNotification(routerRef, String(peerId))
  })
  notificationClickBound = true
}

export function useGoEasyLifecycle() {
  routerRef = useRouter()
  const loginStore = useLoginStore()
  const userStore = useUserStore()

  bindElectronNotificationClick()
  requestWebNotificationPermission()

  const syncConnection = async () => {
    const withholdDispatchStore = useWithholdDispatchStore()
    if (!loginStore.isLogin) {
      withholdDispatchStore.unbindImListener()
      await disconnectGoEasy()
      useChatStore().setTotalUnreadCount(0)
      useAnnouncementStore().setActivityUnread(0)
      return
    }
    const u = userStore.userinfo
    if (!u?.id) return
    await ensureGoEasyConnected({
      id: u.id,
      nickname: u.nickname,
      avatar: u.avatar
    })
    bindConversationListener()
    bindMessageListener()
    bindGoEasyGroupMessageAutoSubscribe()
    bindGoEasyGroupCreatedAutoJoin(() => userStore.userinfo)
    withholdDispatchStore.bindImListener()
    await refreshUnread()
  }

  watch(
    () => loginStore.isLogin,
    () => {
      void syncConnection()
    },
    { immediate: true }
  )

  watch(
    () => [userStore.userinfo?.id, userStore.userinfo?.nickname, userStore.userinfo?.avatar] as const,
    () => {
      if (!loginStore.isLogin) return
      void syncConnection()
    }
  )
}
