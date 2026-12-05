import Layout from '@/layout/index.vue'
import homeRoutes from './modules/home'
import dynamicRoutes from './modules/dynamic'
import announcementRoutes from './modules/announcement'
import pointsRoutes from './modules/points'
import orderRoutes from './modules/order'
import settingsRoutes from './modules/settings'
import profileRoutes from './modules/profile'
import helpRoutes from './modules/help'
import messageRoutes from './modules/message'

export default [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/views/login/index.vue'),
    meta: {
      noLayout: true
    }
  },
  {
    path: '/login/register',
    name: 'login-register',
    component: () => import('@/views/login/register.vue'),
    meta: {
      noLayout: true
    }
  },
  {
    path: '/login/protocol/:protocolId',
    name: 'login-protocol',
    component: () => import('@/views/login/protocol.vue'),
    meta: {
      noLayout: true
    }
  },
  /** 阿里云 H5 刷脸回跳（hash 路由，?response= 在 # 前） */
  {
    path: '/realname/callback',
    name: 'realname-callback',
    component: () => import('@/views/realname/callback.vue'),
    meta: {
      noLayout: true
    }
  },
  {
    path: '/',
    component: Layout,
    redirect: '/home/companion',
    meta: {
      noAuthority: true
    },
    children: [
      ...homeRoutes,
      ...dynamicRoutes,
      ...announcementRoutes,
      ...pointsRoutes,
      ...orderRoutes,
      ...messageRoutes,
      ...settingsRoutes,
      ...profileRoutes,
      ...helpRoutes
    ]
  },
  /** 未知路径兜底，避免空白或浏览器 404 */
  {
    path: '/:pathMatch(.*)*',
    redirect: '/home/companion'
  }
]
