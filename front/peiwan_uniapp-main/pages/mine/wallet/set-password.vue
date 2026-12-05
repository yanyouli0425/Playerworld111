<template>
  <view class="h-full bg-fff flex-col">
    <custom-navbar :title="pageTitle"></custom-navbar>
    <swiper class="flex-1" :current="currentStep" :disable-touch="true" :duration="500" @animationfinish="onAnimationFinish">
      <!-- 步骤1: 输入旧密码 (仅修改模式) -->
      <swiper-item v-if="isModifyMode">
        <view class="h-full p-30 flex-col items-center">
          <view class="mt-80 text-32 font-bold color-333 mb-60">请输入旧交易密码</view>
          <up-code-input v-model="oldPassword" dot :maxlength="6" :disabledKeyboard="true" @click="onInputFocus(0)"></up-code-input>
        </view>
      </swiper-item>

      <!-- 步骤2: 输入新密码 (修改模式为Step 1 -> 2, 设置模式为Step 0) -->
      <swiper-item>
        <view class="h-full p-30 flex-col items-center">
          <view class="mt-80 text-32 font-bold color-333 mb-60">
            {{ isModifyMode ? "请输入新交易密码" : "请设置6位数字交易密码" }}
          </view>
          <up-code-input v-model="password" dot :maxlength="6" :disabledKeyboard="true" @click="onInputFocus(isModifyMode ? 1 : 0)"></up-code-input>
        </view>
      </swiper-item>

      <!-- 步骤3: 确认新密码 -->
      <swiper-item>
        <view class="h-full p-30 flex-col items-center">
          <view class="mt-80 text-32 font-bold color-333 mb-60">请再次输入确认</view>
          <up-code-input v-model="confirmPassword" dot :maxlength="6" :disabledKeyboard="true" @click="onInputFocus(isModifyMode ? 2 : 1)"></up-code-input>
        </view>
      </swiper-item>
    </swiper>

    <!-- 数字键盘 -->
    <up-keyboard
      mode="number"
      :show="showKeyboard"
      :dotDisabled="true"
      :tooltip="false"
      @change="onKeyboardChange"
      @backspace="onKeyboardBackspace"
      :overlay="false"
      :safeAreaInsetBottom="true"></up-keyboard>
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import userApi from "@/api/user";
import { useUserStore } from "@/store/user";
import { toast } from "@/utils/common";

const userStore = useUserStore();

// 判断是否是修改模式 (has_trade_password == 1)
const isModifyMode = computed(() => Number(userStore.userinfo.has_trade_password) === 1);

const currentStep = ref(0);
// 用于控制组件的focus状态，初始为0
const activeFocusIndex = ref(0);
const showKeyboard = ref(true);

const oldPassword = ref("");
const password = ref("");
const confirmPassword = ref("");
const loading = ref(false);

const pageTitle = computed(() => {
  if (isModifyMode.value) {
    return "修改交易密码";
  }
  return "设置交易密码";
});

// 判断是否应该聚焦
const isFocused = (stepIndex) => {
  return activeFocusIndex.value === stepIndex;
};

// 键盘输入
const onKeyboardChange = (val) => {
  if (loading.value) return;

  let currentVal = "";
  let maxLength = 6;

  // 根据当前步骤确定操作哪个变量
  if (isModifyMode.value) {
    if (currentStep.value === 0) {
      if (oldPassword.value.length >= maxLength) return;
      oldPassword.value += val;
      currentVal = oldPassword.value;
      if (currentVal.length === maxLength) onOldPasswordComplete(currentVal);
    } else if (currentStep.value === 1) {
      if (password.value.length >= maxLength) return;
      password.value += val;
      currentVal = password.value;
      if (currentVal.length === maxLength) onPasswordComplete(currentVal);
    } else if (currentStep.value === 2) {
      if (confirmPassword.value.length >= maxLength) return;
      confirmPassword.value += val;
      currentVal = confirmPassword.value;
      if (currentVal.length === maxLength) onConfirmComplete(currentVal);
    }
  } else {
    if (currentStep.value === 0) {
      if (password.value.length >= maxLength) return;
      password.value += val;
      currentVal = password.value;
      if (currentVal.length === maxLength) onPasswordComplete(currentVal);
    } else if (currentStep.value === 1) {
      if (confirmPassword.value.length >= maxLength) return;
      confirmPassword.value += val;
      currentVal = confirmPassword.value;
      if (currentVal.length === maxLength) onConfirmComplete(currentVal);
    }
  }
};

