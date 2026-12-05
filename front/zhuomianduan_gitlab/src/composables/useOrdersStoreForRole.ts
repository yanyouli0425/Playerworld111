import type { OrderRoleType } from '@/stores/orderTypes'
import { useAccompanyOrdersStore } from '@/stores/accompanyOrders'
import { useUserOrdersStore } from '@/stores/userOrders'

export function useOrdersStoreForRole(role: OrderRoleType) {
  return role === 'accompany' ? useAccompanyOrdersStore() : useUserOrdersStore()
}
