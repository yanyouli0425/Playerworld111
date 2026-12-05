import {
  createImTextMessage,
  getGoEasyInstance,
  IM_EVENT,
  IM_SCENE,
  sendImMessage
} from '@/utils/goeasy'
import { buildImTextPushNotification } from '@/utils/im-push-notification'
import { buildGroupChatTitle, getDisplayMembers, type GroupMemberAvatar } from '@/utils/groupAvatarComposite'
import { subscribedGroupIds } from '@/utils/goeasyGroupCache'
const JOINED_STORAGE_PREFIX = 'goeasy_group_joined_'
let groupMessageAutoSubscribeHandler: ((message: any) => void) | null = null
let groupCreatedPrivateHandler: ((message: any) => void) | null = null

function getIm() {
  return getGoEasyInstance()?.im
}

export function collectGroupIdsFromConversations(conversations?: any[]): string[] {
  const ids: string[] = []
  ;(conversations || []).forEach(c => {
    if (c?.type === 'group' || c?.groupId) {
      const gid = String(c.groupId || c.id || '').trim()
      if (gid) ids.push(gid)
    }
  })
  return [...new Set(ids)]
}

export function collectGroupIdsFromConversationContent(content?: any): string[] {
  if (!content) return []
  const ids = collectGroupIdsFromConversations(content.conversations)
  if (content.conversation) {
    ids.push(...collectGroupIdsFromConversations([content.conversation]))
  }
  if (content.groupId) ids.push(String(content.groupId).trim())
  return [...new Set(ids.filter(Boolean))]
}

function buildGroupAvatarCommaString(members?: GroupMemberAvatar[]): string {
  return getDisplayMembers(members)
    .map(m => String(m.avatar || '').trim())
    .filter(Boolean)
    .join(',')
}

function buildGroupConversationData(payload?: Record<string, any>) {
  const title = buildGroupChatTitle(payload)
  const members = payload?.member_avatars || []
  let avatar = buildGroupAvatarCommaString(members)
  if (!avatar && members[0]?.avatar) {
    avatar = String(members[0].avatar).trim()
  }
  return { name: title, avatar }
}

function hasJoinedGroup(groupId: string): boolean {
  try {
    return Boolean(localStorage.getItem(JOINED_STORAGE_PREFIX + groupId))
  } catch {
    return false
  }
}

function markJoinedGroup(groupId: string) {
  try {
    localStorage.setItem(JOINED_STORAGE_PREFIX + groupId, String(Date.now()))
  } catch {
    /* ignore */
  }
}

function isGroupCreatedNotifyMessage(message?: any): boolean {
  return (
    message?.type === 'message_notify' &&
    message?.payload?.scene === 'accompany_group_created' &&
    Boolean(String(message?.payload?.group_id || '').trim())
  )
}

/** 群聊已创建：立即 subscribeGroup + 发送入群提示（每群仅一次，对齐 App goeasyGroup.js） */
export async function joinOrderGroupOnCreated(
  payload?: Record<string, any>,
  user?: Record<string, any>
): Promise<boolean> {
  const groupId = String(payload?.group_id || '').trim()
  if (!groupId) return false

  await subscribeGoEasyGroups([groupId])

  if (hasJoinedGroup(groupId)) return true

  const conversationData = buildGroupConversationData(payload)
  const nickname = String(user?.nickname || '用户')
  const joinText = `${nickname} 已加入群聊`

  try {
    const message = await createImTextMessage({
      text: joinText,
      to: {
        id: groupId,
        type: IM_SCENE.GROUP,
        data: conversationData
      },
      notification: buildImTextPushNotification(nickname, joinText)
    })
    await sendImMessage(message)
    markJoinedGroup(groupId)
    return true
  } catch {
    return false
  }
}

export async function processGroupCreatedNotifyMessages(
  messages?: any[],
  user?: Record<string, any>
): Promise<void> {
  if (!Array.isArray(messages) || !messages.length) return
  const seen = new Set<string>()
  for (const msg of messages) {
    if (!isGroupCreatedNotifyMessage(msg)) continue
    const gid = String(msg.payload.group_id).trim()
    if (seen.has(gid)) continue
    seen.add(gid)
    await joinOrderGroupOnCreated(msg.payload, user)
  }
}

export async function processGroupCreatedFromPrivateMessage(
  message?: any,
  user?: Record<string, any>
): Promise<void> {
  if (!isGroupCreatedNotifyMessage(message)) return
  await joinOrderGroupOnCreated(message.payload, user)
}