// 键盘退格
const onKeyboardBackspace = () => {
  if (loading.value) return;

  if (isModifyMode.value) {
    if (currentStep.value === 0) {
      oldPassword.value = oldPassword.value.slice(0, -1);
    } else if (currentStep.value === 1) {
      password.value = password.value.slice(0, -1);
    } else if (currentStep.value === 2) {
      confirmPassword.value = confirmPassword.value.slice(0, -1);
    }
  } else {
    if (currentStep.value === 0) {
      password.value = password.value.slice(0, -1);
    } else if (currentStep.value === 1) {
      confirmPassword.value = confirmPassword.value.slice(0, -1);
    }
  }
};

// 点击输入框重新激活键盘
const onInputFocus = (index) => {
  activeFocusIndex.value = index;
  showKeyboard.value = true;
};

// 动画结束时触发聚焦
const onAnimationFinish = (e) => {
  // e.detail.current 是当前 slide 的 index
  // 但我们更关心 currentStep 对应的 index
  // 确保动画结束后的 index 和 currentStep 一致再聚焦
  if (e.detail.current === currentStep.value) {
    activeFocusIndex.value = currentStep.value;
    showKeyboard.value = true;
  }
};

// 步骤1: 旧密码输入完成
const onOldPasswordComplete = async (val) => {
  loading.value = true;
  uni.showLoading({ title: "验证中...", mask: true });
  try {
    await userApi.verifyTransactionPassword({ password: val });
    uni.hideLoading();
    // 验证成功，跳到下一步
    // 先取消当前聚焦，避免键盘闪烁或冲突
    activeFocusIndex.value = -1;
    // 稍作延迟开始滑动
    setTimeout(() => {
      currentStep.value = 1;
    }, 100);
  } catch (e) {
    uni.hideLoading();
    oldPassword.value = "";
  } finally {
    loading.value = false;
  }
};

// 步骤2: 新密码输入完成
const onPasswordComplete = (val) => {
  if (isModifyMode.value && val === oldPassword.value) {
    toast("新密码不能与旧密码相同");
    password.value = "";
    return;
  }

  // 延迟后跳转，让用户看清输入
  setTimeout(() => {
    activeFocusIndex.value = -1;
    currentStep.value = isModifyMode.value ? 2 : 1;
  }, 500);
};

// 步骤3: 确认密码输入完成
const onConfirmComplete = async (val) => {
  if (val !== password.value) {
    toast("两次输入的密码不一致");
    confirmPassword.value = "";
    return;
  }

  submit();
};

const submit = async () => {
  loading.value = true;
  uni.showLoading({ title: "提交中...", mask: true });
  try {
    if (isModifyMode.value) {
      await userApi.changeTransactionPassword({
        old_password: oldPassword.value,
        new_password: password.value,
        confirm_password: confirmPassword.value,
      });
    } else {
      await userApi.setTransactionPassword({
        password: password.value,
        confirm_password: confirmPassword.value,
      });
    }

    toast("设置成功");

    userStore.getUser(true);

    setTimeout(() => {
      uni.navigateBack();
    }, 1500);
  } catch (e) {
    confirmPassword.value = "";
  } finally {
    loading.value = false;
    uni.hideLoading();
  }
};
</script>

<style lang="scss" scoped></style>
