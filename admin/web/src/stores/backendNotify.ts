import { defineStore } from 'pinia'
import * as adminApi from '/@/api/backend/backendNotify'
import * as merchantApi from '/@/api/merchant/backendNotify'
import { isMerchantApp } from '/@/utils/common'

/** 顶部/右下角弹窗默认展示的最近未读条数 */
export const BACKEND_NOTIFY_RECENT_LIMIT = 3

export interface BackendNotifyItem {
    id: number
    scene: string
    title: string
    summary: string
    payload?: Record<string, unknown>
    is_read: number
    create_time?: number
}

export const useBackendNotifyStore = defineStore('backendNotify', {
    state: () => ({
        /** 未读条数（角标仅显示未读） */
        unreadCount: 0,
        recentList: [] as BackendNotifyItem[],
        wsConnected: false,
    }),
    actions: {
        pickApi() {
            return isMerchantApp() ? merchantApi : adminApi
        },
        async refreshUnread() {
            try {
                const res = (await this.pickApi().unreadCount()) as {
                    data?: { count?: number }
                }
                this.unreadCount = res.data?.count ?? 0
            } catch {
                /* ignore */
            }
        },
        async fetchRecent(limit = BACKEND_NOTIFY_RECENT_LIMIT) {
            try {
                const res = (await this.pickApi().index({ page: 1, limit, only_unread: 1 })) as {
                    data?: { list?: BackendNotifyItem[] }
                }
                const list = res.data?.list ?? []
                // 最新在前（与后端 id desc 一致，防止序列化顺序异常）
                this.recentList = [...list].sort((a, b) => Number(b.id) - Number(a.id))
                await this.refreshUnread()
            } catch {
                /* ignore */
            }
        },
        async markRead(id: number) {
            await this.pickApi().read(id)
            await this.refreshUnread()
            this.recentList = this.recentList.filter((x) => x.id !== id)
        },
        async markAllRead() {
            await this.pickApi().readAll()
            this.recentList = []
            await this.refreshUnread()
        },
        pushFromWs(payload: { id: number; scene: string; title: string; summary: string; payload?: Record<string, unknown> }) {
            this.unreadCount++
            this.recentList.unshift({
                id: payload.id,
                scene: payload.scene,
                title: payload.title,
                summary: payload.summary,
                payload: payload.payload,
                is_read: 0,
                create_time: Math.floor(Date.now() / 1000),
            })
            if (this.recentList.length > BACKEND_NOTIFY_RECENT_LIMIT) {
                this.recentList = this.recentList.slice(0, BACKEND_NOTIFY_RECENT_LIMIT)
            }
        },
        setWsConnected(v: boolean) {
            this.wsConnected = v
        },
    },
})
