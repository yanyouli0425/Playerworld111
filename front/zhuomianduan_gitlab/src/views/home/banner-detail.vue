<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 overflow-hidden">
      <div class="flex items-center justify-between gap-4 shrink-0">
        <custom-breadcrumb :items="breadcrumbItems" />
      </div>

      <div ref="scrollRef" class="flex-1 min-h-0 overflow-auto pr-2">
        <div v-if="isNotFound"
          class="h-[520px] rounded-[20px] bg-white border border-[#ECF4FF] flex items-center justify-center">
          <div class="text-[14px] text-[#969799]">{{ notFoundText }}</div>
        </div>

        <div v-else class="rounded-[20px] bg-white border border-[#ECF4FF] p-6">
          <div class="text-[20px] font-bold text-[#333] mb-4 text-center">{{ detail.title }}</div>

          <div v-if="coverImages.length" class="flex flex-col gap-4 mb-6">
            <img v-for="(img, idx) in coverImages" :key="idx" class="w-full max-h-[420px] object-cover rounded-[16px]"
              :src="img" alt="" loading="lazy" />
          </div>

          <div class="pw-html-content text-[14px] text-[#333] leading-7" v-html="detail.content || ''"></div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({
  name: 'HomeBannerDetail'
})

import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import coverFallback from '@/assets/home/lunbo.jpg'
import CustomBreadcrumb from '@/components/common/CustomBreadcrumb.vue'
import { get_banner_detail } from '@/api/home'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'

const route = useRoute()
const bannerId = String(route.params.id || '')

const isNotFound = ref(false)
const notFoundText = ref('内容不存在或已下架')
const detail = ref<Record<string, any>>({})

const scrollRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRef, `home-banner-detail-${bannerId}`)

const normalizeImg = (url?: string) => _normalizeImg(url, coverFallback)

const coverImages = computed(() => {
  const d = detail.value
  const list: string[] = []
  if (Array.isArray(d.images)) {
    d.images.forEach((item: unknown) => {
      const url = typeof item === 'string' ? item : (item as { url?: string })?.url
      const normalized = normalizeImg(String(url || ''))
      if (normalized) list.push(normalized)
    })
  }
  if (!list.length && d.image) {
    const normalized = normalizeImg(String(d.image))
    if (normalized) list.push(normalized)
  }
  return list
})

const breadcrumbItems = computed(() => {
  const from = String(route.query.from || '')
  if (from === 'dynamic') {
    return [
      { label: '动态', path: '/dynamic/recommend' },
      { label: '详情', path: '' }
    ]
  }
  if (from === 'player') {
    return [
      { label: '玩法专区', path: '/home/player' },
      { label: '详情', path: '' }
    ]
  }
  if (from === 'shop') {
    return [
      { label: '店铺列表', path: '/home/clubs' },
      { label: '详情', path: '' }
    ]
  }
  return [
    { label: '首页', path: '/home/companion' },
    { label: '详情', path: '' }
  ]
})

const getDetail = async () => {
  if (!bannerId) {
    isNotFound.value = true
    notFoundText.value = '参数错误'
    return
  }
  try {
    const res: any = await get_banner_detail({ id: bannerId })
    const info = res?.detail ?? res?.info ?? res
    if (info && (info.id || info.title || info.content)) {
      detail.value = info
      isNotFound.value = false
      return
    }
    isNotFound.value = true
    notFoundText.value = '内容不存在或已下架'
  } catch {
    isNotFound.value = true
    notFoundText.value = '内容不存在或已下架'
  }
}

onMounted(() => {
  getDetail()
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
