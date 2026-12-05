<template>
  <view class="h-full bg-page flex-col">
    <!-- 自定义导航栏 -->
    <custom-navbar title="保证金提现" bg-color="transparent" color="#fff" :left-icon-color="'#fff'"></custom-navbar>

    <!-- 蓝色背景区域 -->
    <view class="bg-primary w-full absolute top-0 left-0 z-0" :style="{ height: '400rpx' }"></view>

    <!-- 内容区域 -->
    <view class="relative z-2 flex-col">
      <!-- 顶部金额展示 -->
      <view class="flex justify-between items-end mb-10 p-30">
        <view class="flex-col color-fff">
          <text class="text-28 mb-10">可提现金额 (元)</text>
          <view class="flex items-baseline">
            <text class="text-28 font-bold">¥</text>
            <text class="text-48 font-bold ml-10">{{ maxDeposit || "0.00" }}</text>
          </view>
        </view>
      </view>
      <view class="px-30">
        <view class="pt-40" style="border-radius: 40rpx 40rpx 0 0; background-color: rgba(255, 255, 255, 0.2)"></view>
      </view>
    </view>
    <!-- 白色卡片区域 -->
    <view class="bg-fff px-30 py-40 flex-col flex-1 h-0 relative z-10" style="border-radius: 40rpx 40rpx 0 0; margin-top: -20rpx">
      <!-- 提现金额输入 -->
      <view class="text-32 color-333 mb-30">提现金额 (元)</view>
      <view class="flex items-center border-b pb-20 mb-20">
        <text class="text-40 font-bold color-333 mr-20">¥</text>
        <up-input
          class="flex-1"
          v-model="amount"
          type="digit"
          placeholder="请输入提现金额"
          border="none"
          fontSize="40rpx"
          color="#333333"
          :customStyle="{ fontWeight: 'bold', height: '60rpx' }"
          placeholderClass="text-28 color-999 font-normal"
        ></up-input>
        <view class="text-28 color-blue ml-20" @click="handleAll">全部</view>
      </view>
      <view class="flex justify-between items-center mb-50">
        <!-- 这里可以放提示信息，如果需要 -->
      </view>

      <!-- 选择提现账户 -->
      <view class="text-30 font-bold color-333 mb-30">选择提现账户</view>

      <view v-if="accountList.length > 0" class="flex-1 h-0">
        <scroll-view scroll-y class="h-full">
          <view v-for="(item, index) in accountList" :key="index" class="flex justify-between items-center py-30 border-b" @click="selectedAccountId = item.id">
            <view class="flex items-center">
              <image :src="item.type === 'wechat' ? `${uni.$imageURL}/app-static/common/wechat.png` : `${uni.$imageURL}/app-static/common/alipay.png`" class="size-48 mr-20" mode="aspectFit"></image>
              <view class="flex-col">
                <text class="text-28 color-333">
                  {{ item.type === "wechat" ? "微信" : "支付宝" }}
                  <text v-if="item.real_name" class="color-999 ml-10">({{ maskRealName(item.real_name) }})</text>
                </text>
                <text class="text-24 color-999 mt-5">{{ maskAccountInfo(item.account || item.mobile) }}</text>
              </view>
            </view>
            <view class="radio-box" :class="{ active: selectedAccountId === item.id }">
              <up-icon v-if="selectedAccountId === item.id" name="checkmark" color="#fff" size="24rpx"></up-icon>
            </view>
          </view>
        </scroll-view>
      </view>
      <view v-else class="py-40 flex-col items-center justify-center">
        <text class="text-28 color-999 mb-20">暂无提现账户</text>
      </view>

      <!-- 管理提现账户 -->
      <view class="flex justify-center items-center py-30 mt-10" @click="navToAccount">
        <up-icon name="plus" color="#3c9cff" size="28rpx" class="mr-10"></up-icon>
        <text class="text-28 color-primary">管理提现账户</text>
      </view>
      <view class="mt-60">
        <custom-button text="提现" @click="handleSubmit" :loading="loading" :disabled="!canSubmit"></custom-button>
      </view>
      <up-safe-bottom></up-safe-bottom>
    </view>

    <!-- 密码弹窗 -->
    <custom-password-modal v-model:show="showPasswordModal" @success="handlePasswordSuccess"></custom-password-modal>
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onShow, onLoad } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { useUserStore } from "@/store/user";

