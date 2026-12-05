import request from '@/utils/request'

/** 与 realname.playerworld.com / App 一致的 init 入参 */
export type RealnameInitPayload = {
  cert_name: string
  cert_no: string
  meta_info: string | Record<string, unknown>
  /** 阿里云刷脸完成后的 ReturnUrl（hash：origin/?response=xxx#/realname/callback） */
  return_url: string
  /** 部分后端使用的别名 */
  result_url?: string
  callback_url?: string
  returnUrl?: string
  quit_url?: string
  client_type?: string
  platform?: string
  token?: string
  type?: string
}

export type RealnameQueryParams = {
  certify_id: string
  cert_name?: string
  cert_no?: string
}

/** H5 / Electron 刷脸初始化（优先） */
export function init_realname_h5(data: RealnameInitPayload) {
  return request.post<Record<string, unknown>>('/api/realname/init_h5', data)
}

/** 原生 / 通用 init */
export function init_realname(data: RealnameInitPayload) {
  return request.post<Record<string, unknown>>('/api/realname/init', data)
}

/** init_h5 失败时回退 init */
export async function init_realname_unified(data: RealnameInitPayload) {
  // try {
  //   return await init_realname_h5(data)
  // } catch {
  return await init_realname({ ...data, type: 'pc' })
  // }
}

/** 查询实人认证结果并落库 */
export function query_realname(params: RealnameQueryParams) {
  return request.get<Record<string, unknown>>('/api/realname/query', {
    certify_id: params.certify_id,
    certifyId: params.certify_id,
    ...(params.cert_name ? { cert_name: params.cert_name } : {}),
    ...(params.cert_no ? { cert_no: params.cert_no } : {})
  })
}
