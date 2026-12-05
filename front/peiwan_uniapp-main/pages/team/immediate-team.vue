<template>
<view class="h-full bg-fff flex-col">
  <custom-navbar :title="type === 'now' ? '立即组队' : '预约下单'" bg-color="#ffffff"></custom-navbar>
  <scroll-view scroll-y class="flex-1 h-0">
    <view class="w-full px-30 box-sizing-border">
      <!-- 已选陪玩（多人组队） -->
      <view v-if="selectedPlayers.length" class="pt-30 pb-10">
        <view class="text-28 color-333 font-bold mb-20">陪玩信息（{{ selectedPlayers.length }}人）</view>
        <view v-for="(player, pIndex) in selectedPlayers" :key="player.game_card_id"
          class="flex gap-20 px-20 py-30 bg-page round-20" :class="{ 'mt-20': pIndex > 0 }">
          <custom-avatar :src="player.avatar" size="100"></custom-avatar>
          <view class="flex-1 w-0 flex-col justify-between">
            <view class="flex items-center justify-between gap-20">
              <text class="text-30 color-333 font-bold flex-1 up-line-1">{{ player.nickname }}</text>
              <text class="text-28 color-333 font-bold">{{ player.game_card_price }}*{{ ruleForm.duration }}{{
                priceUnitLabel }}</text>
            </view>
            <view class="flex items-center justify-between gap-20 mt-16">
              <text class="text-28 color-999">{{ ruleForm.gameName }}</text>
              <text class="text-28 font-bold color-red">
                {{ playerLineTotal(player) }} 钻石
              </text>
            </view>
          </view>
        </view>
      </view>

      <up-form :model="ruleForm" :rules="rules" label-width="150rpx" ref="formRef" error-type="none">
        <up-form-item label="游戏类型">
          <view class="px-30 py-24 round-12 bg-page w-full flex items-center justify-between">
            <text class="text-28" :style="{ color: ruleForm.gameName ? '#333' : '#c0c4cc' }">{{ ruleForm.gameName ||
              "请选择游戏类型"
            }}</text>
          </view>
        </up-form-item>

        <up-form-item :label="selectedPlayers.length > 1 ? '单价合计' : '服务单价'">
          <view class="px-30 py-24 round-12 bg-page w-full flex items-center">
            <text class="text-28 color-red font-bold">{{ totalUnitPrice }}</text>
            <text class="text-28 color-red font-bold mx-4">钻石</text>
            <text class="text-28 color-333">/ {{ priceUnitLabel }}</text>
          </view>
        </up-form-item>
        <up-form-item label="预约时间" v-if="type === 'reserve'">
          <view class="px-30 py-24 round-12 bg-page w-full flex items-center justify-between" @click="openTimePicker">
            <text class="text-28" :style="{ color: ruleForm.appointment_time ? '#333' : '#c0c4cc' }">{{
              ruleForm.appointment_time_text || "请选择预约时间" }}</text>
            <view class="flex items-center">
              <up-icon name="arrow-right" color="#999" size="32rpx"></up-icon>
            </view>
          </view>
        </up-form-item>
        <up-form-item prop="duration" label="服务时长">
          <view class="flex justify-end w-full">
            <up-number-box v-model="ruleForm.duration" :min="1" inputWidth="100rpx" buttonSize="72rpx"
              buttonWidth="72rpx" bgColor="#f7f8fa"></up-number-box>
          </view>
        </up-form-item>

        <up-form-item label="优惠券">
          <view class="px-30 py-24 round-12 bg-page w-full flex items-center justify-between" @click="openCouponPicker">
            <text class="text-28" :style="{ color: ruleForm.couponId ? '#333' : '#c0c4cc' }">{{ ruleForm.couponName ||
              "请选择优惠券" }}</text>
            <view class="flex items-center">
              <text v-if="ruleForm.couponId" class="text-28 color-red font-bold mr-10">
                -{{ ruleForm.couponAmount }} 钻石
              </text>
              <up-icon name="arrow-right" color="#999" size="32rpx"></up-icon>
            </view>
          </view>
        </up-form-item>

        <up-form-item label="组队金额">
          <view class="px-30 py-24 round-12 bg-page w-full flex items-center">
            <text class="text-28 color-red font-bold">{{ teamAmount }}</text>
            <text class="text-28 color-red font-bold mx-4">钻石</text>
          </view>
        </up-form-item>

        <up-form-item prop="remark" label="其他要求" label-position="top">
          <up-textarea v-model="ruleForm.remark" placeholder="如果有其他要求请输入" border="none" :maxlength="200"
            :custom-style="customInputStyle"></up-textarea>
        </up-form-item>
      </up-form>
    </view>
  </scroll-view>
  <view class="bg-fff" style="border-radius: 40rpx 40rpx 0 0; box-shadow: 0rpx 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
    <view class="px-76 py-40">
      <custom-button text="立即下单" @click="handleSubmit" :loading="isSubmitting" />
    </view>
    <up-safe-bottom />
  </view>
  <!-- 优惠券弹窗 -->
  <view>
    <up-popup :show="showTime" @close="showTime = false" mode="bottom" round="40rpx">
      <view class="flex items-center justify-center py-30 border-bottom relative w-full">
        <text class="text-32 color-333 font-bold">选择优惠券</text>
        <view class="absolute" style="right: 30rpx" @click="showTime = false">
          <up-icon name="close" size="36rpx" color="#999"></up-icon>
        </view>
      </view>
      <view class="flex" style="height: 600rpx">
        <!-- Left: Dates -->
        <scroll-view scroll-y class="bg-page" style="width: 200rpx">
          <view v-for="(item, index) in deliveryOptions" :key="index" class="py-30 flex-col items-center justify-center"
            :class="deliveryCurrent === index ? 'bg-fff' : ''" @click="deliveryCurrent = index">
            <text class="text-28" :class="deliveryCurrent === index ? 'color-333 font-bold' : 'color-666'">{{
              item.name.split(" ")[0] }}</text>
            <text class="text-24 mt-4" :class="deliveryCurrent === index ? 'color-333' : 'color-999'">{{
              item.name.split(" ")[1] }}</text>
          </view>
        </scroll-view>

        <!-- Right: Times -->
        <scroll-view scroll-y class="flex-1 bg-fff p-30">
          <view class="text-28 color-333 font-bold mb-20">{{ deliveryOptions[deliveryCurrent]?.name }}</view>
          <view class="grid grid-cols-3 gap-20">
            <view v-for="(t, tIndex) in deliveryOptions[deliveryCurrent]?.times || []" :key="tIndex"
              class="round-8 flex items-center justify-center" :style="{
                width: '140rpx',
                height: '70rpx',
                backgroundColor: t.value === ruleForm.appointment_time ? '#E6F1FF' : '#F7F8FA',
                border: t.value === ruleForm.appointment_time ? '1px solid #3c9cff' : '1px solid transparent',
                opacity: t.disabled ? 0.5 : 1,
              }" @click="!t.disabled && onSelectTime(t)">
              <text class="text-26" :class="t.value === ruleForm.appointment_time ? 'color-primary' : 'color-333'">{{
                t.label }}</text>
            </view>
          </view>
          <view v-if="!deliveryOptions[deliveryCurrent]?.times?.length && deliveryOptions[deliveryCurrent]?.loaded"
            class="py-50 text-center color-999 text-24">暂无可用时间</view>
        </scroll-view>
      </view>
    </up-popup>
    <up-popup :show="showCoupon" @close="showCoupon = false" mode="bottom" round="40rpx">
      <view class="bg-fff relative" style="min-height: 500rpx; max-height: 80vh; border-radius: 40rpx 40rpx 0 0">
        <view class="flex items-center justify-center py-30 border-bottom relative w-full">
          <text class="text-32 color-333 font-bold">选择优惠券</text>
          <view class="absolute" style="right: 30rpx" @click="showCoupon = false">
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
            <!-- Left Side (Background Image Area) -->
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

            <!-- Right Side -->
            <view class="flex-1 p-20 flex-col justify-between relative">
              <view class="text-30 color-333 font-bold mb-10">{{ item.coupon_name }}</view>
              <view class="flex items-end justify-between">
                <text class="text-22 color-999">有效期：{{ item.expire_time === 0 ? "永久有效" : time_format(item.expire_time *
                  1000, "yyyy-mm-dd") }}</text>
                <!-- 选中状态 -->
                <up-icon v-if="ruleForm.couponId === item.id" name="checkbox-mark" color="#C3041C" size="40"></up-icon>
              </view>
            </view>
          </view>
        </scroll-view>
      </view>
    </up-popup>
  </view>
