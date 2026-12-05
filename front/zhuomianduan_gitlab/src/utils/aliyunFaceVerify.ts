/**
 * 阿里云金融级实人认证 H5（Electron / 浏览器，无 uni webview）
 */

const CLOUDAUTH_SCRIPT =
  'https://o.alicdn.com/yd-cloudauth/cloudauth-cdn/jsvm_all.js'

const CERTIFY_ID_KEY = 'pw_realname_certify_id'
const INIT_CACHE_KEY = 'pw_realname_init_cache'
const FORM_CACHE_KEY = 'pw_realname_form_cache'
const RETURN_ROUTE_KEY = 'pw_realname_return_route'

const REALNAME_HOST =
  import.meta.env.VITE_REALNAME_H5_URL || 'https://realname.playerworld.com'

declare global {
  interface Window {
    getMetaInfo?: () => Record<string, unknown> | string
  }
}

let scriptLoading: Promise<void> | null = null

const sleep = (ms: number) => new Promise<void>((r) => setTimeout(r, ms))

function isValidMetaInfo(metaInfo: unknown): boolean {
  if (metaInfo == null) return false
  if (typeof metaInfo === 'string') return metaInfo.trim().length > 0
  if (typeof metaInfo === 'object') return Object.keys(metaInfo as object).length > 0
  return true
}

export async function getMetaInfoWithRetry(
  options: { maxWaitMs?: number; intervalMs?: number } = {}
): Promise<string | Record<string, unknown>> {
  const { maxWaitMs = 8000, intervalMs = 400 } = options
  const start = Date.now()
  while (Date.now() - start < maxWaitMs) {
    const fn = window.getMetaInfo
    if (typeof fn === 'function') {
      try {
        const metaInfo = fn()
        if (isValidMetaInfo(metaInfo)) return metaInfo
      } catch {
        /* retry */
      }
    }
    await sleep(intervalMs)
  }
  throw new Error('实人认证环境初始化超时，请刷新后重试')
}

export function loadAliyunCloudAuthScript(): Promise<void> {
  if (typeof window === 'undefined') return Promise.reject(new Error('非浏览器环境'))
  if (typeof window.getMetaInfo === 'function') return Promise.resolve()
  if (scriptLoading) return scriptLoading

  scriptLoading = new Promise((resolve, reject) => {
    const existing = document.querySelector(`script[src="${CLOUDAUTH_SCRIPT}"]`)
    if (existing) {
      if (typeof window.getMetaInfo === 'function') {
        resolve()
        return
      }
      existing.addEventListener('load', () => resolve())
      existing.addEventListener('error', () => reject(new Error('实人认证 SDK 加载失败')))
      return
    }
    const script = document.createElement('script')
    script.type = 'text/javascript'
    script.src = CLOUDAUTH_SCRIPT
    script.async = true
    script.onload = () => resolve()
    script.onerror = () => reject(new Error('实人认证 SDK 加载失败'))
    document.head.appendChild(script)
  })

  return scriptLoading
}

export async function getAliyunMetaInfo(): Promise<string | Record<string, unknown>> {
  await loadAliyunCloudAuthScript()
  return getMetaInfoWithRetry()
}

export function isDesktopElectron(): boolean {
  return typeof window !== 'undefined' && !!window.desktop
}

/** 刷脸结果页完整地址（必须带 #/realname/callback，供后端传给阿里云 ReturnUrl） */
export function getRealnameReturnUrl(): string {
  const forced = String(import.meta.env.VITE_REALNAME_RETURN_ORIGIN || '').trim()
  const forcedBase = forced ? forced.replace(/\/$/, '') : ''

  /** Electron 打包为 file://，回跳须用 HTTPS；由主进程子窗口拦截 response，无需 hash */
  if (isDesktopElectron()) {
    if (forcedBase) return `${forcedBase}/`
    return `${getRealnameHostedBaseUrl()}/`
  }

  if (forcedBase) return `${forcedBase}/#/realname/callback`

  const { protocol, origin, pathname } = window.location
  if (protocol === 'file:') {
    return `${getRealnameHostedBaseUrl()}/`
  }

  const path = pathname && pathname !== '/' ? pathname : '/'
  return `${origin}${path}#/realname/callback`
}

