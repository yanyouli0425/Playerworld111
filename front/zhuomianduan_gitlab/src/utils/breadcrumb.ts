/**
 * 面包屑项：path 为应用内路径时使用 router.push；仅末级可只给 label。
 */
export type PwBreadcrumbItem = {
  label: string
  path?: string
  action?: () => void
  position?: number
}

export function normalizeBreadcrumbPath(path?: string): string | undefined {
  if (path == null || typeof path !== 'string') return undefined
  const p = path.trim()
  if (!p) return undefined
  if (p.startsWith('http://') || p.startsWith('https://') || p.startsWith('//')) return p
  return p.startsWith('/') ? p : `/${p}`
}

/** 过滤空文案，避免渲染出无效项 */
export function sanitizeBreadcrumbItems(items: PwBreadcrumbItem[]): PwBreadcrumbItem[] {
  return (items || []).filter(i => i && String(i.label || '').trim() !== '')
}
