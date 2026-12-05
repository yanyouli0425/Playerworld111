<template>
  <view class="h-full bg-fff flex-col relative box-sizing-border" style="padding-top: 100rpx">
    <image :src="`${uni.$imageURL}/app-static/login/bg.png`" mode="widthFix" class="absolute top-0 left-0 right-0 bottom-0" style="width: 100%; height: 100%" />
    <view class="flex-1 flex-col items-center px-30 relative z-10 box-sizing-border pt-30">
      <image :src="`${uni.$imageURL}/app-static/login/logo.png`" mode="widthFix" style="width: 200rpx; height: 200rpx" />
      <view class="text-32 color-333 pt-30" style="padding-bottom: 60rpx">Player World</view>
      <view class="w-full">
        <up-form :model="ruleForm" :rules="currentRules" type="number" label-width="auto" label-position="top" ref="formRef" error-type="none">
          <up-form-item prop="mobile">
            <template #label>
              <view class="flex items-center gap-10 mb-30">
                <image :src="`${uni.$imageURL}/app-static/login/mobile.png`" mode="widthFix" class="size-48" />
                <text class="text-28 color-333">手机号</text>
              </view>
            </template>
            <up-input v-model="ruleForm.mobile" placeholder="请输入手机号" border="none" :custom-style="customInputStyle" @confirm="submit"></up-input>
          </up-form-item>

          <!-- 密码登录 -->
          <up-form-item v-if="loginType === 'password'" prop="password">
            <template #label>
              <view class="flex items-center gap-10 mb-30">
                <image :src="`${uni.$imageURL}/app-static/login/password.png`" mode="widthFix" class="size-48" />
                <text class="text-28 color-333">密码</text>
              </view>
            </template>
            <up-input v-model="ruleForm.password" placeholder="请输入密码" border="none" type="password" password :custom-style="customInputStyle" @confirm="submit"></up-input>
          </up-form-item>

          <!-- 验证码登录 -->
          <up-form-item v-if="loginType === 'captcha'" prop="captcha">
            <template #label>
              <view class="flex items-center gap-10 mb-30">
                <image :src="`${uni.$imageURL}/app-static/login/captcha.png`" mode="widthFix" class="size-48" />
                <text class="text-28 color-333">验证码</text>
              </view>
            </template>
            <up-input v-model="ruleForm.captcha" placeholder="请输入验证码" type="number" border="none" :custom-style="customInputStyle" @confirm="submit">
              <template #suffix>
                <up-code ref="uCodeRef" @change="codeChange" seconds="60" changeText="Xs"></up-code>
                <up-button color="#59A3FF" plain shape="circle" :custom-style="{ width: '120rpx', height: '46rpx' }" @tap="getCode">
                  <text class="text-24 color-59A3FF">{{ tips }}</text>
                </up-button>
              </template>
            </up-input>
          </up-form-item>

          <up-form-item>
            <view class="flex items-center justify-between w-full gap-20">
              <text class="text-24 color-blue" @click="switchLoginType">{{ loginType === "password" ? "验证码登录" : "密码登录" }}</text>
              <text class="text-24 color-333" v-if="loginType === 'password'" @click="toRegister('forget')">忘记密码？</text>
            </view>
          </up-form-item>
        </up-form>
      </view>
      <view class="w-full px-40 flex-col items-center gap-40" style="padding-top: 40rpx">
        <up-button color="linear-gradient( 0deg, #92C3FF 0%,#59A3FF 100%)" shape="circle" :loading="submitting" :disabled="submitting" @click="submit">
          <text class="text-32 color-fff">登录</text>
        </up-button>

        <template v-if="loginType === 'password'">
          <up-button color="#f7f8fa" shape="circle" @click="toRegister('register')">
            <text class="text-32 color-333">注册</text>
          </up-button>
        </template>
		<!-- #ifdef APP-PLUS -->
        <text class="text-28 color-666" v-if="canOneClickLogin"  @click="startOneClickLogin">本机号码一键登录</text>
		<!-- #endif -->
        <text class="text-28 color-666" @click="toHome">暂不登录，去首页逛逛</text>
      </view>
    </view>
    <view class="w-full relative z-10">
      <custom-protocol ref="protocolRef" v-model:checked="checked" @submit="submit"></custom-protocol>
    </view>
  </view>
