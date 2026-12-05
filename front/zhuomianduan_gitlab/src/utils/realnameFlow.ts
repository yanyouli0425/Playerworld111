import { ElMessage } from 'element-plus'
import router from '@/router'
import { init_realname_unified, query_realname } from '@/api/realname'
import { useRealnameDialogStore } from '@/stores/realnameDialog'
import { useUserStore } from '@/stores/user'
import {
  aliyunFaceCodeMessage,
  buildRealnameHostedUrl,
  buildRealnameInitPayload,
  clearPendingCertifyId,
  readPendingCertifyId,
  clearRealnameFormCache,
  clearRealnameInitCache,
  clearRealnameReturnRoute,
  extractCertifyId,
  extractCertifyUrl,
  getAliyunMetaInfo,
  getRealnameReturnUrl,
  isDesktopElectron,
  isRealnameSuccessCode,
  loadAliyunCloudAuthScript,
  parseRealnameParmsString,
  readRealnameFormCache,
  savePendingCertifyId,
  saveRealnameFormCache,
  saveRealnameInitCache,
  saveRealnameReturnRoute,
  type AliyunRealnameFaceResult
} from '@/utils/aliyunFaceVerify'

const AUTH_TOKEN_KEY = 'pw_token'

/** 向后端确认实名（与 App queryResult 一致） */
export async function submitRealnameQuery(certifyId: string): Promise<boolean> {
  const form = readRealnameFormCache()
  await query_realname({
    certify_id: certifyId,
    ...(form ? { cert_name: form.cert_name, cert_no: form.cert_no } : {})
  })

  const userStore = useUserStore()
  await userStore.getUser(true)
  return true
}

/** 刷脸结果确认并刷新用户 */
export async function finalizeRealnameAfterFace(face: AliyunRealnameFaceResult): Promise<boolean> {
  const certifyId = face.certifyId || readPendingCertifyId()

  if (!certifyId) {
    ElMessage.warning('未获取到认证流水号，请重新认证')
    return false
  }

  if (!isRealnameSuccessCode(face.code)) {
    ElMessage.warning(aliyunFaceCodeMessage(face.code, face.reason))
    clearPendingCertifyId()
    return false
  }

  try {
    await submitRealnameQuery(certifyId)
    clearPendingCertifyId()
    clearRealnameInitCache()
    clearRealnameFormCache()
    clearRealnameReturnRoute()
    ElMessage.success('实名认证成功')
    useRealnameDialogStore().finish(true)
    return true
  } catch (e: any) {
    ElMessage.error(e?.message || '认证结果同步失败')
    return false
  }
}

/**
 * Electron：子窗口打开阿里云刷脸 → 主进程拦截 HTTPS 回跳 response → 应用内解析结果
 */
async function startElectronRealnameFace(certifyUrl: string): Promise<boolean> {
  const openFace = window.desktop?.openRealnameFace
  if (!openFace) return false

  useRealnameDialogStore().$patch({ visible: false })

  const ipcResult = await openFace(certifyUrl)
  if (ipcResult?.cancelled) return false
  if (!ipcResult?.ok || !ipcResult.parms) {
    ElMessage.warning('未获取到认证结果，请重试')
    return false
  }

  const face = parseRealnameParmsString(ipcResult.parms)
  if (!face?.certifyId) {
    ElMessage.error('解析认证结果失败')
    return false
  }

  if (face.certifyId) savePendingCertifyId(face.certifyId)
  return finalizeRealnameAfterFace(face)
}

/**
 * Electron：应用内 init（携带 return_url/result_url）→ 阿里云刷脸 → 子窗口拦截回跳
 */
export async function startInlineRealnameAuth(params: { cert_name: string; cert_no: string }): Promise<boolean> {
  saveRealnameReturnRoute(router.currentRoute.value.fullPath)
  saveRealnameFormCache(params)

  await loadAliyunCloudAuthScript()
  const meta_info = await getAliyunMetaInfo()
  const body = buildRealnameInitPayload(params, meta_info)
  body.meta_info = JSON.stringify(body.meta_info)

  const electronMode = isDesktopElectron()
  delete body.callback_url
  delete body.client_type
  delete body.platform
  delete body.quit_url
  delete body.returnUrl
  delete body.scene
  delete body.token
  if (!electronMode) {
    delete body.result_url
    delete body.return_url
  }

  const data = (await init_realname_unified(body as Parameters<typeof init_realname_unified>[0])) as unknown as Record<
    string,
    unknown
  >

  saveRealnameInitCache(data)

  const certifyUrl = extractCertifyUrl(data)
  const certifyId = extractCertifyId(data)
  if (!certifyUrl) {
    ElMessage.error('未获取到认证链接，请检查 init 返回的 certify_url')
    return false
  }
  if (certifyId) savePendingCertifyId(certifyId)

  if (electronMode) {
    return startElectronRealnameFace(certifyUrl)
  }

  useRealnameDialogStore().$patch({ visible: false })
  window.location.href = certifyUrl
  return true
}

export function startHostedRealnameAuth(params: { cert_name: string; cert_no: string }): Promise<boolean | 'blocked'> {
  if (isDesktopElectron()) {
    return Promise.resolve('blocked')
  }

  saveRealnameFormCache(params)
  const token = localStorage.getItem(AUTH_TOKEN_KEY) || ''
  const returnUrl = getRealnameReturnUrl()
  console.log({
    cert_name: params.cert_name,
    cert_no: params.cert_no,
    token,
    return_url: returnUrl
  })
  const url = buildRealnameHostedUrl({
    cert_name: params.cert_name,
    cert_no: params.cert_no,
    token,
    return_url: returnUrl
  })

  return new Promise(resolve => {
    // const popup = window.open(url, 'pw_realname', 'width=420,height=720,scrollbars=yes,resizable=yes')
    console.log(url, 'url')
    const popup: any = ''
    if (!popup) {
      resolve('blocked')
      return
    }

    let settled = false
    const done = (ok: boolean) => {
      if (settled) return
      settled = true
      window.removeEventListener('message', onMessage)
      clearInterval(closedTimer)
      resolve(ok)
    }

    const onMessage = (event: MessageEvent) => {
      const data = event.data as { parms?: string } | null
      const parmsRaw = data?.parms
      if (!parmsRaw) return
      const face = parseRealnameParmsString(String(parmsRaw))
      if (!face) return
      try {
        popup.close()
      } catch {
        /* ignore */
      }
      void finalizeRealnameAfterFace(face).then(done)
    }

    window.addEventListener('message', onMessage)
    const closedTimer = window.setInterval(() => {
      if (popup.closed) done(false)
    }, 500)
  })
}

export async function startRealnameAuth(params: { cert_name: string; cert_no: string }): Promise<boolean> {
  if (isDesktopElectron()) {
    return startInlineRealnameAuth(params)
  }

  const hosted = await startHostedRealnameAuth(params)
  if (hosted === true) return true
  if (hosted === 'blocked') {
    return startInlineRealnameAuth(params)
  }
  return false
}
