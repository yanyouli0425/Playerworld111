<template>
  <view class="h-full bg-fff">
    <z-paging ref="paging" v-model="list" @query="queryList">
      <template #top>
        <custom-navbar title="互动通知" />
      </template>
      <view class="px-30">
        <view v-for="(item, index) in list" :key="index" class="flex gap-20 py-30 border-b">
          <!-- Avatar -->
          <custom-avatar :src="item.actor_avatar" size="96"></custom-avatar>
          <!-- Content -->
          <view class="flex-1 flex-col justify-between py-4">
            <view class="flex justify-between items-center gap-16">
              <text class="text-28 color-333 font-bold">{{ item.actor_name }}</text>
              <text class="text-24 color-999">{{ time_format(item.create_time, "mm月dd日") }}</text>
            </view>
            <text class="text-26 color-666 mt-10">{{ item.description }}</text>
          </view>
        </view>
      </view>
    </z-paging>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { time_format } from "@/utils/mixins.js";

const paging = ref(null);
const list = ref([]);

const queryList = async (pageNo, pageSize) => {
  try {
    const res = await uni.$api.getInteractionNotificationList({
      page: pageNo,
      limit: pageSize,
    });
    paging.value.complete(res.data.list || []);
  } catch (e) {
    paging.value.complete(false);
    console.error("获取互动通知失败", e);
  }
};
</script>
