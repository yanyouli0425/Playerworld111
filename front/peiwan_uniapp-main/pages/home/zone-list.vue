<template>
<view class="h-full bg-fff">
  <z-paging ref="paging" v-model="list" @query="queryList">
    <template #top>
      <custom-navbar :title="title" />
      <view class="flex-row items-center p-20" v-if="!hideSearch">
        <view class="flex-1 ml-20 flex-row items-center border round-full pl-30 box-sizing-border"
          style="height: 80rpx; border-color: #000c17">
          <!-- 输入框 -->
          <up-input v-model="keyword" border="none" placeholder="请输入" confirm-type="search" @confirm="handleSearch" />
          <!-- 清除按钮 -->
          <up-icon v-if="keyword" name="close-circle-fill" size="16" color="#ccc" class="mr-10"
            @click="clearKeyword"></up-icon>
          <!-- 搜索按钮 -->
          <view class="h-full p-4">
            <custom-button text="搜索" width="160rpx" height="100%" weight="normal" size="28"
              @click="handleSearch"></custom-button>
          </view>
        </view>
      </view>
    </template>

    <view class="p-30">
      <view v-for="item in list" :key="item.id" class="bg-fff round-30 px-20 py-30 mb-30 flex shadow"
        @click="toPlayDetail(item)">
        <image :src="`${uni.$imageURL}${item.image}`" class="flex-none round-20 mr-20"
          style="width: 220rpx; height: 240rpx" mode="aspectFill"></image>
        <view class="flex-1 flex-col">
          <text class="text-28 color-333 up-line-2 mb-20" style="height: 80rpx; line-height: 40rpx">{{ item.title
          }}</text>
          <view class="flex items-baseline color-red">
            <text class="text-40 font-bold">{{ item.price }}</text>
            <text class="text-24 font-bold mx-4">钻石</text>
            <text class="text-24 color-999">/ {{ item.price_unit == "hour" ? "小时" : "局" }}</text>
          </view>
          <text class="text-24 color-666 up-line-3" style="line-height: 40rpx">{{ item.description || "暂无描述" }}</text>
        </view>
      </view>
    </view>
  </z-paging>
</view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad } from "@dcloudio/uni-app";
const paging = ref(null);
const list = ref([]);
const title = ref("搜索");
const gameId = ref("");
const keyword = ref("");
const hideSearch = ref(false);

onLoad((options) => {
  if (options.title) {
    title.value = decodeURIComponent(options.title);
  }
  if (options.id) {
    gameId.value = options.id;
  }
  if (options.hideSearch) {
    hideSearch.value = decodeURIComponent(options.hideSearch) === "true";
  }
});

const handleSearch = () => {
  paging.value.reload();
};

const clearKeyword = () => {
  keyword.value = "";
  paging.value.reload();
};

const queryList = (pageNo, pageSize) => {
  const params = {
    page: pageNo,
    limit: pageSize,
    keyword: keyword.value,
  };
  if (gameId.value) {
    params.game_id = gameId.value;
  }
  uni.$api
    .getGameZoneList(params)
    .then((res) => {
      paging.value.complete(res.data.list || []);
    })
    .catch(() => {
      paging.value.complete(false);
    });
};

const toPlayDetail = (item) => {
  // 根据实际需求跳转
  uni.navigateTo({
    url: `/pages/home/zone-detail`,
    params: {
      id: item.id,
    },
  });
};
</script>

<style scoped></style>