const userStore = useUserStore();
const amount = ref("");
const selectedAccountId = ref(null);
const accountList = ref([]);
const loading = ref(false);
const showPasswordModal = ref(false);
const maxDeposit = ref("0.00");

onLoad((options) => {
  if (options.deposit) {
    maxDeposit.value = decodeURIComponent(options.deposit);
  }
});

// 计算属性：是否可提交
const canSubmit = computed(() => {
  return amount.value && Number(amount.value) > 0 && selectedAccountId.value;
});

onShow(() => {
  getAccountList();
});

// 获取账户列表
const getAccountList = () => {
  uni.$api.getPaymentAccountList().then((res) => {
    accountList.value = res.data.list;
    // 默认选中第一个
    if (accountList.value.length > 0 && !selectedAccountId.value) {
      // 优先选中默认账户
      const defaultAccount = accountList.value.find((item) => item.is_default === 1);
      selectedAccountId.value = defaultAccount ? defaultAccount.id : accountList.value[0].id;
    }
  });
};

// 账号脱敏
const maskAccountInfo = (account) => {
  if (!account) return "";
  if (account.includes("@")) {
    const atIndex = account.indexOf("@");
    if (atIndex <= 3) return "****" + account.substring(atIndex);
    return account.substring(0, 3) + "****" + account.substring(atIndex);
  }
  if (account.length >= 11) {
    return account.substring(0, 3) + "****" + account.substring(account.length - 4);
  }
  if (account.length > 4) {
    return account.substring(0, 2) + "****" + account.substring(account.length - 2);
  }
  return account;
};

// 姓名脱敏
const maskRealName = (name) => {
  if (!name) return "";
  if (name.length === 2) {
    return name.substring(0, 1) + "*"; // 张三 -> 张*
  } else if (name.length > 2) {
    return name.substring(0, 1) + "*".repeat(name.length - 2) + name.substring(name.length - 1); // 张小三 -> 张*三
  }
  return name;
};

// 全部提现
const handleAll = () => {
  amount.value = maxDeposit.value;
};

// 提交前校验
const handleSubmit = () => {
  if (!amount.value) return toast("请输入提现金额");
  const val = Number(amount.value);
  if (val <= 0) return toast("提现金额必须大于0");
  if (val > Number(maxDeposit.value)) return toast("保证金余额不足");
  if (!selectedAccountId.value) return toast("请选择提现账户");

  showPasswordModal.value = true;
};

// 密码验证成功，发起提现
const handlePasswordSuccess = (password) => {
  showPasswordModal.value = false;
  loading.value = true;
  const params = {
    amount: parseFloat(amount.value),
    payment_account_id: selectedAccountId.value,
    trade_password: password,
  };

  uni.$api
    .applyWithdrawDeposit(params)
    .then(() => {
      toast("申请提现成功");
      setTimeout(() => {
        uni.navigateBack();
      }, 1500);
    })
    .finally(() => {
      loading.value = false;
    });
};

const navToAccount = () => {
  uni.navigateTo({
    url: "/pages/mine/wallet/account",
  });
};
</script>

<style lang="scss" scoped>
.bg-primary {
  background-color: $u-primary;
}
.bg-fff-20 {
  background: rgba(255, 255, 255, 0.2);
}

.radio-box {
  width: 36rpx;
  height: 36rpx;
  border-radius: 50%;
  border: 2rpx solid #cccccc;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s;

  &.active {
    background-color: $u-primary;
    border-color: $u-primary;
  }
}
</style>
