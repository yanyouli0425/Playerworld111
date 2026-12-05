import { defineStore } from 'pinia'

export const useChatStore = defineStore('chat', {
  state: () => ({
    totalUnreadCount: 0,
    /** 当前打开的会话 peerId，用于抑制桌面通知 */
    activePeerKey: '' as string,
    /** 会话 userId → 昵称，senderData 缺失时用于通知标题 */
    peerDisplayNames: {} as Record<string, string>
  }),
  actions: {
    setTotalUnreadCount(count: number) {
      this.totalUnreadCount = Math.max(0, Number(count) || 0)
    },
    setActivePeerKey(key: string) {
      this.activePeerKey = key || ''
    },
    mergePeerDisplayNames(map: Record<string, string>) {
      this.peerDisplayNames = { ...this.peerDisplayNames, ...map }
    }
  }
})
