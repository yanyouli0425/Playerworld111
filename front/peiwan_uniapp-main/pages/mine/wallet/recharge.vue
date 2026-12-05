<template>
<view class="h-full bg-fff flex-col relative">
  <custom-navbar title="充值" bg-color="transparent" />

  <image :src="`${uni.$imageURL}/app-static/mine/bg_recharge.png`" class="w-full absolute top-0 left-0"
    mode="widthFix" />

  <view class="relative z-4 flex-1 overflow-y-auto">
    <view class="px-30 mt-30">
      <view class="bg-fff p-30" style="border-radius: 30rpx">
        <view class="text-32 font-bold color-333 mb-30">请选择充值金额</view>

        <view class="grid grid-cols-3 gap-20">
          <view v-for="(item, index) in packageList" :key="index"
            class="flex-col items-center justify-center py-20 border relative transition-all" :class="selectedId === item.id
              ? 'border-primary bg-primary-light'
              : 'border-eee'
              " style="
                border-radius: 20rpx;
                border-width: 2rpx;
                border-style: solid;
              " @click="selectPackage(item)">
            <view class="flex-row items-baseline">
              <text class="text-40 font-bold" :class="selectedId === item.id ? 'color-blue' : 'color-333'">{{
                item.diamond_amount }}</text>

              <text class="text-24 ml-4" :class="selectedId === item.id ? 'color-blue' : 'color-333'">钻石</text>
            </view>

            <text class="text-26 mt-10" :class="selectedId === item.id ? 'color-blue' : 'color-999'">{{
              displayPrice(item) }}</text>

            <view v-if="item.bonus_diamond > 0"
              class="absolute top-0 right-0 bg-blue px-10 py-4 flex-row items-center justify-center"
              style="border-radius: 0 18rpx 0 18rpx">
              <text class="text-20 color-fff">赠{{ item.bonus_diamond }}</text>
            </view>
          </view>
        </view>
      </view>
    </view>

    <view class="px-30 mt-30" v-if="!isAppIos">
      <view class="bg-fff px-30 pt-40 pb-10" style="border-radius: 30rpx">
        <view class="text-32 font-bold color-333 mb-40">选择支付方式</view>

        <view class="flex-row items-center py-30 border-b" v-for="(item, index) in payTypes" :key="item.value"
          @click="payType = item.value" :style="index === payTypes.length - 1 ? 'border: none' : ''">
          <view class="flex-row items-center flex-1 w-0">
            <image :src="item.icon" class="size-60 mr-20 shrink-0" mode="aspectFit" />

            <view class="flex-1 min-w-0">
              <text class="text-30 color-333">{{ item.name }}</text>
            </view>
          </view>

          <image :src="`${uni.$imageURL}/app-static/common/check_active.png`" v-if="payType === item.value"
            class="size-40 shrink-0" mode="scaleToFill" />

          <image :src="`${uni.$imageURL}/app-static/common/check.png`" v-else class="size-40 shrink-0"
            mode="scaleToFill" />
        </view>
      </view>
    </view>

    <view class="px-30 mt-30" v-else>
      <view class="bg-fff px-30 py-30" style="border-radius: 30rpx">
        <text class="text-26 color-999 leading-relaxed">钻石为应用内的虚拟道具，仅用于本 App
          内消费。购买将通过 App Store 完成，实际扣款金额以 App Store 结算页显示为准。虚拟道具一经购买不支持退款。</text>
      </view>
    </view>
  </view>

  <view class="px-76 py-40 bg-fff" style="
        border-radius: 40rpx 40rpx 0 0;
        box-shadow: 0rpx 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06);
      ">
    <view class="flex items-center justify-center mb-30" @click="toggleAgree">
      <view class="mr-10">
        <up-icon :name="isAgree ? 'checkmark-circle-fill' : 'checkmark-circle'" :color="isAgree ? '#59A3FF' : '#eee'"
          size="40rpx" />
      </view>

      <text class="text-28 color-333">请阅读并同意</text>

      <text class="text-28 color-blue" @click.stop="goProtocol(8)">《充值协议》</text>
    </view>

    <custom-button text="立即充值" color="#3c9cff" font-color="#fff" circle height="88rpx" :loading="loading"
      @click="handleRecharge" />

    <up-safe-bottom />
  </view>

  <custom-realname-modal v-model:show="realnameTipsShow" />

  <custom-teen-mode-modal v-model:show="teenModeTipsShow" />
