<template>
  <view class="h-full flex-col bg-fff">
    <custom-navbar :title="title" bg-color="#ffffff"></custom-navbar>
    <view class="flex-1 h-0 p-30">
      <scroll-view scroll-y="true" class="h-full">
        <up-parse :content="richTxt"></up-parse>
        <up-safe-bottom></up-safe-bottom>
      </scroll-view>
    </view>
  </view>
</template>
<script setup>
import { ref, onMounted } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import userApi from "@/api/user";
const richTxt = ref("");
const title = ref("");
const type = ref(1);
onLoad((option) => {
  type.value = Number(option.type);
});
onMounted(async () => {
  const res = await userApi.getProtocol({
    id: type.value,
  });
  richTxt.value = res.data.content;
  title.value = res.data.title;
  uni.setNavigationBarTitle({
    title: res.data.title,
  });
});
</script>
