<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 overflow-hidden">
      <div class="flex items-center justify-between gap-4">
        <el-input v-model="keyword" class="!w-[360px] el-input-height-48 el-input-radius-14" size="large"
          placeholder="请输入玩法名称" clearable @keyup.enter="onSearch">
          <template #prefix>
            <el-icon class="text-[#969799]">
              <Search />
            </el-icon>
          </template>
        </el-input>

        <custom-diamond-recharge />
      </div>

      <div ref="scrollRef" class="flex-1 min-h-0 overflow-auto pr-2" v-infinite-scroll="loadMore"
        :infinite-scroll-disabled="loading || noMore">
        <div v-if="bannerItems.length" class="rounded-[18px] overflow-hidden bg-white mb-4">
          <el-carousel height="300px" :interval="4500">
            <el-carousel-item v-for="(item, idx) in bannerItems" :key="item.id ?? idx">
              <img class="w-full h-full object-cover cursor-pointer" :src="item.image" alt="" loading="lazy"
                decoding="async" @click="onBannerClick(idx)" />
            </el-carousel-item>
          </el-carousel>
        </div>

        <div class="sticky top-0 z-20 pb-3">
          <div class="rounded-[16px] bg-white border border-[#D8D8D8] px-6 py-5">
            <div class="flex flex-col gap-4">
              <div class="flex items-center gap-4">
                <div class="text-[14px] text-[#969799]">游戏端口:</div>
                <div class="flex items-center gap-3">
                  <div v-for="opt in portOptions" :key="opt.value" :class="pillClass(filters.port === opt.value)"
                    @click="((filters.port = opt.value), (filters.gameType = ''), onSearch())" role="button"
                    tabindex="0">
                    {{ opt.label }}
                  </div>
                </div>
              </div>

              <div class="flex items-start gap-4 border-t border-[#D8D8D8] pt-2.5">
                <div class="shrink-0 text-[14px] text-[#969799] leading-8">游戏类型:</div>
                <div class="min-w-0 flex-1">
                  <div class="flex flex-wrap items-center gap-3">
                    <div v-for="opt in displayedGameTypeOptions" :key="opt.value"
                      :class="gameTypeItemClass(filters.gameType === opt.value)"
                      @click="((filters.gameType = opt.value), onSearch())" role="button" tabindex="0">
                      <img v-if="opt.icon" class="size-6 shrink-0 rounded object-cover" :src="opt.icon" alt=""
                        loading="lazy" />
                      <span>{{ opt.label }}</span>
                    </div>
                    <div v-if="showMoreGameTypes"
                      class="inline-flex h-8 shrink-0 cursor-pointer select-none items-center text-[13px] text-[#59A3FF] hover:underline"
                      role="button" tabindex="0" @click="gameTypeExpanded = !gameTypeExpanded">
                      {{ gameTypeExpanded ? '收起' : '展示更多游戏' }}
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div
          class="grid gap-4 grid-cols-1 lg:grid-cols-2 xl:grid-cols-2 2xl:grid-cols-3 3xl:grid-cols-3 4xl:grid-cols-4 5xl:grid-cols-5 pb-6">
          <div v-for="item in list" :key="item.id"
            class="rounded-[16px] bg-white border border-[#D8D8D8] overflow-hidden shadow-[0_6px_18px_rgba(16,24,40,0.08)] cursor-pointer"
            role="button" tabindex="0" @click="navToDetail(item)">
            <div class="p-4 flex gap-4">
              <div class="w-[154px] h-[154px] rounded-[12px] overflow-hidden shrink-0 bg-[#EFF6FF]">
                <img class="w-full h-full object-cover" :src="item.cover" alt="" loading="lazy" decoding="async" />
              </div>
              <div class="flex-1 min-w-0 flex flex-col justify-between gap-2">
                <div class="min-w-0">
                  <div class="text-[16px] font-semibold text-[#333] truncate">{{ item.title }}</div>
                  <div
                    class="mt-3 text-[12px] text-[#969799] leading-5 overflow-hidden [display:-webkit-box] [-webkit-line-clamp:4] [-webkit-box-orient:vertical]">
                    {{ item.desc }}
                  </div>
                </div>
                <div class="flex items-center justify-between">
                  <div class="flex items-end gap-1">
                    <div class="text-[18px] font-bold text-[#333]">{{ item.price }}</div>
                    <div class="text-[14px] text-[#333]">钻石/{{ item.price_unit == 'hour' ? '小时' : '局' }}</div>
                  </div>
                </div>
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
  name: 'HomePlayer'
})

import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import lunboImg from '@/assets/home/lunbo.jpg'
import coverImg from '@/assets/home/lunbo.jpg'
import { get_game_zone_list, get_game_list } from '@/api/accompany'
import { loadBanners, navigateByBanner, type BannerItem } from '@/utils/banner'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'

const router = useRouter()
const scrollRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRef, 'home-player-scroll')

const keyword = ref('')
const loading = ref(false)
const page = ref(1)
const pageSize = 10
const noMore = ref(false)

type OptionItem = { label: string; value: string | number; icon?: string }

const GAME_TYPE_PREVIEW_COUNT = 8

const portOptions = ref<OptionItem[]>([{ label: '全部', value: '' }])
const gameTypeOptions = ref<OptionItem[]>([{ label: '全部', value: '' }])
const portSourceList = ref<any[]>([])
const gameTypeExpanded = ref(false)