/** 从会话列表 lastMessage 中提取「群聊已创建」并自动订阅（用户未进消息通知页也能订阅） */
export async function processGroupCreatedFromConversationContent(
  content?: any,
  user?: Record<string, any>
): Promise<void> {
  if (!content) return
  const conversations = [...(content.conversations || [])]
  if (content.conversation) conversations.push(content.conversation)

  const seen = new Set<string>()
  for (const c of conversations) {
    const lm = c?.lastMessage
    if (!isGroupCreatedNotifyMessage(lm)) continue
    const gid = String(lm.payload.group_id).trim()
    if (seen.has(gid)) continue
    seen.add(gid)
    await joinOrderGroupOnCreated(lm.payload, user)
  }
}

export async function ensureSubscribeGroupsFromConversations(content?: any): Promise<boolean> {
  const ids = collectGroupIdsFromConversationContent(content)
  const pending = ids.filter(id => !subscribedGroupIds.has(id))
  if (!pending.length) return true
  return subscribeGoEasyGroups(pending)
}

/** 会话更新 + 群聊创建通知：订阅已有群会话，并处理 message 通知里的新建群 */
export async function ensureGroupChatReadyFromImContent(
  content?: any,
  user?: Record<string, any>
): Promise<void> {
  await ensureSubscribeGroupsFromConversations(content)
  await processGroupCreatedFromConversationContent(content, user)
}

export function bindGoEasyGroupMessageAutoSubscribe() {
  const im = getIm()
  if (!im?.on || !IM_EVENT.GROUP_MESSAGE_RECEIVED) return

  if (groupMessageAutoSubscribeHandler) {
    try {
      im.off(IM_EVENT.GROUP_MESSAGE_RECEIVED, groupMessageAutoSubscribeHandler)
    } catch {
      /* ignore */
    }
  }

  groupMessageAutoSubscribeHandler = (message: any) => {
    const groupId = String(message?.groupId || message?.to?.id || '').trim()
    if (!groupId || subscribedGroupIds.has(groupId)) return
    void subscribeGoEasyGroups([groupId])
  }

  im.on(IM_EVENT.GROUP_MESSAGE_RECEIVED, groupMessageAutoSubscribeHandler)
}

/** 全局监听私聊「群聊已创建」通知，收到即 subscribe（对齐 App messageNotification + 补全用户侧） */
export function bindGoEasyGroupCreatedAutoJoin(getUser: () => Record<string, any> | undefined) {
  const im = getIm()
  if (!im?.on || !IM_EVENT.PRIVATE_MESSAGE_RECEIVED) return

  if (groupCreatedPrivateHandler) {
    try {
      im.off(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, groupCreatedPrivateHandler)
    } catch {
      /* ignore */
    }
  }

  groupCreatedPrivateHandler = (message: any) => {
    if (!isGroupCreatedNotifyMessage(message)) return
    void joinOrderGroupOnCreated(message.payload, getUser())
  }

  im.on(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, groupCreatedPrivateHandler)
}

export function unbindGoEasyGroupCreatedAutoJoin() {
  const im = getIm()
  if (!im?.off || !groupCreatedPrivateHandler || !IM_EVENT.PRIVATE_MESSAGE_RECEIVED) return
  try {
    im.off(IM_EVENT.PRIVATE_MESSAGE_RECEIVED, groupCreatedPrivateHandler)
  } catch {
    /* ignore */
  }
  groupCreatedPrivateHandler = null
}

export function unbindGoEasyGroupMessageAutoSubscribe() {
  const im = getIm()
  if (!im?.off || !groupMessageAutoSubscribeHandler || !IM_EVENT.GROUP_MESSAGE_RECEIVED) return
  try {
    im.off(IM_EVENT.GROUP_MESSAGE_RECEIVED, groupMessageAutoSubscribeHandler)
  } catch {
    /* ignore */
  }
  groupMessageAutoSubscribeHandler = null
}

export function subscribeGoEasyGroups(groupIds: string[]): Promise<boolean> {
  const ids = [...new Set((groupIds || []).map(id => String(id).trim()).filter(Boolean))]
  if (!ids.length) return Promise.resolve(true)

  const im = getIm()
  if (!im?.subscribeGroup) {
    console.warn('[GoEasy] im.subscribeGroup 不可用')
    return Promise.resolve(false)
  }

  return new Promise(resolve => {
    im.subscribeGroup({
      groupIds: ids,
      onSuccess() {
        ids.forEach(id => subscribedGroupIds.add(id))
        resolve(true)
      },
      onFailed() {
        resolve(false)
      }
    })
  })
}

