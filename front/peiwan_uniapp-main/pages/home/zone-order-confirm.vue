<template>
<view class="h-full bg-fff flex-col">
  <custom-navbar title="订单确认" bg-color="#ffffff"></custom-navbar>

  <scroll-view scroll-y class="flex-1 h-0">
    <view class="w-full p-30 pb-40 box-sizing-border">
      <!-- 玩法信息 -->

      <view class="bg-fff round-30 px-20 py-30 mb-30 flex gap-20"
        style="box-shadow: 0 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
        <view class="relative flex-none round-20 overflow-hidden" style="width: 220rpx; height: 240rpx">
          <image v-if="serviceInfo.image" :src="`${uni.$imageURL}${serviceInfo.image}`" class="w-full h-full block"
            mode="aspectFill"></image>
        </view>

        <view class="flex-1 w-0 flex-col py-4 justify-between box-sizing-border">
          <view class="w-full">
            <text class="text-28 color-333 up-line-1 mb-12 block">{{ serviceInfo.title }}</text>
            <text class="text-24 color-666 up-line-3 block" style="line-height: 40rpx">{{ serviceInfo.description ||
              "暂无描述" }}</text>
          </view>
          <view class="flex items-baseline color-red mt-20">
            <text class="text-36 font-bold">{{ serviceInfo.price }}</text>
            <text class="text-24 font-bold mx-4">钻石</text>
            <text class="text-24 color-999">/ {{ priceUnitLabel }}</text>
          </view>
        </view>
      </view>

      <!-- 已选陪玩 -->

      <view v-if="selectedPlayers.length" class="mb-30">
        <view class="text-28 color-333 font-bold mb-20">陪玩信息（已选 {{ selectedPlayers.length }} 人，至少 {{ minAccompanyCount
        }} 人）
        </view>

        <view v-for="(player, pIndex) in selectedPlayers"
          :key="player.game_card_id || player.accompany_user_id || pIndex"
          class="flex gap-20 px-20 py-30 bg-page round-20" :class="{ 'mt-20': pIndex > 0 }">
          <custom-avatar :src="player.avatar" size="100"></custom-avatar>

          <view class="flex-1 w-0 flex-col justify-center">
            <text class="text-30 color-333 font-bold up-line-1">{{ player.nickname }}</text>
          </view>
        </view>
      </view>

      <view class="mt-20 round-20">
        <view class="flex justify-between items-center py-20">
          <text class="text-32 color-333">服务时长</text>
          <view class="flex justify-end">
            <up-number-box v-model="formData.duration" :min="1" inputWidth="100rpx" buttonSize="72rpx"
              buttonWidth="72rpx" bgColor="#f7f8fa"></up-number-box>
          </view>
        </view>

        <view class="pt-20">
          <text class="text-32 color-333">其他要求</text>

          <view class="mt-20">
            <up-textarea v-model="formData.remark" placeholder="可备注游戏ID等" border="none" :maxlength="200"
              :custom-style="customInputStyle"></up-textarea>
          </view>
        </view>

        <view class="flex justify-between items-center py-20" @click="openCouponPicker">
          <text class="text-32 color-333">优惠券</text>

          <view class="flex items-center gap-10">
            <text class="text-28" :class="selectedCoupon ? 'color-red' : 'color-999'">{{ selectedCoupon || "请选择优惠券"
            }}</text>

            <text v-if="selectedCoupon" class="text-28 color-red font-bold">

              -{{ selectedCouponAmount }}

              <template>钻石</template>
            </text>

            <up-icon name="arrow-right" color="#999" size="32rpx"></up-icon>
          </view>
        </view>

        <view class="flex justify-between items-center py-20">
          <text class="text-32 color-333">合计</text>

          <text class="text-32 color-red">

            {{ totalPrice.toFixed(2) }}

            <template>钻石</template>
          </text>
        </view>
      </view>
    </view>

    <view class="text-32 color-333 py-20 px-30 bg-page box-sizing-border">支付方式</view>

    <view class="w-full px-30 pt-40 pb-100 box-sizing-border">
      <view class="flex-col gap-20">
        <view v-for="item in paymentMethods" :key="item.value" class="flex items-center justify-between py-20"
          @click="formData.paymentMethod = item.value">
          <view class="flex items-center gap-20">
            <image :src="item.icon" mode="widthFix" class="size-48"></image>

            <view class="flex-col gap-10">
              <text class="text-30 color-333">{{ item.label }}</text>

              <text class="text-24 color-999 mt-4" v-if="item.value === 'balance'">钻石: {{
                userinfo.money }}</text>
            </view>
          </view>

          <image v-if="formData.paymentMethod === item.value"
            :src="`${uni.$imageURL}/app-static/common/check_active.png`" mode="widthFix" class="size-48"></image>

          <image v-else :src="`${uni.$imageURL}/app-static/common/check.png`" mode="widthFix" class="size-48"></image>
        </view>
      </view>
    </view>
  </scroll-view>

  <view class="bg-fff" style="border-radius: 40rpx 40rpx 0 0; box-shadow: 0rpx 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
    <view class="px-76 py-40">
      <custom-button text="提交订单" @click="handleSubmit" :loading="isSubmitting" />
    </view>

    <up-safe-bottom />
  </view>
  <view>
    <up-popup :show="showCouponPicker" @close="showCouponPicker = false" mode="bottom" round="40rpx">
      <view class="bg-fff relative" style="min-height: 500rpx; max-height: 80vh; border-radius: 40rpx 40rpx 0 0">
        <view class="flex items-center justify-center py-30 border-bottom relative w-full">
          <text class="text-32 color-333 font-bold">选择优惠券</text>

          <view class="absolute" style="right: 30rpx" @click="showCouponPicker = false">
            <up-icon name="close" size="36rpx" color="#999"></up-icon>
          </view>
        </view>

        <scroll-view scroll-y style="height: 600rpx" class="bg-page p-30 box-sizing-border">
          <view v-if="couponList.length === 0" class="flex-col items-center justify-center pt-100">
            <up-empty mode="coupon" text="暂无可用优惠券"></up-empty>
          </view>

          <view v-for="(item, index) in couponList" :key="index"
            class="flex bg-fff round-10 overflow-hidden shadow relative mb-20" style="height: 240rpx" :style="{
              width: '100%',

              backgroundImage: `url(${uni.$imageURL}/app-static/mine/coupon_w.png)`,

              backgroundSize: '100% 100%',

              backgroundRepeat: 'no-repeat',
            }" @click="selectCoupon(item)">
            <view class="h-full flex-col items-center justify-center relative" style="width: 240rpx">
              <view class="flex items-end mb-10 z-10">
                <text class="text-60 font-bold color-fff up-line-1">{{ parseFloat(item.deduct_amount) }}</text>

                <text class="text-28 color-fff mb-10 ml-4">钻石</text>
              </view>

              <view class="w-full absolute bottom-0 left-0 flex items-center justify-center" style="height: 60rpx">
                <text class="text-24 color-fff">{{ item.type === "no_threshold" ? "无门槛" :
                  `满${parseFloat(item.condition_amount)}可用` }}</text>
              </view>
            </view>

            <view class="flex-1 p-20 flex-col justify-between relative">
              <view class="text-30 color-333 font-bold mb-10">{{ item.coupon_name }}</view>

              <view class="flex items-end justify-between">
                <text class="text-22 color-999">有效期：{{ item.expire_time === 0 ? "永久有效" : time_format(item.expire_time
                  *
                  1000, "yyyy-mm-dd") }}</text>

                <up-icon v-if="selectedCouponId === item.id" name="checkbox-mark" color="#C3041C" size="40"></up-icon>
              </view>
            </view>
          </view>
        </scroll-view>
      </view>
    </up-popup>
    <custom-realname-modal v-model:show="realnameTipsShow" />

    <custom-password-modal v-model:show="showPasswordModal" :amount="totalPrice.toFixed(2)"
      @success="onPasswordVerified" />

    <custom-teen-mode-modal v-model:show="teenModeTipsShow" />
  </view>
