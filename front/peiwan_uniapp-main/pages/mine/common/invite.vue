<template>
<view class="h-full flex-col bg-page">
  <custom-navbar title="我的邀请" bgColor="#ffffff" />
  <!-- 统计卡片 -->
  <view class="m-30 round-24 py-40 flex items-center justify-between color-fff"
    style="background: linear-gradient(180deg, #59a3ff 0%, #92c3ff 100%)">
    <view class="flex-1 flex-col items-center justify-center">
      <view class="mb-20">
        <text class="text-40 font-bold">{{ stats.total_commission || "0.00" }}</text>
        <text class="text-24 font-bold ml-4">钻石</text>
      </view>
      <text class="text-24" style="opacity: 0.9">我的收益</text>
    </view>
    <view class="" style="width: 2rpx; height: 40rpx; background-color: rgba(255, 255, 255, 0.3)"></view>
    <view class="flex-1 flex-col items-center justify-center">
      <text class="text-40 font-bold mb-20">{{ stats.invite_count || 0 }}</text>
      <text class="text-24" style="opacity: 0.9">邀请人数</text>
    </view>
  </view>

  <!-- 列表内容 -->
  <view class="px-30 pb-30 bg-fff flex-1 h-0" style="border-radius: 30rpx 30rpx 0 0">
    <z-paging ref="paging" v-model="list" :fixed="false" @query="queryList">
      <view class="bg-fff round-16 p-30 border-b flex items-center" v-for="(item, index) in list" :key="index">
        <custom-avatar :src="item.avatar" size="100"></custom-avatar>
        <view class="flex-1">
          <view class="flex justify-between items-center mb-10">
            <text class="text-30 font-bold color-333">{{ item.nickname || "用户" }}</text>
            <text class="text-32 font-bold color-333">+{{ item.amount }}</text>
          </view>
          <view class="flex justify-between items-center">
            <text class="text-24 color-999">ID: {{ item.invitee_id || item.user_id }}</text>
            <text class="text-24 color-999">{{ item.create_time }}</text>
          </view>
        </view>
      </view>
    </z-paging>
  </view>
</view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";
const paging = ref(null);
const list = ref([]);
const stats = ref({
  total_commission: "0.00",
  invite_count: 0,
});

const getStats = async () => {
  try {
    const res = await uni.$api.getInviteStats();
    if (res.code === 1) {
      stats.value = res.data;
    }
  } catch (e) {
    console.error(e);
  }
};

const queryList = (pageNo, pageSize) => {
  uni.$api
    .getCommissionLog({
      page: pageNo,
      limit: pageSize,
    })
    .then((res) => {
      paging.value.complete(res.data.list || []);
    })
    .catch((res) => {
      paging.value.complete(false);
    });
};

onLoad(() => {
  getStats();
});
</script>

<style lang="scss" scoped></style>
