<template>
  <up-navbar :fixed="fixed" :left-icon-size="0" :placeholder="placeholder" :bg-color="bgColor">
    <template v-if="showLeft" v-slot:left>
      <slot name="left">
        <view class="flex-row items-center gap-8" @click="leftClick">
          <template v-if="showIcon">
            <up-icon :name="iconName" :color="leftColor || color" :size="addUnit(is_home ? Number(leftSize) + 4 : leftSize)"></up-icon>
          </template>
          <text v-if="!is_null(leftText)" :style="{ fontSize: addUnit(Number(leftSize) - 2), color: leftColor || color, fontWeight: leftWeight }">
            {{ leftText }}
          </text>
        </view>
      </slot>
    </template>
    <template v-slot:center>
      <slot name="title">
        <template v-if="!is_null(title)">
          <text :style="{ fontSize: addUnit(size), color: color, fontWeight: weight }">{{ title }}</text>
        </template>
      </slot>
      <view>
        <custom-login-modal />
      </view>
    </template>
    <template v-if="$slots.right || !is_null(rightIcon) || !is_null(rightText)" v-slot:right>
      <slot name="right">
        <image
          v-if="!is_null(rightIcon)"
          :style="{ width: addUnit(rightSize), height: addUnit(rightSize) }"
          @click="rightClick"
          :src="`${uni.$imageURL}/app-static/images/${rightIcon}.png`"
          mode="widthFix"
        ></image>
        <view v-else-if="!is_null(rightText)" @click="rightClick">
          <text :style="{ fontSize: addUnit(rightSize), color: rightColor, fontWeight: rightWeight }">
            {{ rightText }}
          </text>
        </view>
      </slot>
    </template>
  </up-navbar>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import { props as componentProps } from "./props.js";
import { addUnit, is_null } from "@/utils/mixins.js";
import { pageRoutes, tabBarPages } from "@/config.js";

const props = defineProps(componentProps);
const emit = defineEmits(["leftClick", "rightClick"]);

const is_home = ref(false);

onMounted(() => {
  const pages = getCurrentPages();
  if (pages.length > 0) {
    const firstPage = pages[0];
    const firstRoute = firstPage.route.startsWith("/") ? firstPage.route : "/" + firstPage.route;
    is_home.value = pages.length <= 1 && !tabBarPages.includes(firstRoute);
  }
});

const showIcon = computed(() => {
  if (props.leftIcon === false) return false;
  if (props.leftIcon === true) return true; // 如果是 true，显示默认图标
  return !is_null(props.leftIcon);
});

const iconName = computed(() => {
  if (is_home.value) return "home";
  if (typeof props.leftIcon === "string" && !is_null(props.leftIcon)) return props.leftIcon;
  return "arrow-left"; // 默认图标
});

const showLeft = computed(() => {
  // 如果 explicit false，则不显示
  if (props.leftIcon === false && is_null(props.leftText)) return false;
  // 否则根据内容判断
  return showIcon.value || !is_null(props.leftText);
});

const leftClick = () => {
  emit("leftClick");
  if (is_home.value) {
    uni.switchTab({ url: pageRoutes.home });
  } else {
    // 如果开启了 autoBack 且不是 home，尝试返回
    // 注意：如果使用了 slot，up-navbar 的 auto-back 属性可能不会自动处理点击事件（取决于 up-navbar 实现）
    // 这里为了保险，手动处理一下返回
    if (props.autoBack) {
      const pages = getCurrentPages();
      if (pages.length > 1) uni.navigateBack();
    }
  }
};
const rightClick = () => emit("rightClick");
</script>
