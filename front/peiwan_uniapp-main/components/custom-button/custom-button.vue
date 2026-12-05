<template>
  <view
    class="custom-button"
    :class="{ 'custom-button--disabled': disabled || loading, 'custom-button--plain': plain, 'px-20': true }"
    :style="buttonStyle"
    :hover-class="disabled || loading ? '' : 'up-hover-class'"
    hover-stay-time="100"
    @tap.stop="buttonClick">
    <u-loading-icon v-if="loading" :size="addUnit(Number(size) * 1.15)" :color="fontColor" />
    <slot>
      <text :style="{ fontSize: addUnit(size), color: fontColor, fontWeight: weight }">{{ text }}</text>
    </slot>
  </view>
</template>

<script setup>
import { computed } from "vue";
import { props as componentProps } from "./props.js";
import { addUnit } from "@/utils/mixins.js";
const props = defineProps(componentProps);
const emit = defineEmits(["click"]);

const buttonStyle = computed(() => {
  const borderRadius = props.shape === "circle" ? "9999rpx" : addUnit(props.radius);
  const base = {
    width: addUnit(props.width),
    height: addUnit(props.height),
    borderRadius,
    display: "flex",
    flexDirection: "row",
    justifyContent: "center",
    alignItems: "center",
    boxSizing: "border-box",
    opacity: props.disabled || props.loading ? 0.5 : 1,
  };
  const borderColorValue = props.borderColor || "transparent";

  if (props.plain) {
    return {
      ...base,
      backgroundColor: "transparent",
      borderWidth: "1rpx",
      borderStyle: "solid",
      borderColor: borderColorValue,
    };
  }

  return {
    ...base,
    background: props.color,
    borderWidth: "1rpx",
    borderStyle: "solid",
    borderColor: borderColorValue,
  };
});

const buttonClick = (event) => {
  if (props.disabled || props.loading) return;
  emit("click", event);
};
</script>