</view>
</template>

<script setup>
import { ref, computed } from "vue";

import { onLoad } from "@dcloudio/uni-app";

import { toast } from "@/utils/common";

import { useUserStore } from "@/store/user";

import { payment } from "@/utils/payment";

import {
  Iap,
  getAppleProductIdFromPackage,
  iapPayLog,
  isApplePaymentUserCancelled,
} from "@/utils/iap.js";

import storage from "@/utils/storage";

const userStore = useUserStore();

const is_realname = computed(() => userStore.userinfo?.is_realname);

const realnameTipsShow = ref(false);

const teenModeTipsShow = ref(false);

const isTeenModeEnabled = () => !!storage.get("teen_mode_enabled", 0);

const packageList = ref([]);

const selectedId = ref(null);

const payType = ref("wechat");

const loading = ref(false);

const isAppIos = ref(false);

const isAppAndroid = ref(false);

let iapInstance = null;

const iapReady = ref(false);

/** App Store 本地化价格：productId -> 已格式化价格字符串（含币种符号） */
const applePriceMap = ref({});

const wechatItem = () => ({
  name: "微信支付",

  value: "wechat",

  icon: `${uni.$imageURL}/app-static/common/wechat.png`,
});

const alipayItem = () => ({
  name: "支付宝支付",

  value: "alipay",

  icon: `${uni.$imageURL}/app-static/common/alipay.png`,
});

/** iOS：走苹果内购（不展示支付方式选择器，避免被误认为 Apple Pay）；Android：微信 + 支付宝原生 */

const payTypes = computed(() => {
  if (isAppAndroid.value) {
    return [wechatItem(), alipayItem()];
  }

  return [];
});

/** iOS 优先展示 App Store 本地化价格，否则回退后台 ¥ 金额 */
const displayPrice = (item) => {
  if (isAppIos.value) {
    const price = applePriceMap.value[item.apple_product_id];
    if (price) return price;
  }

  return `¥${item.pay_amount}`;
};

onLoad(() => {
  // #ifdef APP-PLUS || H5

  const p = String(uni.getSystemInfoSync().platform || "").toLowerCase();

  isAppIos.value = p === "ios";

  isAppAndroid.value = p === "android";

  // #endif

  payType.value = isAppIos.value ? "apple" : "wechat";

  getPackages();
});

const collectAppleProductIds = (list) => {
  const set = new Set();

  (list || []).forEach((item) => {
    const id = getAppleProductIdFromPackage(item);

    if (id) set.add(String(id));
  });

  return [...set];
};

/** 从 requestProduct 返回体提取本地化价格，写入 applePriceMap */
const applyApplePrices = (products) => {
  const list = Array.isArray(products) ? products : products ? [products] : [];

  const map = {};

  list.forEach((p) => {
    if (!p) return;

    const id = String(p.productid || p.productId || p.product_id || "").trim();

    if (!id) return;

    const price =
      (typeof p.price === "string" && p.price) ||
      (typeof p.localizedPrice === "string" && p.localizedPrice) ||
      "";

    if (price && price.trim()) map[id] = price.trim();
  });

  applePriceMap.value = map;
};

const initAppleIapOnPage = async (list) => {
  const productIds = collectAppleProductIds(list);

  if (!productIds.length) return;

  try {
    iapInstance = new Iap({ products: productIds });

    await iapInstance.init();

    const products = await iapInstance.getProduct(productIds);

    applyApplePrices(products);

    iapReady.value = true;

    iapPayLog("recharge.preload.ok", { productIds, prices: applePriceMap.value });
  } catch (e) {
    console.warn("[recharge] iap preload (StoreKit1)", e);

    iapReady.value = false;
  }
};

