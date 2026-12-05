<template>
<view class="h-full bg-fff">
  <!-- 顶部背景 -->
  <image src="/static/mine/bg.png" class="absolute top-0 left-0 w-full" mode="widthFix" style="z-index: 0"></image>
  <custom-login-modal />
  <!-- 导航栏 & 内容 (z-index: 1) -->
  <view class="relative z-10 flex-col">
    <!-- 导航栏占位 + 自定义内容 -->
    <up-status-bar></up-status-bar>
    <view class="flex-row items-center px-30 justify-between" style="height: 88rpx">
      <!-- <image :src="`${uni.$imageURL}/app-static/mine/mine_text.png`" mode="widthFix" style="width: 76rpx; max-height: 60rpx" /> -->
      <text class="text-40 color-333" style="font-family: youshebiaoti; letter-spacing: 4rpx">我的</text>
    </view>

    <!-- 用户信息 -->
    <view class="flex-row items-center px-30 mt-20 mb-30">
      <view class="relative round-full flex items-center justify-center overflow-hidden"
        style="border: 4rpx solid #ffffff" @click="toUser">
        <custom-avatar :src="userinfo.avatar" size="120"></custom-avatar>
        <!-- "我的主页" badge -->
        <view class="absolute bottom-0 left-0 w-full flex-row justify-center">
          <view class="bg-black opacity-60 color-fff px-30 py-6" style="font-size: 16rpx; word-break: keep-all">我的主页
          </view>
        </view>
      </view>
      <view class="flex-1 ml-20" @click="toUser">
        <view class="flex-row items-center gap-20 flex-wrap">
          <view class="flex-row items-center flex-wrap gap-10">
            <text class="text-32 font-bold color-333">{{ isLogin ? userinfo?.nickname : "点击登录" }}</text>
            <custom-vip-level-badge v-if="isLogin && vipBadgeVisible" :vip-id="vipBadgeProps.vipId"
              :level-name="vipBadgeProps.levelName" :level-id="vipBadgeProps.levelId" />
          </view>
        </view>
        <view class="flex-row items-center" v-if="isLogin">
          <text class="text-24 color-666 mr-10">ID: {{ userinfo.invite_code || "---" }}</text>
          <image :src="`${uni.$imageURL}/app-static/common/copy_2.png`" mode="widthFix" class="size-40"
            @click.stop="copyId" />
        </view>
        <text class="text-24 color-666" v-else>登录后享受更多权益</text>
      </view>
      <!-- 右上角功能菜单 -->
      <view class="bg-fff opacity-20 round-full p-15 flex-row items-center justify-center" @click="toPromo">
        <image :src="`${uni.$imageURL}/app-static/mine/cord.png`" mode="widthFix" class="size-80" />
      </view>
    </view>

    <!-- VIP 卡片：仅展示当前等级 -->
    <view class="relative z-20 mb-20" v-if="isLogin" @click="toVip">
      <custom-vip-current-card />
    </view>
  </view>

  <!-- 白色圆角内容区 -->
  <view class="relative z-10 bg-fff pt-24 px-30 " style="border-radius: 30rpx 30rpx 0 0;padding-bottom: 200rpx;">
    <!-- 钱包积分 -->
    <view class="flex-row items-center justify-around mb-40 gap-10">
      <view class="flex-1 relative flex-col" @click="toIncome">
        <image src="/static/mine/bg_income.png" class="w-full" mode="widthFix"></image>
        <view class="flex-col items-center absolute w-full" style="bottom: 20rpx">
          <text class="text-24 color-fff mb-10">我的收益</text>
          <text class="text-40 font-bold color-fff">{{ userinfo.income_amount || 0 }}</text>
        </view>
      </view>
      <view class="relative flex-1 flex-col" @click="toWallet">
        <image src="/static/mine/bg_money.png" class="w-full" mode="widthFix"></image>
        <view class="flex-col items-center absolute w-full" style="bottom: 20rpx">
          <text class="text-24 color-fff mb-10">我的钻石</text>
          <text class="text-40 font-bold color-fff">{{ userinfo.money || 0 }}</text>
        </view>
      </view>
      <view class="relative flex-1 flex-col" @click="toScore">
        <image src="/static/mine/bg_score.png" class="w-full" mode="widthFix"></image>
        <view class="flex-col items-center absolute w-full" style="bottom: 20rpx">
          <text class="text-24 color-fff mb-10">我的积分</text>
          <text class="text-40 font-bold color-fff">{{ userinfo.score || 0 }}</text>
        </view>
      </view>
    </view>
    <!-- 陪玩订单 -->
    <view class="mb-30 py-40 px-30 bg-page round-30"
      style="background-image: linear-gradient(180deg, #fff4e7 0%, #ffffff 100%); box-shadow: 0rpx 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)"
      v-if="userinfo.is_accompany == 1">
      <view class="flex-row justify-between items-center pb-30" @click="handleAccompanyOrderClick()">
        <text class="text-28 color-333 font-bold">陪玩订单</text>
        <up-icon name="arrow-right" color="#333" size="32rpx"></up-icon>
      </view>
      <view class="grid grid-cols-4 gap-20 pb-10">
        <!-- 循环渲染订单图标 -->
        <view class="flex-col items-center flex-1 relative" v-for="item in gameOrderMenu" :key="item.name"
          @click="handleAccompanyOrderClick(item)">
          <view class="relative">
            <image :src="item.icon" class="size-52 mb-10" mode="aspectFit"></image>
            <up-badge :value="accompanyBadges[item.value] || 0" absolute :offset="[-10, -10]" type="error"
              v-if="accompanyBadges[item.value] > 0"></up-badge>
          </view>
          <text class="text-24 color-666">{{ item.name }}</text>
        </view>
      </view>
    </view>
    <!-- 全部订单 -->
    <view class="mb-30 py-40 px-30 bg-page round-30"
      style="background-image: linear-gradient(180deg, #e7f2ff 0%, #ffffff 100%); box-shadow: 0rpx 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
      <view class="flex-row justify-between items-center pb-30" @click="handleUserOrderClick()">
        <text class="text-28 color-333 font-bold">全部订单</text>
        <up-icon name="arrow-right" color="#333" size="32rpx"></up-icon>
      </view>
      <view class="grid grid-cols-5 gap-20 pb-10">
        <!-- 循环渲染订单图标 -->
        <view class="flex-col items-center flex-1 relative" v-for="item in orderMenu" :key="item.name"
          @click="handleUserOrderClick(item)">
          <view class="relative">
            <image :src="item.icon" class="size-52 mb-10" mode="aspectFit"></image>
            <up-badge :value="userBadges[item.value] || 0" absolute :offset="[-10, -10]" type="error"
              v-if="userBadges[item.value] > 0"></up-badge>
          </view>
          <text class="text-24 color-666">{{ item.name }}</text>
        </view>
      </view>
    </view>
    <!-- 更多功能 -->
    <view class="mb-30 py-40 bg-fff round-30" style="box-shadow: 0rpx 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
      <view class="flex-row justify-between items-center pb-20 px-30">
        <text class="text-28 color-333 font-bold">更多功能</text>
      </view>
      <view class="grid grid-cols-5 gap-10 px-10">
        <view class="flex-col items-center pt-10" v-for="item in moreMenu" :key="item.name"
          @click="handleMenuClick(item)">
          <image :src="item.icon" class="size-64 mb-10" mode="aspectFit"></image>
          <text class="text-24 color-666">{{ item.name }}</text>
        </view>
      </view>
    </view>
  </view>
  <custom-tabbar current="mine"></custom-tabbar>
