<template>
  <view class="custom-upload select-none" @tap.stop>
    <up-upload ref="uploadRef" :fileList="innerFileList" :name="name" :accept="accept" :multiple="multiple"
      :maxCount="disabled ? innerFileList.length : limit" :disabled="disabled" :previewImage="true"
      :deletable="!disabled" :maxSize="Number(maxSize) * 1048576" @afterRead="afterRead" @delete="deleteFile"
      @oversize="oversize" :width="addUnit(width || size)" :height="addUnit(height || size)">
      <view @tap.stop="handleChoose">
        <image :src="`${uni.$imageURL}/app-static/common/${bgImage}.png`"
          :style="{ width: addUnit(width || size), height: addUnit(height || size) }" mode="widthFix" />
      </view>
    </up-upload>
  </view>
</template>

<script setup>
import { ref, watch, nextTick } from "vue";
import { props as componentProps } from "./props.js";
import { addUnit } from "@/utils/mixins.js";
import { toast } from "@/utils/common";
import { uploadFilePromise } from "@/utils/upload";
import { filesKey, imageURL } from "@/config";
import { ensurePermission } from "@/utils/permission";

const props = defineProps(componentProps);
const emit = defineEmits(["update:modelValue", "update:loading", "change"]);

const uploadRef = ref(null);
const innerFileList = ref([]);
const isInnerChange = ref(false);

const validate = () => {
  const uploadingIndex = innerFileList.value.findIndex((item) => item.status === "uploading");
  if (uploadingIndex !== -1) {
    toast("文件正在上传中，请稍后");
    return false;
  }

  const failedIndices = [];
  innerFileList.value.forEach((item, index) => {
    if (item.status === "failed") {
      failedIndices.push(index + 1);
    }
  });

  if (failedIndices.length > 0) {
    toast(`第${failedIndices.join("、")}个文件上传失败，请重新上传`);
    return false;
  }

  return true;
};

const getFullUrl = (url) => {
  if (!url) return "";
  if (url.startsWith("http")) return url;
  return `${imageURL}${url}`;
};

const buildFileItem = (url, serverUrl = url) => ({
  url: getFullUrl(url),
  serverUrl,
  status: "success",
  message: "",
});

watch(
  () => props.modelValue,
  (val) => {
    if (isInnerChange.value) return;

    if (!val) {
      innerFileList.value = [];
      return;
    }

    if (typeof val === "string") {
      innerFileList.value = val
        ? val.split(",").filter(Boolean).map((url) => buildFileItem(url))
        : [];
      return;
    }

    if (Array.isArray(val)) {
      innerFileList.value = val
        .map((item) => {
          const url = typeof item === "string" ? item : item.url;
          return buildFileItem(url);
        })
        .filter((item) => item.serverUrl);
    }
  },
  {
    immediate: true,
    deep: true,
  },
);

const oversize = () => toast(`上传文件大小不能超过${props.maxSize}MB`);

const handleChoose = async () => {
  if (props.disabled) return;
  if (props.accept === "image" || props.accept === "video") {
    const ok = await ensurePermission("CAMERA_ALBUM");
    if (!ok) return;
  }
  uploadRef.value?.chooseFile?.();
};

const afterRead = async (event) => {
  let lists = [].concat(event.file);

  const newItems = lists.map((item) => ({
    ...item,
    status: "uploading",
    message: "上传中",
  }));
  innerFileList.value.push(...newItems);

  checkLoading();

  for (let i = 0; i < newItems.length; i++) {
    const currentItem = newItems[i];
    try {
      const result = await uploadFilePromise(lists[i].url);
      const serverUrl = result[filesKey.url];
      const fullUrl = result[filesKey.fullurl];
      const index = innerFileList.value.indexOf(currentItem);
      if (index !== -1) {
        innerFileList.value[index] = {
          ...innerFileList.value[index],
          status: "success",
          message: "",
          url: fullUrl,
          serverUrl,
        };
      }
    } catch (error) {
      const index = innerFileList.value.indexOf(currentItem);
      if (index !== -1) {
        innerFileList.value[index] = {
          ...innerFileList.value[index],
          status: "failed",
          message: "上传失败",
        };
        toast(`第${index + 1}个文件上传失败`);
      }
    }
  }

  checkLoading();
  emitChange();
};

const checkLoading = () => {
  const isUploading = innerFileList.value.some((item) => item.status === "uploading");
  emit("update:loading", isUploading);
};

const deleteFile = (event) => {
  const index = event?.index;
  if (index == null || index < 0 || index >= innerFileList.value.length) return;

  isInnerChange.value = true;
  innerFileList.value.splice(index, 1);
  checkLoading();
  emitChange();
  nextTick(() => {
    isInnerChange.value = false;
  });
};

const emitChange = () => {
  const urls = innerFileList.value
    .filter((item) => item.status !== "failed")
    .map((item) => item.serverUrl)
    .filter(Boolean);

  let valueToEmit = urls;
  if (typeof props.modelValue === "string" && props.limit === 1) {
    valueToEmit = urls[0] || "";
  }

  isInnerChange.value = true;
  emit("update:modelValue", valueToEmit);
  emit("change", valueToEmit);
  nextTick(() => {
    isInnerChange.value = false;
  });
};

defineExpose({
  validate,
});
</script>

<style scoped lang="scss">
.custom-upload {
  user-select: none;
  -webkit-user-select: none;
}

.select-none {
  user-select: none;
  -webkit-user-select: none;
}
</style>
