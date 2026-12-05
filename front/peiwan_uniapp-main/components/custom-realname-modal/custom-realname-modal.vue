<template>
  <custom-modal v-model:show="model" title="" modalButtonType="button" confirmText="去认证" :showCancelButton="false" round="20rpx" @confirm="goAuth">
    <view class="flex-col items-center pt-30 pb-20">
      <text class="text-32 color-333 pb-10">您还未实名认证</text>
      <text class="text-32 color-333">请实名认证之后再进行支付</text>
    </view>
  </custom-modal>
</template>

<script setup>
import { computed } from "vue";

const props = defineProps({
  show: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(["update:show"]);

const model = computed({
  get: () => props.show,
  set: (v) => emit("update:show", v),
});

const goAuth = () => {
  emit("update:show", false);
  let url = "/pages/mine/certification/realname";
  try {
    const p = uni.getSystemInfoSync().platform;
    if (p === "ios") url = "/pages/mine/certification/realname-h5";
  } catch (e) {}
  uni.navigateTo({
    url,
  });
};
</script>

<style lang="scss" scoped></style>
