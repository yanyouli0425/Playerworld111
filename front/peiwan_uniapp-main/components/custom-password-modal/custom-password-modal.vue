<template>
<view>
  <up-popup :show="popupShow" mode="bottom" round="40rpx" @close="onClose" :safeAreaInsetBottom="false">
    <view class="bg-fff flex-col" style="border-radius: 40rpx 40rpx 0 0">
      <!-- 标题栏 -->
      <view class="flex-row justify-center items-center p-30">
        <view class="flex-1 pl-40 grid place-items-center">
          <text class="text-32 font-bold color-333">{{ title }}</text>
        </view>
        <view @click="onClose">
          <up-icon name="close" size="40rpx" color="#999"></up-icon>
        </view>
      </view>

      <!-- 内容区域 -->
      <view class="flex-col items-center px-40 py-20">
        <!-- 金额显示 (可选) -->
        <view v-if="amount" class="flex-col items-center mb-40">
          <text class="text-28 color-333 mb-10">支付金额</text>
          <view class="flex-row items-baseline">
            <text class="text-60 font-bold color-red">{{ amount }}</text>
            <text class="text-40 font-bold color-red ml-10">钻石</text>
          </view>
        </view>

        <!-- 提示文字 -->
        <view v-if="tips" class="text-26 color-666 mb-30">{{ tips }}</view>

        <!-- 密码输入框 -->
        <up-code-input v-model="password" dot :maxlength="6" :disabledKeyboard="true"
          @click="openKeyboard"></up-code-input>

        <!-- 忘记密码 (可选) -->
        <!-- <view class="w-full flex-row justify-end mt-30">
            <text class="text-24 color-999" @click="onForgetPassword">忘记密码？</text>
          </view> -->
      </view>

      <!-- 键盘占位，防止被键盘遮挡 -->
      <view class="bg-fff w-full" style="height: 500rpx"></view>

      <!-- 键盘 -->
      <up-keyboard mode="number" :show="showKeyboard" :dotDisabled="true" :tooltip="false" @change="onKeyboardChange"
        @backspace="onKeyboardBackspace" :overlay="false" :customStyle="{ backgroundColor: '#ff0000' }"
        :safeAreaInsetBottom="true" :zIndex="10076"></up-keyboard>
    </view>
  </up-popup>

  <!-- 提示设置交易密码弹窗 -->
  <custom-modal v-model:show="customModalShow" title="温馨提示" content="您还没有设置交易密码，前往设置？" confirmText="去设置"
    @confirm="onCustomModalConfirm" @cancel="onCustomModalCancel" />
</view>
</template>

<script setup>
import { ref, watch, computed } from "vue";
import { props } from "./props.js";
import userApi from "@/api/user";
import { useUserStore } from "@/store/user";

const userStore = useUserStore();
const has_trade_password = computed(() => userStore.userinfo.has_trade_password);
const propsDef = defineProps(props);
const emit = defineEmits(["update:show", "close", "success", "forget"]);

const password = ref("");
const showKeyboard = ref(true);
const loading = ref(false);
const popupShow = ref(false);
const customModalShow = ref(false);

// 监听显示状态
watch(
  () => propsDef.show,
  (val) => {
    if (val) {
      if (Number(has_trade_password.value) === 0) {
        // 未设置交易密码
        popupShow.value = false;
        customModalShow.value = true;
      } else {
        // 已设置交易密码
        popupShow.value = true;
        password.value = "";
        showKeyboard.value = true;
      }
    } else {
      popupShow.value = false;
      showKeyboard.value = false;
      customModalShow.value = false;
    }
  },
  { immediate: true },
);

const onClose = () => {
  popupShow.value = false;
  emit("update:show", false);
  emit("close");
};

const openKeyboard = () => {
  showKeyboard.value = true;
};

const onKeyboardChange = (val) => {
  if (loading.value) return;
  if (password.value.length >= 6) return;

  password.value += val;

  if (password.value.length === 6) {
    verifyPassword();
  }
};

const onKeyboardBackspace = () => {
  if (loading.value) return;
  if (password.value.length > 0) {
    password.value = password.value.slice(0, -1);
  }
};

const verifyPassword = async () => {
  loading.value = true;

  try {
    // 调用验证接口
    await userApi.verifyTransactionPassword({ password: password.value });
    // 验证成功
    emit("success", password.value);
    emit("update:show", false);
    password.value = ""; // 清空密码
  } catch (e) {
    uni.hideLoading();
    password.value = ""; // 清空密码以允许重新输入
    // 错误提示已在 request 拦截器或 api 层处理，或者这里也可以 toast
  } finally {
    loading.value = false;
  }
};

const onForgetPassword = () => {
  emit("forget");
  // 也可以默认跳转到设置密码页
  uni.navigateTo({
    url: "/pages/mine/wallet/set-password",
  });
};

const onCustomModalConfirm = () => {
  customModalShow.value = false;
  emit("update:show", false);
  uni.navigateTo({
    url: "/pages/mine/wallet/set-password",
  });
};

const onCustomModalCancel = () => {
  customModalShow.value = false;
  emit("update:show", false);
};
</script>
