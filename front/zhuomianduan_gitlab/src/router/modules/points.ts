import { RouteRecordRaw } from 'vue-router'

const pointsRoutes: RouteRecordRaw[] = [
  {
    path: 'points',
    redirect: '/points/shop'
  },
  {
    path: 'points/shop',
    name: 'points-shop',
    component: () => import('@/views/points/shop.vue'),
    meta: { keepAlive: true }
  },
  {
    path: 'points/shop/:id',
    name: 'points-shop-detail',
    component: () => import('@/views/points/shop-detail.vue'),
    meta: { activeMenu: '/points/shop' }
  },
  {
    path: 'points/address/edit',
    name: 'points-address-edit',
    component: () => import('@/views/points/address-edit.vue'),
    meta: { activeMenu: '/points/address' }
  },
  {
    path: 'points/address',
    name: 'points-address',
    component: () => import('@/views/points/address.vue'),
    meta: { keepAlive: true }
  },
  {
    path: 'points/order/result',
    name: 'points-order-result',
    component: () => import('@/views/points/order-payment-result.vue'),
    meta: { activeMenu: '/points/orders' }
  },
  {
    path: 'points/order/confirm',
    name: 'points-order-confirm',
    component: () => import('@/views/points/order-confirm.vue'),
    meta: { activeMenu: '/points/shop' }
  },
  {
    path: 'points/orders/detail/:orderId',
    name: 'points-order-detail',
    component: () => import('@/views/points/order-detail.vue'),
    meta: { activeMenu: '/points/orders' }
  },
  {
    path: 'points/orders',
    name: 'points-order-list',
    component: () => import('@/views/points/order-list.vue'),
    meta: { keepAlive: true }
  }
]

export default pointsRoutes
