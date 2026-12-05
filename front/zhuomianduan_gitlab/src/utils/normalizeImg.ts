export const imageBase = (import.meta.env.VITE_VUE_APP_IMAGE_API || '').replace(/\/$/, '')

export const normalizeImg = (url?: string, fallbackUrl?: string) => {
  if (!url) return fallbackUrl || ''
  if (/^https?:\/\//i.test(url)) return url
  // Vite 打包的本地静态资源，勿拼接 OSS 域名
  if (url.includes('/assets/') || url.startsWith('/src/') || url.startsWith('blob:')) return url
  const path = url.startsWith('/') ? url : `/${url}`
  return imageBase ? `${imageBase}${path}` : url
}
