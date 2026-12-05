<template>
  <view class="h-full bg-fff flex-col">
    <custom-navbar title="修改密码" />
    <view class="flex-1 flex-col items-center px-30 pt-100">
      <view class="mb-60 flex-col items-center">
        <text class="text-40 color-333 mb-20">检验您当前登录的手机号为</text>
        <text class="text-40 color-333 font-bold">{{ maskedMobile }}</text>
      </view>

      <view class="w-full">
        <up-form :model="ruleForm" :rules="rules" label-width="0" ref="formRef" error-type="toast">
          <up-form-item prop="captcha">
            <up-input v-model="ruleForm.captcha" placeholder="请输入验证码" border="none" :custom-style="customInputStyle">
              <template #suffix>
                <up-code ref="uCodeRef" @change="codeChange" seconds="60" changeText="Xs"></up-code>
                <up-button color="#59A3FF" plain shape="circle" :custom-style="{ width: '120rpx', height: '46rpx' }" @tap="getCode">
                  <text class="text-24 color-59A3FF">{{ tips }}</text>
                </up-button>
              </template>
            </up-input>
          </up-form-item>

          <up-form-item prop="newPassword">
            <up-input v-model="ruleForm.newPassword" placeholder="请输入新密码" border="none" type="password" password :custom-style="customInputStyle"></up-input>
          </up-form-item>

          <up-form-item prop="confirmPassword">
            <up-input v-model="ruleForm.confirmPassword" placeholder="请再次输入新密码" border="none" type="password" password :custom-style="customInputStyle"></up-input>
          </up-form-item>
        </up-form>
      </view>

      <view class="w-full px-40 flex-col items-center gap-40 pt-80">
        <up-button color="linear-gradient( 0deg, #92C3FF 0%,#59A3FF 100%)" shape="circle" :loading="loading" @click="submit">
          <text class="text-32 color-fff">确定</text>
        </up-button>
        <custom-modal v-model:show="tipsShow" content="密码修改成功，请重新登录" @confirm="handleConfirm" @cancel="handleCancel"></custom-modal>
      </view>
    </view>
  </view>
</template>

<script setup>
import { ref, reactive, computed } from "vue";
import { onReady } from "@dcloudio/uni-app";
import { toast } from "@/uni_modules/uview-plus";
import { useUserStore } from "@/store/user";
import userApi from "@/api/user";
import { useLoginStore } from "@/store/login";
const loginStore = useLoginStore();
const userStore = useUserStore();
const loading = ref(false);
const formRef = ref(null);
const uCodeRef = ref(null);
const tips = ref("获取验证码");

const ruleForm = reactive({
  captcha: "",
  newPassword: "",
  confirmPassword: "",
});

const mobile = computed(() => userStore.userinfo.mobile || "");

const maskedMobile = computed(() => {
  const m = mobile.value;
  if (!m) return "";
  return m.replace(/(\d{3})\d{4}(\d{4})/, "$1****$2");
});

const rules = reactive({
  captcha: [
    {
      required: true,
      message: "请输入验证码",
      trigger: ["change", "blur"],
    },
  ],
  newPassword: [
    {
      required: true,
      message: "请输入新密码",
      trigger: ["change", "blur"],
    },
  ],
  confirmPassword: [
    {
      required: true,
      message: "请再次输入新密码",
      trigger: ["change", "blur"],
    },
    {
      validator: (rule, value, callback) => value === ruleForm.newPassword,
      message: "两次输入的密码不一致",
      trigger: ["change", "blur"],
    },
  ],
});

const codeChange = (text) => {
  if (text.includes("获取")) {
    tips.value = "获取";
  } else {
    tips.value = text;
  }
};

const getCode = async () => {
  if (!mobile.value) return toast("获取手机号失败，请重新登录");

  if (uCodeRef.value.canGetCode) {
    uni.showLoading({
      title: "正在获取验证码",
    });
    userApi
      .sendCode({
        mobile: mobile.value,
        template_code: "user_change_password", // 假设模板码为 user_change_pwd
      })
      .then((res) => {
        uni.hideLoading();
        toast("验证码已发送");
        uCodeRef.value.start();
      })
      .catch((error) => {
        uni.hideLoading();
      });
  } else {
    toast("倒计时结束后再发送验证码");
  }
};
const tipsShow = ref(false);

const submit = () => {
  formRef.value
    ?.validate()
    .then(() => {
      loading.value = true;
      userApi
        .changePassword({
          mobile: mobile.value,
          newPassword: ruleForm.newPassword,
          captcha: ruleForm.captcha,
        })
        .then((res) => {
          tipsShow.value = true;
        })
        .finally(() => {
          loading.value = false;
        });
    })
    .catch((error) => {
      console.log(error);
    });
};
const handleConfirm = () => {
  loginStore.clearStorage();
};
const handleCancel = () => {
  loginStore.clearStorage(false);
  uni.reLaunch({ url: "/pages/mine/index" });
};
onReady(() => {
  formRef.value?.setRules(rules);
});
</script>

<style scoped lang="scss"></style>
