<template>
<view class="h-full bg-page flex-col">
  <custom-navbar title="支付订单" bg-color="#ffffff"></custom-navbar>

  <view class="flex-1 flex-col items-center pt-60 px-30">
    <view class="text-32 color-333 mb-20">订单金额</view>
    <view class="text-60 font-bold color-red mb-60">
      {{ amount }} 钻石
    </view>

    <view class="w-full bg-fff round-20 p-30 mb-40">
      <view class="text-30 color-999 mb-30">支付方式</view>
      <!-- App iOS：仅钻石/余额，不提供微信支付宝与苹果内购 -->
      <template v-if="!isAppIos">
        <view class="flex items-center justify-between py-30 border-bottom" @click="payType = 'wechat'">
          <view class="flex items-center">
            <up-icon name="weixin-fill" size="50rpx" color="#04BE02" class="mr-20"></up-icon>
            <text class="text-30 color-333">微信支付</text>
          </view>
          <up-icon :name="payType === 'wechat' ? 'checkmark-circle-fill' : 'checkmark-circle'"
            :color="payType === 'wechat' ? '#3c9cff' : '#ccc'" size="44rpx"></up-icon>
        </view>
        <view class="flex items-center justify-between py-30 border-bottom" v-if="!getState"
          @click="payType = 'alipay'">
          <view class="flex items-center">
            <up-icon name="zhifubao-circle-fill" size="50rpx" color="#1677FF" class="mr-20"></up-icon>
            <text class="text-30 color-333">支付宝支付</text>
          </view>
          <up-icon :name="payType === 'alipay' ? 'checkmark-circle-fill' : 'checkmark-circle'"
            :color="payType === 'alipay' ? '#3c9cff' : '#ccc'" size="44rpx"></up-icon>
        </view>
      </template>
      <!-- 余额支付（全平台；iOS App 仅此一项） -->
      <view class="flex items-center justify-between py-30" @click="payType = 'balance'">
        <view class="flex items-center">
          <up-icon name="rmb-circle-fill" size="50rpx" color="#FF9900" class="mr-20"></up-icon>
          <view class="flex-col">
            <text class="text-30 color-333">钻石支付</text>
            <text class="text-24 color-999 mt-4">钻石: {{ userinfo.money || 0 }}</text>
          </view>
        </view>
        <up-icon :name="payType == 'balance' ? 'checkmark-circle-fill' : 'checkmark-circle'"
          :color="payType == 'balance' ? '#3c9cff' : '#ccc'" size="44rpx"></up-icon>
      </view>
    </view>

    <custom-button text="确认支付" @click="handlePay" :loading="isPaying" width="100%" height="88rpx"
      radius="44rpx"></custom-button>
  </view>

  <!-- 支付密码弹窗 -->
  <custom-password-modal v-model:show="showPasswordModal" :amount="amount" @success="onPasswordVerified" />
  <custom-realname-modal v-model:show="realnameTipsShow" />
  <custom-teen-mode-modal v-model:show="teenModeTipsShow" />
</view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { useUserStore } from "@/store/user";
import { toast } from "@/utils/common";
import { payment } from "@/utils/payment";
import { useVersionStore } from "@/store/version";
import storage from "@/utils/storage";
import { QUICK_ORDER_STATE_KEY, settleWithholdAfterPay } from "@/utils/withholdSettle";
import { detectAppIos, getDefaultPaymentMethod } from "@/utils/paymentOptions";
const versionStore = useVersionStore();
const getState = computed(() => versionStore.getState);
const userStore = useUserStore();
const userinfo = computed(() => userStore.userinfo);
const orderId = ref("");
const amount = ref("0.00");
/** App iOS：仅允许钻石/余额支付 */
const isAppIos = ref(false);
const payType = ref("balance");
const isPaying = ref(false);
const showPasswordModal = ref(false);
const realnameTipsShow = ref(false);
const teenModeTipsShow = ref(false);
const isTeenModeEnabled = () => !!storage.get("teen_mode_enabled", 0);

onLoad((options) => {
  isAppIos.value = detectAppIos();
  payType.value = getDefaultPaymentMethod(getState.value);
  if (options.orderId) {
    orderId.value = options.orderId;
  }
  if (options.amount) {
    amount.value = decodeURIComponent(options.amount);
  }
  // 刷新用户信息以获取最新余额
  userStore.getUser(true);
});

const handlePay = async () => {
  if (!orderId.value) {
    toast("订单ID不存在");
    return;
  }

  await userStore.getUser(true);
  if (isTeenModeEnabled()) {
    teenModeTipsShow.value = true;
    return;
  }
  if (userinfo.value?.is_realname !== 1) {
    realnameTipsShow.value = true;
    return;
  }

  if (payType.value === "balance") {
    const balance = parseFloat(userinfo.value.money || 0);
    const payAmount = parseFloat(amount.value);
    if (balance < payAmount) {
      toast("余额不足，请充值或选择其他支付方式");
      return;
    }
    // 余额支付需要验证密码
    showPasswordModal.value = true;
    return;
  }

  executePay();
};

const onPasswordVerified = (password) => {
  executePay(password);
};

const executePay = async (password = "") => {
  isPaying.value = true;
  try {
    const params = {
      order_id: orderId.value,
      pay_type: payType.value,
    };
    if (password) {
      params.password = password;
    }
    const res = await uni.$api.payOrder(params);

    const quickState = storage.get(QUICK_ORDER_STATE_KEY);
    if (quickState?.withholdId) {
      await settleWithholdAfterPay(quickState.withholdId);
    }

    if (payType.value === "balance") {
      // 余额支付直接跳转成功页面
      uni.reLaunch({
        url: `/pages/team/pay-result?status=success&amount=${amount.value}`,
      });
    } else {
      // 其他支付方式需要调用 payment 函数
      await payment(res.data);
      // 支付成功
      uni.reLaunch({
        url: `/pages/team/pay-result?status=success&amount=${amount.value}`,
      });
    }
  } catch (error) {
    console.error("支付出错:", error);
    // 跳转到失败页面
    uni.reLaunch({
      url: `/pages/team/pay-result?status=fail`,
    });
  } finally {
    isPaying.value = false;
  }
};
</script>

<style lang="scss" scoped>
.border-bottom {
  border-bottom: 1rpx solid #f5f5f5;
}
</style>
