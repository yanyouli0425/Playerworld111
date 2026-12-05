import { useAdminInfo } from '/@/stores/adminInfo'
import { useSiteConfig } from '/@/stores/siteConfig'
import { useBackendNotifyStore } from '/@/stores/backendNotify'
import { isMerchantApp } from '/@/utils/common'

let ws: WebSocket | null = null
let reconnectTimer: ReturnType<typeof setTimeout> | null = null

/** 开发环境默认输出；生产环境在 .env 设置 VITE_BACKEND_NOTIFY_WS_DEBUG=true 或 1 可开启 */
const WS_DEBUG =
    import.meta.env.DEV ||
    ['true', '1'].includes(String(import.meta.env.VITE_BACKEND_NOTIFY_WS_DEBUG ?? '').toLowerCase())

function wsLog(...args: unknown[]) {
    if (WS_DEBUG) console.info('[BackendNotify WS]', ...args)
}

function wsWarn(...args: unknown[]) {
    if (WS_DEBUG) console.warn('[BackendNotify WS]', ...args)
}

function buildWsUrl(): string {
    const site = useSiteConfig()
    const u = site.workerWsUrl
    if (u) return u
    const port = import.meta.env.VITE_WS_PORT || '2828'
    const proto = window.location.protocol === 'https:' ? 'wss' : 'ws'
    return `${proto}://${window.location.hostname}:${port}`
}

export function connectBackendNotifyWs(): void {
    const adminInfo = useAdminInfo()
    const token = adminInfo.getToken()
    if (!token) {
        wsLog('skip: no token')
        return
    }

    const base = buildWsUrl()
    const app = isMerchantApp() ? 'merchant' : 'admin'
    const q = `batoken=${encodeURIComponent(token)}&server=1`
    const url = `${base}?${q}`

    wsLog('connecting', { url: base, app, query: 'batoken=***&server=1' })

    try {
        ws = new WebSocket(url)
    } catch (e) {
        wsWarn('WebSocket constructor failed', e)
        return
    }

    const store = useBackendNotifyStore()

    ws.onopen = () => {
        store.setWsConnected(true)
        wsLog('open', { readyState: ws?.readyState, url: base, app })
        const bindPayload = {
            pathInfo: 'worker/BackendNotify/bind',
            app,
        }
        ws?.send(JSON.stringify(bindPayload))
        wsLog('bind sent', bindPayload)
    }

    ws.onmessage = (ev) => {
        const store = useBackendNotifyStore()
        try {
            const msg = JSON.parse(ev.data as string)
            const t = msg?.type
            if (t === 'error') {
                wsWarn('server error frame', msg.data ?? msg)
            } else if (t === 'backend_notify' && msg.data) {
                wsLog('recv backend_notify', { id: msg.data?.id, scene: msg.data?.scene })
                store.pushFromWs(msg.data)
            } else if (t === 'backend_bind') {
                wsLog('recv backend_bind', msg.data ?? {})
                void store.fetchRecent()
            } else {
                wsLog('recv', { type: t })
            }
        } catch (e) {
            wsWarn('parse message failed', e, String(ev.data).slice(0, 200))
        }
    }

    ws.onclose = (ev) => {
        store.setWsConnected(false)
        wsLog('closed', { code: ev.code, reason: ev.reason || '(empty)', wasClean: ev.wasClean })
        if (reconnectTimer) clearTimeout(reconnectTimer)
        reconnectTimer = setTimeout(() => {
            wsLog('reconnect scheduled in 8s')
            connectBackendNotifyWs()
        }, 8000)
    }

    ws.onerror = () => {
        store.setWsConnected(false)
        wsWarn('socket error (see closed event for code; check Gateway/Register and wss/ws)')
    }
}

export function disconnectBackendNotifyWs(): void {
    if (reconnectTimer) {
        clearTimeout(reconnectTimer)
        reconnectTimer = null
    }
    if (ws) {
        wsLog('disconnect()')
        ws.close()
        ws = null
    }
}
