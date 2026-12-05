<template>
  <view class="bg-page h-full flex-col">
    <custom-navbar title="订单详情" bgColor="#ffffff"></custom-navbar>
    <scroll-view scroll-y class="flex-1 h-0">
      <!-- Blue Header -->
      <view class="bg-blue px-40">
        <view class="flex items-center gap-20" style="height: 160rpx">
          <image :src="`${uni.$imageURL}/app-static/shop/icon_${orderInfo.order_status}.png`" mode="widthFix" class="size-100" />
          <text class="text-36 color-fff font-bold">{{ getOrderStatusText(orderInfo.order_status) }}</text>
        </view>
      </view>

      <view class="px-30 mt-30">
        <!-- Address -->
        <view class="bg-fff round-30 p-30 mb-30 flex items-center justify-between shadow">
          <view class="flex-1">
            <view class="flex items-center mb-20">
              <text class="text-32 color-333 font-bold mr-20">{{ orderInfo.receiver_name }}</text>
              <text class="text-32 color-333 font-bold">{{ orderInfo.receiver_mobile }}</text>
            </view>
            <view class="flex items-center">
              <image :src="`${uni.$imageURL}/app-static/shop/location_2.png`" mode="widthFix" class="mr-10 size-40" />
              <text class="text-26 color-666 flex-1 up-line-2">{{ orderInfo.receiver_address }}</text>
            </view>
          </view>
        </view>

        <!-- Goods -->
        <view class="bg-fff round-30 p-30 mb-30 shadow">
          <view class="flex" @click="goToGoodsDetail">
            <image :src="getImageUrl(orderInfo.goods_image)" mode="aspectFill" class="size-200 round-20 bg-f5f5f5 mr-20"></image>
            <view class="flex-1 flex-col justify-between py-10">
              <view class="text-28 color-333 up-line-2 font-bold">{{ orderInfo.goods_name }}</view>
              <view class="text-24 color-999 mt-10">{{ orderInfo.spec_info }}</view>
              <view class="flex items-center justify-between mt-10">
                <text class="text-32 color-red font-bold">{{ orderInfo.price }}积分</text>
                <text class="text-26 color-999">x{{ orderInfo.quantity }}</text>
              </view>
            </view>
          </view>
        </view>

        <!-- Amount Info -->
        <view class="bg-fff round-30 p-30 mb-30 shadow flex-col gap-30">
          <view class="flex items-center justify-between">
            <text class="text-28 color-666">商品总价</text>
            <text class="text-28 color-red">{{ Number(orderInfo.price) * Number(orderInfo.quantity) }}积分</text>
          </view>
          <view class="flex items-center justify-between">
            <text class="text-28 color-666">运费</text>
            <text class="text-28 color-red">¥{{ orderInfo.freight }}</text>
          </view>
          <view class="flex items-center justify-between">
            <text class="text-30 color-333">实付</text>
            <text class="text-30 color-red font-bold">
              {{ orderInfo.total_score }}积分
              <template v-if="Number(orderInfo.freight) > 0">+ ¥{{ orderInfo.freight }}</template>
            </text>
          </view>
          <view class="flex items-center justify-between">
            <text class="text-28 color-666">订单编号</text>
            <view class="flex items-center">
              <text class="text-28 color-333 mr-10">{{ orderInfo.order_no }}</text>
              <text class="text-24 color-primary" @click="copy(orderInfo.order_no)">复制</text>
            </view>
          </view>
          <view class="flex items-center justify-between">
            <text class="text-28 color-666">下单时间</text>
            <text class="text-28 color-333">{{ orderInfo.create_time }}</text>
          </view>
          <view class="flex items-center justify-between" v-if="orderInfo.pay_time">
            <text class="text-28 color-666">支付时间</text>
            <text class="text-28 color-333">{{ orderInfo.pay_time }}</text>
          </view>
        </view>
        <view class="bg-fff round-30 p-30 mb-30 shadow flex-col gap-30">
          <view class="flex items-center justify-between">
            <text class="text-28 font-bold color-333">{{ orderInfo.express_company_name }}</text>
          </view>
          <view class="flex items-center justify-between">
            <text class="text-28 color-666">快递单号</text>
            <view class="flex items-center">
              <text class="text-28 color-333 mr-10">{{ orderInfo.express_no }}</text>
              <text class="text-24 color-primary" @click="copy(orderInfo.express_no)">复制</text>
            </view>
          </view>
        </view>
      </view>
      <up-safe-bottom></up-safe-bottom>
      <view class="h-100"></view>
    </scroll-view>

    <!-- Bottom Action Bar -->
    <view class="bg-fff" style="box-shadow: 0rpx 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
      <view class="px-30 py-20 flex justify-end items-center" v-if="showActionBar">
        <template v-if="orderInfo.order_status === 'unpaid'">
          <view class="mr-20">
            <custom-button text="取消订单" color="#F7F8FA" fontColor="#333" width="180rpx" height="70rpx" size="26" @click="onCancel"></custom-button>
          </view>
          <view>
            <custom-button text="去支付" width="180rpx" height="70rpx" size="26" @click="onPay"></custom-button>
          </view>
        </template>
        <template v-else-if="orderInfo.order_status === 'pending'">
          <view>
            <custom-button text="申请退款" color="#F7F8FA" fontColor="#333" width="180rpx" height="70rpx" size="26" @click="onRefund"></custom-button>
          </view>
        </template>
        <template v-else-if="orderInfo.order_status === 'shipped'">
          <view>
            <custom-button text="确认收货" width="180rpx" height="70rpx" size="26" @click="onConfirmReceive"></custom-button>
          </view>
        </template>
        <template v-else-if="orderInfo.order_status === 'completed' || orderInfo.order_status === 'cancelled'">
          <view>
            <custom-button text="删除订单" color="#F7F8FA" fontColor="#333" width="180rpx" height="70rpx" size="26" @click="onDelete"></custom-button>
          </view>
        </template>
      </view>
    </view>

    <!-- Modals -->
    <custom-modal v-model:show="showCancelModal" title="提示" content="确定要取消该订单吗？" @confirm="doCancel"></custom-modal>

    <custom-modal v-model:show="showDeleteModal" title="提示" content="确定要删除该订单吗？" @confirm="doDelete"></custom-modal>

    <custom-modal v-model:show="showConfirmModal" title="提示" content="确认已收到商品吗？" @confirm="doConfirmReceive"></custom-modal>

    <!-- Refund Modal -->
    <custom-modal v-model:show="showRefundModal" title="申请退款" @confirm="doRefund" :asyncClose="true">
      <view class="w-full">
        <up-textarea v-model="refundReason" placeholder="请输入退款原因" count border="none" maxlength="100" height="150" :customStyle="customInputStyle"></up-textarea>
      </view>
    </custom-modal>
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad, onShow } from "@dcloudio/uni-app";
import { toast, copyText } from "@/utils/common";

