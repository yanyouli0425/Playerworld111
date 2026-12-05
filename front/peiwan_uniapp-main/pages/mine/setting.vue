<template>
<view class="h-full bg-page flex-col">
  <custom-navbar title="设置" bgColor="#fff"></custom-navbar>

  <view class="flex-1 bg-fff">
    <!-- 设置列表 -->
    <view class="bg-fff">
      <template v-for="(item, index) in settingList">
        <view :key="index" class="flex items-center justify-between px-30 py-30 border-b" v-if="item.show"
          @click="item.key !== 'teen_mode' && handleSettingClick(item)">
          <text class="text-32 color-333 flex-1 w-0">{{ item.label }}</text>
          <!-- 版本更新项右侧展示 -->
          <view v-if="item.key === 'update'" class="flex items-center gap-10 mr-10 relative">
            <up-badge v-if="hasAnyUpdate" :isDot="true" type="error"></up-badge>
            <text class="text-24 color-999" v-if="hasAnyUpdate">有新版本可用</text>
            <text class="text-24 color-999" v-else-if="appVersionText">V{{ appVersionText }}</text>
          </view>
          <view v-if="item.key === 'teen_mode'" @click.stop>
            <up-switch v-model="teenModeEnabled" activeColor="#59a3ff" inactiveColor="#e5e9ef" size="24"
              @change="handleTeenSwitchChange"></up-switch>
          </view>
          <up-icon v-else name="arrow-right" color="#999" size="32rpx"></up-icon>
        </view>
      </template>
    </view>

    <!-- 退出登录按钮 -->
    <view class="px-60 mt-100 pb-100" v-if="loginStore.isLogin">
      <custom-button text="退出登录" color="#f7f8fa" fontColor="#333" weight="bold"
        @click="showLogoutModal = true"></custom-button>
    </view>
    <custom-modal v-model:show="showLogoutModal" content="确定要退出登录吗？" @confirm="handleLogoutModal"></custom-modal>
    <custom-modal v-model:show="teenModeIntroShow" width="650" title="青少年模式" confirm-text="继续开启" cancel-text="暂不开启"
      @confirm="handleTeenModeIntroConfirm" @cancel="handleTeenModeIntroCancel">
      <view class="flex-col mt-20">
        <view class="text-28 color-333 mb-20">为保护未成年人，本模式已做如下限制：</view>
        <view class="flex-col gap-20">
          <text class="text-26 color-666">1、每日 22:00 - 次日 8:00 无法使用</text>
          <text class="text-26 color-666">2、工作日限 1.5 小时、周末限 3 小时</text>
          <text class="text-26 color-666">3、已禁用充值、打赏、支付及直播带货</text>
          <text class="text-26 color-666">4、仅推荐适龄内容</text>
          <text class="text-26 color-666">5、关闭本模式需输入独立密码</text>
        </view>
      </view>
    </custom-modal>
    <custom-modal v-model:show="teenModeModalShow" :title="teenModeModalTitle" :content="teenModeModalContent"
      :confirm-text="teenModeConfirmText" @confirm="handleTeenModeModalConfirm" @cancel="handleTeenModeModalCancel">
      <view class="pt-20">
        <up-input v-model="teenModePasswordInput" type="password" maxlength="6" placeholder="请输入4-6位数字密码"
          border="surround"></up-input>
      </view>
    </custom-modal>

    <custom-hot-update-popup ref="updatePopupRef" />
  </view>
</view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { useLoginStore } from "@/store/login";
import { toast } from "@/utils/common";
import { versionName } from "@/config.js";
import { useVersionStore } from "@/store/version";
import { useUpdateStore } from "@/store/update";
import { useHotUpdateStore } from "@/store/hot-update";
import storage from "@/utils/storage";

const updateStore = useUpdateStore();
const hotUpdateStore = useHotUpdateStore();
const versionStore = useVersionStore();
const getState = computed(() => versionStore.getState);
const loginStore = useLoginStore();
const updatePopupRef = ref(null);

const hasAnyUpdate = computed(() => !!(hotUpdateStore.hasUpdate || updateStore.hasUpdate));
const appVersionText = computed(() => String(updateStore.localVersion || "").trim());

const TEEN_MODE_STORAGE_KEY = "teen_mode_enabled";
const TEEN_MODE_PASSWORD_KEY = "teen_mode_password";

const teenModeEnabled = ref(false);
const teenModePrevState = ref(false);
const teenModePendingTarget = ref(false);
const teenModeIntroShow = ref(false);
const teenModeModalShow = ref(false);
const teenModeModalType = ref(""); // set | set_confirm | verify_on | verify_off
const teenModeTempPassword = ref("");
const teenModePasswordInput = ref("");

const teenModeModalTitle = computed(() => {
  switch (teenModeModalType.value) {
    case "set":
      return "设置青少年模式密码";
    case "set_confirm":
      return "确认青少年模式密码";
    case "verify_on":
      return "开启青少年模式";
    case "verify_off":
      return "关闭青少年模式";
    default:
      return "青少年模式";
  }
});
const teenModeModalContent = computed(() => {
  switch (teenModeModalType.value) {
    case "set":
      return "首次开启需要先设置密码";
    case "set_confirm":
      return "请再次输入密码完成设置";
    case "verify_on":
      return "请输入密码确认开启";
    case "verify_off":
      return "请输入密码确认关闭";
    default:
      return "";
  }
});
const teenModeConfirmText = computed(() => {
  return teenModeModalType.value === "set" ? "下一步" : "确认";
});
const platformTag = computed(() => {
  const name = String(versionName || "").toLowerCase();
  if (name === "ios") return "ios";
  if (["android", "huawei", "rongyao", "oppo", "vivo", "xiaomi", "sanxing"].includes(name)) return "android";
  const sys = uni.getSystemInfoSync();
  return String(sys.platform || "").toLowerCase();
});
const isIos = computed(() => platformTag.value === "ios");

