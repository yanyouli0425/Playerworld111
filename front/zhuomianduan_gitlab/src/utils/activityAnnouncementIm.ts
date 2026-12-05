import { useAnnouncementStore } from '@/stores/announcement'
import { useChatStore } from '@/stores/chat'
import { IM_SCENE, latestConversations, markImMessageAsRead } from '@/utils/goeasy'

export const ACTIVITY_IM_PEER_ID = 'activity'

export function pickActivityConversation(content: any) {
  const conversations = Array.isArray(content?.conversations) ? content.conversations : []
  return conversations.find((c: any) => String(c.userId || c.id || '') === ACTIVITY_IM_PEER_ID)
}

export function pickActivityUnread(content: any): number {
  return Number(pickActivityConversation(content)?.unread) || 0
}

/** 消息 Tab 未读：排除活动公告虚拟会话 */
export function calcMessageUnreadExcludingActivity(content: any): number {
  const total = Number(content?.unreadTotal) || 0
  const activityUnread = pickActivityUnread(content)
  return Math.max(0, total - activityUnread)
}

export function syncImUnreadFromConversations(content: any) {
  useChatStore().setTotalUnreadCount(calcMessageUnreadExcludingActivity(content))
  useAnnouncementStore().setActivityUnread(pickActivityUnread(content))
}

export async function markActivityAnnouncementAsRead() {
  try {
    await markImMessageAsRead(ACTIVITY_IM_PEER_ID, IM_SCENE.PRIVATE)
    useAnnouncementStore().setActivityUnread(0)
    const content = await latestConversations()
    syncImUnreadFromConversations(content)
  } catch {
    /* ignore */
  }
}

export function isActivityImPeer(peerId?: string | null) {
  return String(peerId || '') === ACTIVITY_IM_PEER_ID
}
