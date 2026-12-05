<template>
  <view class="bg-page">
    <custom-navbar title="保证金充值"></custom-navbar>
    <view class="flex-col items-center justify-center bg-fff pt-80 pb-60 mb-20">
      <text class="text-32 color-333 mb-30">保证金</text>
      <view class="flex items-end">
        <text class="text-28 color-red font-bold mb-10 mr-10">¥</text>
        <text class="text-64 color-red font-bold">{{ amount }}</text>
      </view>
    </view>
    <view class="p-30 bg-fff">
      <view class="text-32 font-bold color-333 mb-30">支付方式</view>

      <view class="flex items-center justify-between py-30 border-bottom" @click="payType = 'wechat'">
        <view class="flex items-center gap-20">
          <image :src="`${uni.$imageURL}/app-static/common/wechat.png`" mode="widthFix" class="size-48" />
          <text class="text-28 color-333">微信支付</text>
        </view>
        <up-icon :name="payType === 'wechat' ? 'checkmark-circle-fill' : 'checkmark-circle'" :color="payType === 'wechat' ? '#3c9cff' : '#ccc'" size="44rpx"></up-icon>
      </view>

      <view class="flex items-center justify-between py-30" @click="payType = 'alipay'">
        <view class="flex items-center gap-20">
          <image :src="`${uni.$imageURL}/app-static/common/alipay.png`" mode="widthFix" class="size-48" />
          <text class="text-28 color-333">支付宝支付</text>
        </view>
        <up-icon :name="payType === 'alipay' ? 'checkmark-circle-fill' : 'checkmark-circle'" :color="payType === 'alipay' ? '#3c9cff' : '#ccc'" size="44rpx"></up-icon>
      </view>
    </view>
    <view class="mt-100 px-80">
      <custom-button text="确认充值" @click="handlePay" :loading="loading" height="88rpx"></custom-button>
    </view>

    <custom-realname-modal v-model:show="realnameTipsShow" />
    <custom-teen-mode-modal v-model:show="teenModeTipsShow" />
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { payment } from "@/utils/payment";
import { useUserStore } from "@/store/user";
import storage from "@/utils/storage";

const userStore = useUserStore();
const amount = ref("0.00");
const payType = ref("wechat");
const loading = ref(false);
const is_realname = computed(() => userStore.userinfo?.is_realname);
const realnameTipsShow = ref(false);
const teenModeTipsShow = ref(false);
const isTeenModeEnabled = () => !!storage.get("teen_mode_enabled", 0);

onLoad((options) => {
  // 假设从上个页面传入需要充值的金额，如果没有传，可能需要用户输入或者默认一个值
  // 这里根据UI图，可能是一个固定金额展示。如果需要输入，应该使用 up-input
  // 假设是充值差额
  if (options.requiredAmount && options.currentDeposit) {
    const diff = parseFloat(options.requiredAmount) - parseFloat(options.currentDeposit);
    amount.value = diff > 0 ? diff.toFixed(2) : "500.00";
  } else {
    amount.value = "500.00";
  }
});

const handlePay = async () => {
  await userStore.getUser(true);
  if (isTeenModeEnabled()) {
    teenModeTipsShow.value = true;
    return;
  }
  if (is_realname.value !== 1) {
    realnameTipsShow.value = true;
    return;
  }
  if (parseFloat(amount.value) <= 0) {
    toast("无需充值");
    return;
  }

  loading.value = true;
  try {
    const res = await uni.$api.payDeposit({
      amount: parseFloat(amount.value),
      pay_type: payType.value,
    });
    await payment(res.data);
    uni.redirectTo({
      url: "/pages/mine/guarantee/pay-result?status=success",
    });
  } catch (e) {
    uni.redirectTo({
      url: "/pages/mine/guarantee/pay-result?status=fail",
    });
  } finally {
    loading.value = false;
  }
};
</script>

<style lang="scss" scoped>
.bg-page {
  background-color: #f7f8fa;
}
.color-red {
  color: #ff5050;
}
.border-bottom {
  border-bottom: 1rpx solid #f5f5f5;
}
.opacity-5 {
  opacity: 0.5;
}
</style>