</view>
</template>

<script setup>
import { ref, reactive, computed } from "vue";

import { onLoad } from "@dcloudio/uni-app";

import { toast } from "@/utils/common";
import { markWithholdSettledAndClearSession, settleWithholdAfterPay } from "@/utils/withholdSettle";

import { useUserStore } from "@/store/user";

import { payment } from "@/utils/payment";

import { time_format } from "@/utils/mixins";

import { useVersionStore } from "@/store/version";

import storage from "@/utils/storage";
import { buildPaymentMethods, getDefaultPaymentMethod } from "@/utils/paymentOptions";

const versionStore = useVersionStore();

const getState = computed(() => versionStore.getState);

const userStore = useUserStore();

const userinfo = computed(() => userStore.userinfo);

const withholdId = ref("");

const minAccompanyCount = ref(1);

const selectedPlayers = ref([]);

const serviceInfo = ref({
  id: "",

  title: "",

  description: "",

  image: "",

  price: 0,

  price_unit: "hour",

  gender_requirement: "none",
});

const formData = reactive({
  duration: 1,

  remark: "",

  paymentMethod: "balance",
});

const priceUnitLabel = computed(() => (serviceInfo.value.price_unit === "hour" ? "小时" : "局"));

const zoneLineTotal = computed(() => {
  const price = parseFloat(serviceInfo.value.price) || 0;
  return (price * (formData.duration || 1)).toFixed(2);
});

