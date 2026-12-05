<template>
<view class="h-full flex-col relative overflow-hidden bg-fff">
  <custom-navbar title="会员中心" color="#333" bgColor="transparent" />

  <image :src="`/static/mine/vip/bg_vip_${Number(activeIndex) + 1}.png`" mode="widthFix"
    class="vip-page-bg w-full absolute top-0 left-0" />

  <scroll-view scroll-y class="flex-1 h-0 w-full relative z-10">
    <swiper class="w-full mt-12" :current="activeIndex" :autoplay="false" :circular="false" :indicator-dots="false"
      @change="onSwiperChange">
      <swiper-item v-for="(item, index) in priceList" :key="item.id || index">
        <custom-vip-level-card :item="item" :index="index" :card-state="getCardState(index)" :vipinfo="vipinfo"
          :current-level-name="currentLevelName" :current-exp="currentExp" :display-exp="displayExp"
          :remain-exp="remainExp" :progress-percent="progressPercent" />
      </swiper-item>
    </swiper>

    <view class="box-sizing-border px-30">
      <view class="mt-26 bg-fff round-20 pt-40">
        <view class="flex-row items-center justify-center gap-20 mb-28">
          <view class="vip-title-line left" />
          <text class="text-30 font-500" style="color: #364a74">专属权益</text>
          <view class="vip-title-line right" />
        </view>
        <view v-if="activeBenefits.length" class="grid grid-cols-4 gap-16 px-20 pb-20">
          <view v-for="(item, index) in activeBenefits" :key="item.id || index" class="flex-col items-center gap-14">
            <view class="size-88 round-full bg-fff f-c-c">
              <image :src="benefitIcon(item.image)" mode="aspectFit" class="size-88" />
            </view>
            <text class="text-26 color-333 text-center">{{ item.name }}</text>
          </view>
        </view>
      </view>

      <view class="mt-36">
        <text class="text-32 color-333 font-bold block mb-20">会员权益详细说明</text>
        <view class="bg-page round-24 px-30 py-30">
          <view v-for="(item, index) in activeBenefits" :key="`desc-${item.id || index}`" class="mb-28">
            <view class="flex-row items-center mb-12">
              <view class="size-12 bg-blue round-full mr-12 flex-none" />
              <text class="text-28 color-333 font-bold">{{ item.name }}</text>
            </view>
            <text class="text-24 color-666 block pl-24 leading-40">{{ item.description }}</text>
          </view>
        </view>
      </view>

      <view class="mt-36 mb-60">
        <text class="text-32 color-333 font-bold block">升级规则说明</text>
        <view class="bg-fff round-24 py-30">
          <view v-if="descriptionHtml" class="text-24 color-666 leading-40">
            <up-parse :content="descriptionHtml" />
          </view>

          <view v-if="levelList.length" class="mt-28 round-20 overflow-hidden border">
            <view class="flex-row items-center level-table-head">
              <text class="text-26 color-fff font-bold text-center flex-none" style="width: 220rpx">
                会员等级
              </text>
              <view class="level-table-divider" />
              <text class="text-26 color-fff font-bold text-center flex-1">累计消费区间（钻石）</text>
            </view>
            <view v-for="(item, index) in levelList" :key="item.id || index" class="flex-row items-center"
              :class="index % 2 === 1 ? 'bg-page' : 'bg-fff'" style="min-height: 80rpx">
              <text class="text-26 color-333 text-center flex-none" style="width: 220rpx">{{ item.name }}</text>
              <view class="level-table-divider level-table-divider--row" />
              <text class="text-26 color-666 text-center flex-1">{{ item.range }}</text>
            </view>
          </view>
        </view>
      </view>
    </view>
  </scroll-view>
</view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { useUserStore } from "@/store/user";
import userApi from "@/api/user";
import {
  sortPriceList,
  resolveUserLevelIndex,
  isUserMaxLevel,
  getCardState as resolveCardState,
  calcProgressPercent,
  calcRemainExp,
  computeVipProgress,
  getDisplayConsumedDiamonds,
} from "@/utils/vipLevelCard.js";

const userStore = useUserStore();
const vipinfo = computed(() => userStore.vipinfo || {});