const getPackages = async () => {
  try {
    const res = await uni.$api.getDiamondPackageList();

    packageList.value = (res.data.list || []).map((item) => ({
      ...item,
      apple_product_id: getAppleProductIdFromPackage(item),
    }));

    if (packageList.value.length > 0) {
      selectedId.value = packageList.value[0].id;
    }

    const appleIds = collectAppleProductIds(packageList.value);

    console.log("[recharge] packages loaded", {
      count: packageList.value.length,

      appleIds,

      sample: packageList.value[0],
    });

    if (isAppIos.value) {
      await initAppleIapOnPage(packageList.value);
    }
  } catch (e) {
    console.error(e);
  }
};

const isAgree = ref(false);

const toggleAgree = () => {
  isAgree.value = !isAgree.value;
};

const goProtocol = (type) => {
  uni.navigateTo({ url: "/pages/login/protocol", params: { type } });
};

const selectPackage = (item) => {
  selectedId.value = item.id;
};

const handleRecharge = async () => {
  await userStore.getUser(true);

  if (isTeenModeEnabled()) {
    teenModeTipsShow.value = true;

    return;
  }

  if (is_realname.value !== 1) {
    realnameTipsShow.value = true;

    return;
  }

  if (!isAgree.value) {
    toast("请先阅读并同意充值协议");

    return;
  }

  if (!selectedId.value) return toast("请选择充值套餐");

  if (loading.value) return;

  loading.value = true;

  try {
    console.log("[recharge] start", {
      packageId: selectedId.value,
      payType: payType.value,
    });

    let res;
    const selectedPackage = packageList.value.find(
      (item) => item.id === selectedId.value
    );
    const appleProductId = isAppIos.value
      ? getAppleProductIdFromPackage(selectedPackage)
      : "";

    if (isAppIos.value && !appleProductId) {
      throw new Error("当前充值套餐暂不可用，请联系客服");
    }

    try {
      const orderParams = {
        recharge_type: "diamond",

        package_id: selectedId.value,

        pay_type: payType.value,
      };

      if (appleProductId) {
        orderParams.apple_product_id = appleProductId;
        orderParams.productid = appleProductId;
      }

      res = await uni.$api.rechargeDiamond(orderParams);

      console.log("[recharge] createOrder.ok", res?.data);
    } catch (orderErr) {
      console.error("[recharge] createOrder.fail", orderErr);

      throw orderErr;
    }

    const payAmount = res.data.pay_amount || res.data.amount;

    try {
      console.log("[recharge] payment.begin", {
        pay_type: res.data?.pay_type,

        order_no: res.data?.order_no,

        order_id: res.data?.order_id,

        apple_product_id: res.data?.apple_product_id || res.data?.productid,
      });

      await payment({
        ...res.data,
        pay_type: res.data?.pay_type || payType.value,
        apple_product_id:
          res.data?.apple_product_id || res.data?.productid || appleProductId,
      });

      console.log("[recharge] payment.ok");
    } catch (payErr) {
      console.error("[recharge] payment.fail", payErr);

      throw payErr;
    }

    uni.redirectTo({
      url: "/pages/mine/vip/result",

      params: {
        status: "success",

        amount: payAmount,

        msg: "充值成功",
      },
    });

    userStore.getUser(true);
  } catch (e) {
    console.error("[recharge] flow.fail", e);

    if (isApplePaymentUserCancelled(e)) {
      return;
    }

    const pkg = packageList.value.find((item) => item.id === selectedId.value);

    const amount = pkg ? pkg.pay_amount : "0.00";

    uni.redirectTo({
      url: "/pages/mine/vip/result",

      params: {
        status: "fail",

        amount: amount,

        msg: e?.message || e?.errMsg || e?.msg || "支付失败",
      },
    });
  } finally {
    loading.value = false;
  }
};
</script>

<style lang="scss" scoped>
.border-primary {
  border-color: #3c9cff !important;
}

.bg-primary-light {
  background-color: rgba(60, 156, 255, 0.05);
}

.border-eee {
  border-color: #eee;
}

.transition-all {
  transition: all 0.3s;
}
</style>
