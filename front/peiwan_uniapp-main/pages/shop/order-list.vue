<template>
  <view class="bg-page h-full flex-col">
    <custom-navbar title="我的订单" bgColor="transparent"></custom-navbar>

    <!-- Tabs -->
    <view class="">
      <up-tabs :list="tabList" :current="currentTab" @change="onTabChange" lineColor="#3c9cff" activeColor="#3c9cff" inactiveColor="#999" :scrollable="true"></up-tabs>
    </view>

    <!-- Content -->
    <swiper class="flex-1 h-0" :current="currentTab" @change="onSwiperChange">
      <swiper-item v-for="(tab, tabIndex) in tabList" :key="tabIndex">
        <z-paging ref="paging" v-model="dataList[tabIndex]" @query="queryList" :fixed="false" :auto="false">
          <view class="flex-col gap-20">
            <view v-for="(item, index) in dataList[tabIndex]" :key="index" class="bg-fff p-30 flex-col gap-30" @click="goDetail(item)">
              <!-- Header -->
              <view class="flex items-center justify-between">
                <text class="text-28 color-333">订单号：{{ item.order_no }}</text>
                <text class="text-32" :class="getStatusColor(item.order_status)">{{ getOrderStatusText(item.order_status) }}</text>
              </view>

              <!-- Content -->
              <view class="flex bg-page p-30 round-20" @click.stop="goGoods(item)">
                <image :src="getImageUrl(item.goods_image)" mode="aspectFill" class="size-196 round-10 mr-20 flex-shrink-0"></image>
                <view class="flex-1 flex-col justify-between py-10">
                  <text class="text-28 color-333 up-line-2">{{ item.goods_name }}</text>
                  <text class="text-28 color-999">{{ item.spec_info }}</text>
                  <view class="flex items-baseline">
                    <text class="text-32 color-red font-bold">{{ item.price }}积分</text>
                  </view>
                </view>
              </view>
              <view class="flex items-center justify-between" v-if="item.express_no && item.express_company_name">
                <text class="text-28 color-333">{{ item.express_company_name }}</text>
                <view class="flex items-center">
                  <text class="text-28 color-333 mr-10">{{ item.express_no }}</text>
                  <text class="text-24 color-blue" @click.stop="copy(item.express_no)">复制</text>
                </view>
              </view>
              <!-- Footer info -->
              <view class="flex justify-end items-center">
                <text class="text-28 color-333">
                  {{ item.status === "unpaid" ? "需付" : "已付" }}
                  <text class="text-40 color-red font-bold ml-10">{{ item.total_score }}</text>
                  <text class="text-28 color-red font-bold mx-4">积分</text>
                  <text class="text-28 color-red font-bold mx-4" v-if="Number(item.freight) > 0">+￥{{ item.freight }}</text>
                </text>
              </view>

              <!-- Actions -->
              <view class="flex justify-end gap-20 pt-20 border-top">
                <template v-if="item.order_status === 'unpaid'">
                  <view>
                    <custom-button text="取消订单" color="#F7F8FA" fontColor="#333" width="180" height="80rpx" size="28" @click="handleCancel(item)"></custom-button>
                  </view>
                  <view>
                    <custom-button text="去支付" width="180" height="80rpx" size="28" @click="handlePay(item)"></custom-button>
                  </view>
                </template>
                <template v-else-if="item.order_status === 'pending'">
                  <view>
                    <custom-button text="申请退款" color="#F7F8FA" fontColor="#333" width="180" height="80rpx" size="28" @click="handleRefund(item)"></custom-button>
                  </view>
                </template>
                <template v-else-if="item.order_status === 'shipped'">
                  <view>
                    <custom-button text="确认收货" width="180" height="80rpx" size="28" @click="handleConfirm(item)"></custom-button>
                  </view>
                </template>
                <template v-else-if="item.order_status === 'completed' || item.order_status === 'cancelled'">
                  <view>
                    <custom-button text="删除订单" color="#F7F8FA" fontColor="#333" width="180" height="80rpx" size="28" @click="handleDelete(item)"></custom-button>
                  </view>
                </template>
              </view>
            </view>
          </view>
        </z-paging>
      </swiper-item>
    </swiper>

    <!-- Refund Modal -->
    <custom-modal v-model:show="showRefundModal" title="申请退款" @confirm="doRefund" :asyncClose="true">
      <view class="w-full">
        <up-textarea v-model="refundReason" placeholder="请输入退款原因" count border="none" maxlength="100" height="150" :customStyle="customInputStyle"></up-textarea>
      </view>
    </custom-modal>

    <!-- Other Modals -->
    <custom-modal v-model:show="showCancelModal" title="提示" content="确定要取消该订单吗？" @confirm="doCancel"></custom-modal>
    <custom-modal v-model:show="showDeleteModal" title="提示" content="确定要删除该订单吗？" @confirm="doDelete"></custom-modal>
    <custom-modal v-model:show="showConfirmModal" title="提示" content="确认已收到商品吗？" @confirm="doConfirmReceive"></custom-modal>
  </view>
