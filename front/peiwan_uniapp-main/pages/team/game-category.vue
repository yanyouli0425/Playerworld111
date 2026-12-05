<template>
  <view class="h-full bg-fff flex-col">
    <custom-navbar title="游戏分类" bg-color="#ffffff"></custom-navbar>

    <view class="cate-tab-container">
      <up-cate-tab class="h-full" :tabList="tabList" tabKeyName="title" itemKeyName="name" v-model:current="currentTab">
        <!-- 自定义左侧TAB -->
        <template #tabItem="{ item }">
          <view class="w-full py-20 border-l border-transparent flex items-center justify-center">
            <text class="text-28 text-center" :class="tabList.findIndex((tab) => tab.name === item.name) === currentTab ? 'color-fff' : 'color-333'">{{ item.name }}</text>
          </view>
        </template>

        <!-- 自定义右侧内容 -->
        <template #itemList="{ item }">
          <view class="text-28 color-1c pb-20 mb-20">{{ item.name }}</view>
          <view class="grid grid-cols-3 gap-20">
            <view class="flex-col items-center justify-center gap-10" v-for="pageItem in item.children" :key="pageItem.id" @click="onGameClick(pageItem)">
              <view class="relative">
                <image :src="`${uni.$imageURL}${pageItem.icon}`" class="size-100 round-10" mode="aspectFill" :class="{ 'border-active': isChoose && pageItem.id == activeId }"></image>
                <view
                  v-if="isChoose && pageItem.id == activeId"
                  class="absolute top-0 right-0 bg-primary round-bl-10 px-6 py-2 flex items-center justify-center"
                  style="border-top-right-radius: 10rpx">
                  <up-icon name="checkmark" color="#fff" size="20"></up-icon>
                </view>
              </view>
              <text class="text-24 up-line-1" :class="isChoose && pageItem.id == activeId ? 'color-primary' : 'color-333'">{{ pageItem.name }}</text>
            </view>
          </view>
        </template>
      </up-cate-tab>
    </view>
  </view>
</template>

<script setup>
import { ref, getCurrentInstance } from "vue";
import { onLoad } from "@dcloudio/uni-app";

const instance = getCurrentInstance().proxy;
// 当前选中的TAB索引
const currentTab = ref(0);

// 游戏分类数据
const tabList = ref([]);

// 游戏点击事件
const isAuth = ref(false);

const onGameClick = (game) => {
  if (isChoose.value) {
    const eventChannel = instance.getOpenerEventChannel();
    eventChannel.emit("selectGame", game);
    uni.navigateBack();
    return;
  }

  if (isAuth.value) {
    uni.navigateTo({
      url: `/pages/mine/certification/skill-form`,
      params: {
        game_id: game.id,
        game_name: game.name,
      },
    });
    return;
  }

  uni.navigateTo({
    url: `/pages/team/game-list`,
    params: {
      gameId: game.id,
      gameName: game.name,
    },
  });
};

const isChoose = ref(false);
const activeId = ref("");

const loadGameCategories = async () => {
  try {
    const res = await uni.$api.getGameList();
    if (res.code === 1) {
      tabList.value = res.data.list || [];
    }
  } catch (e) {
    console.error(e);
  }
};

onLoad((options) => {
  if (options.isChoose) {
    isChoose.value = true;
    activeId.value = options.activeId || "";
  }
  if (options.isAuth) {
    isAuth.value = true;
  }
  loadGameCategories();
});
</script>

<style lang="scss" scoped>
.border-active {
  border: 4rpx solid #3c9cff;
}
.bg-primary {
  background-color: #3c9cff;
}
.color-primary {
  color: #3c9cff;
}
.round-bl-10 {
  border-bottom-left-radius: 10rpx;
}
.cate-tab-container {
  height: calc(100vh - 88rpx);
  /* #ifdef H5 */
  height: calc(100vh - 88rpx - var(--window-top));
  /* #endif */
}

/* 覆盖 CateTab 默认样式 */
:deep(.u-cate-tab) {
  .u-cate-tab__page-view {
    padding: 0;
  }
  .u-cate-tab__menu-scroll-view {
    width: 160rpx;
    background-color: #f7f8fa;
  }
  .u-cate-tab__item-active {
    background-color: #59a3ff;
  }
  .u-cate-tab__page-item {
    box-sizing: border-box;
    margin-bottom: 0;
  }
  .u-cate-tab__item {
    padding: 0;
    margin: 0;
  }
  .item-container {
    display: grid !important;
    grid-template-columns: repeat(4, 1fr) !important;
    gap: 20rpx;
    box-sizing: border-box;
  }
  .u-cate-tab__right-box {
    background-color: #ffffff;
    flex: 1;
    width: 0 !important;
  }

  .item-container {
    display: flex;
    flex-wrap: wrap;
    padding: 20rpx 10rpx;
    width: 100%;
  }

  .item-title {
    font-size: 26rpx;
    color: #333333;
    font-weight: bold;
  }
}
</style>
