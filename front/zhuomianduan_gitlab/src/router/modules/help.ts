import { RouteRecordRaw } from 'vue-router'

const protocolPage = () => import('@/views/settings/protocol-page.vue')

const helpRoutes: RouteRecordRaw[] = [
  {
    path: 'help/recharge-protocol',
    name: 'help-recharge-protocol',
    component: protocolPage,
    meta: { protocolId: 8, helpProtocol: true, pageTitle: '充值协议' }
  },
  {
    path: 'help/withdraw-notice',
    name: 'help-withdraw-notice',
    component: protocolPage,
    meta: { protocolId: 7, helpProtocol: true, pageTitle: '提现须知' }
  },
  {
    path: 'help/after-sales-rules',
    name: 'help-after-sales-rules',
    component: protocolPage,
    meta: { protocolId: 9, helpProtocol: true, pageTitle: '售后规则' }
  }
]

export default helpRoutes
