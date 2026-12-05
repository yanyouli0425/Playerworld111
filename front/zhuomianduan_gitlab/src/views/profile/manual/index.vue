<template>
  <div class="h-full w-full flex flex-col overflow-hidden rounded-2xl bg-white">
    <div v-loading="loading" class="flex min-h-0 flex-1 gap-4 p-6">
      <!-- 左侧目录 -->
      <aside
        class="flex w-[220px] shrink-0 flex-col overflow-hidden rounded-[16px] border border-[#ECF4FF] bg-[#FAFCFF]">
        <div class="shrink-0 border-b border-[#ECF4FF] px-4 py-3 text-[15px] font-semibold text-[#333]">陪玩手册</div>
        <div class="min-h-0 flex-1 overflow-y-auto p-2">
          <button
            v-for="(item, index) in manualList"
            :key="item.id ?? index"
            type="button"
            class="group mb-4 flex w-full items-center justify-between rounded-[10px] px-3 py-2.5 text-left transition !border-none last:mb-0 cursor-pointer"
            :class="isActive(item, index) ? 'bg-[#59A3FF] text-white shadow-sm' : 'text-[#333] hover:bg-[#EFF6FF]'"
            @click="selectItem(item, index)">
            <span class="min-w-0 flex-1 truncate text-[14px] font-medium">{{ item.title }}</span>
            <span
              class="ml-2 shrink-0 text-[14px] transition"
              :class="isActive(item, index) ? 'text-white/80' : 'text-[#969799] group-hover:text-[#59A3FF]'">
              ›
            </span>
          </button>
        </div>
      </aside>

      <!-- 右侧内容 -->
      <div class="flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden rounded-[16px] border border-[#ECF4FF] bg-white">
        <div class="shrink-0 border-b border-[#ECF4FF] bg-[#FAFCFF] px-5 py-3.5">
          <div class="truncate text-[16px] font-semibold text-[#333]">
            {{ activeItem?.title || '请选择手册章节' }}
          </div>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto p-5">
          <div
            v-if="activeItem?.content"
            class="manual-content text-[14px] leading-relaxed text-[#666]"
            v-html="activeItem.content" />
          <div v-else-if="!loading && manualList.length" class="py-20 text-center text-[14px] text-[#969799]">
            暂无内容
          </div>
          <div v-if="!loading && !manualList.length" class="flex justify-center py-20">
            <el-empty description="暂无手册内容" />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'ProfileManual' })

import { computed, onMounted, ref } from 'vue'
import { get_manual_list } from '@/api/accompany'

type ManualItem = {
  id?: string | number
  title?: string
  content?: string
}

const loading = ref(false)
const manualList = ref<ManualItem[]>([])
const activeKey = ref<string | number>('')

const activeItem = computed(
  () => manualList.value.find((x, i) => String(x.id ?? i) === String(activeKey.value)) ?? manualList.value[0]
)

function isActive(item: ManualItem, index: number) {
  return String(item.id ?? index) === String(activeKey.value)
}

function selectItem(item: ManualItem, index: number) {
  activeKey.value = item.id ?? index
}

const fetchManualList = async () => {
  loading.value = true
  try {
    const res: any = await get_manual_list({ page: 1, limit: 100 })
    manualList.value = res?.list || []
    if (manualList.value.length > 0) {
      const first = manualList.value[0]
      activeKey.value = first.id ?? 0
    }
  } catch (error) {
    console.error(error)
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  void fetchManualList()
})
</script>

<style lang="scss" scoped>
.manual-content {
  :deep(img) {
    max-width: 100%;
    height: auto;
    border-radius: 8px;
  }

  :deep(p) {
    margin: 0 0 12px;
  }

  :deep(h1),
  :deep(h2),
  :deep(h3) {
    margin: 16px 0 8px;
    color: #333;
    font-weight: 600;
  }

  :deep(ul),
  :deep(ol) {
    margin: 0 0 12px;
    padding-left: 1.25em;
  }

  :deep(a) {
    color: #59a3ff;
    text-decoration: underline;
  }
}
</style>
