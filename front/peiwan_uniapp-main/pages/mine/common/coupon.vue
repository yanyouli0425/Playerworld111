<template>
<view class="bg-page h-full flex-col">
  <custom-navbar title="我的优惠券" bgColor="#fff" rightText="兑换" @rightClick="couponModalShow = true"></custom-navbar>

  <!-- Tabs -->
  <view class="bg-fff">
    <up-tabs :list="tabList" :current="currentTab" @change="onTabChange" lineColor="#3c9cff" activeColor="#3c9cff"
      inactiveColor="#999" :scrollable="false"></up-tabs>
  </view>

  <!-- Content -->
  <swiper class="flex-1 h-0" :current="currentTab" @change="onSwiperChange">
    <swiper-item v-for="(tab, tabIndex) in tabList" :key="tabIndex">
      <scroll-view scroll-y class="h-full">
        <view class="p-30 flex-col gap-20">
          <view v-for="(item, index) in getListByIndex(tabIndex)" :key="index"
            class="flex bg-fff round-10 overflow-hidden shadow-sm relative" style="height: 240rpx" :style="{
              width: '100%',
              backgroundImage: `url(${getBgImage(tabIndex)})`,
              backgroundSize: '100% 100%',
              backgroundRepeat: 'no-repeat',
            }">
            <!-- Left Side (Background Image) -->
            <view class="h-full flex-col items-center justify-center relative" style="width: 240rpx">
              <view class="flex items-end mb-10 z-10">
                <text class="text-60 font-bold color-fff up-line-1">{{ formatNum(item.deduct_amount) }}</text>
                <text class="text-28 color-fff mb-10 ml-4">钻石</text>
              </view>
              <view class="w-full absolute bottom-0 left-0 flex items-center justify-center" style="height: 60rpx">
                <text class="text-24 color-fff">{{ item.type === "no_threshold" ? "无门槛" :
                  `满${formatNum(item.condition_amount)}可用` }}</text>
              </view>
            </view>

            <!-- Right Side -->
            <view class="flex-1 p-20 flex-col justify-between relative">
              <view>
                <view class="text-30 color-333 font-bold mb-10">{{ item.coupon_name }}</view>
                <view class="text-24 color-999">核销码：{{ item.coupon_code }}</view>
              </view>
              <view class="flex items-end justify-between">
                <text class="text-22 color-999">有效期：{{ item.expire_time === 0 ? "永久有效" : time_format(item.expire_time *
                  1000, "yyyy-mm-dd") }}</text>

                <!-- Buttons based on status -->
                <view v-if="tabIndex === 0">
                  <custom-button text="去使用" color="#C3041C" width="130rpx" height="48rpx" :size="24"
                    @click="handleUse(item)"></custom-button>
                </view>
                <view v-else-if="tabIndex === 1">
                  <image :src="`${uni.$imageURL}/app-static/mine/coupon_s.png`" mode="widthFix" class="w-100 hidden" />
                  <!-- Placeholder if needed, but usually just text or specific image stamp -->
                </view>
              </view>
            </view>
          </view>

          <!-- Empty State -->
          <view v-if="getListByIndex(tabIndex).length === 0" class="pt-100 flex justify-center">
            <up-empty mode="coupon" text="暂无优惠券"></up-empty>
          </view>
        </view>
      </scroll-view>
    </swiper-item>
  </swiper>
  <custom-modal v-model:show="couponModalShow" title="优惠券兑换码" confirmText="确定" @confirm="handleConfirm">
    <view class="flex-col items-center pt-30">
      <up-input v-model="couponCode" placeholder="请输入优惠券兑换码" :customStyle="customInputStyle" border="none"></up-input>
    </view>
  </custom-modal>
</view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { time_format } from "@/utils/mixins";
import { toast } from "@/utils/common";

const currentTab = ref(0);

const tabList = [{ name: "未使用" }, { name: "已使用" }, { name: "已过期" }];

const couponList = ref([[], [], []]);

const onTabChange = (item) => {
  currentTab.value = item.index;
  getData(item.index);
};

const onSwiperChange = (e) => {
  currentTab.value = e.detail.current;
  getData(e.detail.current);
};

const getListByIndex = (index) => {
  return couponList.value[index] || [];
};

const getData = (index) => {
  const statusMap = ["unused", "used", "expired"];
  const status = statusMap[index];
  uni.$api.getCouponList({ status }).then((res) => {
    if (res.data && res.data.list) {
      couponList.value[index] = res.data.list;
    } else {
      couponList.value[index] = [];
    }
  });
};

const getBgImage = (index) => {
  if (index === 0) return `${uni.$imageURL}/app-static/mine/coupon_w.png`;
  if (index === 1) return `${uni.$imageURL}/app-static/mine/coupon_s.png`;
  return `${uni.$imageURL}/app-static/mine/coupon_g.png`;
};
const couponModalShow = ref(false);
const couponCode = ref("");
const handleConfirm = () => {
  if (!couponCode.value) {
    return toast("请输入兑换码");
  }
  uni.$api.exchangeCoupon({ cdk: couponCode.value }).then(() => {
    toast("兑换成功");
    couponModalShow.value = false;
    couponCode.value = "";
    // 刷新当前列表
    getData(currentTab.value);
  });
};
const handleUse = (item) => {
  // Go to home or specific page
  uni.switchTab({ url: "/pages/team/index" });
};

const formatNum = (val) => {
  return parseFloat(val);
};

onLoad(() => {
  getData(0);
});
</script>

<style lang="scss" scoped>
.h-full {
  height: 100%;
}

.shadow-sm {
  box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.05);
}

.z-10 {
  z-index: 10;
}

.line-height-1 {
  line-height: 1;
}
</style>
