import { RouteRecordRaw } from 'vue-router'

const settingsRoutes: RouteRecordRaw[] = [
  {
    path: 'settings',
    redirect: '/settings/password'
  },
  {
    path: 'settings/password',
    name: 'settings-password',
    component: () => import('@/views/settings/change-password.vue'),
    meta: { keepAlive: true }
  },
  {
    path: 'settings/protocol/:protocolId',
    name: 'settings-protocol-by-id',
    component: () => import('@/views/settings/protocol-page.vue'),
    meta: { keepAlive: true }
  },
  {
    path: 'settings/user-agreement',
    name: 'settings-user-agreement',
    component: () => import('@/views/settings/protocol-page.vue'),
    meta: { protocolId: 1, keepAlive: true }
  },
  {
    path: 'settings/privacy',
    name: 'settings-privacy',
    component: () => import('@/views/settings/protocol-page.vue'),
    meta: { protocolId: 2, keepAlive: true }
  },
  {
    path: 'settings/cancel-account',
    name: 'settings-cancel-account',
    component: () => import('@/views/settings/cancel-account.vue'),
    meta: { keepAlive: true }
  }
]

export default settingsRoutes
