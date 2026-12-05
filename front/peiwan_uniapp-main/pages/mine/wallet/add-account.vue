<template>
  <view class="h-full bg-fff flex-col">
    <custom-navbar :title="pageTitle"></custom-navbar>

    <view class="bg-fff round-20 p-30">
      <view class="text-40 font-bold color-333 mb-30">{{ form.id ? "编辑" : "添加" }}收款账号</view>

      <view class="mb-40 text-28 color-999">
        {{ tipText }}
      </view>

      <up-form :model="form" ref="uForm" :rules="rules" errorType="toast" labelPosition="top" labelWidth="auto">
        <!-- 真实姓名 (通用) -->
        <up-form-item label="真实姓名" prop="real_name" ref="item1">
          <up-input v-model="form.real_name" placeholder="请输入真实姓名" border="none" :custom-style="inputStyle"></up-input>
        </up-form-item>

        <!-- 支付宝特有字段 -->
        <template v-if="isAlipay">
          <up-form-item label="支付宝账户" prop="account">
            <up-input v-model="form.account" placeholder="请输入本人支付宝账号" border="none" :custom-style="inputStyle"></up-input>
          </up-form-item>
        </template>

        <!-- 微信特有字段 -->
        <template v-else-if="isWechat">
          <up-form-item label="手机号" prop="mobile">
            <up-input v-model="form.mobile" placeholder="请输入" border="none" type="number" :custom-style="inputStyle"></up-input>
          </up-form-item>
        </template>

        <!-- 银行卡特有字段 -->
        <template v-else>
          <up-form-item label="银行名称" prop="bank_name">
            <up-input v-model="form.bank_name" placeholder="请输入银行名称" border="none" :custom-style="inputStyle"></up-input>
          </up-form-item>
          <up-form-item label="银行卡号" prop="bank_account">
            <up-input v-model="form.bank_account" placeholder="请输入银行卡号" border="none" type="number" :custom-style="inputStyle"></up-input>
          </up-form-item>
          <up-form-item label="手机号" prop="mobile">
            <up-input v-model="form.mobile" placeholder="请输入预留手机号" border="none" type="number" :custom-style="inputStyle"></up-input>
          </up-form-item>
        </template>

        <up-form-item v-if="!isBank" label="收款码" prop="qr_code">
          <custom-upload ref="qrCodeUpload" v-model="form.qr_code" :limit="1" :maxSize="5" bg-image="upload_2" size="216rpx"></custom-upload>
        </up-form-item>

        <up-form-item label="是否默认" prop="is_default" label-position="left">
          <view class="w-full flex justify-end">
            <up-switch v-model="form.is_default" activeColor="#59a3ff" inactiveColor="#e5e9ef" size="24"></up-switch>
          </view>
        </up-form-item>
      </up-form>

      <view class="mt-60">
        <custom-button text="提交" @click="submit" :loading="loading"></custom-button>
      </view>

      <!-- 支付宝提示 -->
      <view v-if="isAlipay" class="mt-40 text-24 color-999 leading-40">
        提醒：
        <br />
        请确保添加的支付宝账号真实姓名与展示的真实姓名一致，否则将影响您的提现到账情况
      </view>
    </view>
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad, onReady } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { debounce } from "@/uni_modules/uview-plus";

const type = ref("alipay"); // alipay | wechat | bank
const loading = ref(false);
const uForm = ref(null);
const qrCodeUpload = ref(null); // 收款码上传组件引用

const form = ref({
  real_name: "",
  account: "",
  mobile: "",
  qr_code: [], // custom-upload v-model expects array
  bank_name: "",
  bank_account: "",
  is_default: false,
});

const isWechat = computed(() => type.value === "wechat");
const isAlipay = computed(() => type.value === "alipay");
const isBank = computed(() => type.value === "bank");
const pageTitle = computed(() => {
  if (isWechat.value) return "绑定微信";
  if (isBank.value) return "绑定银行卡";
  return "绑定支付宝";
});
const tipText = computed(() => {
  if (isWechat.value) return "请绑定本人微信账号";
  if (isBank.value) return "请绑定本人银行卡";
  return "请绑定本人支付宝账号";
});

