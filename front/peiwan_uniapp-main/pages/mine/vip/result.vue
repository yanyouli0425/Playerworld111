<template>
  <view class="h-full bg-fff flex-col">
    <custom-navbar title="支付结果" />
    <view class="flex-1 flex-col items-center justify-start pt-100 px-100">
      <view class="round-full flex items-center justify-center mb-30" :class="isSuccess ? 'bg-success' : 'bg-fail'" style="width: 220rpx; height: 220rpx">
        <up-icon :name="isSuccess ? 'checkmark' : 'close'" color="#ffffff" size="80rpx"></up-icon>
      </view>
      <text class="text-32 color-333 mb-20 font-bold">{{ isSuccess ? "支付成功" : "支付失败" }}</text>
      <text class="text-28 color-666 mb-20 text-center" v-if="!isSuccess && msg">{{ msg }}</text>
      <text class="text-32 font-bold color-blue" style="margin-bottom: 220rpx">¥{{ amount }}</text>
      <view class="w-full mt-auto mb-80">
        <custom-button v-if="isSuccess" text="查看权益" height="88rpx" circle @click="goBenefit"></custom-button>
        <custom-button v-else text="返回上一页" height="88rpx" circle @click="goBack"></custom-button>
      </view>
      <up-safe-bottom />
    </view>
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { useUserStore } from "@/store/user";

const status = ref("success");
const msg = ref("");
const amount = ref("0.00");

onLoad((options) => {
  if (options && options.status) {
    status.value = decodeURIComponent(options.status);
  }
  if (options && options.amount) {  
    amount.value = decodeURIComponent(options.amount);
  }
  if (options && options.msg) {
    msg.value = decodeURIComponent(options.msg);
  }
  // 用于更新用户积分展示
  const userStore = useUserStore();
  userStore.getUser(true);
});

const isSuccess = computed(() => status.value === "success");

const goBack = () => {
  uni.navigateBack();
};

const goBenefit = () => {
  uni.navigateBack();
};
</script>

<style scoped>
.bg-success {
  background-color: #00c853;
}
.bg-fail {
  background-color: #ff3b30;
}
</style>
