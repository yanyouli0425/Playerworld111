<template>
<view class="h-full bg-fff flex-col">
  <custom-navbar title="快速下单" bg-color="#ffffff"></custom-navbar>
  <!-- 表单区固定不参与滚动；下单后默认收起为极简摘要 -->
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
      <up-form :model="ruleForm" :rules="rules" label-width="auto" ref="formRef" error-type="toast">
        <up-form-item prop="gameName" label="游戏类型" @click="!isOrderCreated && navToGameCategory()">
          <view class="px-30 py-24 round-12 bg-page w-full flex items-center justify-between">
            <text class="text-28" :style="{ color: ruleForm.gameId ? '#333' : '#c0c4cc' }">{{ ruleForm.gameName ||
              "请选择游戏类型" }}</text>
            <up-icon name="arrow-right" color="#999" size="32rpx"></up-icon>
          </view>
        </up-form-item>

        <up-form-item prop="gender" label="性别要求">
          <view class="grid grid-cols-3 gap-20 w-full">
            <view v-for="(item, index) in filterOptions.genders" :key="item.value"
              class="flex items-center justify-center py-22 round-16 border"
              :class="ruleForm.gender === index ? 'bg-blue-10 border-blue' : 'bg-page border-transparent'"
              @click="!isOrderCreated && (ruleForm.gender = index)">
              <up-icon v-if="item.icon" :name="item.icon" :color="item.color" size="32rpx" class="mr-10"></up-icon>
              <text class="text-28" :class="ruleForm.gender === index ? 'color-blue' : 'color-333'">{{ item.name
              }}</text>
            </view>
          </view>
        </up-form-item>

        <up-form-item prop="playTypeId" label="陪玩类型" @click="!isOrderCreated && openPlayTypePicker()">
          <view class="px-30 py-24 round-12 bg-page w-full flex items-center justify-between">
            <text class="text-28" :style="{ color: ruleForm.playTypeId ? '#333' : '#c0c4cc' }">{{
              ruleForm.playTypeName || "请选择陪玩类型" }}</text>
            <up-icon name="arrow-right" color="#999" size="32rpx"></up-icon>
          </view>
        </up-form-item>

        <up-form-item prop="levelId" label="陪玩等级" @click="!isOrderCreated && openLevelPicker()">
          <view class="px-30 py-24 round-12 bg-page w-full flex items-center justify-between">
            <text class="text-28" :style="{ color: ruleForm.levelId ? '#333' : '#c0c4cc' }">{{ levelName || "请选择陪玩等级"
            }}</text>
            <up-icon name="arrow-right" color="#999" size="32rpx"></up-icon>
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
      <!-- 派单中状态 -->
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
          <text class="text-28 color-666">可多选陪玩一起下单</text>
          <text class="text-28 color-blue">已选 {{ selectedCount }} 人</text>
        </view>
        <view v-for="(item, index) in list" :id="`withhold-item-${index}`" :key="item.game_card_id || index"
          class="bg-fff round-30 px-20 py-30 mb-30 flex gap-20 relative"
          :class="isSelected(item.game_card_id) ? 'border-blue' : ''" :style="{
            boxShadow: '0 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)',
            borderWidth: isSelected(item.game_card_id) ? '2rpx' : '0',
            borderStyle: 'solid',
          }" @click="toggleSelect(item)">
          <view class="relative flex-none round-20 overflow-hidden" style="width: 220rpx; height: 240rpx"
            @click.stop="navToDetail(item)">
            <!-- <image :src="`${uni.$imageURL}${item.game_card_home_image}`" class="w-full h-full block" mode="aspectFill"></image> -->
            <custom-avatar :src="item.avatar" shape="square" size="220"></custom-avatar>
            <view class="absolute top-0 left-0 bg-blue text-20 color-fff px-12 py-4" style="border-radius: 0 0 20rpx 0">
              {{
                item.game_card_type_name }} {{ item.game_card_level_name || "" }}</view>
            <view class="absolute bottom-0 left-0 right-0" @click.stop>
              <custom-audio-bar :voice="item.game_card_voice_intro" :duration="item.game_card_voice_intro_duration"
                :id="item.game_card_id" />
            </view>
          </view>

          <view class="flex-1 flex-col justify-between py-4">
            <view class="flex justify-between items-start gap-20">
              <view class="flex-col gap-10 flex-1 w-0">
                <view class="flex items-center w-full">
                  <text class="text-28 font-bold color-333 mr-20 up-line-1">{{ item.nickname }}</text>
                  <up-icon v-if="item.gender != 0" :name="item.gender === 1 ? 'man' : 'woman'"
                    :color="item.gender === 1 ? '#3c9cff' : '#FF008C'" size="28rpx"></up-icon>
                  <image v-else :src="`${uni.$imageURL}/app-static/common/gender.png`" mode="widthFix" class="size-28">
                  </image>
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

            <view class="text-24 color-666 up-line-1 my-10">
              {{ item.game_card_intro || "暂无简介" }}
            </view>

            <view class="flex justify-between items-end">
              <view class="flex items-baseline">
                <text class="text-32 color-red font-bold">{{ item.game_card_price }}</text>
                <text class="text-24 color-red font-bold mx-4">钻石</text>
                <text class="text-24 color-333">/ {{ item.price_unit == "hour" ? "小时" : "局" }}</text>
              </view>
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
          <custom-button :text="`确认下单${selectedCount > 0 ? `（${selectedCount}人）` : ''}`" @click="goConfirmOrder"
            :disabled="selectedCount === 0" />
        </view>
        <custom-button text="关闭扣单" @click="onCloseOrder" :loading="isClosing" />
      </template>
    </view>
    <up-safe-bottom />
  </view>
  <view>
    <up-picker :show="showPlayTypePicker" :columns="[playTypeList]" keyName="name" @confirm="onPlayTypeConfirm"
      @cancel="showPlayTypePicker = false" @close="showPlayTypePicker = false"></up-picker>
    <up-picker :show="showLevelPicker" :columns="[levelList]" keyName="name" @confirm="onLevelConfirm"
      @cancel="showLevelPicker = false" @close="showLevelPicker = false"></up-picker>
    <custom-modal :show="showCloseModal" content="确定要关闭扣单吗？" @confirm="handleCloseConfirm"
      @cancel="showCloseModal = false" :loading="isCloseModalLoading"></custom-modal>
    <custom-modal :show="showReorderModal" content="是否要重新下单？" @confirm="handleReorderConfirm"
      @cancel="showReorderModal = false"></custom-modal>
    <custom-modal :show="showBackModal" content="确认返回吗？返回将会自动关闭本次扣单哦～" @confirm="handleBackConfirm"
      @cancel="showBackModal = false"></custom-modal>
  </view>
