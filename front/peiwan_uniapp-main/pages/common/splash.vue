<template>
  <view class="w-full h-full relative flex justify-center bg-fff overflow-hidden">
    <!-- 启动图 -->
    <template v-if="splashConfig?.image">
      <image :src="`${uni.$imageURL}${splashConfig.image}`" mode="aspectFill" class="w-full h-full" />
    </template>
    <template v-else>
      <image :src="`${uni.$imageURL}/app-static/common/logo.png`" mode="widthFix" class="round-full" style="width: 200rpx; height: 200rpx; padding-top: 300rpx" />
    </template>
    <!-- 倒计时跳过按钮 -->
    <view class="skip-btn absolute flex-row items-center justify-center" @click="handleSkip" :style="{ top: statusBarHeight + 20 + 'px' }">
      <text class="text-24 color-fff">{{ countdown }}s 跳过</text>
    </view>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onHide, onShow, onUnload } from "@dcloudio/uni-app";
import storage from "@/utils/storage.js";
import userApi from "@/api/user";
import {
		versionName
	} from "@/config.js"

// 状态栏高度，用于避开刘海屏
const statusBarHeight = uni.getSystemInfoSync().statusBarHeight;

const splashConfig = ref({});
const countdown = ref(3);
let timer = null;
let hasNavigated = false;
let fallbackTimer = null;

const CACHE_KEY = "splash_guide_cache";
const EMPTY_CACHE = { __splash_empty: 1 };
const CACHE_EXPIRE_SECONDS = 24 * 60 * 60;

const clearCountdownTimer = () => {
  if (timer) {
    clearInterval(timer);
    timer = null;
  }
};

const clearFallbackTimer = () => {
  if (fallbackTimer) {
    clearTimeout(fallbackTimer);
    fallbackTimer = null;
  }
};

const readCache = () => {
  return storage.get(CACHE_KEY);
};

const writeCache = (data) => {
  storage.set(CACHE_KEY, data || EMPTY_CACHE, CACHE_EXPIRE_SECONDS);
};

// 获取启动页配置
const getSplashData = async () => {
  clearCountdownTimer();
  clearFallbackTimer();
  try {
    const cached = readCache();
    if (cached?.__splash_empty) {
      splashConfig.value = {};
      countdown.value = 1;
      startCountdown();
      return;
    }
    if (cached?.image) {
      splashConfig.value = cached;
      countdown.value = cached.duration ? cached.duration : 3;
      startCountdown();
      return;
    } else {
      const res = await userApi.getSplashGuide({ platform: versionName == 'ios' ? "ios" : 'android' });
      if (res?.code === 1 && res.data && res.data.image) {
        splashConfig.value = res.data;
        writeCache(res.data);
        countdown.value = res.data.duration ? res.data.duration : 3;
        startCountdown();
        return;
      }
      if (res?.code === 1 && (!res.data || !res.data.image)) {
        writeCache(EMPTY_CACHE);
        splashConfig.value = {};
        countdown.value = 1;
        startCountdown();
        return;
      }
      goHomeDirect();
      return;
    }
  } catch (e) {
    handleSkip();
  }
};

// 开始倒计时
const startCountdown = () => {
  clearCountdownTimer();
  timer = setInterval(() => {
    countdown.value--;
    if (countdown.value <= 0) {
      handleSkip();
    }
  }, 1000);
};

const goHomeDirect = () => {
  if (hasNavigated) return;
  hasNavigated = true;
  clearCountdownTimer();
  clearFallbackTimer();
  uni.switchTab({
    url: "/pages/home/index",
  });
};

// 跳转逻辑
const handleSkip = () => {
  if (hasNavigated) return;
  hasNavigated = true;
  clearCountdownTimer();
  clearFallbackTimer();

  // 检查是否已显示过引导页
  const isGuideShown = storage.get("is_guide_shown");

  if (isGuideShown) {
    // 已显示过，去首页
    uni.switchTab({
      url: "/pages/home/index",
    });
  } else {
    // 未显示过，去引导页
    uni.reLaunch({
      url: "/pages/common/guide",
    });
  }
};

onShow(() => {
  hasNavigated = false;
  getSplashData();
});

onHide(() => {
  clearCountdownTimer();
  clearFallbackTimer();
});

onUnload(() => {
  clearCountdownTimer();
  clearFallbackTimer();
});
</script>

<style lang="scss" scoped>
.skip-btn {
  right: 30rpx;
  background-color: rgba(0, 0, 0, 0.3);
  padding: 10rpx 24rpx;
  border-radius: 30rpx;
  z-index: 999;
}
</style>