export function saveRealnameReturnRoute(routeFullPath?: string) {
  sessionStorage.setItem(RETURN_ROUTE_KEY, routeFullPath || '/home/companion')
}

export function readRealnameReturnRoute(): string {
  return sessionStorage.getItem(RETURN_ROUTE_KEY) || '/home/companion'
}

export function clearRealnameReturnRoute() {
  sessionStorage.removeItem(RETURN_ROUTE_KEY)
}

export function saveRealnameFormCache(form: { cert_name: string; cert_no: string }) {
  sessionStorage.setItem(
    FORM_CACHE_KEY,
    JSON.stringify({
      cert_name: form.cert_name.trim(),
      cert_no: form.cert_no.trim()
    })
  )
}

export function readRealnameFormCache(): { cert_name: string; cert_no: string } | null {
  try {
    const raw = sessionStorage.getItem(FORM_CACHE_KEY)
    if (!raw) return null
    const o = JSON.parse(raw) as { cert_name?: string; cert_no?: string }
    if (!o?.cert_name || !o?.cert_no) return null
    return { cert_name: String(o.cert_name), cert_no: String(o.cert_no) }
  } catch {
    return null
  }
}

export function clearRealnameFormCache() {
  sessionStorage.removeItem(FORM_CACHE_KEY)
}

export function saveRealnameInitCache(data: Record<string, unknown>) {
  try {
    sessionStorage.setItem(INIT_CACHE_KEY, JSON.stringify(data))
  } catch {
    /* ignore */
  }
}

export function readRealnameInitCache(): Record<string, unknown> | null {
  try {
    const raw = sessionStorage.getItem(INIT_CACHE_KEY)
    if (!raw) return null
    return JSON.parse(raw) as Record<string, unknown>
  } catch {
    return null
  }
}

export function clearRealnameInitCache() {
  sessionStorage.removeItem(INIT_CACHE_KEY)
}

/** 组装 init 请求体（显式携带结果页地址，与 iOS H5 index.html 传参一致并增强） */
export function buildRealnameInitPayload(
  form: { cert_name: string; cert_no: string },
  meta_info: string | Record<string, unknown>
) {
  const returnUrl = getRealnameReturnUrl()
  const token =
    (typeof localStorage !== 'undefined' && localStorage.getItem('pw_token')) || ''

  const payload: Record<string, unknown> = {
    cert_name: form.cert_name.trim(),
    cert_no: form.cert_no.trim(),
    meta_info,
    return_url: returnUrl,
    result_url: returnUrl,
    callback_url: returnUrl,
    returnUrl,
    quit_url: returnUrl,
    client_type: isDesktopElectron() ? 'electron' : 'h5',
    platform: isDesktopElectron() ? 'electron' : 'h5',
    scene: 'realname'
  }

  if (token) payload.token = token

  return payload
}

export function getRealnameHostedBaseUrl(): string {
  return REALNAME_HOST.replace(/\/$/, '')
}

export function buildRealnameHostedUrl(params: {
  cert_name: string
  cert_no: string
  token: string
  return_url?: string
}): string {
  const q = new URLSearchParams()
  q.set('cert_name', params.cert_name.trim())
  q.set('cert_no', params.cert_no.trim())
  if (params.token) q.set('token', params.token)
  const returnUrl = params.return_url || getRealnameReturnUrl()
  q.set('return_url', returnUrl)
  q.set('result_url', returnUrl)
  q.set('callback_url', returnUrl)
  return `${getRealnameHostedBaseUrl()}/?${q.toString()}`
}

export function savePendingCertifyId(certifyId: string) {
  if (certifyId) sessionStorage.setItem(CERTIFY_ID_KEY, certifyId)
}

export function readPendingCertifyId(): string {
  return sessionStorage.getItem(CERTIFY_ID_KEY) || ''
}

export function clearPendingCertifyId() {
  sessionStorage.removeItem(CERTIFY_ID_KEY)
}

export function extractCertifyUrl(data: Record<string, unknown> | null | undefined): string {
  if (!data) return ''
  const nested = data.resultObject as Record<string, unknown> | undefined
  return String(
    data.certify_url ??
      data.certifyUrl ??
      nested?.certifyUrl ??
      nested?.certify_url ??
      ''
  ).trim()
}

