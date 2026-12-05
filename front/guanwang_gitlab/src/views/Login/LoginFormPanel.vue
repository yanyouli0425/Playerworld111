<template>
  <div>
    <div class="text-[22px] font-semibold text-[#333]">
      {{ mode === "captcha" ? "验证码登录" : "密码登录" }}
    </div>

    <div class="mt-8 flex w-full flex-col gap-5">
      <el-input v-model="form.mobile" class="el-input-height-48 el-input-radius-14" placeholder="请输入手机号" maxlength="11" @keyup.enter="onSubmit" />

      <el-input v-if="mode === 'captcha'" v-model="form.captcha" class="el-input-height-48 el-input-radius-14 captcha" placeholder="请输入验证码" maxlength="6" @keyup.enter="onSubmit">
        <template #suffix>
          <div
            class="flex h-8 cursor-pointer select-none items-center justify-center rounded-lg bg-[#59A3FF] px-4 text-xs text-white"
            :class="countdown > 0 ? 'pointer-events-none opacity-60' : ''"
            @click="onSendCode"
          >
            {{ countdown > 0 ? `${countdown}s` : "获取验证码" }}
          </div>
        </template>
      </el-input>

      <el-input v-else v-model="form.password" class="el-input-height-48 el-input-radius-14" placeholder="请输入密码" type="password" show-password @keyup.enter="onSubmit" />
    </div>

    <div class="mt-6 flex w-full items-center justify-between text-sm">
      <button class="cursor-pointer text-[#59A3FF]" type="button" @click="toggleMode">
        {{ mode === "captcha" ? "密码登录" : "验证码登录" }}
      </button>
    </div>

    <label class="mt-6 flex cursor-pointer items-start gap-2 text-xs text-slate-600">
      <input v-model="agreed" type="checkbox" class="mt-0.5 shrink-0" @click.stop />
      <span class="leading-relaxed">
        我已阅读并同意
        <a :href="USER_AGREEMENT_URL" target="_blank" rel="noopener noreferrer" class="text-[#59a3ff] hover:underline" @click.stop>《用户协议》</a>
        与
        <a :href="PRIVACY_POLICY_URL" target="_blank" rel="noopener noreferrer" class="text-[#59a3ff] hover:underline" @click.stop>《隐私政策》</a>
      </span>
    </label>

    <button type="button" class="mt-6 flex h-11 w-full items-center justify-center rounded-[10px] bg-[#59A3FF] text-white transition disabled:opacity-60" :disabled="submitting" @click="onSubmit">
      {{ submitting ? "登录中..." : "立即登录" }}
    </button>
  </div>
</template>

<script setup lang="ts">
import { onBeforeUnmount, reactive, ref } from "vue";
import { ElMessage } from "element-plus";
import { useLoginStore } from "@/store/login";
import { sendCode } from "@/api/user";
import { isMobileValid } from "@/utils/common";
import { PRIVACY_POLICY_URL, USER_AGREEMENT_URL } from "@/constants/agreement";

const props = defineProps<{ redirect?: string }>();
const emit = defineEmits<{ (e: "success"): void }>();

type LoginMode = "captcha" | "password";
const mode = ref<LoginMode>("captcha");
const agreed = ref(false);
const submitting = ref(false);
const form = reactive({ mobile: "", captcha: "", password: "" });
let timer: number | null = null;
const countdown = ref(0);
const loginStore = useLoginStore();

onBeforeUnmount(() => {
  if (timer) window.clearInterval(timer);
});

const startCountdown = (seconds: number) => {
  countdown.value = seconds;
  if (timer) window.clearInterval(timer);
  timer = window.setInterval(() => {
    countdown.value -= 1;
    if (countdown.value <= 0 && timer) {
      window.clearInterval(timer);
      timer = null;
    }
  }, 1000);
};

const onSendCode = async () => {
  if (!isMobileValid(form.mobile)) {
    ElMessage.error("请输入正确手机号");
    return;
  }
  if (countdown.value > 0) return;
  await sendCode({ mobile: form.mobile.trim(), template_code: "user_login" });
  ElMessage.success("验证码已发送");
  startCountdown(60);
};

const toggleMode = () => {
  mode.value = mode.value === "captcha" ? "password" : "captcha";
  form.captcha = "";
  form.password = "";
};

const onSubmit = async () => {
  if (!isMobileValid(form.mobile)) {
    ElMessage.error("请输入正确手机号");
    return;
  }
  if (mode.value === "captcha" && !String(form.captcha).trim()) {
    ElMessage.error("请输入验证码");
    return;
  }
  if (mode.value === "password" && !String(form.password).trim()) {
    ElMessage.error("请输入密码");
    return;
  }
  if (!agreed.value) {
    ElMessage.warning("请先阅读并同意用户协议与隐私政策");
    return;
  }
  if (submitting.value) return;
  submitting.value = true;
  try {
    await loginStore.login({
      mobile: form.mobile.trim(),
      loginType: mode.value === "password" ? 1 : 2,
      ...(mode.value === "password" ? { password: form.password } : { captcha: form.captcha }),
      keep: 1,
    });
    ElMessage.success("登录成功");
    emit("success");
  } finally {
    submitting.value = false;
  }
};
</script>
<style lang="scss" scoped>
.captcha {
  padding-right: 0 !important;
  :deep(.el-input__wrapper) {
    padding-right: 0 !important;
  }
}
</style>
