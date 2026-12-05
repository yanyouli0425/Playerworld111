<template>
  <view class="flex-col items-center pt-100 bg-fff h-full">
    <custom-navbar title="支付结果"></custom-navbar>
    <template v-if="status === 'success'">
      <up-icon name="checkmark-circle-fill" color="#09BB07" size="260rpx" class="mb-40"></up-icon>
      <text class="text-36 font-bold color-333 mb-20">支付成功</text>
      <text class="text-28 color-999 mb-100">保证金已充值成功</text>
    </template>
    <template v-else>
      <up-icon name="close-circle-fill" color="#ff5050" size="160rpx" class="mb-40"></up-icon>
      <text class="text-36 font-bold color-333 mb-20">支付失败</text>
      <text class="text-28 color-999 mb-100">请重新尝试支付</text>
    </template>

    <view class="w-full px-100 box-sizing-border">
      <view v-if="status === 'success'">
        <custom-button text="返回" @click="goBack" height="88rpx" radius="44rpx"></custom-button>
      </view>
      <view v-else class="flex-col gap-30 w-full">
        <custom-button text="重新支付" @click="goBack" height="88rpx" radius="44rpx" class="mb-30"></custom-button>
        <custom-button text="返回首页" @click="goHome" color="#f7f8fa" font-color="#333" height="88rpx" radius="44rpx"></custom-button>
      </view>
    </view>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";

const status = ref("success");

onLoad((options) => {
  if (options.status) {
    status.value = decodeURIComponent(options.status);
  }
});

const goBack = () => {
  uni.navigateBack();
};

const goHome = () => {
  uni.reLaunch({
    url: "/pages/home/index",
  });
};
</script>

<style lang="scss" scoped>
.h-full {
  height: 100vh;
}
</style>