</view>
</template>

<script setup>
import { ref, reactive, nextTick, computed, watch } from "vue";
import { onLoad, onReady, onHide, onUnload, onBackPress } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { consumeWithholdPaidSettledFlag } from "@/utils/withholdSettle";
import { useAudioStore } from "@/store/audio";
import storage from "@/utils/storage";
import { resolveGameIconSrc } from "@/utils/gameDisplay";

const STORAGE_KEY_QUICK_ORDER = "quick_order_form_data";
const STORAGE_KEY_QUICK_ORDER_STATE = "quick_order_state";

// 表单数据
const ruleForm = ref({
  gameId: "",
  gameName: "",
  gender: 1, // 默认选中"男" (0不限, 1男, 2女)
  playTypeId: "",
  playTypeName: "",
  levelId: "",
  duration: 1,
  remark: "",
});

const levelName = ref("");
const levelList = ref([]);
const showLevelPicker = ref(false);
const formCollapsed = ref(false);

// 表单引用
const formRef = ref(null);

// 状态控制
const isOrderCreated = ref(false);
const withholdId = ref(null);
const autoCloseTime = ref(0);

// 选择器显示状态
const showPlayTypePicker = ref(false);

// 提交状态
const isSubmitting = ref(false);
const isClosing = ref(false);
const showCloseModal = ref(false);
const showReorderModal = ref(false);
const isCloseModalLoading = ref(false);
const audioStore = useAudioStore();
const scrollIntoView = ref("");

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
    if (consumeWithholdPaidSettledFlag()) {
      return;
    }
    if (withholdId.value) {
      void uni.$api.closeWithholdOrderSilent({ withhold_id: withholdId.value });
    }
    storage.remove(STORAGE_KEY_QUICK_ORDER_STATE);
  }
});

// 监听GoEasy消息
const startListening = () => {
  // 先移除可能存在的旧监听器，防止重复
  uni.$goEasy.im.off(uni.$IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived);

  // 注册新监听器
  uni.$goEasy.im.on(uni.$IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived);
  console.log("GoEasy监听已开启，监听事件:", uni.$IM_EVENT.PRIVATE_MESSAGE_RECEIVED);
};

const stopListening = () => {
  if (!uni.$IM_EVENT || !uni.$goEasy) return;
  uni.$goEasy.im.off(uni.$IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived);
  console.log("GoEasy监听已关闭");
};

