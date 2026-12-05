<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 overflow-hidden">
      <div class="flex items-center justify-between gap-4 shrink-0">
        <custom-breadcrumb :items="breadcrumbItems" />
      </div>

      <div class="flex-1 min-h-0 overflow-auto pr-2" ref="scrollRef">
        <div v-if="isNotFound"
          class="h-[520px] rounded-[20px] bg-white border border-[#ECF4FF] flex items-center justify-center">
          <div class="text-[14px] text-[#969799]">{{ notFoundText }}</div>
        </div>

        <div v-else class="rounded-[20px] bg-white border border-[#ECF4FF] p-6">
          <div class="text-[20px] font-bold text-[#333] mb-3">{{ detail.title }}</div>
          <div class="text-[14px] text-[#969799] mb-4" v-if="detail.create_time">
            {{ formatTime(detail.create_time) }}
          </div>

          <div class="rounded-[16px] overflow-hidden mb-6" v-if="detail.cover">
            <img class="w-auto max-w-[100%] h-auto object-contain" :src="normalizeImg(detail.cover)" alt="" />
          </div>

          <div class="pw-html-content" v-html="detail.detail || ''"></div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({
  name: 'AnnouncementPlatformDetail'
})

import { computed, ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import coverFallback from '@/assets/home/lunbo.jpg'
import CustomBreadcrumb from '@/components/common/CustomBreadcrumb.vue'
import { get_announcement_detail } from '@/api/announcement'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'
import '@/utils/date-utils'

const route = useRoute()

const announcementId = String(route.params.id || '')
const isNotFound = ref(false)
const notFoundText = ref('公告不存在或已下架')
const detail = ref<any>({})

const scrollRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRef, `announcement-platform-detail-${announcementId}`)

const normalizeImg = (url?: string) => _normalizeImg(url, coverFallback)

const formatTime = (time: any) => {
  if (!time) return ''
  return new Date(time * 1000).format('yyyy-MM-dd HH:mm')
}

const breadcrumbItems = computed(() => [
  { label: '公告', path: '/announcement/platform' },
  { label: '平台公告', path: '/announcement/platform' },
  { label: '公告详情', path: '' }
])

const getDetail = async () => {
  if (!announcementId) {
    isNotFound.value = true
    notFoundText.value = '参数错误'
    return
  }
  try {
    const info: any = await get_announcement_detail({ id: announcementId })
    if (info && (info.id || info.title)) {
      detail.value = info
      isNotFound.value = false
    } else {
      isNotFound.value = true
      notFoundText.value = '公告不存在或已下架'
    }
  } catch (e) {
    isNotFound.value = true
  }
}

onMounted(async () => {
  await getDetail()
})
</script>

<style scoped lang="scss">
:deep(.pw-html-content) {
  img {
    max-width: 100% !important;
    height: auto !important;
    border-radius: 12px;
  }
}
</style>
