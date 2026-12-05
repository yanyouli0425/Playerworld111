<template>
  <up-button
    :color="color"
    :text="text"
    :plain="plain"
    :shape="shape"
    :radius="radius"
    lang="zh_CN"
    :custom-style="{ width: addUnit(width), height: addUnit(height), borderColor: borderColor || 'transparent', borderRadius: shape === 'square' ? addUnit(radius) : undefined }"
    @click.stop="buttonClick">
    <u-loading-icon v-if="loading" :size="addUnit(Number(size) * 1.15)" :color="fontColor" />
    <slot>
      <text :style="{ fontSize: addUnit(size), color: fontColor, fontWeight: weight }">{{ text }}</text>
    </slot>
  </up-button>
</template>

<script setup>
import { props as componentProps } from "./props.js";
import { addUnit } from "@/utils/mixins.js";
const props = defineProps(componentProps);
const emit = defineEmits(["click"]);
const buttonClick = (event) => {
  console.log(event);
  emit("click", event);
};
</script>
