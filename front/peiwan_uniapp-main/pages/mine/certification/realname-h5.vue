<template>
  <view class="relative bg-fff h-full flex-col">
    <custom-navbar title="实名认证" bgColor="transparent" />
    <image :src="`${uni.$imageURL}/app-static/mine/bg_realname.png`" mode="widthFix" class="w-full absolute top-0 left-0" />
    <view class="mb-40 pt-40 relative z-10 px-30 box-sizing-border">
      <view class="">
        <text class="text-48 font-bold color-blue">平台审核</text>
        <text class="text-48 font-bold color-333">，安全高效</text>
      </view>
      <view class="mt-30 px-20 py-10 round-10 text-32 color-333" style="background-image: linear-gradient(270deg, rgba(255, 255, 255, 0) 0%, #a7ceff 100%); width: 70%">我们为您保驾护航</view>
    </view>
    <view class="p-30 relative z-10 box-sizing-border">
      <view class="w-full bg-fff round-40 px-30 py-40 shadow box-sizing-border">
        <up-form :model="formData" ref="formRef" labelPosition="top" labelWidth="auto" :labelStyle="{ fontSize: '32rpx', paddingBottom: '20rpx' }" errorType="toast">
          <up-form-item label="姓名" prop="cert_name" required borderBottom>
            <up-input v-model="formData.cert_name" placeholder="请输入真实姓名" :customStyle="customInputStyle" border="none"></up-input>
          </up-form-item>
          <up-form-item label="身份证" prop="cert_no" required borderBottom>
            <up-input v-model="formData.cert_no" placeholder="请输入身份证号" :customStyle="customInputStyle" border="none"></up-input>
          </up-form-item>
          <view class="mt-60">
            <custom-button text="提交认证" :loading="loading" @click="submitAuth"></custom-button>
          </view>
        </up-form>
      </view>
      <view class="mt-40 text-28 color-999" style="line-height: 48rpx">
        根据有关部门的规定，本平台用户需要使用有效身份信息进行实名注册，为享受健康网络生活，请用户尽快实名注册，我们承诺严格保护您的个人信息，不会对外泄露
      </view>
    </view>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onReady, onShow } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { useUserStore } from "@/store/user";

const formData = ref({
  cert_name: "",
  cert_no: "",
});
const formRef = ref(null);
const loading = ref(false);
const certifyId = ref("");

const rules = {
  cert_name: {
    type: "string",
    required: true,
    message: "请输入真实姓名",
    trigger: ["blur", "change"],
  },
  cert_no: [
    {
      type: "string",
      required: true,
      message: "请输入身份证号",
      trigger: ["blur", "change"],
    },
    {
      validator: (rule, value, callback) => {
        return uni.$u.test.idCard(value);
      },
      message: "身份证格式不正确",
      trigger: ["blur", "change"],
    },
  ],
};

onReady(() => {
  formRef.value.setRules(rules);
});

const queryResult = async () => {
  if (!certifyId.value) return;
  try {
    const queryRes = await uni.$api.queryRealName({ certify_id: certifyId.value });
    if (queryRes.code === 1) {
      toast("认证成功");
      const userStore = useUserStore();
      userStore.getUser(true);
      setTimeout(() => {
        loading.value = false;
        uni.navigateBack();
      }, 1500);
    } else {
      loading.value = false;
      toast(queryRes.msg || "认证失败");
    }
  } catch (e) {
    loading.value = false;
  }
};

onShow(() => {
  queryResult();
});

const submitAuth = () => {
  if (loading.value) return;
  formRef.value.validate().then(async () => {
    loading.value = true;
    try {
      uni.navigateTo({
        url: "/pages/common/webview",
        params: {
          title: "实名认证",
          formData: formData.value,
          url: "https://realname.playerworld.com",
        },
        events: {
          webviewMessage: (event) => {
            try {
              const parms = JSON.parse(event.parms);
              console.log("realname-h5", parms);
              certifyId.value = parms?.extInfo?.certifyId || "";
              switch (parms.code) {
                case 1000:
                  queryResult();
                  break;
                case 1001:
                  loading.value = false;
                  toast("系统错误");
                  break;
                case 1003:
                  loading.value = false;
                  toast("验证中断");
                  break;
                case 2002:
                  loading.value = false;
                  toast("网络错误");
                  break;
                case 2003:
                  loading.value = false;
                  toast("客户端设备时间错误");
                  break;
                case 2006:
                  loading.value = false;
                  toast("认证失败");
                  break;
                default:
                  break;
              }
            } catch (e) {}
          },
        },
      });
    } catch (e) {
      loading.value = false;
      toast("发起认证失败");
    }
  });
};
</script>

<style lang="scss" scoped></style>
