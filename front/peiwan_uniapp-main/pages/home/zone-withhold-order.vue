<template>
<view class="h-full bg-fff flex-col">
  <custom-navbar title="玩法下单" bg-color="#ffffff"></custom-navbar>
  <view class="flex-none px-30 bg-fff" :class="{ 'pb-30': formCollapsed }">
    <view v-if="isOrderCreated && formCollapsed" class="px-30 py-24 round-16 bg-page flex items-center justify-between"
      @click="formCollapsed = false">
      <text class="text-26 color-333 flex-1 w-0 up-line-1">{{ formSummaryText }}</text>
      <view class="flex items-center flex-none ml-16">
        <text class="text-24 color-blue mr-8">展开</text>
        <up-icon name="arrow-down" color="#3c9cff" size="28rpx"></up-icon>
      </view>
    </view>

    <view v-show="!isOrderCreated || !formCollapsed">
      <view v-if="isOrderCreated" class="flex items-center justify-end py-16" @click="formCollapsed = true">
        <text class="text-24 color-blue mr-8">收起</text>
        <up-icon name="arrow-up" color="#3c9cff" size="28rpx"></up-icon>
      </view>

      <view class="bg-page round-20 p-30 mb-20 flex gap-20">
        <image v-if="zoneInfo.image" :src="`${uni.$imageURL}${zoneInfo.image}`" class="round-16 flex-none"
          style="width: 160rpx; height: 160rpx" mode="aspectFill" />
        <view class="flex-1 w-0 flex-col justify-between">
          <text class="text-28 color-333 font-bold up-line-2">{{ zoneInfo.title }}</text>
          <view class="flex items-baseline color-red mt-16">
            <text class="text-36 font-bold">{{ zoneInfo.price }}</text>
            <text class="text-24 font-bold mx-4">钻石</text>
            <text class="text-24 color-999">/ {{ priceUnitLabel }}</text>
          </view>
        </view>
      </view>

      <view class="px-24 py-20 round-16 bg-blue-10 mb-30 flex items-start gap-12">
        <up-icon name="info-circle" color="#3c9cff" size="32rpx" class="flex-none mt-4"></up-icon>
        <text class="text-26 color-blue flex-1" style="line-height: 1.5">{{ accompanyCountTip }}</text>
      </view>

      <up-form :model="ruleForm" :rules="rules" label-width="auto" ref="formRef" error-type="toast">
        <up-form-item label="性别要求">
          <view class="grid grid-cols-3 gap-20 w-full">
            <view v-for="item in genderOptions" :key="item.value"
              class="flex items-center justify-center py-22 round-16 border"
              :class="ruleForm.gender_requirement === item.value ? 'bg-blue-10 border-blue' : 'bg-page border-transparent'"
              @click="!isOrderCreated && (ruleForm.gender_requirement = item.value)">
              <up-icon v-if="item.icon" :name="item.icon" :color="item.color" size="32rpx" class="mr-10"></up-icon>
              <text class="text-28" :class="ruleForm.gender_requirement === item.value ? 'color-blue' : 'color-333'">{{
                item.name
              }}</text>
            </view>
          </view>
        </up-form-item>
        <up-form-item prop="duration" label="服务时长">
          <view class="flex justify-end w-full">
            <up-number-box v-model="ruleForm.duration" :min="1" inputWidth="100rpx" buttonSize="72rpx"
              buttonWidth="72rpx" bgColor="#f7f8fa" :disabled="isOrderCreated"></up-number-box>
          </view>
        </up-form-item>
        <up-form-item prop="remark" label="其他要求" label-position="top">
          <up-textarea v-model="ruleForm.remark" placeholder="如果有其他要求请输入" border="none" :maxlength="200"
            :custom-style="customInputStyle" :disabled="isOrderCreated"></up-textarea>
        </up-form-item>
      </up-form>
    </view>
  </view>

  <view class="bg-page pt-20 w-full flex-none"></view>
  <scroll-view scroll-y class="flex-1 h-0" :scroll-into-view="scrollIntoView" scroll-with-animation>
    <view class="w-full px-30 box-sizing-border">
      <template v-if="isOrderCreated">
        <view class="flex-col items-center justify-center py-50">
          <image :src="`${uni.$imageURL}/app-static/home/paidan.png`" mode="widthFix"
            style="width: 240rpx; height: 240rpx" />
          <text class="text-28 color-999 text-center">
            正在努力派单中，请在该页面稍等
            <br />
            片刻平均{{ autoCloseTime }}分钟内可派单完毕~
          </text>
        </view>
      </template>

      <view class="py-30" v-if="list.length > 0">
        <view class="flex items-center justify-between mb-20" v-if="isOrderCreated">
          <text class="text-28 color-666">至少选择 {{ minAccompanyCount }} 位陪玩，可多选</text>
          <text class="text-28" :class="selectedCount >= minAccompanyCount ? 'color-blue' : 'color-orange'">已选 {{
            selectedCount }} 人</text>
        </view>
        <view v-for="(item, index) in list" :id="`zone-withhold-item-${index}`" :key="item._listKey || index"
          class="bg-fff round-30 px-20 py-30 mb-30 flex gap-20"
          :class="isSelected(item) ? 'bg-blue-10 border-blue' : 'border-transparent'" :style="{
            boxShadow: '0 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)',
            borderWidth: '2rpx',
            borderStyle: 'solid',
          }" @click="toggleSelect(item)">
          <view class="relative flex-none round-20 overflow-hidden" style="width: 220rpx; height: 240rpx"
            @click.stop="navToDetail(item)">
            <custom-avatar :src="item.avatar" shape="square" size="220"></custom-avatar>
            <view v-if="item.game_card_type_name || item.game_card_level_name"
              class="absolute top-0 left-0 bg-blue text-20 color-fff px-12 py-4" style="border-radius: 0 0 20rpx 0">
              {{ item.game_card_type_name }} {{ item.game_card_level_name || "" }}
            </view>
            <view v-if="item.game_card_voice_intro" class="absolute bottom-0 left-0 right-0" @click.stop>
              <custom-audio-bar :voice="item.game_card_voice_intro" :duration="item.game_card_voice_intro_duration"
                :id="item._listKey" />
            </view>
          </view>
          <view class="flex-1 flex-col justify-between py-4">
            <view class="flex justify-between items-start gap-20">
              <view class="flex-col gap-10 flex-1 w-0">
                <view class="flex items-center w-full">
                  <text class="text-28 font-bold color-333 mr-20 up-line-1">{{ item.nickname }}</text>
                  <up-icon v-if="item.gender != 0" :name="item.gender === 1 ? 'man' : 'woman'"
                    :color="item.gender === 1 ? '#3c9cff' : '#FF008C'" size="28rpx"></up-icon>
                  <text class="text-28 color-999 ml-10">{{ item.age }}岁</text>
                </view>
                <view v-if="item.game_name" class="flex items-center w-full min-w-0">
                  <image v-if="resolveGameIconSrc(item)" :src="resolveGameIconSrc(item)"
                    class="size-32 round-4 flex-none mr-8" mode="aspectFill"></image>
                  <text class="text-24 color-blue up-line-1 flex-1 min-w-0">{{ item.game_name }}</text>
                </view>
                <view class="flex items-center" style="height: 40rpx">
                  <view class="bg-blue color-fff text-20 h-full flex items-center pl-12 pr-10"
                    style="border-radius: 20rpx 0 0 20rpx; min-width: max-content">{{ item.rating }}分</view>
                  <view
                    class="px-20 bg-fff border border-blue color-blue round-6 text-20 h-full flex items-center up-line-1"
                    style="max-width: 100%; border-radius: 0 20rpx 20rpx 0">
                    {{ item.game_card_rank_tag }}
                  </view>
                </view>
              </view>
            </view>
            <view class="text-24 color-666 up-line-1 my-10">{{ item.game_card_intro || "暂无简介" }}</view>
            <view class="flex justify-end items-end">
              <text class="text-24 color-blue" @click.stop="navToDetail(item)">查看详情</text>
            </view>
          </view>
        </view>
      </view>
    </view>
  </scroll-view>

  <view class="bg-fff" style="border-radius: 40rpx 40rpx 0 0; box-shadow: 0rpx 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
    <view class="px-76 py-40">
      <custom-button v-if="!isOrderCreated" text="立即下单" @click="handleSubmit" :loading="isSubmitting" />
      <template v-else-if="isOrderExpired">
        <custom-button text="派单完成" @click="onReorderClick" />
      </template>
      <template v-else>
        <view v-if="list.length > 0" class="mb-24">
          <custom-button :text="confirmOrderBtnText" @click="goConfirmOrder" :disabled="!canConfirmOrder" />
        </view>
        <custom-button text="关闭扣单" @click="onCloseOrder" :loading="isClosing" />
      </template>
    </view>
    <up-safe-bottom />
  </view>

  <custom-modal :show="showCloseModal" content="确定要关闭扣单吗？" @confirm="handleCloseConfirm"
    @cancel="showCloseModal = false" :loading="isCloseModalLoading"></custom-modal>
  <custom-modal :show="showReorderModal" content="是否要重新下单？" @confirm="handleReorderConfirm"
    @cancel="showReorderModal = false"></custom-modal>
  <custom-modal :show="showBackModal" content="确认返回吗？返回将会自动关闭本次扣单哦～" @confirm="handleBackConfirm"
    @cancel="showBackModal = false"></custom-modal>
