<script setup lang="ts">
import { computed } from 'vue'
import { getOnlineStatusGlassTextClass, getOnlineStatusStyle } from '@/utils/accompanyOnlineStatus'

const props = withDefaults(
  defineProps<{
    state?: string | boolean | null
    /** 兼容 item.online / is_online 布尔 */
    legacyOnline?: boolean | null
    theme?: 'default' | 'glass'
  }>(),
  { theme: 'default' }
)

const meta = computed(() => getOnlineStatusStyle(props.state, props.legacyOnline))
const glassTextClass = computed(() => getOnlineStatusGlassTextClass(props.state, props.legacyOnline))
</script>

<template>
  <div v-if="theme === 'glass'"
    class="h-6 px-3 rounded-[10px] bg-white/30 text-[14px] flex items-center gap-1.5 shrink-0">
    <div class="w-[6px] h-[6px] rounded-full" :class="meta.dotClass" />
    <span :class="glassTextClass">{{ meta.label }}</span>
  </div>
  <div v-else class="text-[12px] flex items-center gap-1.5 shrink-0" :class="meta.textClass">
    <div class="w-1.5 h-1.5 rounded-full" :class="meta.dotClass" />
    <div>{{ meta.label }}</div>
  </div>
</template>
