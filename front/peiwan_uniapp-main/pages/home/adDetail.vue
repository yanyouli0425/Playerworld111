<template>
  <view class="h-full flex-col bg-fff">
    <custom-navbar title="详情" bg-color="#ffffff"></custom-navbar>
    <view class="p-30">
      <view class="text-40 text-center font-bold text-333">{{ detail.title }}</view>
    </view>
    <view class="p-30">
      <image :src="`${uni.$imageURL}${item}`" v-for="(item, index) in detail.images" :key="index" class="w-full"
        style="height: 400rpx" mode="aspectFill">
      </image>
    </view>
    <view class="flex-1 p-30">
      <scroll-view scroll-y="true" class="h-full">
        <up-parse :content="detail.content"></up-parse>
        <up-safe-bottom></up-safe-bottom>
      </scroll-view>
    </view>
  </view>
</template>
<script setup>
import { ref, onMounted } from "vue";
import { onLoad } from "@dcloudio/uni-app";
const detail = ref({});
const type = ref(1);
onLoad((option) => {
  type.value = Number(option.id);
});
onMounted(async () => {
  const res = await uni.$api.getAdDetail({ id: type.value });
  detail.value = res.data;
});
</script>
