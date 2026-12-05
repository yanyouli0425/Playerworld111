<template>
  <view class="bg-fff h-full flex-col">
    <custom-navbar title=" " bgColor="transparent"></custom-navbar>
    <image :src="`${uni.$imageURL}/app-static/mine/bg_result.png`" class="w-full h-full absolute top-0 left-0" mode="widthFix" />
    <view class="flex-1 flex-col items-center pt-100 relative z-10">
      <!-- Status Image -->
      <image v-if="details.status == 0" :src="`${uni.$imageURL}/app-static/common/info_360.png`" style="width: 360rpx; height: 360rpx" mode="widthFix"></image>
      <image v-else-if="details.status == 1" :src="`${uni.$imageURL}/app-static/common/success_360.png`" style="width: 360rpx; height: 360rpx" mode="widthFix"></image>
      <image v-else-if="details.status == 2" :src="`${uni.$imageURL}/app-static/common/failed_360.png`" style="width: 360rpx; height: 360rpx" mode="widthFix"></image>
      <!-- Title -->
      <text v-if="details.mainTitle" class="text-32 text-bold color-333 mt-40">{{ details.mainTitle }}</text>
      <!-- Subtitle (only for reject or provided) -->
      <text v-if="details.subTitle" class="text-28 color-999 mt-30 px-60 text-center">{{ details.subTitle }}</text>
      <!-- Buttons -->
      <view class="w-full px-60 mt-100 flex-col gap-30 box-sizing-border">
        <template v-if="details.mainText">
          <custom-button :text="details.mainText" @click="handleSuccess"></custom-button>
        </template>
        <template v-if="details.subText">
          <custom-button :text="details.subText" color="#F7F8FA" fontColor="#333" @click="handleReturn"></custom-button>
        </template>
      </view>
    </view>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";
const details = ref({
  status: "",
  mainTitle: "",
  subTitle: "",
  type: "",
  url: "",
  returnUrl: "",
  mainText: "",
  subText: "",
  params: {},
});
onLoad((options) => {
  details.value = JSON.parse(decodeURIComponent(options.details));
});
const handleSuccess = () => {
  uni.redirectTo({ url: details.value.url, params: details.value.params });
};
const handleReturn = () => {
  if (details.value.type === "back") {
    uni.navigateBack();
  } else {
    uni.redirectTo({ url: details.value.returnUrl });
  }
};
</script>

<style lang="scss" scoped>
.status-img {
  width: 240rpx;
  height: 240rpx;
  background-color: #f5f5f5; /* 灰色背景占位 */
  border-radius: 50%;
}
.gap-30 {
  gap: 30rpx;
  display: flex;
  flex-direction: column;
}
</style>
