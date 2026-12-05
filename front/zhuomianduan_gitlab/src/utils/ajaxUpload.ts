const TOKEN_HEADER_KEY = 'ba-user-token'
const AUTH_TOKEN_KEY = 'pw_token'

/** 与 axios 一致的表单上传（图片/音频等） */
export async function ajaxUploadFile(file: Blob | File, fileName = 'file'): Promise<string> {
  const token = localStorage.getItem(AUTH_TOKEN_KEY) || ''
  const base = (import.meta.env.VITE_VUE_APP_BASE_API || '').replace(/\/$/, '')
  const fd = new FormData()
  fd.append('file', file, fileName)
  fd.append('driver', 'alioss')
  const res = await fetch(`${base}/api/ajax/upload`, {
    method: 'POST',
    headers: token ? { [TOKEN_HEADER_KEY]: token } : {},
    body: fd
  })
  const json = await res.json().catch(() => ({}))
  if (json.code === 1 && json.data?.file?.url ) return String(json.data.file.url  )
  throw new Error(String(json.msg || json.message || '上传失败'))
}
