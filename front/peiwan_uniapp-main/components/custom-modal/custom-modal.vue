<template>
  <view>
    <up-popup
      v-model:show="show"
      mode="center"
      :round="addUnit(round)"
      :customStyle="{ overflow: 'hidden' }"
      :close-on-click-overlay="closeOnClickOverlay"
      :z-index="zIndex"
      :duration="400"
      :safe-area-inset-bottom="false"
      @update:show="(val) => emit('update:show', false)"
      @close="emit('close')">
      <view :style="{ width: addUnit(width) }">
        <view class="flex-row px-66 pt-40" v-if="!is_null(title)">
          <text class="flex-1" :style="{ textAlign: align, fontSize: addUnit(titleSize), fontWeight: titleWeight, color: titleColor }">
            {{ title }}
          </text>
        </view>
        <view class="px-66 pb-40 w-full flex" style="box-sizing: border-box" :style="{ paddingTop: `${title ? 20 : 20}rpx`, justifyContent: align }">
          <slot>
            <text class="flex-1" :style="{ textAlign: align, fontSize: addUnit(size), fontWeight: weight, color: color, lineHeight: '1.5' }">
              {{ content }}
            </text>
          </slot>
        </view>
        <template v-if="modalButtonType === 'text'">
          <view class="flex-row border-t" style="height: 118rpx">
            <view class="flex-1 h-full border-r" v-if="showCancelButton">
              <button class="up-reset-button h-full text-32 color-333 f-c-c" data-eventsync="true" @click="cancel">
                {{ cancelText }}
              </button>
            </view>
            <view class="flex-1 h-full" v-if="showConfirmButton">
              <button
                class="up-reset-button h-full text-32 f-c-c"
                :style="{ color: primaryColor }"
                data-eventsync="true"
                :loading="loading"
                :open-type="openType"
                @getphonenumber="getphonenumber"
                @click="confirm">
                {{ confirmText }}
              </button>
            </view>
          </view>
        </template>
        <template v-else-if="modalButtonType === 'button'">
          <view class="flex-row px-66" style="height: 118rpx">
            <view class="flex-1 h-full mr-20" v-if="showCancelButton">
              <up-button color="#F7F8FA" data-eventsync="true" :custom-style="{ width: '100%', height: '88rpx', borderRadius: '12rpx' }" @click="cancel">
                <text class="text-28 color-333">{{ cancelText }}</text>
              </up-button>
            </view>
            <view class="flex-1 h-full" v-if="showConfirmButton">
              <up-button
                color="linear-gradient( 0deg, #92C3FF 0%,#59A3FF 100%)"
                :loading="asyncClose ? loading : false"
                :open-type="openType"
                shape="circle"
                :custom-style="{ width: '100%', height: '88rpx' }"
                @getphonenumber="getphonenumber"
                data-eventsync="true"
                @click="confirm">
                <text class="text-28 color-fff">{{ confirmText }}</text>
              </up-button>
            </view>
          </view>
        </template>
      </view>
    </up-popup>
  </view>
</template>

<script setup>
import { watch } from "vue";
import { props as componentProps } from "./props.js";
import { addUnit, is_null } from "@/utils/mixins.js";
const props = defineProps(componentProps);
const emit = defineEmits(["cancel", "close", "confirm", "getPhoneNumber", "update:loading", "update:show"]);
// 创建一个计算属性来处理双向绑定
const cancel = () => {
  emit("update:show", false);
  emit("update:loading", false);
  emit("cancel");
};
// 确定按钮事件，默认异步关闭，可取消
const confirm = () => {
  if (!is_null(props.openType)) return;
  // 如果配置了异步关闭，将按钮值为loading状态
  props.asyncClose ? emit("update:loading", true) : emit("update:show", false);
  emit("confirm");
};

const getphonenumber = (event) => {
  emit("update:show", false);
  emit("getPhoneNumber", event);
};
watch(
  () => props.show,
  (n) => {
    if (n && props.loading) emit("update:loading", false);
  }
);
</script>
