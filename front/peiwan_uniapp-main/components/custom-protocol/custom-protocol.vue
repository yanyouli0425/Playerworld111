<template>
  <view class="pb-40 f-c-c">
    <up-checkbox shape="circle" name="agree" size="36rpx" :activeColor="primaryColor" usedAlone v-model:checked="isChecked" @change="checkChange">
      <template v-slot:label>
        <view class="text-28 color-333">
          我已阅读并同意
          <text :style="{ color: primaryColor }" @click.stop="toProtocol(1)">《用户协议》</text>
          和
          <text :style="{ color: primaryColor }" @click.stop="toProtocol(2)">《隐私协议》</text>
        </view>
      </template>
    </up-checkbox>
    <view class="">
      <custom-modal v-model:show="show" :asyncClose="false" :open-type="openType" cancelText="不同意" confirmText="同意" @confirm="confirm" @getPhoneNumber="getphonenumber">
        <view class="text-24 color-333 text-center">
          我已阅读并同意
          <text :style="{ color: primaryColor }" @click.stop="toProtocol(1)">《用户协议》</text>
          <br />
          和
          <text :style="{ color: primaryColor }" @click.stop="toProtocol(2)">《隐私协议》</text>
        </view>
      </custom-modal>
    </view>
  </view>
</template>

<script setup>
import { ref, watch } from "vue";
import { props as componentProps } from "./props.js";
const props = defineProps(componentProps);
const emit = defineEmits(["submit", "update:checked", "getPhoneNumber"]);
const isChecked = ref(false);
const show = ref(false);
watch(
  () => props.checked,
  (newVal) => {
    if (isChecked.value !== newVal) isChecked.value = newVal;
  },
  {
    immediate: true,
  },
);
const open = () => {
  show.value = true;
};
const checkChange = (event) => {
  emit("update:checked", event);
};
const confirm = () => {
  show.value = false;
  isChecked.value = true;
  emit("update:checked", true);
  emit("submit");
};
const getphonenumber = (event) => {
  emit("getPhoneNumber", event);
};
const toProtocol = (type) => {
  console.log(type);
  uni.navigateTo({
    url: "/pages/login/protocol",
    params: { type },
  });
};
defineExpose({
  open,
});
</script>