</view>
</template>

<script setup>
import { ref, reactive, nextTick, computed, watch } from "vue";
import { onLoad, onReady, onHide, onUnload, onBackPress } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { useAudioStore } from "@/store/audio";
import storage from "@/utils/storage";
import { resolveGameIconSrc } from "@/utils/gameDisplay";
import { consumeWithholdPaidSettledFlag } from "@/utils/withholdSettle";

const STORAGE_KEY_ZONE_WITHHOLD_FORM = "zone_withhold_order_form";
const STORAGE_KEY_ZONE_WITHHOLD_STATE = "zone_withhold_order_state";

const zoneInfo = ref({
  zone_id: "",
  title: "",
  price: "",
  price_unit: "hour",
  image: "",
  description: "",
  gender_requirement: "none",
  merchant_id: "",
  required_accompany_count: 1,
});

const parseMinAccompanyCount = (val) => {
  const n = parseInt(val, 10);
  return Number.isFinite(n) && n > 0 ? n : 1;
};

const minAccompanyCount = computed(() => parseMinAccompanyCount(zoneInfo.value.required_accompany_count));

const accompanyCountTip = computed(() => {
  const n = minAccompanyCount.value;
  if (n === 1) return "本玩法至少选择 1 位陪玩，派单后可多选，选满后确认下单";
  return `本玩法至少选择 ${n} 位陪玩，可多选更多陪玩，达到最少人数后即可确认下单`;
});

