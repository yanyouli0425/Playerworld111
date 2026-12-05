import 'vue-router'

declare module 'vue-router' {
  interface RouteMeta {
    // 可选的元字段定义
    requiresAuth?: boolean
    title?: string
    walletVariant?: 'earnings' | 'diamond' | 'points'
  }
} 