</view>
</template>
<script setup>
import { computed, ref } from "vue";
import { useUserStore } from "@/store/user";
import { useLoginStore } from "@/store/login";
import { pageRoutes } from "@/config";
import { getPageStack, toast, copyText } from "@/utils/common.js";
import { onPageShow, onLoad } from "@dcloudio/uni-app";
import { useVersionStore } from "@/store/version";
import { versionName } from "@/config.js";
import { pickVipBadgeProps } from "@/components/custom-vip-level-badge/vipLevelBadge.js";

const versionStore = useVersionStore();
const getState = computed(() => versionStore.getState);
const userStore = useUserStore();
const loginStore = useLoginStore();
const userinfo = computed(() => userStore.userinfo);

const vipinfo = computed(() => userStore.vipinfo || {});
const vipBadgeProps = computed(() => pickVipBadgeProps(vipinfo.value || {}, 'userVip'));
const vipBadgeVisible = computed(() => {
  const { vipId, levelName, levelId } = vipBadgeProps.value;
  return !!levelName && (!!vipId || !!levelId);
});
const isLogin = computed(() => loginStore.isLogin);
const accompanyBadges = ref({});
const userBadges = ref({});
uni.loadFontFace({
  family: "youshebiaoti",
  source: `url("${uni.$imageURL}/static/fonts/ttfs/YouSheBiaoTiHei-2.ttf")`,
  success() {
    console.log("success");
  },
  fail(err) {
    console.log("fail", err);
  },
});
const orderMenu = [
  { name: "待接单", value: "pending", icon: `/static/mine/pending.png` },
  { name: "待服务", value: "accepted", icon: `/static/mine/served_1.png` },
  { name: "服务中", value: "playing,waiting_confirmation", icon: `/static/mine/service_1.png` },
  { name: "已完成", value: "completed", icon: `/static/mine/success_1.png` },
  { name: "投诉/售后", value: "after_sales", icon: `/static/mine/after_sales.png` },
];
const gameOrderMenu = [
  // { name: "待接单", value: "pending", icon: `/static/mine/pending.png` },
  { name: "待服务", value: "accepted", icon: `/static/mine/served_2.png` },
  { name: "服务中", value: "playing", icon: `/static/mine/service_2.png` },
  { name: "待确认", value: "waiting_confirmation", icon: `/static/mine/daiqueren.png` },
  { name: "已完成", value: "completed", icon: `/static/mine/success_2.png` },
];

