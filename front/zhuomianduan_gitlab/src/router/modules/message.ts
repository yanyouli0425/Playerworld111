import { RouteRecordRaw } from 'vue-router'

const messageRoutes: RouteRecordRaw[] = [
  {
    path: 'message',
    name: 'message',
    component: () => import('@/views/message/index.vue'),
    meta: { keepAlive: true }
  },
  {
    path: 'message/group/:groupId',
    name: 'message-group-chat',
    component: () => import('@/views/message/group-chat.vue'),
    meta: { activeMenu: '/message' }
  }
]

export default messageRoutes