export function extractCertifyId(data: Record<string, unknown> | null | undefined): string {
  if (!data) return ''
  const nested = data.resultObject as Record<string, unknown> | undefined
  return String(
    data.certify_id ??
      data.certifyId ??
      nested?.certifyId ??
      nested?.certify_id ??
      ''
  ).trim()
}

export type AliyunRealnameFaceResult = {
  code: number
  certifyId: string
  reason?: string
  subCode?: string
  raw?: string
}

function tryParseJson(text: string): Record<string, unknown> | null {
  const s = String(text || '').trim()
  if (!s) return null
  try {
    return JSON.parse(s) as Record<string, unknown>
  } catch {
    try {
      return JSON.parse(decodeURIComponent(s)) as Record<string, unknown>
    } catch {
      try {
        return JSON.parse(decodeURIComponent(decodeURIComponent(s))) as Record<string, unknown>
      } catch {
        return null
      }
    }
  }
}

export function parseRealnameParmsString(parmsRaw: string): AliyunRealnameFaceResult | null {
  const parsed = tryParseJson(parmsRaw)
  if (!parsed) return null

  const ext = (parsed.extInfo as Record<string, unknown>) || {}
  const certifyId = String(
    ext.certifyId ??
      ext.certify_id ??
      parsed.certifyId ??
      parsed.certify_id ??
      readPendingCertifyId() ??
      ''
  ).trim()

  return {
    code: Number(parsed.code ?? parsed.Code ?? 0),
    certifyId,
    reason: String(parsed.reason ?? parsed.message ?? ''),
    subCode: String(parsed.subCode ?? ''),
    raw: parmsRaw
  }
}

/** 从 ?response= 解析（hash 路由：参数在 # 之前） */
export function parseAliyunRealnameResponseFromUrl(): AliyunRealnameFaceResult | null {
  if (typeof window === 'undefined') return null

  const href = window.location.href
  const beforeHash = href.split('#')[0] || href

  try {
    const url = new URL(beforeHash)
    const raw = url.searchParams.get('response')
    if (raw) {
      const face = parseRealnameParmsString(raw)
      if (face) return face
    }
  } catch {
    /* ignore */
  }

  const m = href.match(/[?&]response=([^&#]+)/)
  if (m?.[1]) {
    return parseRealnameParmsString(decodeURIComponent(m[1]))
  }

  return null
}

/** 汇总所有可得的刷脸结果（URL / 路由 query / 本地缓存 certify_id） */
export function resolveRealnameFaceResult(routeQuery?: Record<string, unknown>): AliyunRealnameFaceResult | null {
  const fromUrl = parseAliyunRealnameResponseFromUrl()
  if (fromUrl?.certifyId) return fromUrl

  const qId = routeQuery?.certify_id ?? routeQuery?.certifyId
  if (qId) {
    return {
      code: Number(routeQuery?.code ?? 1000),
      certifyId: String(qId),
      reason: ''
    }
  }

  const cached = readRealnameInitCache()
  const cachedId = extractCertifyId(cached)
  if (cachedId) {
    return {
      code: 1000,
      certifyId: cachedId,
      reason: 'from_init_cache'
    }
  }

  const pendingId = readPendingCertifyId()
  if (pendingId) {
    return {
      code: 1000,
      certifyId: pendingId,
      reason: 'from_pending_certify_id'
    }
  }

  return null
}

export function stripRealnameResponseFromUrl() {
  try {
    const url = new URL(window.location.href)
    if (!url.searchParams.has('response')) return
    url.searchParams.delete('response')
    const next = `${url.pathname}${url.search}${url.hash}`
    window.history.replaceState({}, '', next)
  } catch {
    /* ignore */
  }
}

const ALIYUN_FACE_MSG: Record<number, string> = {
  1000: '刷脸成功',
  1001: '系统错误',
  1003: '验证中断',
  2002: '网络错误',
  2003: '客户端设备时间错误',
  2006: '刷脸验证失败'
}

export function aliyunFaceCodeMessage(code: number, fallback?: string): string {
  return ALIYUN_FACE_MSG[code] || fallback || '认证未完成'
}

export function isRealnameSuccessCode(code: number): boolean {
  return code === 1000 || code === 1
}
