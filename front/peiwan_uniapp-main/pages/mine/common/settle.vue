<template>
  <view class="page-container relative w-full h-full overflow-hidden">
    <!-- Navbar -->
    <custom-navbar title="申请入驻" bgColor="transparent" color="#fff"></custom-navbar>

    <!-- Background Image -->
    <image :src="`${uni.$imageURL}/app-static/mine/bg_ruzhu.png`" class="absolute top-0 left-0 w-full h-full z-1" mode="aspectFill"></image>

    <!-- Bottom Content -->
    <view class="bg-fff absolute bottom-0 left-0 w-full pt-30" style="border-radius: 40rpx 40rpx 0 0">
      <view class="px-60 flex-col items-center">
        <!-- Agreement -->
        <view class="flex-wrap items-center justify-center mb-30" @click="toggleAgree">
          <view class="mr-10 inline-block">
            <up-icon :name="isAgree ? 'checkmark-circle-fill' : 'checkmark-circle'" :color="isAgree ? '#59A3FF' : '#eee'" size="40rpx"></up-icon>
          </view>
          <text class="text-28 color-333">请阅读并同意</text>
          <text class="text-28 color-blue ml-5" @click.stop="goProtocol(4)">《审核规则》</text>
          <text class="text-28 color-333">、</text>
          <text class="text-28 color-blue ml-5" @click.stop="goProtocol(3)">《陪练师入驻协议》</text>
          <text class="text-28 color-333 mx-5">和</text>
          <text class="text-28 color-blue" @click.stop="goProtocol(11)">《俱乐部入驻协议》</text>
        </view>

        <!-- Buttons -->
        <view class="w-full flex-col gap-30 pb-30">
          <custom-button text="陪玩入驻" height="88rpx" @click="handleJoin('player')"></custom-button>
          <custom-button text="俱乐部入驻" :plain="true" color="#59A3FF" fontColor="#59A3FF" borderColor="#59A3FF" height="88rpx" @click="handleJoin('club')"></custom-button>
        </view>
        <up-safe-bottom></up-safe-bottom>
      </view>
    </view>
    <view>
      <custom-modal v-model:show="tipsShow" title="" modalButtonType="button" confirmText="去认证" :showCancelButton="false" round="20rpx" @confirm="goAuth">
        <view class="flex-col items-center pt-30 pb-20">
          <text class="text-32 color-333 pb-10">您还未实名认证</text>
          <text class="text-32 color-333">请实名认证之后再来入驻</text>
        </view>
      </custom-modal>
    </view>
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import { toast } from "@/utils/common";
import { onShow } from "@dcloudio/uni-app";
import { useUserStore } from "@/store/user";
const userStore = useUserStore();
const is_realname = computed(() => userStore.userinfo?.is_realname);
const isAgree = ref(false);

