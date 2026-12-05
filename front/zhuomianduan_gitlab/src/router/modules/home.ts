import { RouteRecordRaw } from 'vue-router'

const homeRoutes: RouteRecordRaw[] = [
  {
    path: 'home',
    redirect: '/home/companion'
  },
  { path: 'home/shop', redirect: '/home/clubs' },
  { path: 'home/zone-order-confirm', redirect: '/home/player-order-confirm' },
  { path: 'home/zone-withhold-order', redirect: (to) => `/home/player/${to.query.zone_id || ''}/withhold` },
  { path: 'home/quick-order/confirm', redirect: '/home/order/confirm' },
  { path: 'home/zone-order/result', redirect: '/home/player-order/result' },
  {
    path: 'home/companion',
    name: 'home-companion',
    component: () => import('@/views/home/companion.vue'),
    meta: { keepAlive: true }
  },
  {
    path: 'home/companion/:id',
    name: 'home-companion-detail',
    component: () => import('@/views/home/companion-detail.vue'),
    meta: { activeMenu: '/home/companion' }
  },
  {
    path: 'home/user/:id',
    name: 'home-user-detail',
    component: () => import('@/views/home/user-detail.vue'),
    meta: { activeMenu: '/home/companion' }
  },
  {
    path: 'home/companion/:id/reviews',
    name: 'home-companion-reviews',
    component: () => import('@/views/home/companion-reviews.vue'),
    meta: { activeMenu: '/home/companion' }
  },
  {
    path: 'home/player',
    name: 'home-player',
    component: () => import('@/views/home/player.vue'),
    meta: { keepAlive: true }
  },
  {
    path: 'home/player/:id',
    name: 'home-player-detail',
    component: () => import('@/views/home/player-detail.vue'),
    meta: { activeMenu: '/home/player' }
  },
  {
    path: 'home/player/:id/withhold',
    name: 'home-player-withhold-order',
    component: () => import('@/views/home/player-withhold-order.vue'),
    meta: { activeMenu: '/home/player', keepAlive: true }
  },
  {
    path: 'home/player-order-confirm',
    name: 'home-player-order-confirm',
    component: () => import('@/views/home/player-order-confirm.vue'),
    meta: { activeMenu: '/home/player' }
  },
  {
    path: 'home/player-order/result',
    name: 'home-player-order-result',
    component: () => import('@/views/home/player-order-payment-result.vue'),
    meta: { activeMenu: '/home/player' }
  },
  {
    path: 'home/clubs',
    name: 'home-clubs',
    component: () => import('@/views/home/club.vue'),
    meta: { keepAlive: true }
  },
  {
    path: 'home/club/:id',
    name: 'home-club-detail',
    component: () => import('@/views/home/club-detail.vue'),
    meta: { activeMenu: '/home/clubs' }
  },
  {
    path: 'home/club/:id/qa',
    name: 'home-club-qa',
    component: () => import('@/views/home/club-qa.vue'),
    meta: { activeMenu: '/home/clubs' }
  },
  {
    path: 'home/order',
    name: 'home-order',
    component: () => import('@/views/home/order.vue'),
    meta: { keepAlive: true }
  },
  {
    path: 'home/order/confirm',
    name: 'home-order-confirm',
    component: () => import('@/views/home/order-confirm.vue'),
    meta: { activeMenu: '/home/order' }
  },
  {
    path: 'home/order/result',
    name: 'home-order-payment-result',
    component: () => import('@/views/home/companion-order-payment-result.vue'),
    meta: { activeMenu: '/home/order' }
  },
  {
    path: 'home/banner/:id',
    name: 'home-banner-detail',
    component: () => import('@/views/home/banner-detail.vue'),
    meta: { activeMenu: '/home/companion' }
  },
  {
    path: 'home/companion/order-confirm',
    name: 'home-companion-order-confirm',
    component: () => import('@/views/home/companion-order-confirm.vue'),
    meta: { activeMenu: '/home/companion' }
  },
  {
    path: 'home/companion/order/result',
    name: 'home-companion-order-result',
    component: () => import('@/views/home/companion-order-payment-result.vue'),
    meta: { activeMenu: '/home/companion' }
  }
]

export default homeRoutes
