<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 overflow-hidden">
      <div class="flex items-center justify-between gap-4 shrink-0">
        <custom-breadcrumb :items="breadcrumbItems" />
        <div
          class="h-9 px-6 rounded-[10px] bg-[#59A3FF] text-white text-[14px] flex items-center justify-center cursor-pointer select-none shrink-0 hover:bg-[#59A3FF]/90"
          role="button"
          tabindex="0"
          @click="onContactCs">
          联系客服
        </div>
      </div>

      <div
        v-loading="loading"
        class="flex min-h-0 flex-1 gap-4 overflow-hidden rounded-[20px] bg-white border border-[#ECF4FF] p-6">
        <aside
          class="flex w-[280px] shrink-0 flex-col overflow-hidden rounded-[16px] border border-[#ECF4FF] bg-[#FAFCFF]">
          <div class="shrink-0 border-b border-[#ECF4FF] px-4 py-3 text-[16px] font-semibold text-[#333] truncate">
            {{ pageTitle }}
          </div>
          <div class="min-h-0 flex-1 overflow-y-auto p-2">
            <template v-if="qaList.length">
              <button
                v-for="(item, index) in qaList"
                :key="String(item.id ?? index)"
                type="button"
                class="group mb-3 flex w-full items-center justify-between rounded-[10px] px-3 py-2.5 text-left transition !border-none last:mb-0 cursor-pointer"
                :class="isActive(item, index) ? 'bg-[#59A3FF] text-white shadow-sm' : 'text-[#333] hover:bg-[#EFF6FF]'"
                @click="selectItem(item, index)">
                <span class="min-w-0 flex-1 text-[14px] font-medium leading-snug line-clamp-2">
                  问题{{ index + 1 }}：{{ item.question }}
                </span>
                <span
                  class="ml-2 shrink-0 text-[14px] transition"
                  :class="isActive(item, index) ? 'text-white/80' : 'text-[#969799] group-hover:text-[#59A3FF]'">
                  ›
                </span>
              </button>
            </template>
            <div v-else-if="!loading" class="py-12 text-center text-[14px] text-[#969799]">暂无常见问题</div>
          </div>
        </aside>

        <div
          class="flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden rounded-[16px] border border-[#ECF4FF] bg-white">
          <div class="shrink-0 border-b border-[#ECF4FF] bg-[#FAFCFF] px-5 py-3.5">
            <div class="truncate text-[16px] font-semibold text-[#333]">
              {{ activeItem?.question ? `问题：${activeItem.question}` : '请选择问题' }}
            </div>
          </div>
          <div class="min-h-0 flex-1 overflow-y-auto p-5">
            <div
              v-if="activeItem?.answer"
              class="qa-answer text-[14px] leading-relaxed text-[#666] whitespace-pre-wrap">
              回答：{{ activeItem.answer }}
            </div>
            <div v-else-if="!loading && qaList.length" class="py-20 text-center text-[14px] text-[#969799]">
              暂无回答内容
            </div>
            <div v-if="!loading && !qaList.length" class="flex justify-center py-20">
              <el-empty description="暂无常见问题" />
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'HomeClubQa' })

import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import CustomBreadcrumb from '@/components/common/CustomBreadcrumb.vue'
import { get_club_qa_card_list } from '@/api/club'
import { normalizeQaCardList, type ClubQaItem } from '@/utils/clubQa'
import { openClubCsChat } from '@/utils/openImChat'

const route = useRoute()
const router = useRouter()

const merchantId = computed(() => String(route.params.id || route.query.merchant_id || ''))
const clubName = computed(() => String(route.query.club_name || ''))

const loading = ref(false)
const qaList = ref<ClubQaItem[]>([])
const activeKey = ref<string>('')

const pageTitle = computed(() => {
  const name = clubName.value.trim()
  return name ? `${name} · 常见问题` : '常见问题'
})

const activeItem = computed(() => qaList.value.find((x, i) => String(x.id ?? i) === activeKey.value) ?? qaList.value[0])

const goClubDetail = () => {
  if (!merchantId.value) return
  router.push({ name: 'home-club-detail', params: { id: merchantId.value } }).catch(() => {})
}

const breadcrumbItems = computed(() => {
  const pos = window.history.state?.position || 0
  const detailCrumb = { label: '店铺详情', action: goClubDetail }
  const qaCrumb = { label: '常见问题', position: pos, path: '' }
  const inherited = window.history.state?.inheritedBreadcrumb as
    | { label: string; path?: string; position?: number }[]
    | undefined

  if (inherited?.length) {
    const parents = inherited.slice(0, -1).map(item => ({
      label: item.label,
      path: item.path,
      position: item.position
    }))
    return [...parents, detailCrumb, qaCrumb]
  }

  return [
    { label: '首页', path: '/home/companion', position: 0 },
    { label: '店铺列表', path: '/home/clubs', position: 0 },
    detailCrumb,
    qaCrumb
  ]
})

function isActive(item: ClubQaItem, index: number) {
  return String(item.id ?? index) === activeKey.value
}

function selectItem(item: ClubQaItem, index: number) {
  activeKey.value = String(item.id ?? index)
}

async function fetchQaList() {
  if (!merchantId.value) return
  loading.value = true
  try {
    const res: unknown = await get_club_qa_card_list({ merchant_id: merchantId.value })
    const data = (res as { data?: unknown })?.data ?? res
    qaList.value = normalizeQaCardList(data)
    activeKey.value = qaList.value.length ? String(qaList.value[0].id ?? 0) : ''
  } catch {
    qaList.value = []
    activeKey.value = ''
  } finally {
    loading.value = false
  }
}

function onContactCs() {
  openClubCsChat(router, merchantId.value, { title: clubName.value || '店铺客服' })
}

onMounted(() => {
  void fetchQaList()
})
</script>
