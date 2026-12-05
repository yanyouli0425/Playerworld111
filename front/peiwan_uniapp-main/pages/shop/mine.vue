<template>
  <view class="bg-fff h-full flex-col">
    <!-- Navbar -->
    <custom-navbar title="积分商城订单" bgColor="transparent"></custom-navbar>

    <!-- Top Gradient Background -->
    <image :src="`${uni.$imageURL}/app-static/home/bg.png`" mode="widthFix" class="w-full absolute top-0 left-0 z-0" />
    <!-- Content -->
    <view class="relative z-1 p-30">
      <!-- My Orders Card -->
      <view class="bg-fff round-20 p-30">
        <view class="flex items-center justify-between mb-40">
          <text class="text-32 color-333 font-bold">我的订单</text>
          <view class="flex items-center" @click="goOrderList(0)">
            <text class="text-28 color-999 mr-10">全部订单</text>
            <up-icon name="arrow-right" size="32rpx" color="#999"></up-icon>
          </view>
        </view>

        <view class="grid grid-cols-5 gap-20">
          <view class="flex-col items-center" v-for="(item, index) in orderStatusList" :key="index" @click="goOrderList(item.status)">
            <image :src="`${uni.$imageURL}/app-static/shop/${item.image}.png`" mode="widthFix" class="size-60 mb-10" />
            <text class="text-26 color-333">{{ item.name }}</text>
          </view>
        </view>
      </view>
    </view>

    <!-- Address Management Card -->
    <view class="bg-fff px-30 py-10 relative z-1 flex-1 h-0" style="border-radius: 30rpx 30rpx 0 0">
      <view class="flex items-center justify-between py-30">
        <view class="flex items-center" @click="goAddress">
          <image :src="`${uni.$imageURL}/app-static/shop/location.png`" mode="widthFix" class="size-44 mr-20"></image>
          <text class="text-30 color-333">地址管理</text>
        </view>
        <up-icon name="arrow-right" size="32rpx" color="#999"></up-icon>
      </view>
    </view>
  </view>
</template>

<script setup>
import { toast } from "@/utils/common";

const orderStatusList = [
  { name: "待付款", image: "unpaid", status: 1 },
  { name: "待发货", image: "pending", status: 2 },
  { name: "待收货", image: "shipped", status: 3 },
  { name: "已完成", image: "completed", status: 4 },
  { name: "已取消", image: "cancelled", status: 5 },
];

const goOrderList = (status) => {
  // Navigate to order list page with status
  // toast(`跳转订单列表: ${status}`);
  uni.navigateTo({
    url: "/pages/shop/order-list",
    params: { status },
  });
};

const goAddress = () => {
  uni.navigateTo({ url: "/pages/mine/address/index" });
};
</script>

<style lang="scss" scoped>
.min-h-screen {
  min-height: 100vh;
}
.pt-200 {
  padding-top: 200rpx;
}
.bg-primary-gradient {
  background: linear-gradient(180deg, #e6f1ff 0%, #f7f8fa 100%);
}
</style>
