<template>
  <custom-modal v-model:show="model" title="" modalButtonType="button" confirmText="我知道了" :showCancelButton="false" round="20rpx" @confirm="close">
    <view class="flex-col items-center pt-30 pb-20">
      <text class="text-32 color-333 pb-10">您已开启青少年模式</text>
      <text class="text-32 color-333">青少年模式下不支持支付</text>
    </view>
  </custom-modal>
</template>

<script setup>
import { computed } from "vue";
import { props } from "./props";

const propsDef = defineProps(props);
const emit = defineEmits(["update:show"]);

const model = computed({
  get: () => propsDef.show,
  set: (v) => emit("update:show", v),
});

const close = () => {
  emit("update:show", false);
};
</script>