const orderId = ref("");
const orderInfo = ref({});
const showCancelModal = ref(false);
const showDeleteModal = ref(false);
const showConfirmModal = ref(false);
const showRefundModal = ref(false);
const refundReason = ref("");

onLoad((options) => {
  if (options.id) {
    orderId.value = options.id;
    getDetail();
  }
});

const showActionBar = computed(() => {
  return ["unpaid", "pending", "shipped", "completed", "cancelled"].includes(orderInfo.value.order_status);
});

const getDetail = async () => {
  try {
    const res = await uni.$api.getScoreMallOrderDetail({ order_id: orderId.value });
    if (res.code === 1) {
      orderInfo.value = res.data;
    }
  } catch (e) {
    console.error(e);
  }
};

const getImageUrl = (url) => {
  if (!url) return "";
  if (url.startsWith("http")) return url;
  return uni.$imageURL + url;
};

const getOrderStatusText = (status) => {
  const map = {
    unpaid: "待付款",
    pending: "待发货",
    shipped: "待收货",
    completed: "已完成",
    cancelled: "已取消",
  };
  return map[status] || "";
};

const goToGoodsDetail = () => {
  if (orderInfo.value.goods_id) {
    uni.navigateTo({
      url: "/pages/shop/detail",
      params: { id: orderInfo.value.goods_id },
    });
  }
};

const copy = (text) => {
  copyText(text);
};

// Actions
const onCancel = () => {
  showCancelModal.value = true;
};
const onDelete = () => {
  showDeleteModal.value = true;
};
const onConfirmReceive = () => {
  showConfirmModal.value = true;
};
const onRefund = () => {
  refundReason.value = "";
  showRefundModal.value = true;
};
const onPay = () => {
  // Jump to confirm-order.vue as requested by user
  uni.navigateTo({
    url: "/pages/shop/confirm-order",
    params: { order_id: orderId.value },
  });
};

const doCancel = async () => {
  try {
    const res = await uni.$api.cancelScoreMallOrder({ order_id: orderId.value });
    if (res.code === 1) {
      toast("取消成功");
      getDetail().then(() => {
        uni.$emit("updateOrderState", { id: orderId.value, status: orderInfo.value.order_status });
      });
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
    const res = await uni.$api.deleteScoreMallOrder({ order_id: orderId.value });
    if (res.code === 1) {
      toast("删除成功");
      uni.$emit("updateOrderState", { id: orderId.value, status: "delete" });
      uni.navigateBack();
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
    const res = await uni.$api.confirmScoreMallReceive({ order_id: orderId.value });
    if (res.code === 1) {
      toast("确认收货成功");
      getDetail().then(() => {
        uni.$emit("updateOrderState", { id: orderId.value, status: orderInfo.value.order_status });
      });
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
      order_id: orderId.value,
      reason: refundReason.value,
    });
    if (res.code === 1) {
      toast("申请成功");
      showRefundModal.value = false;
      getDetail().then(() => {
        uni.$emit("updateOrderState", { id: orderId.value, status: orderInfo.value.order_status });
      });
    } else {
      toast(res.msg);
      showRefundModal.value = false;
    }
  } catch (e) {
    showRefundModal.value = false;
  }
};
</script>

<style lang="scss" scoped>
.min-h-screen {
  min-height: 100vh;
}
.color-primary {
  color: #3c9cff;
}
.shadow {
  box-shadow: 0 4rpx 20rpx rgba(0, 0, 0, 0.05);
}
.shadow-top {
  box-shadow: 0 -4rpx 20rpx rgba(0, 0, 0, 0.05);
}
.border-top-eee {
  border-top: 1rpx solid #eee;
}
</style>
