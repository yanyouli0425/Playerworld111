import { RouteRecordRaw } from 'vue-router'

const announcementRoutes: RouteRecordRaw[] = [
  {
    path: 'announcement',
    redirect: '/announcement/activity'
  },
  {
    path: 'announcement/activity',
    name: 'announcement-activity',
    component: () => import('@/views/announcement/activity.vue'),
    meta: { keepAlive: true }
  },
  {
    path: 'announcement/activity/:id',
    name: 'announcement-activity-detail',
    component: () => import('@/views/announcement/activity-detail.vue'),
    meta: { activeMenu: '/announcement/activity' }
  },
  {
    path: 'announcement/platform',
    name: 'announcement-platform',
    component: () => import('@/views/announcement/platform.vue'),
    meta: { keepAlive: true }
  },
  {
    path: 'announcement/platform/:id',
    name: 'announcement-platform-detail',
    component: () => import('@/views/announcement/platform-detail.vue'),
    meta: { activeMenu: '/announcement/platform' }
  }
]

export default announcementRoutes
