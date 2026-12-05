import { RouteRecordRaw } from 'vue-router'

const orderRoutes: RouteRecordRaw[] = [
  {
    path: 'order',
    name: 'service-order-list',
    component: () => import('@/views/order/user-list.vue'),
    meta: { keepAlive: true, orderRole: 'user' }
  },
  {
    path: 'order/accompany',
    name: 'accompany-order-list',
    component: () => import('@/views/order/accompany-list.vue'),
    meta: { keepAlive: true, orderRole: 'accompany', activeMenu: '/order/accompany' }
  },
  {
    path: 'order/detail/:orderId',
    name: 'service-order-detail',
    component: () => import('@/views/order/user-detail.vue'),
    meta: { activeMenu: '/order', orderRole: 'user' }
  },
  {
    path: 'order/accompany/detail/:orderId',
    name: 'accompany-order-detail',
    component: () => import('@/views/order/accompany-detail.vue'),
    meta: { activeMenu: '/order/accompany', orderRole: 'accompany' }
  }
]

export default orderRoutes