const genderOptions = [
  { name: "不限", value: "none", icon: "" },
  { name: "男", value: "male", icon: "man", color: "#59A3FF" },
  { name: "女", value: "female", icon: "woman", color: "#FF008C" },
];

const ruleForm = ref({
  gender_requirement: "none",
  duration: 1,
  remark: "",
});

const priceUnitLabel = computed(() => (zoneInfo.value.price_unit === "hour" ? "小时" : "局"));

const formCollapsed = ref(false);
const formRef = ref(null);
const isOrderCreated = ref(false);
const withholdId = ref(null);
const autoCloseTime = ref(0);
const isSubmitting = ref(false);
const isClosing = ref(false);
const showCloseModal = ref(false);
const showReorderModal = ref(false);
const isCloseModalLoading = ref(false);
const showBackModal = ref(false);
const audioStore = useAudioStore();
const scrollIntoView = ref("");
const isOrderExpired = ref(false);
const expireTimer = ref(null);
const list = ref([]);
const selectedMap = ref({});

const customInputStyle = {
  backgroundColor: "#F7F8FA",
  borderRadius: "16rpx",
  padding: "20rpx 30rpx",
  minHeight: "120rpx",
  border: "none",
};

const rules = reactive({
  duration: [{ required: true, type: "number", message: "请填写服务时长", trigger: ["change", "blur"] }],
});

