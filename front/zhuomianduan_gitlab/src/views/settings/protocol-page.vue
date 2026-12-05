<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 min-h-0 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div class="flex-1 min-h-0 rounded-[20px] bg-white border border-[#ECF4FF] overflow-hidden flex flex-col">
        <div v-if="loading" class="flex-1 flex items-center justify-center text-[#969799] text-[14px]">加载中...</div>
        <div v-else class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden p-6 md:p-8">
          <div class="max-w-none text-[#333] leading-relaxed text-[14px] protocol-rich" v-html="contentHtml" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'SettingsProtocol' })

import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { get_agreement_detail } from '@/api/user'
import type { PwBreadcrumbItem } from '@/utils/breadcrumb'

const route = useRoute()
const loading = ref(true)
const contentHtml = ref('')
const pageTitle = ref('')

const isHelpProtocol = computed(() => Boolean(route.meta?.helpProtocol) || route.path.startsWith('/help'))

const breadcrumbItems = computed<PwBreadcrumbItem[]>(() => {
  const title = pageTitle.value.trim() || String(route.meta?.pageTitle || '') || '协议详情'
  if (isHelpProtocol.value) {
    return [
      { label: '帮助', path: '/help/recharge-protocol' },
      { label: title, path: '' }
    ]
  }
  return [
    { label: '设置', path: '/settings/password' },
    { label: title, path: '' }
  ]
})

const protocolId = computed(() => {
  const fromParam = Number((route.params as { protocolId?: string }).protocolId)
  if (Number.isFinite(fromParam) && fromParam > 0) return fromParam
  return Number(route.meta?.protocolId ?? 1)
})

const load = async () => {
  loading.value = true
  try {
    const res: any = await get_agreement_detail({ id: protocolId.value })
    const data = res?.content != null || res?.title != null ? res : res?.data || {}
    contentHtml.value = String(data?.content ?? '')
    pageTitle.value = String(data?.title ?? route.meta?.pageTitle ?? '')
  } catch {
    contentHtml.value = ''
  } finally {
    loading.value = false
  }
}

onMounted(load)
watch(protocolId, () => load())
</script>

<style scoped>
.protocol-rich :deep(img) {
  max-width: 100%;
  height: auto;
}
.protocol-rich :deep(p) {
  margin: 0.5em 0;
}
</style>
