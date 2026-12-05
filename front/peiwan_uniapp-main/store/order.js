import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useOrderStore = defineStore('order', () => {
  // 存储最后一次更新的订单信息，用于跨页面同步状态
  const updatedOrder = ref(null);

  // 设置更新的订单
  const setUpdatedOrder = (order, orderType) => {
    updatedOrder.value = { ...order, orderType };
  };

  // 清除更新状态
  const clearUpdatedOrder = () => {
    updatedOrder.value = null;
  };

  return {
    updatedOrder,
    setUpdatedOrder,
    clearUpdatedOrder
  };
});
