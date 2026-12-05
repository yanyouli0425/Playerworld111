<template>
  <view class="h-full bg-fff flex-col">
    <custom-navbar title="用户注销协议" />

    <view class="p-30 flex-1 flex-col overflow-hidden box-sizing-border">
      <scroll-view scroll-y class="flex-1 h-0 bg-page round-20 mb-30">
        <view class="p-20">
          <up-parse :content="richTxt"></up-parse>
        </view>
      </scroll-view>

      <view class="flex items-center justify-center py-20" @click="toggleAgreement">
        <view class="mr-20">
          <up-icon :name="isAgreed ? 'checkmark-circle-fill' : 'checkmark-circle'" :color="isAgreed ? '#59A3FF' : '#999'" size="40rpx"></up-icon>
        </view>
        <text class="text-28 color-666">我已阅读并同意《注销协议》</text>
      </view>

      <view class="mt-20 px-60">
        <custom-button text="下一步" :disabled="!isAgreed" @click="handleNext" />
      </view>
    </view>

    <!-- 验证弹窗 -->
    <custom-modal v-model:show="showVerifyModal" title="安全验证" width="600rpx" cancel-text="取消" confirm-text="确认注销" @confirm="handleConfirmCancel">
      <view class="w-full flex-col gap-30 mt-20 px-20">
        <view class="text-28 color-666 text-center">为了您的账号安全，请进行验证</view>
        <view class="text-32 font-bold text-center mb-20">{{ maskPhone(userInfo.mobile) }}</view>

        <view class="flex items-center justify-between bg-page round-10 px-20 py-10">
          <up-input v-model="code" placeholder="请输入验证码" border="none" type="number" class="flex-1" maxlength="6" :customStyle="{ background: 'transparent' }"></up-input>
          <view class="text-28 color-blue pl-20 border-l" @click="sendCode" :style="{ opacity: codeText === '获取验证码' && !isSending ? 1 : 0.5 }">{{ codeText }}</view>
        </view>
      </view>
    </custom-modal>
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import userApi from "@/api/user";
import { useUserStore } from "@/store/user";
import { useLoginStore } from "@/store/login";
import { toast } from "@/utils/common";

const userStore = useUserStore();
const loginStore = useLoginStore();
const userInfo = computed(() => userStore.userinfo || {});
const richTxt = ref("");
const isAgreed = ref(false);
const showVerifyModal = ref(false);
const code = ref("");
const codeText = ref("获取验证码");
const loading = ref(false);
const isSending = ref(false);
let timer = null;

onLoad(() => {
  getProtocol();
});

const getProtocol = async () => {
  try {
    const res = await userApi.getProtocol({ id: 5 });
    richTxt.value = res.data.content;
  } catch (e) {
    console.error(e);
  }
};

const toggleAgreement = () => {
  isAgreed.value = !isAgreed.value;
};

const handleNext = () => {
  if (!isAgreed.value) {
    toast("请先同意注销协议");
    return;
  }
  showVerifyModal.value = true;
};

const maskPhone = (phone) => {
  if (!phone) return "";
  return phone.replace(/(\d{3})\d{4}(\d{4})/, "$1****$2");
};

const sendCode = async () => {
  if (codeText.value !== "获取验证码" || isSending.value) return;
  if (!userInfo.value.mobile) {
    toast("未获取到手机号");
    return;
  }
  isSending.value = true;
  try {
    await userApi.sendCode({ mobile: userInfo.value.mobile, template_code: "user_cancel_account" });
    toast("验证码已发送");
    let count = 60;
    codeText.value = `${count}s`;
    timer = setInterval(() => {
      count--;
      codeText.value = `${count}s`;
      if (count <= 0) {
        clearInterval(timer);
        codeText.value = "获取验证码";
        isSending.value = false;
      }
    }, 1000);
  } catch (e) {
    console.error(e);
    isSending.value = false;
  }
};

const handleConfirmCancel = async () => {
  if (!code.value) {
    toast("请输入验证码");
    return;
  }
  loading.value = true;
  try {
    await userApi.cancelAccount({ captcha: code.value });
    toast("注销成功");
    showVerifyModal.value = false;
    setTimeout(() => {
      loginStore.logout();
      uni.reLaunch({ url: "/pages/login/index" });
    }, 1500);
  } catch (e) {
    console.error(e);
  } finally {
    loading.value = false;
  }
};
</script>

<style lang="scss" scoped>
.border-l {
  border-left: 1rpx solid #eee;
}
</style>
