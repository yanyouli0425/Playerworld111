import { defineStore } from 'pinia'
import type { OrderListPatch } from '@/stores/orderTypes'

/** 陪玩订单：列表静默刷新、详情/操作后局部补丁 */
export const useAccompanyOrdersStore = defineStore('accompanyOrders', {
  state: () => ({
    listVersion: 0,
    updatedOrder: null as OrderListPatch | null
  }),
  actions: {
    touchList() {
      this.listVersion += 1
    },
    setUpdatedOrder(order: OrderListPatch) {
      this.updatedOrder = { ...order }
    },
    clearUpdatedOrder() {
      this.updatedOrder = null
    }
  }
})
