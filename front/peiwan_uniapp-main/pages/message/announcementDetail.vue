<template>
  <view class="h-full flex-col bg-page">
    <custom-navbar title="公告详情" />
    <view class="flex-1 h-0">
      <scroll-view scroll-y class="h-full">
        <view class="p-30 flex-col gap-20">
          <text class="text-36 font-bold color-333">{{ detail.title }}</text>
          <text class="text-28 color-999" v-if="detail.create_time">
            {{ formatTime(detail.create_time) }}
          </text>
          <image v-if="detail.cover" :src="uni.$imageURL + detail.cover" mode="widthFix" class="w-full round-12" />
          <view class="mt-20">
            <up-parse :content="detail.detail"></up-parse>
          </view>
        </view>
      </scroll-view>
    </view>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { time_format } from "@/utils/mixins.js";

const detail = ref({});

onLoad((options) => {
  if (options.id) {
    getDetail(options.id);
  }
});

const getDetail = (id) => {
  uni.$api.getAnnouncementDetail({ id }).then((res) => {
    detail.value = res.data || {};
  });
};

const formatTime = (time) => {
  if (!time) return "";
  return time_format(time, "yyyy/mm/dd HH:MM");
};
</script>

<style lang="scss" scoped></style>