const parseRouteJson = (val, fallback = null) => {
  if (val == null || val === "") return fallback;

  if (Array.isArray(val)) return val;

  try {
    return JSON.parse(decodeURIComponent(val));
  } catch {
    try {
      return JSON.parse(val);
    } catch {
      return fallback;
    }
  }
};

const isSubmitting = ref(false);

const showPasswordModal = ref(false);

const teenModeTipsShow = ref(false);

const isTeenModeEnabled = () => !!storage.get("teen_mode_enabled", 0);

const showCouponPicker = ref(false);

const selectedCoupon = ref("");

const selectedCouponId = ref(0);

const selectedCouponAmount = ref(0);

const couponList = ref([]);

const openCouponPicker = async () => {
  try {
    const res = await uni.$api.getAvailableCoupons({ order_amount: totalPrice.value });

    if (res.code === 1) {
      couponList.value = res.data.list || [];

      showCouponPicker.value = true;
    }
  } catch (e) {
    console.error(e);

    toast("获取优惠券失败");
  }
};

const selectCoupon = (item) => {
  selectedCouponId.value = item.id;

  selectedCoupon.value = item.coupon_name;

  selectedCouponAmount.value = parseFloat(item.deduct_amount || 0);

  showCouponPicker.value = false;
};

const paymentMethods = computed(() =>
  buildPaymentMethods(uni.$imageURL, getState.value),
);

const syncPaymentMethod = () => {
  const methods = paymentMethods.value;
  const values = methods.map((m) => m.value);
  if (!values.includes(formData.paymentMethod)) {
    formData.paymentMethod = getDefaultPaymentMethod(getState.value);
  }
};

const customInputStyle = {
  backgroundColor: "#F7F8FA",

  borderRadius: "16rpx",

  padding: "20rpx 30rpx",

  minHeight: "120rpx",

  border: "none",
};

const discountAmount = computed(() => selectedCouponAmount.value);

/** 按玩法单价 × 服务时长计费（与陪玩个人定价无关） */
const goodsAmount = computed(() => {
  return (parseFloat(serviceInfo.value.price) || 0) * (formData.duration || 1);
});

const totalPrice = computed(() => {
  const total = goodsAmount.value - discountAmount.value;

  return total <= 0 ? 1 : total;
});

