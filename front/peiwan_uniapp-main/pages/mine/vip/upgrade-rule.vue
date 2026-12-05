<template>
  <view class="h-full flex-col bg-fff">
    <custom-navbar
      title="升级规则"
      color="#fff"
      bgColor="transparent"
      :placeholder="false"
    />

    <!-- <view class="absolute top-0 left-0 w-full" style="height: 420rpx; z-index: 0; background: linear-gradient(180deg, #1a1a1a 0%, #333333 100%)" /> -->
    <view class="w-full overflow-hidden absolute top-0 left-0">
      <image src="/static/images/bg_vip.png" mode="widthFix" class="w-full" />
    </view>
    <view
      class="pl-30 pr-10 z-10"
      style="margin-top: 150rpx; left: 0; right: 0"
    >
      <view class="relative w-full overflow-hidden" style="height: 180rpx">
        <image
          :src="`/static/images/vip_no_1.png`"
          class="w-full h-full"
          mode="widthFix"
        ></image>
      </view>
    </view>
    <view
      class="flex-1 h-0 w-full z-10 overflow-hidden bg-fff z-20"
      style="border-radius: 40rpx 40rpx 0 0; margin-top: 0rpx"
    >
      <scroll-view scroll-y class="h-full w-full">
        <!-- 主内容区 -->
        <view class="bg-fff px-30 pt-40 pb-60 relative">
          <!-- 等级表格 -->
          <view
            v-if="levelList.length"
            class="round-40 overflow-hidden mb-40"
            style="border: 1rpx solid #eee"
          >
            <view
              class="flex-row items-center table-head"
              style="height: 80rpx"
            >
              <text
                class="text-center text-28 color-fff font-bold"
                style="width: 260rpx"
                >会员等级</text
              >
              <up-line direction="col" color="#fff"></up-line>
              <text class="flex-1 text-center text-28 color-fff font-bold"
                >累计消费区间（钻石）</text
              >
            </view>
            <view
              v-for="(item, index) in levelList"
              :key="item.id || index"
              class="flex-row items-center"
              :class="index % 2 === 1 ? 'bg-row-alt' : 'bg-page'"
              style="height: 80rpx"
            >
              <text
                class="text-center text-28 color-333"
                style="width: 260rpx"
                >{{ item.name }}</text
              >
              <up-line direction="col" color="#fff"></up-line>
              <text class="flex-1 text-center text-28 color-666">{{
                item.range
              }}</text>
            </view>
          </view>

          <!-- 规则说明 -->
          <view v-if="descriptionHtml">
            <view class="flex items-center mb-20">
              <view class="size-8 bg-blue round-full mr-12"></view>
              <text class="text-30 color-333 font-bold">升级规则说明</text>
            </view>
            <view class="text-26 color-666 leading-40">
              <up-parse :content="descriptionHtml"></up-parse>
            </view>
          </view>
        </view>
      </scroll-view>
    </view>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import userApi from "@/api/user";

const levelList = ref([]);
const descriptionHtml = ref("");

const formatLevelRange = (min, nextMin) => {
  if (min == null) return "-";
  if (nextMin != null && nextMin > min) return `${min}–${nextMin - 1}`;
  return `${min}以上`;
};

/** 按 consume_level.min_consumed_diamonds 排序，区间：当前最低 ~ 下一级最低-1 */
const mapVipListToLevels = (list) => {
  const sorted = [...(list || [])]
    .filter((item) => item?.consume_level)
    .sort(
      (a, b) =>
        (a.consume_level.min_consumed_diamonds ?? 0) -
        (b.consume_level.min_consumed_diamonds ?? 0),
    );

  return sorted.map((item, index) => {
    const level = item.consume_level;
    const min = level.min_consumed_diamonds;
    const nextMin = sorted[index + 1]?.consume_level?.min_consumed_diamonds;

    return {
      id: level.id ?? item.consume_level_id ?? item.id ?? index,
      name: level.name || item.name || `Lv.${index + 1}`,
      range: formatLevelRange(min, nextMin),
    };
  });
};

const fetchVipLevelList = async () => {
  try {
    const res = await uni.$api.getVipList({});
    levelList.value = mapVipListToLevels(res.data?.list || []);
  } catch (e) {
    console.error("获取会员等级列表失败", e);
  }
};

const fetchRule = async () => {
  try {
    const res = await userApi.getProtocol({ id: 12 });
    descriptionHtml.value = res.data?.content || "";
  } catch (e) {
    console.error("获取升级规则说明失败", e);
  }
};

onLoad(() => {
  fetchVipLevelList();
  fetchRule();
});
</script>

<style lang="scss" scoped>
.table-head {
  background-color: #7d47d3;
}
.bg-row-alt {
  background-color: #eeeeee;
}
.leading-40 {
  line-height: 40rpx;
}
</style>
