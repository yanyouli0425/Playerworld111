<template>
  <view class="h-full bg-fff">
    <z-paging ref="paging" v-model="list" @query="queryList" :auto-clean-list-when-reload="false" :default-page-size="10">
      <!-- 顶部自定义导航栏 -->
      <template #top>
        <custom-navbar :title="isSelectMode ? '选择俱乐部' : '店铺列表'" bg-color="#ffffff"></custom-navbar>
      </template>

      <!-- 页面内容 -->
      <view class="px-30 pt-20 pb-30">
        <view v-for="(item, index) in list" :key="index" class="bg-fff round-30 px-30 py-40 mb-30 flex-col gap-20 shadow" @click="onItemClick(item)">
          <!-- 头部：图标+名称 -->
          <view class="flex items-center gap-20">
            <image :src="`${uni.$imageURL}/app-static/home/shop_badge.png`" mode="widthFix" class="size-40" />
            <text class="text-28 font-bold color-333">{{ item.club_name }}</text>
            <up-icon v-if="isSelectMode && String(selectedId) === String(item.id)" name="checkmark" color="#59A3FF" size="34rpx"></up-icon>
          </view>

          <view class="flex gap-20">
            <!-- 左侧：封面+播放条 -->
            <view class="flex-none round-20 overflow-hidden" style="width: 220rpx; height: 220rpx">
              <image :src="`${uni.$imageURL}${item.logo}`" class="w-full h-full" mode="aspectFill"></image>
            </view>

            <!-- 右侧：信息 -->
            <view class="flex-1 flex-col justify-between py-4 overflow-hidden">
              <view>
                <text class="text-28 color-333 mb-16 block up-line-3" style="line-height: 40rpx">{{ item.description || "暂无简介" }}</text>
              </view>
              <view class="flex justify-start mt-10" v-if="!isSelectMode">
                <view>
                  <custom-button text="进入Club" width="160rpx" height="60rpx" size="24" @click.stop="navToDetail(item)"></custom-button>
                </view>
              </view>
            </view>
          </view>
        </view>
      </view>
    </z-paging>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";

const paging = ref(null);
const list = ref([]);
const isSelectMode = ref(false);
const selectedId = ref("");

// 查询列表
const queryList = (pageNo, pageSize) => {
  uni.$api
    .getClubList({
      page: pageNo,
      limit: pageSize,
    })
    .then((res) => {
      // 假设接口返回 list 结构，需要根据实际接口调整
      // 如果 tags 是字符串，需要 split
      paging.value.complete(res.data.list);
    })
    .catch(() => {
      paging.value.complete(false);
    });
};

// 跳转到详情
const navToDetail = (item) => {
  uni.navigateTo({
    url: `/pages/home/club/detail`,
    params: {
      id: item.id,
    },
  });
};

const onItemClick = (item) => {
  if (isSelectMode.value) {
    uni.$emit("clubSelected", item);
    uni.navigateBack();
    return;
  }
  navToDetail(item);
};

onLoad((options) => {
  const mode = options?.mode ? decodeURIComponent(options.mode) : "";
  isSelectMode.value = mode === "select";
  selectedId.value = options?.selected_id ? decodeURIComponent(options.selected_id) : "";
});
</script>

<style scoped>
.z-10 {
  z-index: 10;
}
.round-br-20 {
  border-bottom-right-radius: 20rpx;
}
.bg-blue-light {
  background-color: #e6f1ff;
}
.w-4 {
  width: 4rpx;
}
.h-10 {
  height: 10rpx;
}
.h-12 {
  height: 12rpx;
}
.h-16 {
  height: 16rpx;
}
.h-18 {
  height: 18rpx;
}
.h-20 {
  height: 20rpx;
}
.height-48 {
  height: 48rpx;
}
</style>
