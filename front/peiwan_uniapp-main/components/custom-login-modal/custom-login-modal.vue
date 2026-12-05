<template>
  <view>
    <custom-modal v-model:show="show" :width="580" content="请登录后操作" :closeOnClickOverlay="false" confirm-text="立即登录" z-index="99999999" @close="cancel" @cancel="cancel" @confirm="confirm" />
  </view>
</template>

<script setup>
import { ref, computed, nextTick, watch } from "vue";
import { useModalStore } from "@/store/modal";
import { useLoginStore } from "@/store/login";
import { getPageStack } from "@/utils/common.js";
import { pageRoutes } from "@/config.js";

const modalStore = useModalStore();
const loginStore = useLoginStore();

const show = ref(false);
const status = computed(() => modalStore.status);

watch(
  status,
  (newVal) => {
    nextTick(() => (show.value = newVal));
  },
  { immediate: true },
);

const confirm = async () => {
  try {
    await Promise.all([modalStore.clearStatus(), loginStore.clearStorage()]);
    const currentRoute = getPageStack();
    navigateToLogin(currentRoute);
  } catch (error) {
    navigateToLogin();
  }
};

const navigateToLogin = (redirectRoute = "") => {
  // uni.redirectTo 不支持 params，需拼接到 url
  let url = pageRoutes.login;
  if (redirectRoute) url += `?redirect=/${redirectRoute}`;
  uni.redirectTo({ url: url });
};

const cancel = () => modalStore.clearStatus();
</script>

<style lang="scss" scoped></style>
