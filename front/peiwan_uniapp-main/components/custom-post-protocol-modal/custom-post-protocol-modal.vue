<template>
  <view>
    <custom-modal v-model:show="localShow" :title="propsDef.title" :cancel-text="propsDef.cancelText" :confirm-text="propsDef.confirmText" @confirm="onConfirm" @cancel="onCancel">
      <view class="flex-col mt-30">
        <view class="text-28 mb-30">请您仔细阅读并同意以下协议：</view>

        <view class="mb-30 grid grid-cols-2 gap-20">
          <text class="text-28 color-blue" @click="goUser">《用户协议》</text>
          <text class="text-28 color-blue" @click="goPrivacy">《隐私政策》</text>
        </view>

        <view class="check-row" @click="toggleCheck">
          <up-checkbox shape="circle" name="agree" size="36rpx" :activeColor="primaryColor" usedAlone v-model:checked="isChecked">
            <template v-slot:label><text class="text-28 color-333">我已阅读并同意全部协议</text></template>
          </up-checkbox>
        </view>
      </view>
    </custom-modal>
  </view>
</template>

<script setup>
import { ref, watch } from "vue";
import { toast } from "@/utils/common";
import storage from "@/utils/storage";
import { primaryColor } from "@/config.js";
import { props } from "./props.js";

// ========================
// 协议弹窗（复用组件）
//
// 目标：
// - iOS：进入指定页面前，必须先弹出协议并勾选同意；同意后才允许跳转
// - 非 iOS：不拦截，直接跳转
//
// 使用方式：
// - 页面通过 ref 拿到组件实例后调用 open({ url, params })
//   - 返回 true 表示已跳转或无需弹窗
//   - 返回 false 表示已弹窗，等待用户勾选并确认后自动跳转
//
// 数据持久化：
// - 使用 storage 记录是否已同意协议（key 来自 propsDef.cacheKey）
// ========================

const propsDef = defineProps(props);
const emit = defineEmits(["update:show", "agree", "reject"]);

const localShow = ref(false);
const isChecked = ref(false);
// 暂存“被拦截的跳转”，用户同意后再继续跳转
const pendingNav = ref(null);

// 是否已经同意（走本地缓存）
const isAgreed = () => {
  return !!storage.get(propsDef.cacheKey, 0);
};

// 平台判断：仅 iOS 做协议拦截
const isIos = () => {
  const platform = String(uni.getSystemInfoSync()?.platform || "").toLowerCase();
  return platform === "ios";
};

// 让外部 v-model:show 驱动组件内部弹窗显示
watch(
  () => propsDef.show,
  (val) => {
    localShow.value = val;
  },
  { immediate: true },
);

// 把内部显示状态回传给外部，同时在关闭时清理状态
watch(
  () => localShow.value,
  (val) => {
    emit("update:show", val);
    if (val) {
      isChecked.value = false;
    } else {
      pendingNav.value = null;
    }
  },
);

// 点击整行切换勾选（提升可点区域）
const toggleCheck = () => {
  isChecked.value = !isChecked.value;
};

// 打开“用户协议”页面
const goUser = () => {
  uni.navigateTo({
    url: "/pages/login/protocol",
    params: { type: String(propsDef.userProtocolType) },
  });
};

// 打开“隐私政策”页面
const goPrivacy = () => {
  uni.navigateTo({
    url: "/pages/login/protocol",
    params: { type: String(propsDef.privacyProtocolType) },
  });
};

// 取消：关闭弹窗，并通知外部“拒绝”
const onCancel = () => {
  localShow.value = false;
  pendingNav.value = null;
  emit("reject");
};

// 确认：必须先勾选；写入缓存；如有 pendingNav 则继续跳转
const onConfirm = () => {
  if (!isChecked.value) {
    toast("请先勾选同意协议");
    return;
  }

  storage.set(propsDef.cacheKey, 1, 0);
  localShow.value = false;
  emit("agree");

  const nav = pendingNav.value;
  pendingNav.value = null;
  if (nav?.url) {
    uni.navigateTo({ url: nav.url, params: nav.params || {} });
  }
};

// 对外暴露：在跳转前调用，内部决定是否拦截并弹窗
// - 非 iOS：直接跳转，返回 true
// - iOS 且已同意：直接跳转，返回 true
// - iOS 且未同意：弹窗并缓存 pendingNav，返回 false
const open = (nav) => {
  if (!nav?.url) return false;
  console.log(isIos());
  if (!isIos()) {
    uni.navigateTo({ url: nav.url, params: nav.params || {} });
    return true;
  }
  if (isAgreed()) {
    uni.navigateTo({ url: nav.url, params: nav.params || {} });
    return true;
  }
  pendingNav.value = { url: nav.url, params: nav.params || {} };
  localShow.value = true;
  return false;
};

defineExpose({ open });
</script>