const selectedList = computed(() => Object.values(selectedMap.value));
const selectedCount = computed(() => selectedList.value.length);

const canConfirmOrder = computed(() => selectedCount.value >= minAccompanyCount.value);

const confirmOrderBtnText = computed(() => {
  const min = minAccompanyCount.value;
  const cur = selectedCount.value;
  if (cur >= min) return `确认下单（已选${cur}人）`;
  return `确认下单（已选${cur}人，至少${min}人）`;
});

const formSummaryText = computed(() => {
  const genderLabel = genderOptions.find((g) => g.value === ruleForm.value.gender_requirement)?.name || "";
  const parts = [zoneInfo.value.title, genderLabel, `${ruleForm.value.duration || 1}${priceUnitLabel.value}`, ruleForm.value.remark].filter(Boolean);
  return parts.length ? parts.join(" · ") : "点击查看订单要求";
});

/** 扣单响应陪玩唯一键（优先陪玩用户/技能卡，勿单独用 response_id，易与扣单 id 重复） */
const getWithholdItemKey = (item) => {
  if (!item) return "";
  const accompanyId = item.accompany_user_id ?? item.accompany_id ?? item.user_id;
  if (accompanyId != null && accompanyId !== "" && String(accompanyId) !== "0") {
    return `u_${accompanyId}`;
  }
  const cardId = item.game_card_id;
  if (cardId != null && cardId !== "" && String(cardId) !== "0") {
    return `c_${cardId}`;
  }
  const rowId = item.id ?? item.withhold_response_id;
  if (rowId != null && rowId !== "" && String(rowId) !== "0") {
    return `r_${rowId}`;
  }
  return "";
};

const parseWithholdPayload = (payload) => {
  if (!payload) return null;
  if (typeof payload === "string") {
    try {
      return JSON.parse(payload);
    } catch {
      return null;
    }
  }
  if (payload.content && typeof payload.content === "object") return payload.content;
  return payload;
};

const normalizeWithholdResponseItem = (raw) => {
  console.log("[zone-withhold] 扣单陪玩原始数据:", JSON.parse(JSON.stringify(raw || {})));
  const normalized = {
    ...raw,
    game_card_id: raw?.game_card_id ?? raw?.game_card?.id ?? "",
    response_id: raw?.response_id ?? raw?.withhold_response_id ?? "",
    accompany_user_id: raw?.accompany_user_id ?? raw?.user_id ?? raw?.accompany_id,
    nickname: raw?.nickname ?? raw?.accompany_nickname ?? raw?.user_nickname ?? "陪玩",
    avatar: raw?.avatar ?? raw?.accompany_avatar ?? raw?.user_avatar ?? "",
    game_card_price: zoneInfo.value.price,
    price_unit: raw?.price_unit ?? zoneInfo.value.price_unit ?? "hour",
    game_name: raw?.game_name ?? zoneInfo.value.title ?? "",
    game_icon: raw?.game_icon ?? raw?.game?.icon ?? "",
    game_card_type_name: raw?.game_card_type_name ?? raw?.type_name ?? "",
    game_card_level_name: raw?.game_card_level_name ?? raw?.level_name ?? "",
    game_card_rank_tag: raw?.game_card_rank_tag ?? raw?.rank_tag ?? "",
    game_card_intro: raw?.game_card_intro ?? raw?.intro ?? raw?.description ?? "",
    game_card_voice_intro: raw?.game_card_voice_intro ?? raw?.voice_intro ?? "",
    game_card_voice_intro_duration: raw?.game_card_voice_intro_duration ?? raw?.voice_intro_duration ?? 0,
    rating: raw?.rating ?? raw?.score ?? "--",
    age: raw?.age ?? raw?.user_age ?? "--",
    gender: raw?.gender ?? raw?.user_gender ?? 0,
    game_id: raw?.game_id ?? "",
  };
  const dedupeKey = getWithholdItemKey(normalized);
  normalized._listKey = dedupeKey || `fb_${normalized.nickname}_${Date.now()}_${Math.random().toString(36).slice(2, 8)}`;
  normalized._dedupeKey = dedupeKey || normalized._listKey;
  console.log("[zone-withhold] 扣单陪玩归一化:", JSON.parse(JSON.stringify(normalized)));
  return normalized;
};

