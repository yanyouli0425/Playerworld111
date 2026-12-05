<template>
  <view class="h-full bg-fff flex-col">
    <custom-navbar title="会员中心" color="#fff" bgColor="transparent" />
    <!-- rightText="开通记录" rightColor="#fff" @rightClick="goRecord" -->

    <!-- Top Background & User Info -->
    <view class="w-full overflow-hidden absolute top-0 left-0">
      <image src="/static/images/bg_vip.png" mode="widthFix" class="w-full" />
    </view>
    <view class="px-30 relative z-10 w-full box-sizing-border">
      <view class="flex items-center w-full">
        <view class="border round-full" style="
            width: 120rpx;
            height: 120rpx;
            border-width: 4rpx;
            border-color: #ffffff;
          ">
          <custom-avatar :src="userinfo.avatar" size="120" border="2rpx solid #fff"></custom-avatar>
        </view>
        <view class="ml-20 flex-col gap-20 flex-1 w-0">
          <text class="text-32 color-fff font-bold mb-10">{{
            userinfo.nickname || "用户昵称"
          }}</text>
          <view class="relative flex-row items-center pl-20" v-if="vipLevelName">
            <image src="/static/images/vip.png" mode="heightFix" class="absolute left-0"
              style="height: 40rpx; width: 40rpx" />
            <view class="flex items-center" style="
                background-image: linear-gradient(
                  -90deg,
                  #9b37ff 0%,
                  #ae85ff 100%
                );
                height: 40rpx;
                border-radius: 0 20rpx 20rpx 0;
              ">
              <text class="text-20 color-fff pl-36 pr-16">{{ vipLevelName }}</text>
            </view>
          </view>
        </view>
        <view>
          <custom-button text="升级规则" height="56rpx" size="24rpx"
            color="linear-gradient(-90deg, #9b37ff 0%, #ae85ff 100%)" @click="toUpgradeRule"></custom-button>
        </view>
      </view>

      <!-- VIP Card -->
      <view class="relative w-full overflow-hidden">
        <image :src="`/static/images/vip_no_2.png`" class="w-full h-full" mode="widthFix"></image>
      </view>
    </view>
    <view class="flex-1 h-0 bg-fff z-20" style="border-radius: 40rpx 40rpx 0 0; margin-top: -10rpx">
      <scroll-view scroll-y class="h-full w-full">
        <!-- Content Area -->
        <view class="round-30 px-30 pt-40 pb-40 relative z-2">
          <!-- Privileges -->
          <view class="mb-50">
            <view class="flex items-baseline mb-30">
              <text class="text-30 color-333 font-bold mr-10">{{ activePrice.name }}享</text>
              <text class="text-40 color-orange font-bold mr-10">{{
                activeBenefits.length
              }}</text>
              <text class="text-30 color-333 font-bold">大特权</text>
            </view>
            <view class="grid grid-cols-3 px-20">
              <view class="flex-col items-center gap-12" v-for="(item, index) in activeBenefits"
                :key="item.id || index">
                <image :src="`${uni.$imageURL}${item.image}`" class="size-88" mode="aspectFill"></image>
                <text class="text-26 color-333">{{ item.name }}</text>
              </view>
            </view>
          </view>

          <!-- Pricing Cards -->
          <view class="grid grid-cols-3 gap-30 mb-50" id="buy-section">
            <view v-for="(item, index) in priceList" :key="index"
              class="flex-1 round-40 relative flex-col justify-between" style="height: 240rpx"
              @click="activeIndex = index">
              <image :src="activeIndex === index
                ? `${uni.$imageURL}/app-static/mine/vip_check_active.png`
                : `${uni.$imageURL}/app-static/mine/vip_check.png`
                " class="w-full h-full absolute top-0 left-0" mode="heightFix"></image>
              <view class="relative z-10 p-30 flex-col justify-around h-full">
                <!-- <view
                  class="absolute top-0 right-0 text-20 color-fff px-20 py-6"
                  :class="activeIndex === index ? 'bg-fff color-blue' : 'bg-black color-fff'"
                  style="border-radius: 0 20rpx 0 20rpx"
                  v-if="item.discount"
                >
                  {{ item.discount * 10 }}折!
                </view> -->
                <view class="text-32 font-bold mt-10" :class="activeIndex === index ? 'color-fff' : 'color-333'">{{
                  item.name }}</view>
                <!-- <view class="flex items-baseline mb-10">
                  <text class="text-24 font-bold" :class="activeIndex === index ? 'color-fff' : 'color-333'">¥</text>
                  <text class="text-40 font-bold mx-4" :class="activeIndex === index ? 'color-fff' : 'color-333'">{{ item.price }}</text>
                </view> -->
              </view>
            </view>
          </view>

          <!-- Detailed Description -->
          <view>
            <view class="text-32 color-333 font-bold mb-20">会员权益详细说明</view>
            <view class="bg-page round-30 px-30 py-40">
              <view class="mb-20" v-for="(item, index) in activeBenefits" :key="item.id || index">
                <view class="flex items-center mb-10">
                  <view class="size-8 bg-blue round-full mr-10"></view>
                  <text class="text-28 color-333 font-bold">{{
                    item.name
                  }}</text>
                </view>
                <text class="text-24 color-666 leading-40">{{
                  item.description
                }}</text>
              </view>
            </view>
          </view>
        </view>
      </scroll-view>
    </view>
    <!-- <view class="px-76 py-40 bg-fff" style="border-radius: 40rpx 40rpx 0 0; box-shadow: 0rpx 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
      <custom-button :text="is_null(vipinfo) ? '立即开通' : '立即续费'" @click="handleBuy"></custom-button>
      <up-safe-bottom />
    </view> -->
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { useUserStore } from "@/store/user";
import { toast } from "@/utils/common";

const userStore = useUserStore();
const userinfo = computed(() => userStore.userinfo);
const vipinfo = computed(() => userStore.vipinfo || {});
const vipLevelName = computed(
  () => vipinfo.value?.vip_name || vipinfo.value?.consume_level?.name || "",
);
const activeIndex = ref(0);

const priceList = ref([]);
const activePrice = computed(() => {
  return priceList.value?.[activeIndex.value] || {};
});
const activeBenefits = computed(() => {
  return activePrice.value?.benefits || [];
});
const getVipList = async () => {
  const res = await uni.$api.getVipList({});
  priceList.value = res.data.list || [];
  if (activeIndex.value >= priceList.value.length) {
    activeIndex.value = 0;
  }
};
const goRecord = () => {
  uni.navigateTo({ url: "/pages/mine/vip/vip-record" });
};

const toUpgradeRule = () => {
  uni.navigateTo({ url: "/pages/mine/vip/upgrade-rule" });
};

const handleBuy = () => {
  if (!priceList.value.length) {
    toast("暂无可购买的会员");
    return;
  }
  const selected = priceList.value[activeIndex.value] || priceList.value[0];
  if (!selected || !selected.id) {
    toast("会员信息异常");
    return;
  }

  uni.navigateTo({
    url: "/pages/mine/vip/recharge",
    params: {
      amount: selected.price,
      type: "vip",
      id: selected.id,
    },
  });
};

onLoad(() => {
  getVipList();
});
</script>

<style lang="scss" scoped>
.leading-40 {
  line-height: 40rpx;
}

.z-20 {
  position: relative;
  z-index: 40;
}
</style>
