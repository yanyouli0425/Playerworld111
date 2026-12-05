<template>
  <view v-if="visible" class="vip-level-badge flex-row items-center">
    <image :src="badgeMeta.icon" mode="aspectFit" class="vip-level-badge__icon" />
    <view class="vip-level-badge__pill flex-row items-center" :style="pillStyle">
      <text class="vip-level-badge__text">{{ displayLevelName }}</text>
    </view>
  </view>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import {
  fetchVipBadgeList,
  getVipBadgeMeta,
  matchVipLevelById,
  matchVipTierById,
} from './vipLevelBadge.js';

const props = defineProps({
  /** getUserVip 为 vip_id；getProfile/会话为 vip.consume_level.id */
  vipId: {
    type: [String, Number],
    default: '',
  },
  /** 等级名称，由父级传入展示 */
  levelName: {
    type: String,
    default: '',
  },
  /** consume_level.id，图标 tier 匹配失败时回退 */
  levelId: {
    type: [String, Number],
    default: '',
  },
});

const levelIndex = ref(-1);

const displayLevelName = computed(() => String(props.levelName || '').trim());
const visible = computed(() => levelIndex.value >= 0 && !!displayLevelName.value);
const badgeMeta = computed(() => getVipBadgeMeta(levelIndex.value));
const pillStyle = computed(() => ({
  backgroundImage: badgeMeta.value.gradient,
}));

async function resolveIcon() {
  const vipId = props.vipId;
  const levelId = props.levelId;

  if ((vipId == null || vipId === '') && (levelId == null || levelId === '')) {
    levelIndex.value = -1;
    return;
  }

  const list = await fetchVipBadgeList();
  let iconIndex = -1;

  if (vipId != null && vipId !== '') {
    const tier = matchVipTierById(list, vipId);
    if (tier) iconIndex = tier.index;
  }

  if (iconIndex < 0 && levelId != null && levelId !== '') {
    const matched = matchVipLevelById(list, levelId);
    if (matched) iconIndex = matched.index;
  }

  if (iconIndex < 0 && vipId != null && vipId !== '') {
    const matched = matchVipLevelById(list, vipId);
    if (matched) iconIndex = matched.index;
  }

  levelIndex.value = iconIndex;
}

watch(
  () => [props.vipId, props.levelId],
  () => {
    resolveIcon();
  },
  { immediate: true },
);
</script>

<style scoped lang="scss">
.vip-level-badge {
  flex-shrink: 0;
}

.vip-level-badge__icon {
  width: 48rpx;
  height: 48rpx;
  flex-shrink: 0;
  position: relative;
  z-index: 2;
  margin-right: -24rpx;
}

.vip-level-badge__pill {
  height: 36rpx;
  min-width: 72rpx;
  padding: 0 20rpx 0 26rpx;
  border-radius: 0 60rpx 60rpx 0;
  box-sizing: border-box;
}

.vip-level-badge__text {
  font-size: 20rpx;
  line-height: 36rpx;
  color: #ffffff;
  font-weight: bold;
  white-space: nowrap;
}
</style>
