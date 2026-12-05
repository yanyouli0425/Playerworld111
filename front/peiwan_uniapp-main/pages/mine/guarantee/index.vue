<template>
  <view class="h-full bg-page flex-col relative">
    <image :src="`${uni.$imageURL}/app-static/mine/bg_recharge.png`" mode="widthFix" class="w-full absolute top-0 left-0" />
    <z-paging ref="paging" v-model="dataList" @query="queryList" :refresher-enabled="false" class="flex-1 h-0">
      <template #top>
        <custom-navbar title="保证金" bg-color="transparent"></custom-navbar>
      </template>

      <view class="px-30 mt-30">
        <!-- 保证金卡片 -->
        <view class="w-full relative round-20 overflow-hidden mb-30">
          <image :src="`${uni.$imageURL}/app-static/mine/bg_wallet.png`" class="w-full" mode="widthFix"></image>
          <view class="flex items-center justify-between mb-20 absolute z-10" style="top: 50rpx; left: 40rpx">
            <text class="text-28 color-fff">当前保证金</text>
          </view>

          <view class="text-60 font-bold color-fff mb-30 absolute z-10" style="top: 110rpx; left: 40rpx">¥ {{ depositInfo.deposit || "0.00" }}</view>

          <view class="flex items-center absolute z-10" style="bottom: 70rpx; left: 40rpx">
            <image :src="`${uni.$imageURL}/app-static/mine/baozheng.png`" class="size-40 mr-10"></image>
            <text class="text-24 color-fff">
              {{ depositInfo.is_sufficient ? "保证金充足，可正常接单" : `保证金需达${depositInfo.required_amount}元才能正常接单，当前余额不足` }}
            </text>
          </view>
        </view>

        <!-- 按钮组 -->
        <view class="flex items-center justify-between mb-40">
          <view class="flex-1 mr-20">
            <custom-button text="提现" :plain="true" color="#59A3FF" font-color="#59A3FF" border-color="#59A3FF" @click="handleWithdraw" height="88rpx" radius="44rpx"></custom-button>
          </view>
          <view class="flex-1 ml-20">
            <custom-button text="充值保证金" @click="handleRecharge" height="88rpx" radius="44rpx"></custom-button>
          </view>
        </view>

        <!-- 规则说明 -->
        <view class="bg-fff round-20 p-30 mb-30">
          <view class="text-32 font-bold color-333 mb-30">保证金规则说明</view>
          <view class="flex items-start mb-20">
            <up-icon name="checkmark-circle" color="#3c9cff" size="32rpx" class="mr-10 mt-6"></up-icon>
            <text class="text-26 color-666 flex-1 line-height-1-5">保证金用于保障交易安全，提升用户信任度</text>
          </view>
          <view class="flex items-start mb-20">
            <up-icon name="checkmark-circle" color="#3c9cff" size="32rpx" class="mr-10 mt-6"></up-icon>
            <text class="text-26 color-666 flex-1 line-height-1-5">保证金达到{{ depositInfo.required_amount || 500 }}元即可解锁全部接单功能</text>
          </view>
          <view class="flex items-start mb-20">
            <up-icon name="checkmark-circle" color="#3c9cff" size="32rpx" class="mr-10 mt-6"></up-icon>
            <text class="text-26 color-666 flex-1 line-height-1-5">保证金可随时提现，提现后若余额低于{{ depositInfo.required_amount || 500 }}元将无法接单</text>
          </view>
          <view class="flex items-start">
            <up-icon name="checkmark-circle" color="#3c9cff" size="32rpx" class="mr-10 mt-6"></up-icon>
            <text class="text-26 color-666 flex-1 line-height-1-5">若发生违规行为，平台有权根据规则扣除相应保证金</text>
          </view>
        </view>

        <!-- 保证金记录 -->
        <view class="bg-fff round-20 p-30">
          <view class="text-32 font-bold color-333 mb-30">保证金记录</view>
          <view v-for="(item, index) in dataList" :key="index" class="flex items-center justify-between py-30 border-bottom">
            <view class="flex-col">
              <text class="text-30 color-333 mb-10">{{ item.title || getLogTitle(item.type) }}</text>
              <text class="text-24 color-999">{{ item.create_time }}</text>
            </view>
            <text class="text-32 font-bold color-333">{{ item.amount > 0 ? "+" : "" }}{{ item.amount }}</text>
          </view>
        </view>
      </view>
    </z-paging>

    <!-- 操作菜单 -->
    <up-action-sheet :show="showActionSheet" :actions="actionList" title="操作" @close="showActionSheet = false" @select="handleActionSelect"></up-action-sheet>
  </view>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { onShow } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";

const paging = ref(null);
const dataList = ref([]);
const depositInfo = ref({
  accompany_id: 0,
  deposit: "0.00",
  deposit_status: "unpaid",
  required_amount: 500,
  is_sufficient: false,
});
const showActionSheet = ref(false);

const actionList = [
  { name: "查看明细", value: "detail" },
  { name: "帮助中心", value: "help" },
];

const getMyDeposit = async () => {
  try {
    const res = await uni.$api.getMyDeposit();
    if (res.code === 1) {
      depositInfo.value = res.data;
    }
  } catch (e) {
    console.error(e);
  }
};

const queryList = async (pageNo, pageSize) => {
  try {
    const res = await uni.$api.getDepositLogList({
      page: pageNo,
      limit: pageSize,
    });
    paging.value.complete(res.data.list || []);
  } catch (e) {
    paging.value.complete(false);
  }
};

const handleWithdraw = () => {
  if (parseFloat(depositInfo.value.deposit) <= 0) {
    toast("暂无保证金可提现");
    return;
  }
  uni.navigateTo({
    url: "/pages/mine/guarantee/withdraw",
    params: {
      deposit: depositInfo.value.deposit,
    },
  });
};

const handleRecharge = () => {
  uni.navigateTo({
    url: "/pages/mine/guarantee/recharge",
    params: {
      requiredAmount: depositInfo.value.required_amount,
      currentDeposit: depositInfo.value.deposit,
    },
  });
};

const handleActionSelect = (item) => {
  if (item.value === "detail") {
    // 查看明细
  } else if (item.value === "help") {
    // 帮助中心
  }
};

const getLogTitle = (type) => {
  const map = {
    recharge: "充值",
    withdraw: "提现",
    deduct: "扣除",
    refund: "退回",
  };
  return map[type] || "保证金变动";
};

onShow(() => {
  getMyDeposit();
  if (paging.value) {
    paging.value.reload();
  }
});
</script>

<style lang="scss" scoped>
.bg-blue {
  background: linear-gradient(135deg, #3c9cff 0%, #2b85e4 100%);
}
.line-height-1-5 {
  line-height: 1.5;
}
.border-bottom {
  border-bottom: 1rpx solid #f5f5f5;
}
</style>
