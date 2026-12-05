import { defineStore } from 'pinia'

/**
 * 积分商城订单：跨「列表 / 详情 / 支付结果」触发的列表静默刷新信号
 */
export const usePointsOrdersStore = defineStore('pointsOrders', {
  state: () => ({
    /** 递增后由订单列表 watch 触发静默拉取 */
    listVersion: 0
  }),
  actions: {
    /** 订单状态在其它页变更后调用，使列表在后台合并最新数据 */
    touchList() {
      this.listVersion += 1
    }
  }
})