const appendWithholdPlayer = (raw) => {
  const payload = parseWithholdPayload(raw);
  if (!payload) return;
  const content = normalizeWithholdResponseItem(payload);
  const dedupeKey = content._dedupeKey;
  const exists = list.value.some((existing) => existing._dedupeKey === dedupeKey);
  if (exists) {
    console.log("[zone-withhold] 跳过重复陪玩:", dedupeKey, payload);
    return;
  }
  list.value = [...list.value, content];
  if (list.value.length === 1) {
    nextTick(() => {
      scrollIntoView.value = "";
      scrollIntoView.value = "zone-withhold-item-0";
    });
  }
};

const getSelectKey = (item) => item?._dedupeKey || item?._listKey || getWithholdItemKey(item);

const isSelected = (item) => {
  const key = getSelectKey(item);
  if (!key) return false;
  return !!selectedMap.value[key];
};

const toggleSelect = (item) => {
  if (!isOrderCreated.value) return;
  const key = getSelectKey(item);
  if (!key) {
    console.warn("[zone-withhold] 无法选中，缺少唯一标识:", item);
    toast("陪玩数据异常，无法选择");
    return;
  }
  const next = { ...selectedMap.value };
  if (next[key]) delete next[key];
  else next[key] = item;
  selectedMap.value = next;
};

const clearSelection = () => {
  selectedMap.value = {};
};

const isAppPaused = ref(false);
let appPauseHandler = null;
let appResumeHandler = null;

const bindAppStateListeners = () => {
  const plusRef = typeof plus !== "undefined" ? plus : null;
  if (!plusRef?.globalEvent?.addEventListener) return;
  appPauseHandler = () => {
    isAppPaused.value = true;
  };
  appResumeHandler = () => {
    isAppPaused.value = false;
  };
  plusRef.globalEvent.addEventListener("pause", appPauseHandler);
  plusRef.globalEvent.addEventListener("resume", appResumeHandler);
};

const unbindAppStateListeners = () => {
  const plusRef = typeof plus !== "undefined" ? plus : null;
  if (!plusRef?.globalEvent?.removeEventListener) return;
  if (appPauseHandler) plusRef.globalEvent.removeEventListener("pause", appPauseHandler);
  if (appResumeHandler) plusRef.globalEvent.removeEventListener("resume", appResumeHandler);
  appPauseHandler = null;
  appResumeHandler = null;
};

onHide(() => {
  audioStore.stop();
});

onUnload(() => {
  stopListening();
  unbindAppStateListeners();
  if (!isAppPaused.value) {
    if (!consumeWithholdPaidSettledFlag() && withholdId.value) {
      void uni.$api.closeWithholdOrderSilent({ withhold_id: withholdId.value });
    }
    storage.remove(STORAGE_KEY_ZONE_WITHHOLD_STATE);
  }
});

const startListening = () => {
  uni.$goEasy.im.off(uni.$IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived);
  uni.$goEasy.im.on(uni.$IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived);
};

const stopListening = () => {
  if (!uni.$IM_EVENT || !uni.$goEasy) return;
  uni.$goEasy.im.off(uni.$IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived);
};

const onMessageReceived = (message) => {
  if (message.senderId !== "withhold_response") return;
  try {
    markMessageAsRead();
    console.log("[zone-withhold] 收到扣单消息:", message);
    appendWithholdPlayer(message.payload);
  } catch (e) {
    console.error("解析扣单消息失败", e);
  }
};

