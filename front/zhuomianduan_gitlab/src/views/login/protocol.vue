<template>
  <div class="min-h-screen w-full bg-[#F4F9FF] p-10">
    <div
      class="mx-auto max-w-[800px] rounded-[18px] bg-white border border-[#ECF4FF] shadow-[0_8px_24px_rgba(16,24,40,0.06)] overflow-hidden">
      <div class="flex items-center gap-3 px-6 py-4 border-b border-[#ECF4FF]">
        <div
          class="size-8 rounded-full bg-[#F3F4F6] flex items-center justify-center cursor-pointer select-none"
          role="button"
          tabindex="0"
          @click="goBack">
          <el-icon size="16" color="#6B7280"><ArrowLeft /></el-icon>
        </div>
        <div class="text-[18px] font-medium text-[#333]">{{ pageTitle || '协议详情' }}</div>
      </div>
      <div v-if="loading" class="p-10 text-center text-[#969799] text-[14px]">加载中...</div>
      <div v-else class="max-h-[calc(100vh-140px)] overflow-y-auto p-6 md:p-8">
        <div class="text-[#333] leading-relaxed text-[14px] protocol-rich" v-html="contentHtml" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft } from '@element-plus/icons-vue'
import { get_agreement_detail } from '@/api/user'

const route = useRoute()
const router = useRouter()
const loading = ref(true)
const contentHtml = ref('')
const pageTitle = ref('')

const protocolId = computed(() => {
  const fromParam = Number((route.params as { protocolId?: string }).protocolId)
  if (Number.isFinite(fromParam) && fromParam > 0) return fromParam
  return 1
})

const load = async () => {
  loading.value = true
  try {
    const res: any = await get_agreement_detail({ id: protocolId.value })
    const data = res?.content != null || res?.title != null ? res : res?.data || {}
    contentHtml.value = String(data?.content ?? '')
    pageTitle.value = String(data?.title ?? '')
  } catch {
    contentHtml.value = ''
  } finally {
    loading.value = false
  }
}

const goBack = () => {
  router.back()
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
