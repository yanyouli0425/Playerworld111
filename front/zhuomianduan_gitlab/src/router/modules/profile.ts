import { RouteRecordRaw } from 'vue-router'

const profileRoutes: RouteRecordRaw[] = [
  {
    path: 'profile',
    redirect: '/profile/account'
  },
  {
    path: 'profile/user-home',
    name: 'profile-user-home',
    component: () => import('@/views/profile/user-home.vue'),
    meta: { keepAlive: true, activeMenu: '/profile/user-home' }
  },
  {
    path: 'profile/account',
    name: 'profile-account',
    component: () => import('@/views/profile/settings/account-settings.vue'),
    meta: { keepAlive: true, activeMenu: '/profile/account' }
  },
  {
    path: 'profile/vip',
    name: 'profile-vip',
    component: () => import('@/views/profile/vip/index.vue'),
    meta: { keepAlive: true, activeMenu: '/profile/vip' }
  },
  {
    path: 'profile/revenue',
    name: 'profile-revenue',
    component: () => import('@/views/profile/wallet/wallet-overview.vue'),
    meta: { keepAlive: true, activeMenu: '/profile/revenue', walletVariant: 'earnings' }
  },
  {
    path: 'profile/diamond',
    name: 'profile-diamond',
    component: () => import('@/views/profile/wallet/wallet-overview.vue'),
    meta: { keepAlive: true, activeMenu: '/profile/diamond', walletVariant: 'diamond' }
  },
  {
    path: 'profile/points-wallet',
    name: 'profile-points-wallet',
    component: () => import('@/views/profile/wallet/wallet-overview.vue'),
    meta: { keepAlive: true, activeMenu: '/profile/points-wallet', walletVariant: 'points' }
  },
  {
    path: 'profile/settle',
    name: 'profile-settle',
    component: () => import('@/views/profile/onboarding/settle-entry.vue'),
    meta: { keepAlive: true, activeMenu: '/profile/settle' }
  },
  {
    path: 'profile/settle/player',
    name: 'profile-settle-player',
    component: () => import('@/views/profile/onboarding/settle-player.vue'),
    meta: { keepAlive: false, activeMenu: '/profile/settle' }
  },
  {
    path: 'profile/settle/club',
    name: 'profile-settle-club',
    component: () => import('@/views/profile/onboarding/settle-club.vue'),
    meta: { keepAlive: false, activeMenu: '/profile/settle' }
  },
  {
    path: 'profile/settle/result',
    name: 'profile-settle-result',
    component: () => import('@/views/profile/onboarding/settle-result.vue'),
    meta: { keepAlive: false, activeMenu: '/profile/settle' }
  },
  {
    path: 'profile/manual',
    name: 'profile-manual',
    component: () => import('@/views/profile/manual/index.vue'),
    meta: { keepAlive: true, activeMenu: '/profile/manual' }
  },
  {
    path: 'profile/guarantee',
    name: 'profile-guarantee',
    component: () => import('@/views/profile/guarantee/index.vue'),
    meta: { keepAlive: true, activeMenu: '/profile/guarantee' }
  },
  {
    path: 'profile/skill',
    name: 'profile-skill',
    component: () => import('@/views/profile/skill/skill-cert.vue'),
    meta: { keepAlive: false, activeMenu: '/profile/skill' }
  },
  {
    path: 'profile/game-card',
    name: 'profile-game-card',
    component: () => import('@/views/profile/game-card/game-card.vue'),
    meta: { keepAlive: false, activeMenu: '/profile/game-card' }
  },
  {
    path: 'profile/club',
    name: 'profile-club',
    component: () => import('@/views/profile/club/club-join.vue'),
    meta: { keepAlive: false, activeMenu: '/profile/club' }
  },
  {
    path: 'profile/coupon',
    name: 'profile-coupon',
    component: () => import('@/views/profile/coupon/index.vue'),
    meta: { keepAlive: true, activeMenu: '/profile/coupon' }
  },
  {
    path: 'profile/invite',
    name: 'profile-invite',
    component: () => import('@/views/profile/invite/index.vue'),
    meta: { keepAlive: true, activeMenu: '/profile/invite' }
  }
]

export default profileRoutes