const activeIndex = ref(0);
const priceList = ref([]);
const levelList = ref([]);
const descriptionHtml = ref("");

const activePrice = computed(() => priceList.value?.[activeIndex.value] || {});
const activeBenefits = computed(() => activePrice.value?.benefits || []);

const userLevelIndex = computed(() =>
  resolveUserLevelIndex(priceList.value, vipinfo.value),
);

const isUserMaxLevelFlag = computed(() =>
  isUserMaxLevel(userLevelIndex.value, priceList.value),
);

const currentExp = computed(() => computeVipProgress(vipinfo.value).currentExp);

const displayExp = computed(() =>
  getDisplayConsumedDiamonds(vipinfo.value, isUserMaxLevelFlag.value),
);

const currentLevelName = computed(() => computeVipProgress(vipinfo.value).currentLevelName);

const progressPercent = computed(() =>
  calcProgressPercent(vipinfo.value, isUserMaxLevelFlag.value),
);

const remainExp = computed(() =>
  calcRemainExp(vipinfo.value, isUserMaxLevelFlag.value),
);

const getCardState = (index) =>
  resolveCardState(index, userLevelIndex.value, isUserMaxLevelFlag.value);

const benefitIcon = (path) => {
  if (!path) return "/static/images/vip.png";
  if (String(path).startsWith("http")) return path;
  return `${uni.$imageURL}${path}`;
};

const onSwiperChange = (e) => {
  activeIndex.value = e.detail.current;
};

const formatLevelRange = (min, nextMin) => {
  if (min == null) return "-";
  if (nextMin != null && nextMin > min) return `${min}–${nextMin - 1}`;
  return `${min}以上`;
};

const mapVipListToLevels = (list) => {
  const sorted = [...(list || [])]
    .filter((item) => item?.consume_level)
    .sort(
      (a, b) =>
        (a.required_consumed_diamonds ?? 0) -
        (b.required_consumed_diamonds ?? 0),
    );

  return sorted.map((item, index) => {
    const level = item.consume_level;
    const min = level.min_consumed_diamonds;
    const nextMin = sorted[index + 1]?.required_consumed_diamonds;

    return {
      id: level.id ?? item.consume_level_id ?? item.id ?? index,
      name: item.name || `Lv.${index + 1}`,
      range: formatLevelRange(min, nextMin),
    };
  });
};

const syncActivePriceIndex = () => {
  if (!priceList.value.length) {
    activeIndex.value = 0;
    return;
  }
  activeIndex.value = userLevelIndex.value >= 0 ? userLevelIndex.value : 0;
};

const getVipList = async () => {
  const res = await uni.$api.getVipList({});
  priceList.value = sortPriceList(res.data?.list || []);
  levelList.value = mapVipListToLevels(priceList.value);
  syncActivePriceIndex();
};

const fetchUpgradeRule = async () => {
  try {
    const res = await userApi.getProtocol({ id: 12 });
    descriptionHtml.value = res.data?.content || "";
  } catch (e) {
    console.error("获取升级规则说明失败", e);
    descriptionHtml.value = "";
  }
};

const refreshVipSession = async () => {
  try {
    await userStore.getUserVip(true);
    syncActivePriceIndex();
  } catch (e) {
    console.error("获取用户会员信息失败", e);
  }
};

onLoad(async () => {
  await Promise.all([refreshVipSession(), getVipList(), fetchUpgradeRule()]);
});
</script>

<style lang="scss" scoped>
.vip-page-bg {
  z-index: 0;
  pointer-events: none;
}

.vip-swiper {
  height: 320rpx;
}

.vip-title-line {
  width: 100rpx;
  height: 4rpx;

  &.left {
    background: linear-gradient(90deg, transparent, #364a74);
  }

  &.right {
    background: linear-gradient(90deg, #364a74, transparent);
  }
}

.vip-benefit-icon {
  border: 2rpx solid rgba(89, 163, 255, 0.18);
}

.level-table-head {
  min-height: 80rpx;
  background: #000;
}

.level-table-divider {
  width: 2rpx;
  align-self: stretch;
  background: #f8f8f8;
  flex-shrink: 0;
}

.level-table-divider--row {
  background: #eee;
}

.leading-40 {
  line-height: 32rpx;
}
</style>
