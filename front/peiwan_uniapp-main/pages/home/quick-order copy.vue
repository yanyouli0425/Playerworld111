<template>
<view class="h-full bg-fff flex-col">
  <custom-navbar title="快速下单" bg-color="#ffffff"></custom-navbar>
  <scroll-view scroll-y class="flex-1 h-0" :scroll-into-view="scrollIntoView" scroll-with-animation>
    <view class="w-full px-30 box-sizing-border">
      <up-form :model="ruleForm" :rules="rules" label-width="auto" ref="formRef" error-type="toast">
        <!-- 游戏类型 -->
        <up-form-item prop="gameName" label="游戏类型" @click="!isOrderCreated && navToGameCategory()">
          <view class="px-30 py-24 round-12 bg-page w-full flex items-center justify-between">
            <text class="text-28" :style="{ color: ruleForm.gameId ? '#333' : '#c0c4cc' }">{{ ruleForm.gameName ||
              "请选择游戏类型" }}</text>
            <up-icon name="arrow-right" color="#999" size="32rpx"></up-icon>
          </view>
        </up-form-item>

        <!-- 性别要求 -->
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

        <!-- 陪玩类型 -->
        <up-form-item prop="playTypeId" label="陪玩类型" @click="!isOrderCreated && openPlayTypePicker()">
          <view class="px-30 py-24 round-12 bg-page w-full flex items-center justify-between">
            <text class="text-28" :style="{ color: ruleForm.playTypeId ? '#333' : '#c0c4cc' }">{{ ruleForm.playTypeName
              || "请选择陪玩类型" }}</text>
            <up-icon name="arrow-right" color="#999" size="32rpx"></up-icon>
          </view>
        </up-form-item>

        <!-- 服务单价 -->
        <up-form-item prop="minPrice" label="服务单价">
          <view class="flex items-center gap-20 w-full">
            <up-input v-model="ruleForm.minPrice" type="number" placeholder="8" border="none" inputAlign="center"
              :custom-style="customInputStyle" class="flex-1" :disabled="isOrderCreated"></up-input>
            <text class="text-32 color-333">-</text>
            <up-input v-model="ruleForm.maxPrice" type="number" placeholder="100" border="none" inputAlign="center"
              :custom-style="customInputStyle" class="flex-1" :disabled="isOrderCreated"></up-input>
          </view>
        </up-form-item>

        <!-- 服务时长 -->
        <up-form-item prop="duration" label="服务时长">
          <view class="flex justify-end w-full">
            <up-number-box v-model="ruleForm.duration" :min="1" inputWidth="100rpx" buttonSize="72rpx"
              buttonWidth="72rpx" bgColor="#f7f8fa" :disabled="isOrderCreated"></up-number-box>
          </view>
        </up-form-item>

        <!-- 其他要求 -->
        <up-form-item prop="remark" label="其他要求" label-position="top">
          <up-textarea v-model="ruleForm.remark" placeholder="如果有其他要求请输入" border="none" :maxlength="200"
            :custom-style="customInputStyle" :disabled="isOrderCreated"></up-textarea>
        </up-form-item>
      </up-form>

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
        <view v-for="(item, index) in list" :id="`withhold-item-${index}`" :key="index"
          class="bg-fff round-30 px-20 py-30 mb-30 flex gap-20"
          style="box-shadow: 0 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)" @click="navToDetail(item)">
          <view class="relative flex-none round-20 overflow-hidden" style="width: 220rpx; height: 240rpx">
            <!-- <image :src="`${uni.$imageURL}${item.game_card_home_image}`" class="w-full h-full block" mode="aspectFill"></image> -->
            <custom-avatar :src="item.avatar" shape="square" size="220"></custom-avatar>
            <view class="absolute top-0 left-0 bg-blue text-20 color-fff px-12 py-4" style="border-radius: 0 0 20rpx 0">
              {{
                item.game_card_type_name }} {{ item.game_card_level_name || "" }}</view>
            <view class="absolute bottom-0 left-0 right-0">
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
                <view class="flex items-center" style="height: 40rpx">
                  <view class="bg-blue color-fff text-20 h-full flex items-center pl-12 pr-10"
                    style="border-radius: 20rpx 0 0 20rpx; min-width: max-content">{{ item.rating }}分</view>
                  <view
                    class="px-20 bg-fff border border-blue color-blue round-6 text-20 h-full flex items-center up-line-1"
                    style="max-width: 100%; border-radius: 0 20rpx 20rpx 0">
                    {{ item.game_card_rank_tag || item.game_name }}
                  </view>
                </view>
              </view>
            </view>

            <view class="text-24 color-666 up-line-2 my-10">
              {{ item.game_card_intro || "暂无简介" }}
            </view>

            <view class="flex justify-between items-end">
              <view class="flex items-baseline">
                <text class="text-32 color-red font-bold">{{ item.game_card_price }}</text>
                <text class="text-24 color-red font-bold mx-4">钻石</text>
                <text class="text-24 color-333">/ {{ item.price_unit == "hour" ? "小时" : "局" }}</text>
              </view>
              <view class="flex-none">
                <custom-button text="立即下单" size="24" weight="normal" width="160" height="60"
                  @click.stop="onOrder(item)"></custom-button>
              </view>
            </view>
          </view>
        </view>
      </view>
    </view>
  </scroll-view>
  <view class="bg-fff" style="border-radius: 40rpx 40rpx 0 0; box-shadow: 0rpx 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
    <view class="px-76 py-40">
      <custom-button v-if="!isOrderCreated" text="立即下单" @click="handleSubmit" :loading="isSubmitting" />
      <custom-button v-else-if="isOrderExpired" text="派单完成" @click="onReorderClick" />
      <custom-button v-else text="关闭扣单" @click="onCloseOrder" :loading="isClosing" />
    </view>
    <up-safe-bottom />
  </view>
  <view>
    <up-picker :show="showPlayTypePicker" :columns="[playTypeList]" keyName="name" @confirm="onPlayTypeConfirm"
      @cancel="showPlayTypePicker = false" @close="showPlayTypePicker = false"></up-picker>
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
import { ref, reactive, nextTick, watch } from "vue";
import { onLoad, onReady, onHide, onUnload, onBackPress } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { useAudioStore } from "@/store/audio";
import storage from "@/utils/storage";

