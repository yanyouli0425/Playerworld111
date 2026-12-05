<template>
<view class="h-full bg-fff flex-col">
  <custom-navbar title="支付结果" bg-color="#ffffff"></custom-navbar>

  <view class="flex-1 flex-col items-center pt-100 px-60">
    <up-icon :name="status === 'success' ? 'checkmark-circle-fill' : 'close-circle-fill'"
      :color="status === 'success' ? '#04BE02' : '#fa3534'" size="260rpx"></up-icon>

    <view class="text-40 font-bold color-333 mt-40 mb-20">
      {{ status === "success" ? "支付成功" : "支付失败" }}
    </view>

    <view v-if="status === 'success'" class="text-32 color-666 mb-60">
      {{ payTypeMap[payType] }}支付
      <text class="text-40 font-bold color-red">
        {{ amount }}
      </text>
      钻石
    </view>
    <view v-else class="text-28 color-999 mb-60 text-center">支付遇到问题，请稍后重试或联系客服</view>

    <view class="w-full mt-60">
      <template v-if="status === 'success'">
        <custom-button text="查看订单" @click="goOrder" width="100%" height="88rpx" class="mb-30"></custom-button>
      </template>

      <custom-button text="返回首页" @click="goHome" width="100%" height="88rpx" radius="44rpx" color="#f7f8fa"
        font-color="#333"></custom-button>
    </view>
  </view>
</view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { pageRoutes } from "@/config.js";
const status = ref("success");
const amount = ref("0.00");
const payType = ref("");
const orderId = ref("");

const payTypeMap = {
  wechat: "微信",
  alipay: "支付宝",
  balance: "钻石",
};

onLoad((options) => {
  status.value = decodeURIComponent(options.status || "success");
  amount.value = decodeURIComponent(options.amount || "0.00");
  payType.value = decodeURIComponent(options.payType || "");
  orderId.value = decodeURIComponent(options.orderId || "");
});

const goOrder = () => {
  uni.redirectTo({ url: "/pages/order/user/list" });
};

const goHome = () => {
  uni.switchTab({
    url: pageRoutes.home,
  });
};
</script>

<style lang="scss" scoped></style>