const settingList = computed(() => {
  const list = [
    { label: "修改密码", key: "changePassword", show: true },
    { label: "用户协议", key: "1", show: true },
    { label: "隐私协议", key: "2", show: true },
    { label: "充值协议", key: "8", show: true },
    { label: "提现须知", key: "7", show: true },
    { label: "售后处理规则", key: "9", show: true },
    { label: "青少年模式", key: "teen_mode", show: !getState.value },
    { label: "版本更新", key: "update", show: true },
    { label: "注销账号", key: "register", show: true },
  ];
  if (!loginStore.isLogin) {
    return list.filter((item) => item.key !== "register" && item.key !== "changePassword");
  }
  return list;
});

onLoad(() => {
  initTeenModeStatus();
  updateStore.syncLocalVersion();
});

const initTeenModeStatus = () => {
  const enabled = !!storage.get(TEEN_MODE_STORAGE_KEY, 0);
  const pwd = String(storage.get(TEEN_MODE_PASSWORD_KEY, "") || "");
  if (enabled && !pwd) {
    teenModeEnabled.value = false;
    storage.set(TEEN_MODE_STORAGE_KEY, 0, 0);
    return;
  }
  teenModeEnabled.value = enabled;
};

const getTeenModePassword = () => String(storage.get(TEEN_MODE_PASSWORD_KEY, "") || "");
const setTeenModePassword = (pwd) => storage.set(TEEN_MODE_PASSWORD_KEY, pwd, 0);
const setTeenModeEnabled = (enabled) => storage.set(TEEN_MODE_STORAGE_KEY, enabled ? 1 : 0, 0);

const isValidTeenModePassword = (pwd) => /^\d{4,6}$/.test(String(pwd || ""));

const openTeenModeModal = (type) => {
  teenModeModalType.value = type;
  teenModePasswordInput.value = "";
  teenModeModalShow.value = true;
};

const handleTeenSwitchChange = (value) => {
  const target = typeof value === "boolean" ? value : !!value;
  teenModePrevState.value = !target;
  teenModePendingTarget.value = target;

  const localPwd = getTeenModePassword();
  if (target && !localPwd) {
    teenModeIntroShow.value = true;
    return;
  }
  if (target) {
    teenModeIntroShow.value = true;
  } else {
    openTeenModeModal("verify_off");
  }
};

const handleTeenModeIntroCancel = () => {
  teenModeEnabled.value = teenModePrevState.value;
  teenModeIntroShow.value = false;
};

const handleTeenModeIntroConfirm = () => {
  teenModeIntroShow.value = false;
  const localPwd = getTeenModePassword();
  if (!localPwd) {
    openTeenModeModal("set");
    return;
  }
  openTeenModeModal("verify_on");
};

const closeTeenModeModal = () => {
  teenModeModalShow.value = false;
  teenModeModalType.value = "";
  teenModePasswordInput.value = "";
  teenModeTempPassword.value = "";
};

const handleTeenModeModalCancel = () => {
  teenModeEnabled.value = teenModePrevState.value;
  closeTeenModeModal();
};

const handleTeenModeModalConfirm = () => {
  const input = String(teenModePasswordInput.value || "").trim();
  const localPwd = getTeenModePassword();

  if (!isValidTeenModePassword(input)) {
    toast("请输入4-6位数字密码");
    return;
  }

  if (teenModeModalType.value === "set") {
    teenModeTempPassword.value = input;
    teenModePasswordInput.value = "";
    teenModeModalType.value = "set_confirm";
    return;
  }

  if (teenModeModalType.value === "set_confirm") {
    if (input !== teenModeTempPassword.value) {
      toast("两次输入密码不一致");
      return;
    }
    setTeenModePassword(input);
    setTeenModeEnabled(true);
    teenModeEnabled.value = true;
    toast("青少年模式已开启");
    closeTeenModeModal();
    return;
  }

  if (input !== localPwd) {
    toast("密码错误");
    teenModeEnabled.value = teenModePrevState.value;
    closeTeenModeModal();
    return;
  }

  setTeenModeEnabled(teenModePendingTarget.value);
  teenModeEnabled.value = teenModePendingTarget.value;
  toast(teenModePendingTarget.value ? "青少年模式已开启" : "青少年模式已关闭");
  closeTeenModeModal();
};

const handleSettingClick = (item) => {
  switch (item.key) {
    case "changePassword":
      uni.navigateTo({ url: "/pages/login/edit-password" });
      break;
    case "register":
      uni.navigateTo({ url: "/pages/mine/cancel-account" });
      break;
    case "update":
      if (updatePopupRef.value && updatePopupRef.value.openUpdate) updatePopupRef.value.openUpdate();
      break;
    default:
      uni.navigateTo({ url: "/pages/login/protocol", params: { type: item.key } });
      break;
  }
};

const showLogoutModal = ref(false);
const handleLogoutModal = () => {
  uni.$goEasy.disconnect({
    onSuccess: function () { },
    onFailed: function () { },
  });
  loginStore.logout();
  showLogoutModal.value = false;
};
</script>
