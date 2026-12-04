// Public assets must follow the deployment base, including GitHub Pages project paths.
export function assetPath(path, base = import.meta.env?.BASE_URL || '/') {
  if (/^(?:[a-z][a-z\d+.-]*:|\/\/|#)/i.test(path)) return path
  const root = base.endsWith('/') ? base : `${base}/`
  return `${root}${path.replace(/^\/+/, '')}`
}
