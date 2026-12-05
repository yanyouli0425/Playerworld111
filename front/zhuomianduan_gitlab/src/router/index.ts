import {
  createRouter,
  createWebHashHistory,
  RouteLocationNormalized,
  NavigationGuardNext,
  RouteRecordRaw
} from 'vue-router'
import { useRouterStore } from '@/stores/router'
import { useLoginStore } from '@/stores/login'
import { useModalStore } from '@/stores/modal'
import common from './common'


// 定义路由存储接口
interface RouterStore {
  setLastRoute: (path: string) => void
  // 其他路由相关状态...
}

// 定义路由记录
const routes: RouteRecordRaw[] = [...common]

// 创建路由实例
const router = createRouter({
  history: createWebHashHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) {
      return savedPosition
    }
    return { top: 0 }
  }
})

const authBlacklist: string[] = [
  '/home/order',
  '/home/companion/order-confirm',
  '/message',
  '/order',
  '/points',
  '/aftersale',
  '/settings',
  '/profile'
]

const isInBlacklist = (path: string) => {
  return authBlacklist.some(prefix => path === prefix || path.startsWith(`${prefix}/`))
}

/**
 * 路由守卫主函数
 */
router.beforeEach(
  async (to: RouteLocationNormalized, from: RouteLocationNormalized, next: NavigationGuardNext): Promise<void> => {
    const routerStore = useRouterStore() as RouterStore
    const loginStore = useLoginStore()
    const modalStore = useModalStore()

    // 1. 处理根路径重定向
    if (to.path === '/') {
      next('/home/companion')
      return
    }

    if (to.path === '/login' || to.path.startsWith('/login/')) {
      next()
      return
    }

    if (to.path === '/realname/callback') {
      next()
      return
    }

    if (!loginStore.isLogin && isInBlacklist(to.path)) {
      modalStore.openLoginRequired(to.fullPath)
      if (from && from.fullPath && from.fullPath !== '/') next(false)
      else next('/home/companion')
      return
    }

    if (to.matched.length === 0) {
      next('/home/companion')
      return
    }

    next()
  }
)

/** 启动后确保落在有效页面（hash 为空或历史脏路径时） */
router.isReady().then(() => {
  const { path, matched } = router.currentRoute.value
  if (matched.length === 0 || path === '/') {
    router.replace('/home/companion')
  }
})

router.afterEach(to => {
  const routerStore = useRouterStore() as RouterStore
  if (to.path !== '/login' && !to.path.startsWith('/login/')) routerStore.setLastRoute(to.fullPath)
})

export default router
