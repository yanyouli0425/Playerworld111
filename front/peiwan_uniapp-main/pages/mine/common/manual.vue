<template>
  <view class="h-full bg-fff">
    <z-paging ref="paging" v-model="dataList" @query="queryList">
      <template #top>
        <custom-navbar title="陪玩手册" />
      </template>
      <view class="bg-fff">
        <view v-for="(item, index) in dataList" :key="index" class="flex-row justify-between items-center p-30 border-b active-opacity" @click="navToDetail(item)">
          <text class="text-30 color-333 flex-1 mr-20">{{ item.title }}</text>
          <up-icon name="arrow-right" size="28rpx" color="#999"></up-icon>
        </view>
      </view>
    </z-paging>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { toast } from "@/utils/common";

const paging = ref(null);
const dataList = ref([]);

const queryList = (pageNo, pageSize) => {
  uni.$api
    .getManualList({
      page: pageNo,
      limit: pageSize,
    })
    .then((res) => {
      paging.value.complete(res.data.list || []);
    })
    .catch(() => {
      paging.value.complete(false);
    });
};

const navToDetail = (item) => {
  // 假设有富文本内容，跳转到通用详情页或者专门的手册详情页
  // 这里先跳转到专门的详情页，如果内容是纯文本或富文本
  uni.navigateTo({
    url: `/pages/mine/common/manual-detail`,
    success: (res) => {
      // 传递数据到详情页
      res.eventChannel.emit("acceptDataFromOpenerPage", { data: item });
    },
  });
};
</script>

<style lang="scss" scoped>
.active-opacity:active {
  opacity: 0.7;
  background-color: #f9f9f9;
}
</style>