const toggleAgree = () => {
  isAgree.value = !isAgree.value;
};
const goProtocol = (type) => {
  // TODO: Navigate to actual protocol page
  uni.navigateTo({ url: "/pages/login/protocol", params: { type } });
};
const playerApply = ref({});
const clubApply = ref({});
onShow(() => {
  getApplyDetail();
  getClubApplyDetail();
});
const getApplyDetail = () => {
  uni.$api.getApplyDetail().then((res) => {
    playerApply.value = res.data;
  });
};
const getClubApplyDetail = () => {
  uni.$api.getClubApplyDetail().then((res) => {
    clubApply.value = res.data;
  });
};
const tipsShow = ref(false);
const goAuth = () => {
  tipsShow.value = false;
  let url = "/pages/mine/certification/realname";
  try {
    const p = uni.getSystemInfoSync().platform;
    if (p === "ios") url = "/pages/mine/certification/realname-h5";
  } catch (e) {}
  uni.navigateTo({
    url,
  });
};
const handleJoin = (type) => {
  if (!isAgree.value) {
    toast("请先阅读并同意协议");
    return;
  }
  if (is_realname.value !== 1) {
    tipsShow.value = true;
    return;
  }
  if (type === "player") {
    if (playerApply.value) {
      let data = {};
      if (playerApply.value.info?.audit_status === "pending") {
        data = {
          status: 0,
          mainTitle: "您的入驻申请已提交",
          type: "back",
          subText: "返回上一页",
          params: playerApply.value.info,
        };
      } else if (playerApply.value.info?.audit_status === "reject") {
        data = {
          status: 2,
          mainTitle: "您的入驻申请已被拒绝",
          subTitle: playerApply.value.info.audit_remark,
          type: "back",
          url: "/pages/mine/certification/player",
          mainText: "重新认证",
          subText: "返回上一页",
          params: playerApply.value.info,
        };
      } else if (playerApply.value.info?.audit_status === "pass") {
        data = {
          status: 1,
          mainTitle: "恭喜您，已成功入驻本平台",
          type: "back",
          url: "/pages/team/game-category",
          mainText: "立即进入技能编辑",
          subText: "返回上一页",
          params: { isAuth: 1 },
        };
      }
      const isApplied = !!playerApply.value.is_applied;
      if (isApplied) {
        uni.navigateTo({
          url: "/pages/mine/certification/result",
          params: {
            details: playerApply.value.info ? data : null,
          },
        });
        return;
      }
      uni.navigateTo({ url: "/pages/mine/certification/player" });
    } else {
      toast("请稍等，正在查询入驻信息");
    }
  } else {
    if (clubApply.value) {
      let data = {};
      // 假设 clubApply 返回结构包含 audit_status 和 reject_reason
      // audit_status: pending, pass, reject (字符串)
      // 如果没有 audit_status 或为空，则视为未申请
      const status = clubApply.value.info?.audit_status;
      const isApplied = status === "pending" || status === "pass" || status === "reject";

      if (status === "pending") {
        data = {
          status: 0,
          mainTitle: "您的入驻申请已提交",
          type: "back",
          subText: "返回上一页",
          params: clubApply.value.info,
        };
      } else if (status === "reject") {
        data = {
          status: 2,
          mainTitle: "您的入驻申请已被拒绝",
          subTitle: clubApply.value.info?.audit_remark,
          type: "back",
          url: "/pages/mine/certification/club",
          mainText: "重新认证",
          subText: "返回上一页",
          params: clubApply.value.info,
        };
      } else if (status === "pass") {
        data = {
          status: 1,
          mainTitle: "恭喜您，已成功入驻本平台",
          type: "back",
          subText: "返回上一页",
        };
      }

      // 如果已申请且不是重新提交(reject状态下通常会进result页展示拒绝原因，点击重新认证才回表单页)，
      // 但这里逻辑是：如果是reject，也跳result页展示结果，result页有按钮可以跳回club页重新申请。
      // 注意：club.vue 本身也处理了 reject 状态的回显。
      // 参考 player 逻辑：is_applied 为 true 时跳 result，否则跳 player。
      // 对于 club，只要有 audit_status 且不是 null/undefined 就算 applied？
      // 或者直接根据 isApplied 判断跳转。

      // 如果是 pass，直接进 result 展示成功。
      // 如果是 pending，直接进 result 展示审核中。
      // 如果是 reject，直接进 result 展示失败。
      // 如果未申请，进 club 填写表单。

      uni.navigateTo({
        url: isApplied ? "/pages/mine/certification/result" : "/pages/mine/certification/club",
        params: {
          details: isApplied ? data : null,
        },
      });
    } else {
      // 如果接口还没返回或者出错，默认直接进 club 页，或者提示等待
      // 为了用户体验，如果数据为空可能是未申请，直接进
      uni.navigateTo({ url: "/pages/mine/certification/club" });
    }
  }
};
</script>

<style lang="scss" scoped>
.page-container {
  height: 100vh;
}
.-z-1 {
  z-index: -1;
}
.color-blue {
  color: #3c9cff; // Adjust based on background
}
</style>