</view>
</template>

<script setup>
import { ref, reactive, watch, computed } from "vue";
import { onLoad, onReady } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { time_format } from "@/utils/mixins";

const selectedPlayers = ref([]);

const parseRouteJson = (val, fallback = null) => {
  if (val == null || val === "") return fallback;
  try {
    return JSON.parse(decodeURIComponent(val));
  } catch {
    return fallback;
  }
};

const totalUnitPrice = computed(() => {
  if (!selectedPlayers.value.length) return parseFloat(ruleForm.value.price || 0) || 0;
  return selectedPlayers.value.reduce((sum, p) => sum + (parseFloat(p.game_card_price) || 0), 0);
});

const priceUnitLabel = computed(() => {
  const unit = selectedPlayers.value[0]?.price_unit || ruleForm.value.priceUnit;
  return unit === "hour" ? "小时" : "局";
});

const playerLineTotal = (player) => {
  const price = parseFloat(player?.game_card_price) || 0;
  return (price * (ruleForm.value.duration || 1)).toFixed(2);
};

const teamAmount = computed(() => {
  const total = totalUnitPrice.value * (ruleForm.value.duration || 1) - (ruleForm.value.couponAmount || 0);
  return Math.max(0, total).toFixed(2);
});

// 表单数据
const ruleForm = ref({
  accompanyId: "",
  gameCardId: "",
  gameCardIds: [],
  gameId: "",
  gameName: "",
  gender: 1,
  playTypeId: "",
  playTypeName: "",
  couponId: "",
  couponName: "",
  couponAmount: 0,
  price: "",
  priceUnit: "hour",
  duration: 1,
  remark: "",
  appointment_time: "",
  appointment_time_text: "",
});

