import router from '@/router'
import { finalizeRealnameAfterFace } from '@/utils/realnameFlow'
import {
  parseAliyunRealnameResponseFromUrl,
  resolveRealnameFaceResult,
  stripRealnameResponseFromUrl
} from '@/utils/aliyunFaceVerify'

let handling = false

/** 带 ?response= 时进入应用内结果页（用 router 避免整页 reload 导致 404/白屏） */
export function ensureRealnameCallbackRoute(): boolean {
  if (!parseAliyunRealnameResponseFromUrl()) return false
  if (router.currentRoute.value.path === '/realname/callback') return true

  void router.replace({ path: '/realname/callback' })
  return false
}

/** 非结果页兜底（结果页 onMounted 为主流程） */
export async function handleAliyunRealnameReturn(): Promise<boolean> {
  if (handling) return false
  if (!ensureRealnameCallbackRoute()) return false

  const face = resolveRealnameFaceResult(router.currentRoute.value.query)
  if (!face?.certifyId) return false

  handling = true
  try {
    return await finalizeRealnameAfterFace(face)
  } finally {
    stripRealnameResponseFromUrl()
    handling = false
  }
}
