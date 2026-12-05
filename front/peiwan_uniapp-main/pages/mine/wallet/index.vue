<template>
<view class="h-full bg-fff flex-col relative">
  <custom-navbar :title="`我的钻石`" bg-color="transparent"></custom-navbar>
  <image :src="`${uni.$imageURL}/app-static/mine/bg_recharge.png`" mode="widthFix"
    class="w-full absolute top-0 left-0" />
  <z-paging ref="paging" v-model="dataList" @query="queryList" :fixed="false" class="flex-1 h-0">
    <template #top>
      <!-- 余额卡片 -->
      <view class="px-30 mt-30">
        <view class="relative round-20 overflow-hidden">
          <image :src="`${uni.$imageURL}/app-static/mine/bg_wallet.png`" class="w-full" mode="widthFix"></image>
          <view
            class="z-10 pr-30 pl-50 pt-60 pb-60 flex-col h-full justify-between box-sizing-border w-full absolute top-0 left-0">
            <view>
              <view class="text-32 color-fff">我的钻石</view>
              <view class="text-60 font-bold color-fff mt-20">
                {{ userStore.userinfo.money || "0" }}
              </view>
            </view>
            <view class="flex justify-end gap-30">
              <view>
                <custom-button text="充值" :color="'#fff'" :fontColor="'#3c9cff'" width="200rpx" height="80rpx" circle
                  @click="navToRecharge"></custom-button>
              </view>
            </view>
          </view>
        </view>
      </view>

      <!-- 功能服务 -->
      <view class="px-30 py-40 mt-40 bg-fff" style="border-radius: 30rpx 30rpx 0 0">
        <view class="text-30 font-bold color-333 mb-30">功能服务</view>
        <view class="grid grid-cols-2 gap-20">
          <view class="flex-col items-center gap-20" @click="navToIncome">
            <image :src="`${uni.$imageURL}/app-static/mine/wallet_income.png`" class="size-60" mode="aspectFit"></image>
            <text class="text-24 color-333">我的收益</text>
          </view>
          <view class="flex-col items-center gap-20" @click="navToPassword">
            <image :src="`${uni.$imageURL}/app-static/mine/wallet_password.png`" class="size-60" mode="aspectFit">
            </image>
            <text class="text-24 color-333">交易密码</text>
          </view>
        </view>
      </view>
      <!-- 交易记录标题 -->
      <view class="p-30 flex items-center justify-between bg-page">
        <text class="text-28 font-bold color-333">交易记录</text>
        <view class="flex items-center gap-10" @click="navToLog">
          <text class="text-24 color-999">查看全部</text>
          <up-icon name="arrow-right" size="24rpx" color="#999"></up-icon>
        </view>
      </view>
    </template>

    <!-- 交易列表 -->
    <view class="pb-30">
      <view v-for="(item, index) in dataList" :key="index" class="bg-fff p-30 flex-col border-b">
        <view class="flex justify-between items-center gap-20">
          <view class="text-30 color-333 mb-10">{{ item.memo || "交易" }}</view>
          <view class="text-32 font-bold color-red mb-10">{{ item.money > 0 ? "+" : "" }}{{ item.money }}</view>
        </view>
        <view class="flex justify-between items-center gap-20">
          <view class="text-24 color-999">{{ time_format(item.create_time) }}</view>
          <view class="text-24 color-999">钻石：{{ item.before }}</view>
        </view>
      </view>
    </view>
  </z-paging>
</view>
</template>

<script setup>
import { ref } from "vue";
import { useUserStore } from "@/store/user";
import { time_format } from "@/utils/mixins";
import { useVersionStore } from "@/store/version";
const userStore = useUserStore();
const paging = ref(null);
const dataList = ref([]);

const queryList = (pageNo, pageSize) => {
  uni.$api
    .getDiamondLogList({
      page: pageNo,
      limit: pageSize,
    })
    .then((res) => {
      paging.value.complete(res.data.list || []);
    })
    .catch(() => {
      paging.value.complete(false);
    });
};

const navToRecharge = () => {
  uni.navigateTo({ url: "/pages/mine/wallet/recharge" });
};

const navToIncome = () => {
  uni.redirectTo({ url: "/pages/mine/wallet/income" });
};

const navToPassword = () => {
  uni.navigateTo({ url: "/pages/mine/wallet/set-password" });
};

const navToLog = () => {
  uni.navigateTo({ url: "/pages/mine/wallet/log" });
};
</script>

<style lang="scss" scoped>
.size-80 {
  width: 80rpx;
  height: 80rpx;
}
</style>
