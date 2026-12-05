<template>
<view class="tabbar-container">
  <view v-for="(item, index) in list" :key="index" class="tabbar-item" @click="switchTab(item, index)">
    <!-- 中间凸起按钮 -->
    <view v-if="item.midButton" class="mid-button-wrapper">
      <view class="mid-button-outer">
        <view class="mid-button">
          <image :src="item.iconPath" class="mid-icon" mode="aspectFit"></image>
        </view>
      </view>
    </view>

    <!-- 普通按钮 -->
    <view v-else class="normal-button">
      <view class="icon-wrapper">
        <image :src="current === item.current ? item.selectedIconPath : item.iconPath" class="tabbar-icon"
          mode="aspectFit"></image>
        <!-- Badge 徽标 -->
        <view v-if="item.badge" class="badge">
          {{ item.badge > 99 ? "99+" : item.badge }}
        </view>
        <view v-if="item.dot" class="dot"></view>
      </view>
      <text class="tabbar-text" :class="{ 'text-active': current === item.current }">{{ item.text }}</text>
    </view>
  </view>
</view>
</template>

<script setup>
import { ref, computed, onMounted, watch } from "vue";
import { onShow } from "@dcloudio/uni-app";
import { useChatStore } from "@/store/chat";
const chatStore = useChatStore();
const totalUnreadCount = computed(() => chatStore.totalUnreadCount);
onMounted(() => {
  uni.hideTabBar();
});

onShow(() => {
  uni.hideTabBar();
});

const props = defineProps({
  current: {
    type: String,
    default: "home",
  },
});

const emit = defineEmits(["change"]);
const list = ref();
const baseItems = {
  home: {
    pagePath: "/pages/home/index",
    iconPath: "/static/tabbar/home.png",
    selectedIconPath: "/static/tabbar/home_y.png",
    current: "home",
    text: "首页",
  },
  team: {
    pagePath: "/pages/team/index",
    iconPath: "/static/tabbar/team.png",
    selectedIconPath: "/static/tabbar/team_y.png",
    current: "team",
    text: "组队",
  },
  release: {
    pagePath: "/pages/release/index",
    iconPath: "/static/tabbar/release.png",
    selectedIconPath: "/static/tabbar/release.png",
    current: "release",
    midButton: true,
  },
  message: {
    pagePath: "/pages/message/index",
    iconPath: "/static/tabbar/message.png",
    selectedIconPath: "/static/tabbar/message_y.png",
    current: "message",
    text: "消息",
    badge: 0, // 初始 badge 数，后续可根据业务逻辑更新
  },
  mine: {
    pagePath: "/pages/mine/index",
    iconPath: "/static/tabbar/mine.png",
    selectedIconPath: "/static/tabbar/mine_y.png",
    current: "mine",
    text: "我的",
  },
};
list.value = [baseItems.home, baseItems.team, baseItems.release, baseItems.message, baseItems.mine];
watch(
  totalUnreadCount,
  (newVal) => {
    let data = list.value.find((item) => item.current === "message");
    if (newVal > 0) {
      if (data) data.badge = newVal;
    } else {
      if (data) data.badge = 0;
    }
  },
  { deep: true, immediate: true },
);
const switchTab = (item, index) => {
  if (item.midButton) {
    // 发布按钮也作为 Tab 切换，以保持 Tabbar 显示
    uni.switchTab({
      url: item.pagePath,
    });
  } else {
    // 切换 Tab
    emit("change", item.current);
    uni.switchTab({
      url: item.pagePath,
    });
  }
};
</script>

<style lang="scss" scoped>
.tabbar-container {
  position: fixed;
  bottom: 0;
  left: 0;
  width: 100%;
  height: 100rpx;
  background-image: url("/static/tabbar/tabbar.png");
  background-size: 100% auto;
  background-color: #ffffff;
  background-position: bottom center;
  background-repeat: no-repeat;
  display: flex;
  align-items: center;
  justify-content: space-around;
  box-shadow: 0 -2rpx 10rpx rgba(0, 0, 0, 0.05);
  z-index: 999;
  padding-bottom: constant(safe-area-inset-bottom);
  padding-bottom: env(safe-area-inset-bottom);
}

.tabbar-item {
  flex: 1;
  height: 100%;
  display: flex;
  justify-content: center;
  align-items: center;
}

.normal-button {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  margin-top: 20rpx; // 下移内容以适应背景图可能的高度
  padding-bottom: 10rpx;
}

.icon-wrapper {
  position: relative;
  width: 48rpx;
  height: 48rpx;
  margin-bottom: 6rpx;
}

.tabbar-icon {
  width: 100%;
  height: 100%;
}

.badge {
  position: absolute;
  top: -8rpx;
  right: -16rpx;
  background-color: #ff4d4f;
  color: #fff;
  font-size: 20rpx;
  padding: 0 8rpx;
  border-radius: 20rpx;
  min-width: 32rpx;
  height: 32rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 10;
  transform: scale(0.8);
}

.dot {
  position: absolute;
  top: -4rpx;
  right: -4rpx;
  width: 16rpx;
  height: 16rpx;
  background-color: #ff4d4f;
  border-radius: 50%;
  z-index: 10;
}

.tabbar-text {
  font-size: 20rpx;
  color: #999999;

  &.text-active {
    color: #59a3ff; // 主题色
  }
}

.mid-button-wrapper {
  position: relative;
  width: 120rpx;
  height: 100rpx; // 占位高度
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: flex-end; // 底部对齐
  z-index: 1000;
  margin-bottom: 20rpx; // 微调位置
}

.mid-button-outer {
  position: absolute;
  top: -10rpx;
  left: 50%;
  transform: translateX(-50%);
  width: 110rpx;
  height: 110rpx;
  background-color: #ffffff;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 -2rpx 10rpx rgba(0, 0, 0, 0.05);
}

.mid-button {
  width: 100rpx;
  height: 100rpx;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
}

.mid-icon {
  width: 100rpx;
  height: 100rpx;
}
</style>