const onMessageReceived = (message) => {
  console.log("收到GoEasy消息:", message);
  // 对方私聊消息id为withhold_response
  if (message.senderId === "withhold_response") {
    try {
      markMessageAsRead();
      // 假设 payload.text 是 JSON 字符串，或者 payload.content
      const content = message.payload;

      if (content) {
        const exists = list.value.some((existing) => existing.game_card_id === message.payload.game_card_id);
        if (!exists) {
          list.value.push(content);
          if (list.value.length === 1) {
            nextTick(() => {
              scrollIntoView.value = "";
              scrollIntoView.value = "withhold-item-0";
            });
          }
        }
      }
    } catch (e) {
      console.error("解析消息失败", e);
    }
  } else {
    console.log("忽略非withhold_response的消息, senderId:", message.senderId);
  }
};
const markMessageAsRead = () => {
  uni.$goEasy.im.markMessageAsRead({
    id: "withhold_response",
    type: uni.$IM_SCENE.PRIVATE,
    onSuccess: () => {
      console.log("标记私聊已读成功");
    },
    onFailed: (error) => {
      console.log("标记私聊已读失败", error);
    },
  });
};
// 性别选项
const filterOptions = reactive({
  genders: [
    { name: "不限", value: 0, icon: "" },
    { name: "男", value: 1, icon: "man", color: "#59A3FF" },
    { name: "女", value: 2, icon: "woman", color: "#FF008C" },
  ],
});

const formSummaryText = computed(() => {
  const genderLabel = filterOptions.genders[ruleForm.value.gender]?.name || "";
  const durationLabel = ruleForm.value.duration ? `${ruleForm.value.duration}小时` : "";
  const parts = [ruleForm.value.gameName, genderLabel, ruleForm.value.playTypeName, levelName.value, durationLabel].filter(Boolean);
  return parts.length ? parts.join(" · ") : "点击查看订单要求";
});

// 陪玩类型列表
const playTypeList = ref([]);

// 跳转游戏分类选择
const navToGameCategory = () => {
  uni.navigateTo({
    url: "/pages/team/game-category?isChoose=true&activeId=" + ruleForm.value.gameId,
    events: {
      selectGame: (data) => {
        if (ruleForm.value.gameId !== data.id) {
          ruleForm.value.gameId = data.id;
          ruleForm.value.gameName = data.name;
          ruleForm.value.playTypeId = "";
          ruleForm.value.playTypeName = "";
          ruleForm.value.levelId = "";
          levelName.value = "";
          playTypeList.value = [];
          levelList.value = [];
          fetchPlayTypeList(data.id);

          // 触发验证
          nextTick(() => {
            formRef.value?.validateField("gameName");
          });
        }
      },
    },
  });
};

// 获取陪玩类型列表
const fetchPlayTypeList = async (gameId) => {
  try {
    const res = await uni.$api.getAccompanyTypeList({ game_id: gameId });
    if (res.code === 1) {
      playTypeList.value = res.data.list || [];
    }
  } catch (error) {
    console.error("获取陪玩类型失败:", error);
  }
};

// 打开陪玩类型选择器
const openPlayTypePicker = () => {
  if (!ruleForm.value.gameId) {
    toast("请先选择游戏类型");
    return;
  }
  if (playTypeList.value.length === 0) {
    fetchPlayTypeList(ruleForm.value.gameId).then(() => {
      if (playTypeList.value.length === 0) {
        toast("该游戏暂无陪玩类型");
      } else {
        showPlayTypePicker.value = true;
      }
    });
  } else {
    showPlayTypePicker.value = true;
  }
};

const showBackModal = ref(false);

const setIosSwipeBackEnabled = (enabled) => {
  try {
    const platform = String(uni.getSystemInfoSync()?.platform || "").toLowerCase();
    if (platform !== "ios" || typeof plus === "undefined") return true;
    const pages = getCurrentPages();
    const currentPage = pages[pages.length - 1];
    const currentWebview = currentPage?.$getAppWebview?.() || plus.webview.currentWebview();
    if (!currentWebview?.setStyle) return;
    currentWebview.setStyle({
      popGesture: enabled ? "close" : "none",
    });
  } catch (e) { }
};

watch(
  () => isOrderCreated.value,
  (val) => {
    setIosSwipeBackEnabled(!val);
    if (val) formCollapsed.value = true;
    else formCollapsed.value = false;
  },
  { immediate: true },
);

const handleBackConfirm = () => {
  showBackModal.value = false;
  isOrderCreated.value = false;
  setIosSwipeBackEnabled(true);
  uni.navigateBack();
};