const displayedGameTypeOptions = computed(() => {
  const opts = gameTypeOptions.value
  if (gameTypeExpanded.value) return opts
  return opts.slice(0, GAME_TYPE_PREVIEW_COUNT)
})

const showMoreGameTypes = computed(() => gameTypeOptions.value.length > GAME_TYPE_PREVIEW_COUNT)

const filters = reactive({
  port: '' as string | number,
  gameType: '' as string | number
})

const pillClass = (active: boolean) => {
  return [
    'h-7 px-4 rounded-[10px] text-[14px] border flex items-center justify-center cursor-pointer select-none transition',
    active ? 'bg-[#59A3FF] border-[#59A3FF] text-white' : 'bg-white border-[#D8D8D8] text-[#969799] hover:bg-[#EFF6FF]'
  ].join(' ')
}

const portClass = (active: boolean) => {
  return [
    'h-7 px-1 text-[14px] flex items-center justify-center cursor-pointer select-none transition',
    active ? 'text-[#59A3FF] font-medium' : 'text-[#969799] font-medium hover:text-[#59A3FF]'
  ].join(' ')
}

const gameTypeItemClass = (active: boolean) => {
  return [
    'h-8 gap-1.5 px-1 text-[14px] flex items-center justify-center cursor-pointer select-none transition',
    active ? 'text-[#59A3FF] font-medium' : 'text-[#969799] font-medium hover:text-[#59A3FF]'
  ].join(' ')
}

type PlayItem = {
  id: string
  title: string
  desc: string
  price: number
  price_unit: string
  cover: string
}

const list = ref<PlayItem[]>([])
const bannerItems = ref<BannerItem[]>([])

const fetchBanner = async () => {
  const { items } = await loadBanners('game_zone', lunboImg)
  bannerItems.value = items
}

const onBannerClick = (index: number) => {
  const item = bannerItems.value[index]
  if (!item) return
  navigateByBanner(router, item)
}

const normalizeImg = (url?: string) => _normalizeImg(url, coverImg)

const mapItem = (raw: any): PlayItem => {
  return {
    id: String(raw?.id ?? ''),
    title: String(raw?.title ?? ''),
    desc: String(raw?.description ?? raw?.desc ?? '暂无描述'),
    price: Number(raw?.price ?? 0),
    price_unit: String(raw?.price_unit ?? ''),
    cover: normalizeImg(String(raw?.image ?? raw?.cover ?? ''))
  }
}

const fetchList = async (pageNo: number, append: boolean) => {
  if (loading.value) return
  loading.value = true
  try {
    const params: any = {
      page: pageNo,
      limit: pageSize,
      keyword: keyword.value
    }
    if (filters.gameType) {
      params.game_id = filters.gameType
    }

    const res: any = await get_game_zone_list(params)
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

const navToDetail = (item: PlayItem) => {
  router.push({
    name: 'home-player-detail',
    params: { id: item.id },
    state: {
      inheritedBreadcrumb: [
        { label: '首页', path: '/' },
        { label: '玩法列表', path: '/home/player' }
      ]
    }
  })
}

const loadMore = async () => {
  if (loading.value || noMore.value) return
  await fetchList(page.value + 1, true)
}

const mapGameOption = (g: any): OptionItem => {
  const iconRaw = g?.icon ?? g?.image ?? g?.logo ?? ''
  return {
    label: String(g?.name ?? ''),
    value: g?.id ?? '',
    icon: iconRaw ? _normalizeImg(String(iconRaw), coverImg) : undefined
  }
}

const syncGameTypeOptions = () => {
  const list = portSourceList.value || []
  gameTypeExpanded.value = false

  if (!filters.port) {
    const allChildren = list.flatMap((p: any) => (Array.isArray(p?.children) ? p.children : []))
    gameTypeOptions.value = ([{ label: '全部', value: '' }] as OptionItem[]).concat(allChildren.map(mapGameOption))
    if (!gameTypeOptions.value.some(g => String(g.value) === String(filters.gameType))) {
      filters.gameType = ''
    }
    return
  }

  const activePort = list.find((p: any) => String(p?.id ?? p?.value ?? p?.name ?? '') === String(filters.port))
  const children: any[] = Array.isArray(activePort?.children) ? activePort.children : []
  gameTypeOptions.value = ([{ label: '全部', value: '' }] as OptionItem[]).concat(children.map(mapGameOption))
  if (!gameTypeOptions.value.some(g => String(g.value) === String(filters.gameType))) {
    filters.gameType = ''
  }
}

const loadFilterData = async () => {
  const gameRes: any = await get_game_list()
  const portList: any[] = gameRes?.list || gameRes?.data?.list || []
  portSourceList.value = portList
  portOptions.value = [{ label: '全部', value: '' }].concat(
    portList.map((p: any) => ({ label: String(p?.name ?? ''), value: p?.id ?? p?.value ?? p?.name ?? '' }))
  )
  syncGameTypeOptions()
}

watch(
  () => filters.port,
  () => {
    syncGameTypeOptions()
  }
)

onMounted(async () => {
  await Promise.all([loadFilterData(), fetchBanner()])
  await onSearch()
})
</script>
