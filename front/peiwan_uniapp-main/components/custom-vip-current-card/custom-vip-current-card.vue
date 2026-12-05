<template>
<view class="vip-current-card w-full">
  <custom-vip-level-card v-if="currentItem" :item="currentItem" :index="currentIndex" :card-state="cardState"
    :vipinfo="vipinfo" :current-level-name="currentLevelName" :current-exp="currentExp" :display-exp="displayExp"
    :remain-exp="remainExp" :progress-percent="progressPercent" />
</view>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useUserStore } from '@/store/user';
import { fetchVipBadgeList } from '@/components/custom-vip-level-badge/vipLevelBadge.js';
import {
  resolveUserLevelIndex,
  isUserMaxLevel,
  getCardState,
  calcProgressPercent,
  calcRemainExp,
  computeVipProgress,
  getDisplayConsumedDiamonds,
} from '@/utils/vipLevelCard.js';

const userStore = useUserStore();
const priceList = ref([]);

const vipinfo = computed(() => userStore.vipinfo || {});

const currentIndex = computed(() => {
  if (!priceList.value.length) return 0;
  const idx = resolveUserLevelIndex(priceList.value, vipinfo.value);
  return idx >= 0 ? idx : 0;
});

const currentItem = computed(() => priceList.value[currentIndex.value] || null);

const maxLevel = computed(() =>
  isUserMaxLevel(currentIndex.value, priceList.value),
);

const cardState = computed(() =>
  getCardState(currentIndex.value, currentIndex.value, maxLevel.value),
);

const currentExp = computed(() => computeVipProgress(vipinfo.value).currentExp);
const displayExp = computed(() => getDisplayConsumedDiamonds(vipinfo.value, maxLevel.value));
const currentLevelName = computed(() => computeVipProgress(vipinfo.value).currentLevelName);

const progressPercent = computed(() =>
  calcProgressPercent(vipinfo.value, maxLevel.value),
);

const remainExp = computed(() => calcRemainExp(vipinfo.value, maxLevel.value));

async function loadPriceList() {
  priceList.value = await fetchVipBadgeList();
}

loadPriceList();
</script>