const getRealnamePath = () => {
  try {
    const p = uni.getSystemInfoSync().platform;
    if (p === "ios") return "/pages/mine/certification/realname-h5";
  } catch (e) { }
  return "/pages/mine/certification/realname";
};

const moreMenu = computed(() => {
  const allMenu = [
    { name: "优惠券", value: "coupon", icon: `/static/mine/coupon.png`, path: "/pages/mine/common/coupon" },
    { name: "我的邀请", value: "invitat", icon: `/static/mine/invitat.png`, path: "/pages/mine/common/invite" },
    { name: "申请入驻", value: "settle", icon: `/static/mine/settle.png`, path: "/pages/mine/common/settle" },
    { name: "技能认证", value: "skill", icon: `/static/mine/skill.png`, path: "/pages/team/game-category?isAuth=1" },
    { name: "联系客服", value: "custom", icon: `/static/mine/custom.png`, path: "/pages/message/privateChat?to=platform&type=cs" },
    { name: "游戏名片", value: "calling", icon: `/static/mine/calling.png`, path: "/pages/mine/certification/game-card" },
    { name: "陪玩手册", value: "manual", icon: `/static/mine/manual.png`, path: "/pages/mine/common/manual" },
    { name: "积分商城", value: "shop", icon: `/static/mine/shop.png`, path: "/pages/shop/index" },
    { name: "实名认证", value: "certification", icon: `/static/mine/certification.png`, path: getRealnamePath() },
    { name: "保证金", value: "guarantee", show: getState.value, icon: `/static/mine/guarantee.png`, path: "/pages/mine/guarantee/index" },
    { name: "加入俱乐部", value: "club", icon: `/static/mine/club.png`, path: "/pages/mine/club/apply" },
    { name: "系统设置", value: "setting", icon: `/static/mine/setting.png`, path: "/pages/mine/setting" },
  ];

  if (userinfo.value.is_accompany == 1) {
    return allMenu.filter((item) => item.show !== false);
  } else {
    // 非陪玩展示：优惠券、我的邀请、申请入驻、联系客服、积分商城、实名认证、系统设置
    const showValues = ["coupon", "invitat", "settle", "custom", "shop", "certification", "setting"];
    return allMenu.filter((item) => showValues.includes(item.value) && item.show !== false);
  }
});

