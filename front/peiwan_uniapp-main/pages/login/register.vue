<template>
  <view class="h-full bg-fff flex-col">
    <custom-navbar title=" " />
    <view class="flex-1 flex-col items-center px-30">
      <template v-if="loginType === 'register'">
        <view class="text-40 color-333 font-bold pt-60 pb-20">用户注册</view>
        <view class="text-28 color-666 pb-100">请填写以下信息完成注册</view>
      </template>
      <template v-if="loginType === 'forget'">
        <view class="text-40 color-333 font-bold pt-60 pb-20">忘记密码</view>
        <view class="text-28 color-666 pb-100">请填写以下信息完成重置密码</view>
      </template>

      <view class="w-full">
        <up-form :model="ruleForm" :rules="rules" label-width="0" ref="formRef" error-type="none">
          <up-form-item prop="mobile">
            <up-input v-model="ruleForm.mobile" placeholder="请输入手机号" border="none"
              :custom-style="customInputStyle"></up-input>
          </up-form-item>
          <up-form-item prop="captcha">
            <up-input v-model="ruleForm.captcha" placeholder="请输入验证码" border="none" :custom-style="customInputStyle">
              <template #suffix>
                <up-code ref="uCodeRef" @change="codeChange" seconds="60" changeText="Xs"></up-code>
                <up-button color="#59A3FF" plain shape="circle" :custom-style="{ width: '120rpx', height: '46rpx' }"
                  @tap="getCode">
                  <text class="text-24 color-blue">{{ tips }}</text>
                </up-button>
              </template>
            </up-input>
          </up-form-item>
          <!-- 密码登录 -->
          <up-form-item prop="password">
            <up-input v-model="ruleForm.password" placeholder="请输入新密码" border="none" type="password" password
              :custom-style="customInputStyle"></up-input>
          </up-form-item>
          <!-- 密码登录 -->
          <up-form-item prop="password_confirm">
            <up-input v-model="ruleForm.password_confirm" placeholder="请再次输入新密码" border="none" type="password" password
              :custom-style="customInputStyle"></up-input>
          </up-form-item>
          <!-- 密码登录 -->
          <up-form-item v-if="loginType === 'register'">
            <up-input v-model="ruleForm.invite_code" placeholder="请输入推荐码(选填)" border="none"
              :custom-style="customInputStyle"></up-input>
          </up-form-item>
        </up-form>
      </view>
      <view class="w-full px-40 flex-col items-center gap-40 pt-40">
        <up-button color="linear-gradient( 0deg, #92C3FF 0%,#59A3FF 100%)" shape="circle" :loading="loading"
          @click="submit">
          <text class="text-32 color-fff">{{ loginType === "register" ? "注册并登录" : "确认重置" }}</text>
        </up-button>
      </view>
      <view class="w-full mt-30">
        <custom-protocol ref="protocolRef" v-model:checked="checked" @submit="submit"></custom-protocol>
      </view>
    </view>
  </view>
</template>

<script setup>
import { ref, reactive } from "vue";
import { onLoad, onReady } from "@dcloudio/uni-app";
import { test, toast } from "@/uni_modules/uview-plus";
import { pageRoutes } from "@/config.js";
import { useLoginStore } from "@/store/login";
import userApi from "@/api/user";
const loading = ref(false);
// 登录类型：password-密码登录，captcha-验证码登录
const loginType = ref("password");

const ruleForm = ref({
  mobile: "",
  captcha: "",
  password: "",
  password_confirm: "",
  invite_code: "",
});
const protocolRef = ref(null);
const checked = ref(false);
// 密码登录验证规则
const rules = reactive({
  mobile: [
    {
      required: true,
      message: "请输入手机号",
      trigger: ["change", "blur"],
    },
    {
      validator: (rule, value, callback) => test.mobile(value),
      message: "请输入正确格式的手机号码",
      trigger: ["change", "blur"],
    },
  ],
  captcha: [
    {
      required: true,
      message: "请输入验证码",
      trigger: ["change", "blur"],
    },
  ],
  password: [
    {
      required: true,
      message: "请输入密码",
      trigger: ["change", "blur"],
    },
  ],
  password_confirm: [
    {
      required: true,
      message: "请再次输入密码",
      trigger: ["change", "blur"],
    },
    {
      validator: (rule, value, callback) => value === ruleForm.value.password,
      message: "两次输入的密码不一致",
      trigger: ["change", "blur"],
    },
  ],
});

const redirect = ref("");
const formRef = ref(null);
const uCodeRef = ref(null);
const tips = ref("获取验证码");
const codeChange = (text) => {
  if (text.includes("获取")) {
    tips.value = "获取";
  } else {
    tips.value = text;
  }
};
const getCode = async () => {
  formRef.value?.validateField("mobile", (res) => {
    if (res.length > 0) return toast(res[0].message);
    if (uCodeRef.value.canGetCode) {
      uni.showLoading({
        title: "正在获取验证码",
      });
      userApi
        .sendCode({
          mobile: ruleForm.value.mobile,
          template_code: loginType.value === "password" ? "user_retrieve_pwd" : "user_register",
        })
        .then((res) => {
          uni.hideLoading();
          toast("验证码已发送");
          uCodeRef.value.start();
        })
        .catch((error) => {
          toast(error.message);
          uni.hideLoading();
        });
    } else {
      toast("倒计时结束后再发送验证码");
    }
  });
};

onReady(() => {
  formRef.value?.setRules(rules);
});
onLoad((option) => {
  redirect.value = option.redirect || "";
  loginType.value = option.type || "register";
});
const submit = () => {
  formRef.value
    ?.validate()
    .then(() => {
      if (!checked.value) return protocolRef.value.open();
      loading.value = true;
      if (loginType.value === "forget") {
        userApi
          .retrievePassword({
            type: "mobile",
            account: ruleForm.value.mobile,
            captcha: ruleForm.value.captcha,
            password: ruleForm.value.password,
          })
          .then((res) => {
            toast("密码重置成功");
            setTimeout(() => {
              uni.navigateBack();
            }, 1500);
          })
          .finally(() => {
            loading.value = false;
          });
      } else {
        userApi
          .mobileRegister({
            mobile: ruleForm.value.mobile,
            password: ruleForm.value.password,
            captcha: ruleForm.value.captcha,
            invite_code: ruleForm.value.invite_code,
          })
          .then((res) => {
            const loginStore = useLoginStore();
            loginStore.setToken(res.data.userInfo.token, res.data.userInfo.refresh_token);
            uni.reLaunch({ url: pageRoutes.home });
          })
          .finally(() => {
            loading.value = false;
          });
      }
    })
    .catch((error) => {
      toast(error[0].message);
    });
};
const toHome = () => {
  uni.reLaunch({ url: "/pages/home/index" });
};
</script>