</template>

<script setup>
import { ref, onMounted, nextTick } from "vue";
import { onLoad, onUnload } from "@dcloudio/uni-app";
import { toast, copyText } from "@/utils/common";

const currentTab = ref(0);
const paging = ref(null);
// Array of arrays for data list of each tab
const dataList = ref([[], [], [], [], [], []]);

const currentOrder = ref({});
const showCancelModal = ref(false);
const showRefundModal = ref(false);
const refundReason = ref("");
const showConfirmModal = ref(false);
const showDeleteModal = ref(false);

const tabList = [
  { name: "全部", value: "" },
  { name: "待付款", value: "unpaid" },
  { name: "待发货", value: "pending" },
  { name: "待收货", value: "shipped" },
  { name: "已完成", value: "completed" },
  { name: "已取消", value: "cancelled" },
];

onLoad((options) => {
  if (options.status) {
    // If passed as number (1-5) mapping to indices might be different depending on source
    // Let's assume passed status matches value or we map it manually if needed.
    // The previous mine.vue passed status 1,2,3... let's map that.

    // Mapping from mine.vue:
    // 1: unpaid, 2: pending, 3: shipped, 4: completed, 5: cancelled
    const statusMap = {
      1: "unpaid",
      2: "pending",
      3: "shipped",
      4: "completed",
      5: "cancelled",
    };

    let targetValue = decodeURIComponent(options.status);
    if (statusMap[targetValue]) {
      targetValue = statusMap[targetValue];
    }

    const foundIndex = tabList.findIndex((item) => item.value === targetValue);
    if (foundIndex !== -1) {
      currentTab.value = foundIndex;
    }
  }

  uni.$on("updateOrderState", (data) => {
    updateOrderInList(data.id, data.status);
  });
});

onUnload(() => {
  uni.$off("updateOrderState");
});

onMounted(() => {
  nextTick(() => {
    loadData();
  });
});
const copy = (text) => {
  copyText(text);
};
const onTabChange = (item) => {
  currentTab.value = item.index;
};

const onSwiperChange = (e) => {
  currentTab.value = e.detail.current;
  loadData();
};

const loadData = () => {
  // We need to trigger the reload of the current z-paging instance
  // Since we have multiple z-paging instances in swiper, we access the one at current index
  if (paging.value && paging.value[currentTab.value]) {
    paging.value[currentTab.value].reload();
  }
};

const queryList = async (pageNo, pageSize) => {
  const tabIndex = currentTab.value;
  const status = tabList[tabIndex].value;

  try {
    const res = await uni.$api.getScoreMallOrderList({
      page: pageNo,
      limit: pageSize,
      order_status: status,
    });

    if (paging.value && paging.value[tabIndex]) {
      paging.value[tabIndex].complete(res.data.list || []);
    }
  } catch (e) {
    if (paging.value && paging.value[tabIndex]) {
      paging.value[tabIndex].complete(false);
    }
  }
};

const getImageUrl = (url) => {
  if (!url) return "";
  if (url.startsWith("http")) return url;
  return uni.$imageURL + url;
};