const handleSubmit = async () => {
  if (!withholdId.value) return toast("扣单信息异常，请返回重新选陪玩");

  if (selectedPlayers.value.length < minAccompanyCount.value) {
    return toast(`至少选择 ${minAccompanyCount.value} 位陪玩（当前已选 ${selectedPlayers.value.length} 人）`);
  }

  await userStore.getUser(true);

  if (isTeenModeEnabled()) {
    teenModeTipsShow.value = true;

    return;
  }

  if (is_realname.value !== 1) {
    realnameTipsShow.value = true;

    return;
  }

  if (!formData.paymentMethod) {
    toast("请选择支付方式");

    return;
  }

  if (formData.paymentMethod === "balance") {
    const balance = parseFloat(userinfo.value?.money || 0);

    if (balance < parseFloat(totalPrice.value)) {
      toast(getState.value ? "钻石不足，请充值或选择其他支付方式" : "余额不足，请充值或选择其他支付方式");

      return;
    }

    showPasswordModal.value = true;

    return;
  }

  executeSubmit();
};

const onPasswordVerified = (password) => {
  executeSubmit(password);
};

const executeSubmit = async (password = "") => {
  isSubmitting.value = true;

  try {
    const responseIds = selectedPlayers.value.map((p) => p.response_id).filter((id) => id != null && id !== "");

    if (!responseIds.length) {
      toast("扣单响应信息异常，请返回重新选择陪玩");

      isSubmitting.value = false;

      return;
    }

    const orderRes = await uni.$api.createGameZoneOrder({
      withhold_id: withholdId.value,

      response_ids: responseIds,

      coupon_id: selectedCouponId.value || 0,

      remark: formData.remark,

      duration: formData.duration,
    });

    if (orderRes.code !== 1) {
      toast(orderRes.msg || "下单失败");

      isSubmitting.value = false;

      return;
    }

    const orderId = orderRes.data.order_id;

    const payParams = {
      order_id: orderId,

      pay_type: formData.paymentMethod,
    };

    if (password) payParams.password = password;

    const payRes = await uni.$api.payGameZoneOrder(payParams);

    await settleWithholdAfterPay(withholdId.value);
    markWithholdSettledAndClearSession();
    withholdId.value = "";

    if (formData.paymentMethod === "balance") {
      uni.reLaunch({
        url: `/pages/team/pay-result?status=success&amount=${totalPrice.value}`,
      });
    } else {
      await payment(payRes.data);

      uni.redirectTo({
        url: "/pages/team/pay-result",

        params: { status: "success", amount: totalPrice.value },
      });
    }
  } catch (error) {
    uni.redirectTo({
      url: "/pages/team/pay-result",

      params: { status: "failed", amount: totalPrice.value },
    });
  } finally {
    isSubmitting.value = false;
  }
};

onLoad((options) => {
  formData.paymentMethod = getDefaultPaymentMethod(getState.value);
  syncPaymentMethod();

  withholdId.value = options.withhold_id ? String(options.withhold_id) : "";

  const players = parseRouteJson(options.players, []);

  if (Array.isArray(players) && players.length) {
    selectedPlayers.value = players;
  }

  if (options.zone_id) serviceInfo.value.id = options.zone_id;

  if (options.title) serviceInfo.value.title = decodeURIComponent(options.title);

  if (options.description) serviceInfo.value.description = decodeURIComponent(options.description);

  if (options.image) serviceInfo.value.image = decodeURIComponent(options.image);

  if (options.price) serviceInfo.value.price = parseFloat(options.price);

  if (options.price_unit) serviceInfo.value.price_unit = decodeURIComponent(options.price_unit);

  if (options.gender_requirement) serviceInfo.value.gender_requirement = decodeURIComponent(options.gender_requirement);

  if (options.duration) formData.duration = parseInt(options.duration, 10) || 1;

  if (options.remark) formData.remark = decodeURIComponent(options.remark);

  const minRaw = options.required_accompany_count ?? options.accompany_count;
  if (minRaw != null && minRaw !== "") {
    const n = parseInt(minRaw, 10);
    if (Number.isFinite(n) && n > 0) minAccompanyCount.value = n;
  }
});

const is_realname = computed(() => userStore.userinfo?.is_realname);

const realnameTipsShow = ref(false);
</script>