onBackPress((e) => {
  console.log("onBackPress", isOrderCreated.value);
  if (isOrderCreated.value) {
    showBackModal.value = true;
    return true;
  }
  return false;
});
// 表单验证规则
const rules = reactive({
  gameName: [
    {
      required: true,
      message: "请选择游戏类型",
      trigger: ["change", "blur"],
    },
  ],
  playTypeId: [
    {
      required: true,
      type: "number",
      message: "请选择陪玩类型",
      trigger: ["change", "blur"],
    },
  ],
  levelId: [
    {
      required: true,
      type: "number",
      message: "请选择陪玩等级",
      trigger: ["change", "blur"],
    },
  ],
});

// 陪玩类型选择确认
const onPlayTypeConfirm = (e) => {
  const selected = e.value[0];
  if (ruleForm.value.playTypeId !== selected.id) {
    ruleForm.value.playTypeId = selected.id;
    ruleForm.value.playTypeName = selected.name;
    ruleForm.value.levelId = "";
    levelName.value = "";
    levelList.value = [];
    fetchLevelList();
  }
  showPlayTypePicker.value = false;
  nextTick(() => {
    formRef.value?.validateField("playTypeId");
  });
};

const fetchLevelList = async () => {
  if (!ruleForm.value.gameId || !ruleForm.value.playTypeId) {
    levelList.value = [];
    return;
  }
  try {
    const res = await uni.$api.getWithholdOrderLevelList({
      game_id: ruleForm.value.gameId,
      type_id: ruleForm.value.playTypeId,
    });
    if (res.code === 1) {
      levelList.value = (res.data?.list || []).map((item) => ({
        id: item.id,
        name: item.level_name,
      }));
    }
  } catch (error) {
    console.error("获取陪玩等级失败:", error);
    levelList.value = [];
  }
};

const openLevelPicker = () => {
  if (!ruleForm.value.gameId) {
    toast("请先选择游戏类型");
    return;
  }
  if (!ruleForm.value.playTypeId) {
    toast("请先选择陪玩类型");
    return;
  }
  if (levelList.value.length === 0) {
    fetchLevelList().then(() => {
      if (levelList.value.length === 0) {
        toast("暂无陪玩等级");
      } else {
        showLevelPicker.value = true;
      }
    });
  } else {
    showLevelPicker.value = true;
  }
};

const onLevelConfirm = (e) => {
  const selected = e.value[0];
  ruleForm.value.levelId = selected.id;
  levelName.value = selected.name;
  showLevelPicker.value = false;
  nextTick(() => {
    formRef.value?.validateField("levelId");
  });
};

const isOrderExpired = ref(false); // 订单是否已过期
const expireTimer = ref(null); // 过期定时器

// 提交订单
const handleSubmit = () => {
  formRef.value?.validate().then(async () => {
    isSubmitting.value = true;
    try {
      storage.set(STORAGE_KEY_QUICK_ORDER, { ...ruleForm.value, levelName: levelName.value }, 0);
      const genderMap = ["none", "male", "female"];
      const params = {
        kind: "accompany",
        game_id: ruleForm.value.gameId,
        gender_requirement: genderMap[ruleForm.value.gender],
        type_id: ruleForm.value.playTypeId,
        requirement: ruleForm.value.remark,
        level_id: ruleForm.value.levelId,
        duration: ruleForm.value.duration,
      };

      const res = await uni.$api.createWithholdOrder(params);

      if (res.code === 1) {
        toast("下单成功");
        isOrderCreated.value = true;
        isOrderExpired.value = false;
        clearSelection();
        withholdId.value = res.data.withhold_id;
        autoCloseTime.value = res.data.auto_close_time;

        // 保存订单状态
        const state = {
          isOrderCreated: true,
          withholdId: res.data.withhold_id,
          autoCloseTime: res.data.auto_close_time,
          expire_time: res.data.expire_time,
        };
        storage.set(STORAGE_KEY_QUICK_ORDER_STATE, state, 0);

        // 处理过期逻辑
        if (res.data.expire_time) {
          const now = Math.floor(Date.now() / 1000);
          const diff = res.data.expire_time - now;
          if (diff > 0) {
            expireTimer.value = setTimeout(() => {
              isOrderExpired.value = true;
              stopListening();
              storage.remove(STORAGE_KEY_QUICK_ORDER_STATE); // 过期移除状态
            }, diff * 1000);
          } else {
            isOrderExpired.value = true;
            storage.remove(STORAGE_KEY_QUICK_ORDER_STATE); // 过期移除状态
          }
        }
        // 开始监听消息
        startListening();
      }
    } catch (error) {
      console.error("下单失败:", error);
    } finally {
      isSubmitting.value = false;
    }
  });
};