const STORAGE_KEY_QUICK_ORDER = "quick_order_form_data";
const STORAGE_KEY_QUICK_ORDER_STATE = "quick_order_state";

// 表单数据
const ruleForm = ref({
  gameId: "",
  gameName: "",
  gender: 1, // 默认选中"男" (0不限, 1男, 2女)
  playTypeId: "",
  playTypeName: "",
  minPrice: "8", // 默认值8
  maxPrice: "100", // 默认值100
  duration: 1,
  remark: "",
});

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
    if (withholdId.value) {
      console.log("页面卸载，自动关闭扣单:", withholdId.value);
      uni.$api
        .closeWithholdOrder({ withhold_id: withholdId.value })
        .then((res) => {
          console.log("自动关闭扣单结果:", res);
        })
        .catch((err) => {
          console.error("自动关闭扣单失败:", err);
        });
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
          // 重置陪玩类型
          ruleForm.value.playTypeId = "";
          ruleForm.value.playTypeName = "";
          playTypeList.value = [];
          // 获取陪玩类型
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
  minPrice: [
    {
      validator: (rule, value, callback) => {
        if (!value) {
          callback();
          return;
        }
        const min = parseFloat(value);
        const max = parseFloat(ruleForm.value.maxPrice);
        if (min && max && min > max) {
          callback(new Error("最低价格不能大于最高价格"));
          return;
        }
        callback();
      },
      trigger: ["change", "blur"],
    },
  ],
  maxPrice: [
    {
      validator: (rule, value, callback) => {
        if (!value) {
          callback();
          return;
        }
        const min = parseFloat(ruleForm.value.minPrice);
        const max = parseFloat(value);
        if (min && max && min > max) {
          callback(new Error("最低价格不能大于最高价格"));
          return;
        }
        if (max && (max < 8 || max > 100)) {
          callback(new Error("最高价格应在8-100之间"));
          return;
        }
        callback();
      },
      trigger: ["change", "blur"],
    },
  ],
});

// 陪玩类型选择确认
const onPlayTypeConfirm = (e) => {
  const selected = e.value[0];
  ruleForm.value.playTypeId = selected.id;
  ruleForm.value.playTypeName = selected.name;
  showPlayTypePicker.value = false;
  // 触发验证
  nextTick(() => {
    formRef.value?.validateField("playTypeId");
  });
};

const isOrderExpired = ref(false); // 订单是否已过期
const expireTimer = ref(null); // 过期定时器

// 提交订单
const handleSubmit = () => {
  formRef.value?.validate().then(async () => {
    isSubmitting.value = true;
    try {
      storage.set(STORAGE_KEY_QUICK_ORDER, ruleForm.value, 0);
      const genderMap = ["none", "male", "female"];
      const params = {
        game_id: ruleForm.value.gameId,
        type_id: ruleForm.value.playTypeId,
        gender_requirement: genderMap[ruleForm.value.gender],
        min_price: ruleForm.value.minPrice,
        max_price: ruleForm.value.maxPrice,
        duration: ruleForm.value.duration,
        requirement: ruleForm.value.remark,
      };

      const res = await uni.$api.createWithholdOrder(params);

      if (res.code === 1) {
        toast("下单成功");
        isOrderCreated.value = true;
        isOrderExpired.value = false;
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
  showReorderModal.value = false;
  if (expireTimer.value) {
    clearTimeout(expireTimer.value);
    expireTimer.value = null;
  }
};

// 查询列表
const list = ref([]);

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

// 跳转到确认订单页面
const onOrder = (item) => {
  uni.navigateTo({
    url: `/pages/team/immediate-team`,
    params: {
      accompany_id: item.accompany_user_id,
      gameName: item.game_name,
      gameCardId: item.game_card_id,
      priceUnit: item.price_unit,
      price: item.game_card_price,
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
