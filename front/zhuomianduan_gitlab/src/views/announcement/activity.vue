<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 overflow-hidden">
      <div class="flex items-center justify-between gap-4">
        <el-input v-model="keyword" class="!w-[360px] el-input-height-48 el-input-radius-14" size="large"
          placeholder="请输入您要搜索的内容" clearable @keyup.enter="onSearch">
          <template #prefix>
            <el-icon class="text-[#969799]">
              <Search />
            </el-icon>
          </template>
        </el-input>
        <custom-diamond-recharge />
      </div>

      <div ref="scrollRef" class="flex-1 min-h-0 overflow-auto pr-2" v-infinite-scroll="loadMore"
        :infinite-scroll-disabled="loading || noMore" :infinite-scroll-distance="240">
        <div
          class="grid gap-4 grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 4xl:grid-cols-5 5xl:grid-cols-6 pb-6">
          <div v-for="item in list" :key="item.id"
            class="rounded-[16px] bg-white border border-[#D8D8D8] overflow-hidden shadow-[0_6px_18px_rgba(16,24,40,0.08)] cursor-pointer"
            role="button" tabindex="0" @click="onDetail(item.id)">
            <div class="p-3">
              <div class="rounded-[14px] overflow-hidden bg-[#EFF6FF]">
                <img class="w-full h-[170px] object-cover" :src="item.cover" alt="" loading="lazy" decoding="async" />
              </div>

              <div class="mt-3 text-[14px] font-semibold text-[#333] truncate">{{ item.title }}</div>

              <div class="mt-2 flex items-center justify-between">
                <div class="text-[12px] text-[#969799]">{{ item.range }}</div>
                <div class="text-[12px] text-[#969799] select-none">详情 &gt;</div>
              </div>
            </div>
          </div>
        </div>

        <div class="flex items-center justify-center pb-6">
          <div v-if="loading" class="text-[12px] text-white/90">加载中...</div>
          <div v-else-if="noMore" class="text-[12px] text-white/90">没有更多了</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({
  name: 'AnnouncementActivity'
})

import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import coverFallback from '@/assets/home/lunbo.jpg'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { get_activity_list } from '@/api/announcement'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'
import { markActivityAnnouncementAsRead } from '@/utils/activityAnnouncementIm'

const scrollRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRef, 'announcement-activity-scroll')

const keyword = ref('')
const loading = ref(false)
const page = ref(1)
const pageSize = 12
const noMore = ref(false)

type ActivityItem = {
  id: string
  title: string
  cover: string
  range: string
}

const list = ref<ActivityItem[]>([])

const normalizeImg = (url?: string) => _normalizeImg(url, coverFallback)

const formatRange = (raw: any) => {
  const start = raw?.start_time || raw?.start_date || raw?.startTime || raw?.start
  const end = raw?.end_time || raw?.end_date || raw?.endTime || raw?.end
  if (start && end) return `${String(start)}/${String(end)}`
  return raw?.time_range || raw?.range || ''
}

const mapItem = (raw: any): ActivityItem => {
  return {
    id: String(raw?.id ?? ''),
    title: String(raw?.title ?? raw?.name ?? ''),
    cover: normalizeImg(String(raw?.image ?? raw?.cover ?? raw?.banner ?? '')),
    range: formatRange(raw)
  }
}

const fetchList = async (pageNo: number, append: boolean) => {
  if (loading.value) return
  loading.value = true
  try {
    const params: any = { page: pageNo, limit: pageSize }
    if (keyword.value) params.keyword = keyword.value
    const res: any = await get_activity_list(params)
    const rows: any[] = res?.list || res?.data?.list || []
    const mapped = rows.map(mapItem)
    if (append) list.value = list.value.concat(mapped)
    else list.value = mapped
    page.value = pageNo
    noMore.value = mapped.length < pageSize
  } catch {
    noMore.value = true
  } finally {
    loading.value = false
  }
}

const onSearch = async () => {
  noMore.value = false
  await fetchList(1, false)
}

const loadMore = async () => {
  if (loading.value || noMore.value) return
  await fetchList(page.value + 1, true)
}

const router = useRouter()

const onDetail = (id: string) => {
  if (!id) return
  router.push({
    name: 'announcement-activity-detail',
    params: { id },
    state: {
      inheritedBreadcrumb: [
        { label: '首页', path: '/', position: window.history.state?.position ? window.history.state.position - 1 : 0 },
        { label: '活动公告', path: '/announcement/activity', position: window.history.state?.position || 0 }
      ]
    }
  })
}

onMounted(async () => {
  await onSearch()
  void markActivityAnnouncementAsRead()
})
</script>
