<template>
  <view class="h-full bg-fff flex-col">
    <custom-navbar title=" " bg-color="#ffffff"></custom-navbar>
    <view class="flex-1 flex-col items-center p-60">
      <!-- Icon -->
      <image v-if="status === 'success'" :src="`${uni.$imageURL}/app-static/common/success_260.png`" mode="widthFix" style="width: 260rpx; height: 260rpx"></image>
      <image v-else :src="`${uni.$imageURL}/app-static/common/failed_260.png`" mode="widthFix" style="width: 260rpx; height: 260rpx"></image>

      <!-- Title -->
      <text class="text-32 font-bold color-333 mt-40 mb-30">{{ status === "success" ? (Number(amount) > 0 ? "支付成功" : "下单成功") : "操作失败" }}</text>

      <!-- Description -->
      <view class="flex-col items-center mb-100">
        <template v-if="status === 'success'">
          <text class="text-28 color-999 text-center mb-10">订单处理成功</text>
          <text v-if="Number(amount) > 0" class="text-28 color-999 text-center mb-10">已支付运费: ￥{{ Number(amount).toFixed(2) }}</text>
        </template>
        <template v-else>
          <text class="text-28 color-999 text-center mb-10">{{ msg || "请稍后重试" }}</text>
        </template>
      </view>

      <!-- Buttons -->
      <view class="w-full flex-col gap-40">
        <custom-button text="查看订单" @click="viewOrder" />
        <custom-button text="返回积分商城" color="#F7F8FA" font-color="#333" @click="toShop" />
      </view>
    </view>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { useUserStore } from "@/store/user";

// Params
const orderId = ref("");
const status = ref("success");
const msg = ref("");
const amount = ref(0);

// View Order
const viewOrder = () => {
  uni.redirectTo({
    url: "/pages/shop/order-list",
    params: { status: 0 },
  });
};

// Back to Shop
const toShop = () => {
  uni.navigateBack({ delta: 2 });
  // Or navigate to shop index if navigateBack is not reliable
  // uni.navigateTo({ url: '/pages/shop/index' });
};

onLoad((options) => {
  if (options.orderId) orderId.value = decodeURIComponent(options.orderId);
  if (options.status) status.value = decodeURIComponent(options.status);
  if (options.msg) msg.value = decodeURIComponent(options.msg);
  if (options.amount) amount.value = decodeURIComponent(options.amount);
  // 用于更新用户积分展示
  const userStore = useUserStore();
  userStore.getUser(true);
});
</script>

<style scoped></style>