const getBadges = async () => {
  if (!isLogin.value) return;
  try {
    // 获取用户订单角标
    const userRes = await uni.$api.getUserOrderBadgeCounts();
    if (userRes.code === 1) {
      userBadges.value = userRes.data;
    }

    // 如果是陪玩，获取陪玩订单角标
    if (userinfo.value.is_accompany == 1) {
      const accompanyRes = await uni.$api.getAccompanyOrderBadgeCounts();
      if (accompanyRes.code === 1) {
        accompanyBadges.value = accompanyRes.data;
      }
    }
  } catch (e) {
    console.error(e);
  }
};
onLoad(() => {
  try {
    uni.loadFontFace({
      family: "youshebiaoti",
      source: `url("${uni.$imageURL}/static/fonts/ttfs/YouSheBiaoTiHei-2.ttf")`,
      success() {
        console.log("success");
      },
      fail(err) {
        console.log("fail", err);
      },
    });
  } catch (e) {
    console.log("getUserVip", e);
  }
});
onPageShow(() => {
  uni.hideTabBar();
  if (isLogin.value) {
    userStore.getUser(true);
    userStore.getUserVip(true);
    getBadges();
  }
});

const toUser = () => {
  if (!isLogin.value) {
    const currentRoute = getPageStack();
    uni.navigateTo({
      url: pageRoutes.login,
      params: { redirect: currentRoute ? "/" + currentRoute : "" },
    });
  } else {
    uni.navigateTo({ url: "/pages/mine/user/user-home" });
  }
};
const onlineChange = () => {
  if (userinfo.value?.accompany?.online_state == "online") {
    uni.$api.setOnlineStatus({ status: "offline" }).then((res) => {
      if (res.code === 1) {
        userStore.getUser(true);
        toast("下线成功");
      }
    });
  } else {
    uni.$api.setOnlineStatus({ status: "online" }).then((res) => {
      if (res.code === 1) {
        userStore.getUser(true);
        toast("上线成功");
      }
    });
  }
};
const toPromo = () => {
  uni.navigateTo({ url: "/pages/mine/common/promo" });
};

const toVip = () => {
  uni.navigateTo({ url: "/pages/mine/vip/index" });
};

const copyId = () => {
  if (userinfo.value.invite_code) {
    copyText(userinfo.value.invite_code);
  }
};
const handleAccompanyOrderClick = (item) => {
  uni.navigateTo({ url: "/pages/order/accompany/list", params: item ? { order_status: item.value } : {} });
};
const handleUserOrderClick = (item) => {
  uni.navigateTo({ url: "/pages/order/user/list", params: item ? { order_status: item.value } : {} });
};
const handleMenuClick = (item) => {
  if (item.value === "certification" && userinfo.value.is_realname === 1) {
    uni.navigateTo({
      url: "/pages/mine/certification/result",
      params: {
        details: {
          status: 1,
          mainTitle: "实名认证已通过",
          type: "back",
          subText: "返回上一页",
          params: { isAuth: 1 },
        },
      },
    });
  } else {
    uni.navigateTo({ url: item.path });
  }
};
const toIncome = () => {
  uni.navigateTo({ url: "/pages/mine/wallet/income" });
};
const toWallet = () => {
  uni.navigateTo({ url: "/pages/mine/wallet/index" });
};
const toScore = () => {
  uni.navigateTo({ url: "/pages/mine/wallet/score-log" });
};
</script>
