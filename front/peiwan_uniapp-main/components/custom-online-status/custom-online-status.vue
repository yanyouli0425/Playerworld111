<template>
  <view v-if="theme === 'glass'" class="flex items-center gap-6 px-12 py-4 round-full z-10"
    style="width: max-content; background-color: rgba(255, 255, 255, 0.2)">
    <view class="size-10 round-full" :class="meta.dotClass"></view>
    <text class="text-20" :class="glassTextClass">{{ meta.label }}</text>
  </view>
  <view v-else class="flex items-center gap-10 word-break-keep-all">
    <view class="size-12 round-full" :class="meta.dotClass"></view>
    <text class="text-24 word-break-keep-all" :class="meta.textClass">{{ meta.label }}</text>
  </view>
</template>

<script setup>
import { computed } from "vue";
import { getOnlineStatusMeta, getOnlineStatusGlassTextClass } from "@/utils/accompanyOnlineStatus.js";

const props = defineProps({
  /** online | busy | offline，或历史布尔（true=在线） */
  state: {
    type: [String, Boolean],
    default: "offline",
  },
  /** default 列表卡片 | glass 详情顶栏 */
  theme: {
    type: String,
    default: "default",
  },
});

const meta = computed(() => getOnlineStatusMeta(props.state));
const glassTextClass = computed(() => getOnlineStatusGlassTextClass(props.state));
</script>
