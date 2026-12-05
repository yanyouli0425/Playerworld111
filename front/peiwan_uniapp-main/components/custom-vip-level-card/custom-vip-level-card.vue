<template>
<view class="vip-level-card round-28 px-28 box-sizing-border relative">
  <image :src="`/static/mine/vip/vip_${cardLevel}.png`" mode="widthFix" class="w-full flex-none" />
  <view class="absolute h-full px-80 pt-40 box-sizing-border z-4 left-0 top-0" style="width: 65%">
    <view class="text-44 font-bold pb-10" :style="titleStyle">
      {{ cardTitle }}会员
    </view>
    <view class="text-20 pb-20" :style="{ color: levelTheme.subtitle }">
      Level {{ cardLevel }} Member
    </view>

    <view v-if="cardState === 'unlocked'" class="flex-row items-center gap-10 pt-30">
      <image src="/static/mine/vip/untie.png" mode="widthFix" class="size-28 flex-none" />
      <text class="text-20" :style="{ color: levelTheme.subtitle }">
        {{ currentLevelName }}权益已解锁
      </text>
    </view>

    <template v-else-if="cardState === 'current'">
      <view class="text-20 pb-10 font-medium" :style="textStyle">{{ displayExp }}exp</view>
      <view class="vip-progress-track round-full overflow-hidden">
        <view class="vip-progress-bar round-full h-full" :style="progressStyle" />
      </view>
      <view class="text-20 pt-10" :style="textStyle">
        距离下一等级还剩{{ remainExp }}经验
      </view>
    </template>

    <view v-else class="flex-row items-center gap-10 pt-30">
      <image :src="`/static/mine/vip/lock_${cardLevel}.png`" mode="widthFix" class="size-28 flex-none" />
      <text class="text-20" :style="textStyle">暂未解锁</text>
    </view>
  </view>
</view>
</template>

<script setup>
import { computed } from 'vue';
import {
  getTierName,
  getLevelTheme,
  getTitleStyle,
  getTextStyle,
  getProgressBarStyle,
  getCurrentTierDisplayName,
} from '@/utils/vipLevelCard.js';

const props = defineProps({
  item: {
    type: Object,
    default: () => ({}),
  },
  index: {
    type: Number,
    default: 0,
  },
  cardState: {
    type: String,
    default: 'locked',
  },
  currentLevelName: {
    type: String,
    default: '',
  },
  currentExp: {
    type: Number,
    default: 0,
  },
  /** 展示用累计消费钻石（优先 next_vip.required_consumed_diamonds） */
  displayExp: {
    type: Number,
    default: 0,
  },
  remainExp: {
    type: Number,
    default: 0,
  },
  progressPercent: {
    type: Number,
    default: 0,
  },
  /** 无接口等级时由父级传入，如「普通会员」 */
  vipinfo: {
    type: Object,
    default: () => ({}),
  },
});

const cardLevel = computed(() => Math.min(Math.max(props.index + 1, 1), 7));
const displayExp = computed(() => props.displayExp || props.currentExp);
const cardTitle = computed(() => {
  if (props.cardState === 'current') {
    return getCurrentTierDisplayName(props.vipinfo, props.item);
  }
  return getTierName(props.item);
});
const levelTheme = computed(() => getLevelTheme(props.index));
const titleStyle = computed(() => getTitleStyle(props.index));
const textStyle = computed(() => getTextStyle(props.index));
const progressStyle = computed(() => getProgressBarStyle(props.index, props.progressPercent));
</script>

<style scoped lang="scss">
.vip-progress-track {
  height: 14rpx;
  background: linear-gradient(180deg, rgba(0, 0, 0, 0.12) 0%, rgba(0, 0, 0, 0.05) 100%);
  box-shadow: inset 0 1rpx 3rpx rgba(0, 0, 0, 0.08);
}

.vip-progress-bar {
  min-width: 14rpx;
  transition: width 0.35s ease;
  box-shadow: 0 0 10rpx rgba(255, 155, 51, 0.28);
}
</style>