// 表单引用
const formRef = ref(null);

// 提交状态
const isSubmitting = ref(false);

// 表单验证规则
const rules = reactive({
  gameName: [
    {
      required: true,
      message: "请选择游戏类型",
      trigger: ["change", "blur"],
    },
  ],
  appointment_time_text: [
    {
      required: true,
      message: "请选择预约时间",
      trigger: ["change", "blur"],
    },
  ],
});

// 预约时间相关
const showTime = ref(false);
const deliveryCurrent = ref(0);
const deliveryOptions = ref([]);

const openTimePicker = () => {
  if (deliveryOptions.value.length === 0) {
    generateDates();
  }
  showTime.value = true;
  // 如果当前选中的日期没有数据，加载数据
  if (!deliveryOptions.value[deliveryCurrent.value].loaded) {
    fetchTimeList(deliveryCurrent.value);
  }
};

const generateDates = () => {
  const list = [];
  const now = new Date();

  for (let i = 0; i < 3; i++) {
    const date = new Date(now.getTime() + i * 24 * 60 * 60 * 1000);
    const dateStr = time_format(date.getTime(), "yyyy-mm-dd");
    const monthDay = time_format(date.getTime(), "mm-dd");
    const week = i === 0 ? "今天" : i === 1 ? "明天" : "后天";

    list.push({
      name: `${monthDay} ${week}`,
      date: dateStr,
      times: [],
      selectedIndex: -1,
      loaded: false,
    });
  }
  deliveryOptions.value = list;
};

const fetchTimeList = async (index) => {
  const item = deliveryOptions.value[index];
  if (!item) return;

  try {
    uni.showLoading({ title: "加载中" });
    const res = await uni.$api.getAppointmentTimeList({
      accompany_id: ruleForm.value.accompanyId,
      date: item.date,
    });

    if (res.code === 1) {
      item.times = res.data.list.map((t) => ({
        label: t.time_text,
        value: t.time,
        disabled: !t.is_available,
        active: false,
      }));
      item.loaded = true;
    }
  } catch (e) {
    console.error(e);
    toast("获取时间失败");
  } finally {
    uni.hideLoading();
  }
};