const getStatusColor = (status) => {
  switch (status) {
    case "unpaid":
      return "color-red";
    case "pending":
      return "color-blue";
    case "shipped":
      return "color-orange";
    case "completed":
      return "color-333";
    case "cancelled":
      return "color-999";
    default:
      return "color-333";
  }
};
const getOrderStatusText = (status) => {
  switch (status) {
    case "unpaid":
      return "待付款";
    case "pending":
      return "待发货";
    case "shipped":
      return "待收货";
    case "completed":
      return "已完成";
    case "cancelled":
      return "已取消";
    default:
      return "";
  }
};

const goDetail = (item) => {
  uni.navigateTo({
    url: "/pages/shop/order-detail",
    params: { id: item.id },
  });
};
const goGoods = (item) => {
  uni.navigateTo({
    url: "/pages/shop/detail",
    params: { id: item.goods_id },
  });
};

const handleCancel = async (item) => {
  currentOrder.value = item;
  showCancelModal.value = true;
};

const handlePay = (item) => {
  uni.navigateTo({
    url: "/pages/shop/confirm-order",
    params: { order_id: item.id },
  });
};

const handleRefund = (item) => {
  currentOrder.value = item;
  refundReason.value = "";
  showRefundModal.value = true;
};

const handleConfirm = (item) => {
  currentOrder.value = item;
  showConfirmModal.value = true;
};

const handleDelete = (item) => {
  currentOrder.value = item;
  showDeleteModal.value = true;
};

const doCancel = async () => {
  try {
    const res = await uni.$api.cancelScoreMallOrder({ order_id: currentOrder.value.id });
    if (res.code === 1) {
      toast("取消成功");
      updateOrderInList(currentOrder.value.id, "cancelled");
    } else {
      toast(res.msg);
    }
  } catch (e) {
    // err
  } finally {
    showCancelModal.value = false;
  }
};

const doDelete = async () => {
  try {
    const res = await uni.$api.deleteScoreMallOrder({ order_id: currentOrder.value.id });
    if (res.code === 1) {
      toast("删除成功");
      updateOrderInList(currentOrder.value.id, "delete");
    } else {
      toast(res.msg);
    }
  } catch (e) {
    // err
  } finally {
    showDeleteModal.value = false;
  }
};

const doConfirmReceive = async () => {
  try {
    const res = await uni.$api.confirmScoreMallReceive({ order_id: currentOrder.value.id });
    if (res.code === 1) {
      toast("确认收货成功");
      updateOrderInList(currentOrder.value.id, "completed");
    } else {
      toast(res.msg);
    }
  } catch (e) {
    // err
  } finally {
    showConfirmModal.value = false;
  }
};

const doRefund = async () => {
  if (!refundReason.value) {
    toast("请输入退款原因");
    return;
  }

  try {
    const res = await uni.$api.applyScoreMallRefund({
      order_id: currentOrder.value.id,
      reason: refundReason.value,
    });
    if (res.code === 1) {
      toast("申请成功");
      showRefundModal.value = false;
      updateOrderInList(currentOrder.value.id, "refunding");
    } else {
      toast(res.msg);
      showRefundModal.value = false;
    }
  } catch (e) {
    showRefundModal.value = false;
  }
};

const updateOrderInList = (orderId, newStatus) => {
  // Iterate over all tabs
  dataList.value.forEach((list, tabIndex) => {
    const index = list.findIndex((item) => item.id == orderId);
    if (index !== -1) {
      if (newStatus === "delete") {
        list.splice(index, 1);
      } else {
        // Update status
        list[index].order_status = newStatus;
        // Check if item should be removed from this tab
        const tabValue = tabList[tabIndex].value;
        if (tabValue && tabValue !== newStatus) {
          list.splice(index, 1);
        }
      }
    }
  });
};
</script>

<style lang="scss" scoped>
.h-full {
  height: 100%;
}
.line-2 {
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
  overflow: hidden;
}
.border-top {
  border-top: 1px solid #f5f5f5;
}
.color-orange {
  color: #ff9900;
}
</style>
