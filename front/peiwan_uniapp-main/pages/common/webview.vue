<template>
  <view class="bg-fff h-full flex-col">
    <custom-navbar :title="title" rightText="关闭" @rightClick="close" />
    <up-loading-page :loading="loading"></up-loading-page>
    <web-view :src="src" :fullscreen="false" :webview-styles="{ width: '100%', height: '100%', progress: true }" @error="onError" @load="onLoadHtml" @message="onMessage" />
  </view>
</template>

<script setup>
import { ref, getCurrentInstance } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { useLoginStore } from "@/store/login";

const src = ref("");
const title = ref("");
const parms = ref("");
const loading = ref(true);

let openerEventChannel;
const onLoadHtml = () => {
  loading.value = false;
};
onLoad((options) => {
  try {
    const instance = getCurrentInstance().proxy;
    openerEventChannel = instance.getOpenerEventChannel();
  } catch (e) {}
  title.value = options?.title ? decodeURIComponent(options.title) : "";
  const baseUrl = options?.url ? decodeURIComponent(options.url) : "";
  if (!baseUrl) {
    src.value = "";
    return;
  }
  /** 完整 URL 已拼好（如钻石充值 H5：含 token、api_base），不再追加实名参数 */
  const useAsIs = String(options?.useAsIs || "") === "1";
  if (useAsIs) {
    src.value = baseUrl;
    console.log("webview useAsIs", title.value, src.value?.slice?.(0, 120));
    return;
  }
  const formData = options?.formData ? JSON.parse(decodeURIComponent(options.formData)) : {};
  const certName = formData?.cert_name ?? "";
  const certNo = formData?.cert_no ?? "";
  const loginStore = useLoginStore();
  const token = loginStore.token || "";
  const params = [`cert_name=${encodeURIComponent(String(certName))}`, `cert_no=${encodeURIComponent(String(certNo))}`, `token=${encodeURIComponent(String(token))}`];
  const joiner = baseUrl.includes("?") ? "&" : "?";
  src.value = `${baseUrl}${joiner}${params.join("&")}`;
  console.log("formData1", formData, src.value, title.value);
});

const close = () => {
  uni.navigateBack();
};

const onMessage = (e) => {
  const data = e?.detail?.data;
  const payload = Array.isArray(data) ? data[0] : data;
  const p = payload?.parms ?? payload?.response ?? payload?.data ?? payload;
  parms.value = typeof p === "string" ? p : JSON.stringify(p || "");
  console.log("webviewMessage", parms.value);
  try {
    openerEventChannel?.emit?.("webviewMessage", { parms: parms.value, raw: payload });
  } catch (err) {}
};

const onError = () => {
  console.log("formData2", "页面加载失败");

  toast("页面加载失败");
};
</script>

<style lang="scss" scoped></style>