const markMessageAsRead = () => {
  uni.$goEasy.im.markMessageAsRead({
    id: "withhold_response",
    type: uni.$IM_SCENE.PRIVATE,
    onSuccess: () => { },
    onFailed: () => { },
  });
};

const setIosSwipeBackEnabled = (enabled) => {
  try {
    const platform = String(uni.getSystemInfoSync()?.platform || "").toLowerCase();
    if (platform !== "ios" || typeof plus === "undefined") return;
    const pages = getCurrentPages();
    const currentPage = pages[pages.length - 1];
    const currentWebview = currentPage?.$getAppWebview?.() || plus.webview.currentWebview();
    currentWebview?.setStyle?.({ popGesture: enabled ? "close" : "none" });
  } catch (e) { }
};

watch(
  () => isOrderCreated.value,
  (val) => {
    setIosSwipeBackEnabled(!val);
    formCollapsed.value = !!val;
  },
  { immediate: true },
);

onBackPress(() => {
  if (isOrderCreated.value) {
    showBackModal.value = true;
    return true;
  }
  return false;
});

const handleBackConfirm = () => {
  showBackModal.value = false;
  isOrderCreated.value = false;
  setIosSwipeBackEnabled(true);
  uni.navigateBack();
};

const handleSubmit = () => {
  formRef.value?.validate().then(async () => {
    if (!zoneInfo.value.zone_id) return toast("玩法信息异常");
    isSubmitting.value = true;
    try {
      storage.set(STORAGE_KEY_ZONE_WITHHOLD_FORM, { ...ruleForm.value, zoneInfo: zoneInfo.value }, 0);
      const res = await uni.$api.createWithholdOrder({
        kind: "game_zone",
        zone_id: zoneInfo.value.zone_id,
        gender_requirement: ruleForm.value.gender_requirement,
        requirement: ruleForm.value.remark,
        duration: ruleForm.value.duration,
      });
      if (res.code === 1) {
        toast("下单成功");
        isOrderCreated.value = true;
        isOrderExpired.value = false;
        clearSelection();
        withholdId.value = res.data.withhold_id;
        autoCloseTime.value = res.data.auto_close_time;
        storage.set(
          STORAGE_KEY_ZONE_WITHHOLD_STATE,
          {
            isOrderCreated: true,
            withholdId: res.data.withhold_id,
            autoCloseTime: res.data.auto_close_time,
            expire_time: res.data.expire_time,
            zone_id: zoneInfo.value.zone_id,
          },
          0,
        );
        if (res.data.expire_time) {
          const now = Math.floor(Date.now() / 1000);
          const diff = res.data.expire_time - now;
          if (diff > 0) {
            expireTimer.value = setTimeout(() => {
              isOrderExpired.value = true;
              stopListening();
              storage.remove(STORAGE_KEY_ZONE_WITHHOLD_STATE);
            }, diff * 1000);
          } else {
            isOrderExpired.value = true;
            storage.remove(STORAGE_KEY_ZONE_WITHHOLD_STATE);
          }
        }
        startListening();
      }
    } catch (error) {
      console.error("玩法扣单失败:", error);
    } finally {
      isSubmitting.value = false;
    }
  });
};

const onCloseOrder = () => {
  showCloseModal.value = true;
};

const handleCloseConfirm = async () => {
  isCloseModalLoading.value = true;
  try {
    if (withholdId.value) {
      await uni.$api.closeWithholdOrder({ withhold_id: withholdId.value });
      toast("扣单已关闭");
    }
    isOrderCreated.value = false;
    isOrderExpired.value = false;
    withholdId.value = null;
    stopListening();
    storage.remove(STORAGE_KEY_ZONE_WITHHOLD_STATE);
    showCloseModal.value = false;
    if (expireTimer.value) {
      clearTimeout(expireTimer.value);
      expireTimer.value = null;
    }
  } catch (error) {
    console.error("关闭扣单失败:", error);
  } finally {
    isCloseModalLoading.value = false;
  }
};

const onReorderClick = () => {
  showReorderModal.value = true;
};