</template>

<script setup>
import { ref, reactive, computed } from "vue";
import { onLoad, onReady } from "@dcloudio/uni-app";
import { test, toast } from "@/uni_modules/uview-plus";
import { useLoginStore } from "@/store/login";
import userApi from "@/api/user";
import { checkAliCloudEnv, initAliSDK, prefetchAliNumber, openAliOneClickLogin } from "@/utils/aliOneClickLogin";

// 登录类型：password-密码登录，captcha-验证码登录
const loginType = ref("password");
const canOneClickLogin = ref(false);

const ruleForm = ref({
  mobile: "",
  password: "",
  captcha: "",
});
const protocolRef = ref(null);
const checked = ref(false);

// 密码登录验证规则
const passwordRules = reactive({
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
  password: [
    {
      required: true,
      message: "请输入密码",
      trigger: ["change", "blur"],
    },
  ],
});

// 验证码登录验证规则
const captchaRules = reactive({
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
});

// 当前使用的验证规则
const currentRules = computed(() => {
  return loginType.value === "password" ? passwordRules : captchaRules;
});
const redirect = ref("");
const formRef = ref(null);
const uCodeRef = ref(null);
const submitting = ref(false);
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
          template_code: "user_login",
        })
        .then((res) => {
          uni.hideLoading();
          toast("验证码已发送");
          uCodeRef.value.start();
        })
        .catch((error) => {
          toast("验证码发送失败");
          uni.hideLoading();
        });
    } else {
      toast("倒计时结束后再发送验证码");
    }
  });
};
// 切换登录方式
const switchLoginType = () => {
  loginType.value = loginType.value === "password" ? "captcha" : "password";
  // 清空表单数据
  ruleForm.value.password = "";
  ruleForm.value.captcha = "";
  // 重新设置验证规则
  uni.nextTick(() => {
    formRef.value?.setRules(currentRules.value);
  });
};

onReady(() => {
  formRef.value?.setRules(currentRules.value);
});

const startOneClickLogin = () => {
  // #ifdef APP-PLUS
  openAliOneClickLogin()
    .then(() => {
      toast("登录成功");
    })
    .catch((err) => {
      console.log("一键登录异常:", err.message);
      // 如果是用户点击了切换登录方式、取消，就停留在当前页面（账号密码登录）
    });
  // #endif
};

onLoad((option) => {
  redirect.value = option.redirect || "";
  // #ifdef APP-PLUS
  initAliSDK();
  checkAliCloudEnv()
    .then(() => {
      canOneClickLogin.value = true;
      prefetchAliNumber();
      // 默认先一键登录，延迟一点确保页面渲染
      setTimeout(() => {
        startOneClickLogin();
      }, 200);
    })
    .catch((err) => {
      console.log("一键登录环境检查失败:", err.message);
    });
  // #endif
});
const submit = () => {
  if (submitting.value) return;
  formRef.value
    ?.validate()
    .then(async () => {
      if (!checked.value) return protocolRef.value.open();
      const loginStore = useLoginStore();
      submitting.value = true;
      try {
        await loginStore.login({
          redirect: redirect.value,
          mobile: ruleForm.value.mobile,
          ...(loginType.value === "password" ? { password: ruleForm.value.password } : { captcha: ruleForm.value.captcha }),
          loginType: loginType.value === "password" ? 1 : 2,
          keep: 1,
        });
      } finally {
        submitting.value = false;
      }
    })
    .catch((error) => {
      toast(error[0].message);
    });
};
const toRegister = (type) => {
  uni.navigateTo({ url: "/pages/login/register", params: { type } });
};
const toHome = () => {
  uni.reLaunch({ url: "/pages/home/index" });
};
</script>
