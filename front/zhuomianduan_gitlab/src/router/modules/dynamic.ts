import { RouteRecordRaw } from 'vue-router'

const dynamicRoutes: RouteRecordRaw[] = [
  {
    path: 'dynamic',
    redirect: '/dynamic/recommend'
  },
  {
    path: 'dynamic/recommend',
    name: 'dynamic-recommend',
    component: () => import('@/views/dynamic/recommend.vue'),
    meta: { keepAlive: true }
  },
  {
    path: 'dynamic/detail/:id',
    name: 'dynamic-detail',
    component: () => import('@/views/dynamic/dynamic-detail.vue'),
    meta: { activeMenu: '/dynamic/recommend' }
  },
  {
    path: 'dynamic/ad/:id',
    name: 'dynamic-ad-detail',
    component: () => import('@/views/dynamic/ad-detail.vue'),
    meta: { activeMenu: '/dynamic/recommend' }
  },
  {
    path: 'dynamic/release',
    name: 'dynamic-release',
    component: () => import('@/views/dynamic/dynamic-release.vue'),
    meta: { activeMenu: '/dynamic/recommend' }
  }
]

export default dynamicRoutes