const inputStyle = {
  backgroundColor: "#F7F8FA",
  borderRadius: "16rpx",
  padding: "24rpx",
  height: "auto",
};

const rules = computed(() => {
  const commonRules = {
    real_name: [{ required: true, message: "请输入真实姓名", trigger: ["blur", "change"] }],
  };

  if (isWechat.value) {
    return {
      ...commonRules,
      qr_code: [{ type: "array", required: true, message: "请上传收款码", trigger: ["change"] }],
      mobile: [
        { required: true, message: "请输入手机号", trigger: ["blur", "change"] },
        { pattern: /^1[3-9]\d{9}$/, message: "手机号格式不正确", trigger: ["change", "blur"] },
      ],
    };
  }

  if (isBank.value) {
    return {
      ...commonRules,
      bank_name: [{ required: true, message: "请输入银行名称", trigger: ["blur", "change"] }],
      bank_account: [
        { required: true, message: "请输入银行卡号", trigger: ["blur", "change"] },
        { pattern: /^\d{10,30}$/, message: "银行卡号格式不正确", trigger: ["blur", "change"] },
      ],
      mobile: [
        { required: true, message: "请输入手机号", trigger: ["blur", "change"] },
        { pattern: /^1[3-9]\d{9}$/, message: "手机号格式不正确", trigger: ["change", "blur"] },
      ],
    };
  }

  return {
    ...commonRules,
    qr_code: [{ type: "array", required: true, message: "请上传收款码", trigger: ["change"] }],
    account: [{ required: true, message: "请输入支付宝账号", trigger: ["blur", "change"] }],
  };
});

const normalizeQrCode = () => {
  const v = form.value.qr_code;
  if (Array.isArray(v)) return;
  if (v) {
    form.value.qr_code = [v];
  } else {
    form.value.qr_code = [];
  }
};

onLoad((options) => {
  if (options.type) {
    type.value = decodeURIComponent(options.type);
  }
  if (options.item) {
    form.value = JSON.parse(decodeURIComponent(options.item));
    form.value.is_default = form.value.is_default === 1;
    normalizeQrCode();
  } else {
    normalizeQrCode();
  }
});

onReady(() => {
  if (uForm.value) {
    uForm.value.setRules(rules.value);
  }
});

const submit = () => {
  debounce(
    () => {
      if (!uForm.value?.validate) {
        toast("表单未初始化");
        return;
      }
      uForm.value
        .validate()
        .then(async () => {
          if (loading.value) return;
          const params = {
            ...(form.value.id ? { account_id: form.value.id } : {}),
            type: type.value,
            real_name: form.value.real_name,
            is_default: form.value.is_default ? 1 : 0,
          };

          if (isBank.value) {
            params.bank_name = form.value.bank_name;
            params.bank_account = form.value.bank_account;
            params.mobile = form.value.mobile;
          } else if (isWechat.value) {
            const uploadStatus = qrCodeUpload.value?.validate?.();
            if (!uploadStatus) return;
            params.qr_code = form.value.qr_code[0];
            params.mobile = form.value.mobile;
          } else {
            const uploadStatus = qrCodeUpload.value?.validate?.();
            if (!uploadStatus) return;
            params.qr_code = form.value.qr_code[0];
            params.account = form.value.account;
          }

          loading.value = true;
          try {
            if (form.value.id) {
              await uni.$api.editPaymentAccount(params);
              toast("编辑成功");
            } else {
              await uni.$api.addPaymentAccount(params);
              toast("绑定成功");
            }
            setTimeout(() => {
              uni.navigateBack();
            }, 1500);
          } catch (e) {
            loading.value = false;
          }
        })
        .catch(() => {});
    },
    500,
    true,
  );
};
</script>

<style lang="scss" scoped></style>