// 关闭扣单
const onCloseOrder = () => {
  showCloseModal.value = true;
};

// 确认关闭扣单
const handleCloseConfirm = async () => {
  isCloseModalLoading.value = true;
  try {
    if (withholdId.value) {
      const res = await uni.$api.closeWithholdOrder({ withhold_id: withholdId.value });
      if (res.code === 1) {
        toast("扣单已关闭");
      }
    }
    // 重置状态
    isOrderCreated.value = false;
    isOrderExpired.value = false;
    withholdId.value = null;
    stopListening();
    storage.remove(STORAGE_KEY_QUICK_ORDER_STATE); // 清除订单状态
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

// 重新下单点击
const onReorderClick = () => {
  showReorderModal.value = true;
};

// 确认重新下单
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

// 查询列表
const list = ref([]);
/** 已选陪玩 game_card_id -> item */
const selectedMap = ref({});

const selectedList = computed(() => Object.values(selectedMap.value));
const selectedCount = computed(() => selectedList.value.length);

const isSelected = (gameCardId) => {
  if (gameCardId == null || gameCardId === "") return false;
  return !!selectedMap.value[gameCardId];
};

const toggleSelect = (item) => {
  if (!isOrderCreated.value) return;
  const id = item.game_card_id;
  if (!id) return;
  const next = { ...selectedMap.value };
  if (next[id]) {
    delete next[id];
  } else {
    next[id] = item;
  }
  selectedMap.value = next;
};

const clearSelection = () => {
  selectedMap.value = {};
};

onReady(() => {
  formRef.value?.setRules(rules);
});

// 跳转详情
const navToDetail = (item) => {
  uni.navigateTo({
    url: `/pages/team/detail`,
    params: {
      id: item.accompany_user_id,
      gameId: item.game_id,
    },
  });
};

// 多选后跳转确认订单
const goConfirmOrder = () => {
  if (!selectedCount.value) {
    toast("请选择陪玩");
    return;
  }
  const items = selectedList.value;
  uni.navigateTo({
    url: `/pages/team/immediate-team`,
    params: {
      gameName: ruleForm.value.gameName || items[0]?.game_name || "",
      game_card_ids: items.map((i) => i.game_card_id),
      players: items.map((i) => ({
        game_card_id: i.game_card_id,
        nickname: i.nickname,
        avatar: i.avatar,
        game_card_price: i.game_card_price,
        price_unit: i.price_unit,
        accompany_user_id: i.accompany_user_id,
        game_name: i.game_name,
      })),
      duration: ruleForm.value.duration,
    },
  });
};

onLoad(() => {
  bindAppStateListeners();
  // 读取本地存储的表单数据
  const savedData = storage.get(STORAGE_KEY_QUICK_ORDER);
  if (savedData) {
    // 合并数据
    ruleForm.value = { ...ruleForm.value, ...savedData };
    // 如果有游戏ID，重新获取陪玩类型列表
    if (ruleForm.value.gameId) {
      fetchPlayTypeList(ruleForm.value.gameId);
    }
    if (ruleForm.value.gameId && ruleForm.value.playTypeId) {
      fetchLevelList().then(() => {
        if (savedData.levelName) {
          levelName.value = savedData.levelName;
        } else if (ruleForm.value.levelId) {
          const matched = levelList.value.find((x) => String(x.id) === String(ruleForm.value.levelId));
          if (matched) levelName.value = matched.name;
        }
      });
    } else if (savedData.levelName) {
      levelName.value = savedData.levelName;
    }
  }

  // 恢复订单状态
  const savedState = storage.get(STORAGE_KEY_QUICK_ORDER_STATE);
  if (savedState && savedState.isOrderCreated) {
    const now = Math.floor(Date.now() / 1000);
    // 检查是否过期
    if (savedState.expire_time && savedState.expire_time <= now) {
      storage.remove(STORAGE_KEY_QUICK_ORDER_STATE);
      return;
    }

    isOrderCreated.value = true;
    withholdId.value = savedState.withholdId;
    autoCloseTime.value = savedState.autoCloseTime;

    // 恢复过期倒计时
    if (savedState.expire_time) {
      const diff = savedState.expire_time - now;
      if (diff > 0) {
        expireTimer.value = setTimeout(() => {
          isOrderExpired.value = true;
          stopListening();
          storage.remove(STORAGE_KEY_QUICK_ORDER_STATE);
        }, diff * 1000);
      }
    }

    // 恢复监听
    // 使用 nextTick 确保 GoEasy 可能已初始化
    nextTick(() => {
      startListening();
    });
  }
});
</script>