const handleReorderConfirm = () => {
  isOrderCreated.value = false;
  isOrderExpired.value = false;
  withholdId.value = null;
  list.value = [];
  clearSelection();
  formCollapsed.value = false;
  showReorderModal.value = false;
  if (expireTimer.value) {
    clearTimeout(expireTimer.value);
    expireTimer.value = null;
  }
};

const navToDetail = (item) => {
  uni.navigateTo({
    url: `/pages/team/detail`,
    params: { id: item.accompany_user_id, gameId: item.game_id },
  });
};

const goConfirmOrder = () => {
  const min = minAccompanyCount.value;
  if (selectedCount.value < min) {
    return toast(`至少选择 ${min} 位陪玩（当前已选 ${selectedCount.value} 人）`);
  }
  if (!withholdId.value) return toast("扣单信息异常");
  const items = selectedList.value;
  uni.navigateTo({
    url: "/pages/home/zone-order-confirm",
    params: {
      withhold_id: String(withholdId.value),
      zone_id: zoneInfo.value.zone_id,
      duration: ruleForm.value.duration,
      remark: ruleForm.value.remark || "",
      title: zoneInfo.value.title || "",
      price: String(zoneInfo.value.price ?? ""),
      price_unit: zoneInfo.value.price_unit || "hour",
      image: zoneInfo.value.image || "",
      description: zoneInfo.value.description || "",
      gender_requirement: zoneInfo.value.gender_requirement || "none",
      required_accompany_count: String(minAccompanyCount.value),
      players: items.map((i) => ({
        response_id: i.response_id,
        game_card_id: i.game_card_id,
        accompany_user_id: i.accompany_user_id,
        nickname: i.nickname,
        avatar: i.avatar,
      })),
    },
  });
};

onReady(() => {
  formRef.value?.setRules(rules);
});

onLoad((options) => {
  bindAppStateListeners();
  zoneInfo.value = {
    zone_id: options.zone_id || "",
    title: options.title ? decodeURIComponent(options.title) : "",
    price: options.price ? decodeURIComponent(options.price) : "",
    price_unit: options.price_unit ? decodeURIComponent(options.price_unit) : "hour",
    image: options.image ? decodeURIComponent(options.image) : "",
    description: options.description ? decodeURIComponent(options.description) : "",
    gender_requirement: options.gender_requirement ? decodeURIComponent(options.gender_requirement) : "none",
    merchant_id: options.merchant_id || "",
    required_accompany_count: parseMinAccompanyCount(options.required_accompany_count ?? options.accompany_count),
  };

  const defaultGender = zoneInfo.value.gender_requirement || "none";
  if (["none", "male", "female"].includes(defaultGender)) {
    ruleForm.value.gender_requirement = defaultGender;
  }

  const savedForm = storage.get(STORAGE_KEY_ZONE_WITHHOLD_FORM);
  if (savedForm?.zoneInfo?.zone_id === zoneInfo.value.zone_id) {
    ruleForm.value.duration = savedForm.duration || 1;
    ruleForm.value.remark = savedForm.remark || "";
    if (savedForm.gender_requirement) ruleForm.value.gender_requirement = savedForm.gender_requirement;
  }

  const savedState = storage.get(STORAGE_KEY_ZONE_WITHHOLD_STATE);
  if (savedState?.isOrderCreated && savedState.zone_id === zoneInfo.value.zone_id) {
    const now = Math.floor(Date.now() / 1000);
    if (savedState.expire_time && savedState.expire_time <= now) {
      storage.remove(STORAGE_KEY_ZONE_WITHHOLD_STATE);
      return;
    }
    isOrderCreated.value = true;
    withholdId.value = savedState.withholdId;
    autoCloseTime.value = savedState.autoCloseTime;
    if (savedState.expire_time) {
      const diff = savedState.expire_time - now;
      if (diff > 0) {
        expireTimer.value = setTimeout(() => {
          isOrderExpired.value = true;
          stopListening();
          storage.remove(STORAGE_KEY_ZONE_WITHHOLD_STATE);
        }, diff * 1000);
      }
    }
    nextTick(() => startListening());
  }
});
</script>
