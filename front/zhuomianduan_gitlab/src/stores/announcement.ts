import { defineStore } from 'pinia'

export const useAnnouncementStore = defineStore('announcement', {
  state: () => ({
    /** GoEasy 活动公告虚拟会话未读数 */
    activityUnreadCount: 0
  }),
  actions: {
    setActivityUnread(count: number) {
      this.activityUnreadCount = Math.max(0, Number(count) || 0)
    }
  }
})
