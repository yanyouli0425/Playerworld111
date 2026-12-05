<template>
  <view>
    <template v-if="disabled">
      <up-avatar :src="avatarUrl" :shape="shape" :size="addUnit(size)"></up-avatar>
    </template>
    <template v-else>
      <view class="avatar-wrapper" @click="chooseCustomImage">
        <up-avatar :src="avatarUrl" :shape="shape" :size="addUnit(size)"></up-avatar>
      </view>
      <up-cropper
        ref="customCropperRef"
        :canChangeSize="false"
        areaWidth="750rpx"
        areaHeight="750rpx"
        exportWidth="750rpx"
        exportHeight="750rpx"
        @chooseImage="onAvatarAvtinit"
        @confirm="onAvatarConfirm"></up-cropper>
    </template>
  </view>
</template>

<script setup>
import { ref, watch } from "vue";
import { props as componentProps } from "./props.js";
import { addUnit } from "@/utils/mixins.js";
import { uploadFilePromise } from "@/utils/upload";
import { filesKey } from "@/config";
import { ensurePermission } from "@/utils/permission";

const props = defineProps(componentProps);
const emit = defineEmits(["update:src", "update:loading"]);
const customCropperRef = ref(null);
const avatarUrl = ref();
watch(
  () => props.src,
  (newVal, oldVal) => {
    if (newVal !== oldVal) {
      avatarUrl.value = `${uni.$imageURL}${newVal}`;
    }
  },
  { immediate: true },
);
const chooseCustomImage = async () => {
  const ok = await ensurePermission("CAMERA_ALBUM");
  if (!ok) return;
  customCropperRef.value.chooseImage(0, {
    canChangeSize: true,
    areaWidth: "750rpx",
    areaHeight: "750rpx",
    exportWidth: "750rpx",
    exportHeight: "750rpx",
  });
};
const onAvatarConfirm = async (rsp) => {
  emit("update:loading", true);
  try {
    const res = await uploadFilePromise(rsp.path);
    emit("update:src", res[filesKey.url]);
  } catch (error) {
    console.error(error);
  } finally {
    emit("update:loading", false);
  }
};
</script>
