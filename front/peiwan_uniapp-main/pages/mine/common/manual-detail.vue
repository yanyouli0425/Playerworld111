<template>
  <view class="h-full bg-fff flex-col">
    <custom-navbar :title="detail.title || '手册详情'" />
    <view class="p-30 flex-1 overflow-y-auto">
      <view v-if="detail.title" class="text-36 font-bold color-333 mb-30">{{ detail.title }}</view>
      <view v-if="detail.create_time" class="text-24 color-999 mb-40">{{ detail.create_time }}</view>

      <view class="rich-content">
        <up-parse :content="detail.content || ''"></up-parse>
      </view>
    </view>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";

const detail = ref({});

onLoad((options) => {
  const instance = getCurrentPages().pop();
  const eventChannel = instance.getOpenerEventChannel();

  eventChannel.on("acceptDataFromOpenerPage", function (data) {
    if (data.data) {
      detail.value = data.data;
    }
  });

  // 如果通过 ID 传参（备用）
  if (options.id && !detail.value.id) {
    // 这里可以补充根据ID获取详情的接口调用
    // uni.$api.getManualDetail({ id: options.id }).then(...)
  }
});
</script>

<style lang="scss" scoped>
.rich-content {
  line-height: 1.6;
  font-size: 30rpx;
  color: #333;
}
</style>
