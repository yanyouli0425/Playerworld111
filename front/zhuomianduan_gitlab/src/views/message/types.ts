export type MessagePaneKind =
  | 'private'
  | 'group'
  | 'interaction'
  | 'order_accept'
  | 'order_withhold'
  | 'system_im'
  | 'system_message'
  | 'empty'

export type ConversationRow = {
  key: string
  title: string
  avatar: string
  timeText: string
  preview: string
  unread: number
  pane: MessagePaneKind
  /** 私聊 / 客服 */
  peerId?: string
  chatType?: 'private' | 'cs'
  /** 群聊 */
  groupId?: string
  groupMembers?: { avatar?: string; nickname?: string }[]
  /** 系统 IM（消息通知） */
  systemPeerId?: string
  /** 私聊图标 consume_level.id */
  vipIconLevelId?: string | number
  /** 私聊等级名称 */
  vipLevelName?: string
  vipBadgeVisible?: boolean
  raw?: Record<string, unknown>
}