const onSelectTime = (t) => {
  if (t.disabled) return;
  const currentOption = deliveryOptions.value[deliveryCurrent.value];
  ruleForm.value.appointment_time = t.value;
  ruleForm.value.appointment_time_text = `${currentOption.date} ${t.label}`;
  showTime.value = false;
};

// 监听日期切换
watch(deliveryCurrent, (newVal) => {
  if (deliveryOptions.value[newVal] && !deliveryOptions.value[newVal].loaded) {
    fetchTimeList(newVal);
  }
});

// 优惠券相关
const showCoupon = ref(false);
const couponList = ref([]);

const openCouponPicker = async () => {
  const amount = totalUnitPrice.value * ruleForm.value.duration;
  try {
    uni.showLoading({ title: "加载中" });
    const res = await uni.$api.getAvailableCoupons({ order_amount: amount });
    uni.hideLoading();
    if (res.code === 1) {
      couponList.value = res.data.list || [];
      showCoupon.value = true;
    }
  } catch (e) {
    uni.hideLoading();
    console.error(e);
    toast("获取优惠券失败");
  }
};

const selectCoupon = (item) => {
  ruleForm.value.couponId = item.id;
  ruleForm.value.couponName = item.coupon_name;
  ruleForm.value.couponAmount = parseFloat(item.deduct_amount || 0);
  showCoupon.value = false;
};

// 提交订单
const handleSubmit = () => {
  formRef.value
    ?.validate()
    .then(async () => {
      isSubmitting.value = true;
      try {
        const gameCardIds = ruleForm.value.gameCardIds?.length > 0 ? ruleForm.value.gameCardIds : ruleForm.value.gameCardId ? [ruleForm.value.gameCardId] : [];

        const payload = {
          game_card_ids: gameCardIds,
          duration: ruleForm.value.duration,
          coupon_id: ruleForm.value.couponId || 0,
          customer_requirement: ruleForm.value.remark,
          appointment_time: ruleForm.value.appointment_time || 0,
        };

        if (type.value === "reserve") {
          payload.appointment_time = ruleForm.value.appointment_time;
        }

        const res = await uni.$api.placeOrder(payload);

        if (res.code === 1) {
          const amount = teamAmount.value;
          uni.redirectTo({
            url: `/pages/team/order-pay`,
            params: {
              orderId: res.data.order_id,
              amount,
            },
          });
        }
      } catch (error) {
        console.error("下单失败:", error);
      } finally {
        isSubmitting.value = false;
      }
    })
    .catch((errors) => {
      // 验证失败，显示第一个错误信息
      if (errors && errors.length > 0) {
        toast(errors[0].message || "请完善表单信息");
      }
    });
};

onReady(() => {
  formRef.value?.setRules(rules);
});

const type = ref("now");
onLoad((options) => {
  if (options.type) type.value = decodeURIComponent(options.type);

  const players = parseRouteJson(options.players, null);
  if (Array.isArray(players) && players.length) {
    selectedPlayers.value = players;
  }

  let gameCardIds = parseRouteJson(options.game_card_ids, []);
  if (!Array.isArray(gameCardIds)) gameCardIds = [];
  if (!gameCardIds.length && options.gameCardId) {
    gameCardIds = [decodeURIComponent(options.gameCardId)];
  }

  ruleForm.value.gameCardIds = gameCardIds;
  ruleForm.value.gameCardId = gameCardIds[0] ? String(gameCardIds[0]) : "";
  ruleForm.value.gameName = decodeURIComponent(options.gameName || selectedPlayers.value[0]?.game_name || "");
  ruleForm.value.priceUnit = decodeURIComponent(options.priceUnit || selectedPlayers.value[0]?.price_unit || "hour");
  ruleForm.value.price = decodeURIComponent(options.price || selectedPlayers.value[0]?.game_card_price || "");
  ruleForm.value.accompanyId = decodeURIComponent(options.accompany_id || selectedPlayers.value[0]?.accompany_user_id || "");
  if (options.duration) {
    const d = Number(decodeURIComponent(options.duration));
    if (Number.isFinite(d) && d > 0) ruleForm.value.duration = d;
  }
});
</script>

<style lang="scss" scoped>
.h-full {
  height: 100%;
}

.shadow-sm {
  box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.05);
}

.z-10 {
  z-index: 10;
}

.line-height-1 {
  line-height: 1;
}
</style>
