<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 overflow-hidden">
      <div class="flex items-center justify-between gap-4">
        <el-input v-model="keyword" class="!w-[360px] el-input-height-48 el-input-radius-14" size="large"
          placeholder="请输入陪玩昵称" clearable @keyup.enter="onSearch">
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
              <div v-show="advancedFiltersVisible" class="flex flex-col gap-4 pb-4 border-b border-[#D8D8D8] pt-2.5">
                <div class="flex items-center justify-between gap-6">
                  <div class="flex items-center gap-4">
                    <div class="text-[14px] text-[#969799]">性别要求:</div>
                    <div class="flex items-center gap-3">
                      <div v-for="opt in sexOptions" :key="opt.value" :class="pillClass(filters.sex === opt.value)"
                        @click="filters.sex = opt.value" role="button" tabindex="0">
                        {{ opt.label }}
                      </div>
                    </div>
                  </div>

                  <div class="flex items-center gap-4">
                    <div class="text-[14px] text-[#969799]">陪玩类型:</div>
                    <div class="flex items-center gap-3">
                      <div v-for="opt in companionTypeOptions" :key="opt.value"
                        :class="pillClass(filters.companionType === opt.value)"
                        @click="filters.companionType = opt.value" role="button" tabindex="0">
                        {{ opt.label }}
                      </div>
                    </div>
                  </div>
                </div>

                <div class="flex items-center justify-between gap-6">
                  <div class="flex items-center gap-4">
                    <div class="text-[14px] text-[#969799]">游戏端口:</div>
                    <div class="flex items-center gap-3">
                      <div v-for="opt in portOptions" :key="opt.value" :class="pillClass(filters.port === opt.value)"
                        @click="((filters.port = opt.value), (filters.gameType = ''))" role="button" tabindex="0">
                        {{ opt.label }}
                      </div>
                    </div>
                  </div>

                  <div class="flex items-center gap-4">
                    <div class="text-[14px] text-[#969799]">单价区间:</div>
                    <div class="flex items-center gap-2">
                      <el-input-number v-model="filters.minPrice" class="!w-[92px]" :min="0" :max="9999"
                        :controls="false" />
                      <div class="text-[12px] text-[#969799]">~</div>
                      <el-input-number v-model="filters.maxPrice" class="!w-[92px]" :min="0" :max="9999"
                        :controls="false" />
                    </div>
                  </div>
                </div>
              </div>

              <div class="flex items-start gap-4">
                <div class="shrink-0 text-[14px] text-[#969799] leading-8">游戏类型:</div>
                <div class="min-w-0 flex-1">
                  <div class="flex flex-wrap items-center gap-3">
                    <div v-for="opt in displayedGameTypeOptions" :key="opt.value"
                      :class="gameTypeItemClass(filters.gameType === opt.value)" @click="filters.gameType = opt.value"
                      role="button" tabindex="0">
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

              <div class="flex items-center justify-between gap-3">
                <div
                  class="flex h-9 cursor-pointer select-none items-center justify-center rounded-[10px] border border-solid border-[#D8D8D8] px-4 text-[14px] text-[#666]"
                  role="button" tabindex="0" @click="advancedFiltersVisible = !advancedFiltersVisible">
                  {{ advancedFiltersVisible ? '收起筛选' : '更多筛选' }}
                </div>
                <div class="flex items-center gap-3">
                  <div
                    class="h-9 px-8 rounded-[10px] border border-solid border-[#59A3FF] bg-white text-[#59A3FF] flex items-center justify-center cursor-pointer select-none"
                    @click="onReset" role="button" tabindex="0">
                    重置
                  </div>
                  <div
                    class="h-9 px-8 rounded-[10px] bg-[#59A3FF] text-white flex items-center justify-center cursor-pointer select-none"
                    @click="onSearch" role="button" tabindex="0">
                    确定搜索
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="grid gap-4 xl:grid-cols-2 3xl:grid-cols-3 4xl:grid-cols-4 5xl:grid-cols-5 pb-6">
          <div v-for="item in list" :key="item.id"
            class="rounded-[16px] bg-white border border-[#D8D8D8] overflow-hidden shadow-[0_6px_18px_rgba(16,24,40,0.08)] cursor-pointer"
            role="button" tabindex="0" @click="onDetail(item)">
            <div class="p-4 flex gap-4">
              <div class="w-[154px] h-[154px] rounded-[15px] overflow-hidden relative shrink-0 bg-[#EFF6FF]">
                <img class="absolute inset-0 w-full h-full object-cover" :src="item.cover" alt="" loading="lazy"
                  decoding="async" />
                <div v-if="item.type_name || item.level_name"
                  class="absolute top-0 left-0 z-10 bg-[#59A3FF] text-[12px] text-white px-2 py-1 rounded-br-[10px]">
                  {{ item.type_name }} {{ item.level_name || '' }}
                </div>
                <div v-if="item.voice_intro" class="absolute bottom-1 left-4 z-10 right-4">
                  <custom-audio-bar :id="item.id" :voice="item.voice_intro" :duration="item.voice_intro_duration"
                    height="28px" radius="30px" :size="20" />
                </div>
              </div>

              <div class="flex-1 min-w-0 flex flex-col justify-between gap-2 h-[154px]">
                <div class="flex items-center justify-between gap-3">
                  <div class="min-w-0 flex items-center gap-2">
                    <div class="text-[18px] font-semibold text-[#333] truncate">{{ item.name }}</div>
                    <div class="text-[14px] text-[#969799] flex items-center gap-1 shrink-0">
                      <img class="w-4 h-4" :src="genderIcon(item.gender)" alt="" />
                      <div>{{ item.age ? `${item.age}岁` : '未知' }}</div>
                    </div>
                  </div>
                  <OnlineStatusBadge :state="item.online_state" :legacy-online="item.online" />
                </div>

                <div v-if="item.game_name" class="flex min-w-0 items-center gap-1 text-[12px] text-[#59A3FF]">
                  <img v-if="item.game_icon" :src="item.game_icon" class="size-4 shrink-0 rounded object-cover"
                    alt="" />
                  <span class="truncate">{{ item.game_name }}</span>
                </div>

                <div class="flex items-center gap-2 flex-wrap min-w-0">
                  <div
                    class="h-6 max-w-full rounded-full bg-[#ffffff] border border-solid border-[#59A3FF] text-[#59A3FF] text-[12px] flex items-center overflow-hidden min-w-0">
                    <div class="bg-[#59A3FF] text-white h-full px-2 flex items-center justify-center shrink-0">
                      {{ item.rating }}分
                    </div>
                    <div class="flex-1 px-2 truncate min-w-0">
                      {{ item.rank_tag }}
                    </div>
                  </div>
                </div>

                <div class="text-[12px] text-[#969799] truncate min-w-0 flex-1">
                  {{ item.desc }}
                </div>

                <div class="flex items-center justify-between pt-1">
                  <div class="flex items-end gap-1">
                    <div class="text-[18px] font-bold text-[#333]">{{ item.price }}</div>
                    <div class="text-[14px] text-[#333]">钻石/{{ item.price_unit == 'hour' ? '小时' : '局' }}</div>
                  </div>
                  <div class="flex items-center gap-2 shrink-0">
                    <!-- <div
                      class="h-8 px-4 rounded-full border border-[#59A3FF] text-[#59A3FF] text-[13px] flex items-center justify-center cursor-pointer select-none hover:bg-[#EFF6FF]"
                      role="button" tabindex="0" @click.stop="onPrivateChat(item)">
                      私聊
                    </div> -->
                    <el-button class="!h-8 !px-4 !rounded-full !border-0 !text-white"
                      :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
                      @click.stop="onOrder(item)">
                      立即下单
                    </el-button>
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
  name: 'HomeCompanion'
})

import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import avatarCover from '@/assets/common/avatar.png'
import lunboImg from '@/assets/home/lunbo.jpg'
import genderImg from '@/assets/common/gender.png'
import nanImg from '@/assets/common/nan.png'
import nvImg from '@/assets/common/nv.png'
import { get_recommend_masters, get_accompany_type_list, get_game_list } from '@/api/accompany'
import { loadBanners, navigateByBanner, type BannerItem } from '@/utils/banner'
import { navigateCompanionOrder } from '@/utils/companionOrder'
import { openPrivateChat } from '@/utils/openImChat'
import { checkLogin } from '@/utils/common'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import OnlineStatusBadge from '@/components/OnlineStatusBadge.vue'
import { resolveOnlineStatus } from '@/utils/accompanyOnlineStatus'

const router = useRouter()
const scrollRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRef, 'home-companion-scroll')

const keyword = ref('')
const loading = ref(false)
const page = ref(1)
const maxPage = 3

const pageSize = 10
const noMore = ref(false)

const filters = reactive({
  sex: 0 as 0 | 1 | 2,
  port: '' as string | number,
  gameType: '' as string | number,
  companionType: '' as string | number,
  minPrice: 0 as number,
  maxPrice: 0 as number
})

const sexOptions = [
  { label: '不限', value: 0 as const },
  { label: '男', value: 1 as const },
  { label: '女', value: 2 as const }
]

type OptionItem = { label: string; value: string | number; icon?: string }

const GAME_TYPE_PREVIEW_COUNT = 8

const advancedFiltersVisible = ref(false)
const gameTypeExpanded = ref(false)

const portOptions = ref<OptionItem[]>([{ label: '全部', value: '' }])
const gameTypeOptions = ref<OptionItem[]>([{ label: '全部', value: '' }])
const companionTypeOptions = ref<OptionItem[]>([{ label: '不限', value: '' }])
const portSourceList = ref<any[]>([])

const displayedGameTypeOptions = computed(() => {
  const opts = gameTypeOptions.value
  if (gameTypeExpanded.value) return opts
  return opts.slice(0, GAME_TYPE_PREVIEW_COUNT)
})

const showMoreGameTypes = computed(() => gameTypeOptions.value.length > GAME_TYPE_PREVIEW_COUNT)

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

const genderIcon = (gender: number) => {
  if (gender === 1) return nanImg
  if (gender === 2) return nvImg
  return genderImg
}

type ListItem = {
  id: string
  gameCardId: string
  userId: string
  accompanyId: string
  gameId: string
  name: string
  gender: 0 | 1 | 2
  age: number
  rating: number
  rank_tag: string
  game_name: string
  game_icon: string
  price_unit: string
  price: number
  online: boolean
  online_state: 'online' | 'busy' | 'offline'
  type: 'skill' | 'fun'
  desc: string
  cover: string
  voice_intro: string
  voice_intro_duration: number
  type_name: string
  level_name: string
}

const normalizeImg = (url?: string) => _normalizeImg(url, avatarCover)

const list = ref<ListItem[]>([])
const bannerItems = ref<BannerItem[]>([])

const fetchBanner = async () => {
  const { items } = await loadBanners('team', lunboImg)
  bannerItems.value = items
}

const onBannerClick = (index: number) => {
  const item = bannerItems.value[index]
  if (!item) return
  navigateByBanner(router, item)
}

const onReset = () => {
  keyword.value = ''
  filters.sex = 0
  filters.port = ''
  filters.gameType = ''
  filters.companionType = ''
  filters.minPrice = 50
  filters.maxPrice = 80
  syncGameTypeOptions()
  onSearch()
}

const mapListItem = (raw: any): ListItem => {
  const name = raw?.nickname ?? raw?.name ?? ''
  const typeName = raw?.type_name ?? raw?.typeName ?? ''
  const cover = raw?.cover ?? raw?.avatar ?? raw?.image ?? raw?.img ?? ''
  const userId = raw?.user_id ?? raw?.userId ?? ''
  const accompanyId = raw?.accompany_id ?? raw?.accompanyId ?? ''
  const gameCardId = raw?.id ?? raw?.game_card_id ?? raw?.gameCardId ?? ''
  return {
    id: String(userId || accompanyId || ''),
    gameCardId: String(gameCardId),
    userId: String(userId || ''),
    accompanyId: String(accompanyId || ''),
    gameId: String(raw?.game_id ?? raw?.gameId ?? ''),
    name: String(name),
    gender: Number(raw?.gender ?? 0) as 0 | 1 | 2,
    age: Number(raw?.age ?? 0),
    price: Number(raw?.price ?? raw?.unit_price ?? raw?.unitPrice ?? 0),
    online: Boolean(raw?.online ?? raw?.is_online ?? raw?.isOnline ?? false),
    online_state: resolveOnlineStatus(raw?.online_state, raw?.online ?? raw?.is_online ?? raw?.isOnline),
    type: String(typeName).includes('技术') ? 'skill' : 'fun',
    rating: Number(raw?.rating ?? 0),
    rank_tag: String(raw?.rank_tag ?? ''),
    game_name: String(raw?.game_name ?? raw?.gameName ?? ''),
    game_icon: normalizeImg(String(raw?.game_icon ?? raw?.gameIcon ?? raw?.game?.icon ?? '')),
    price_unit: String(raw?.price_unit ?? ''),
    desc: String(raw?.desc ?? raw?.signature ?? raw?.intro ?? ''),
    cover: normalizeImg(String(cover)),
    voice_intro: raw?.voice_intro ?? '',
    voice_intro_duration: Number(raw?.voice_intro_duration ?? 0),
    type_name: String(raw?.type_name ?? raw?.typeName ?? typeName),
    level_name: String(raw?.level_name ?? raw?.levelName ?? '')
  }
}

const fetchList = async (pageNo: number, append: boolean) => {
  if (loading.value) return
  loading.value = true
  try {
    const params: any = {
      page: pageNo,
      limit: pageSize,
      gender: filters.sex === 0 ? '' : filters.sex,
      game_id: filters.gameType || '',
      type_id: filters.companionType || '',
      min_price: filters.minPrice,
      max_price: filters.maxPrice,
      keyword: keyword.value || ''
    }
    if (filters.port) {
      params.port = filters.port
      params.game_port = filters.port
    }

    const res: any = await get_recommend_masters(params)
    const rows: any[] = res?.list || res?.data?.list || []
    const mapped = rows.map(mapListItem)

    if (append) list.value = list.value.concat(mapped)
    else list.value = mapped

    page.value = pageNo
    noMore.value = page.value >= maxPage || mapped.length < pageSize
  } finally {
    loading.value = false
  }
}

const onSearch = () => {
  noMore.value = false
  fetchList(1, false)
}
const onPrivateChat = (item: ListItem) => {
  if (!checkLogin()) return
  const uid = item.userId || item.id
  if (!uid) return
  openPrivateChat(router, String(uid), {
    title: item.name || '陪玩',
    avatar: item.cover
  })
}

const onOrder = (item: ListItem) => {
  navigateCompanionOrder(
    router,
    {
      accompany_id: item.accompanyId,
      user_id: item.userId,
      game_card_id: item.gameCardId,
      game_name: item.game_name,
      nickname: item.name,
      avatar: item.cover,
      intro: item.desc,
      type_name: item.type_name,
      level_name: item.level_name,
      rating: item.rating,
      rank_tag: item.rank_tag,
      gender: item.gender,
      age: item.age,
      price: item.price,
      price_unit: item.price_unit
    },
    'now'
  )
}

const onDetail = (item: ListItem) => {
  const uid = item.userId || item.id
  if (!uid) return
  router.push({
    name: 'home-companion-detail',
    params: { id: String(uid) },
    query: item.gameId ? { gameId: String(item.gameId) } : undefined
  })
}

const loadMore = async () => {
  if (loading.value || noMore.value) return
  const next = page.value + 1
  if (next > maxPage) {
    noMore.value = true
    return
  }
  await fetchList(next, true)
}

const mapGameOption = (g: any): OptionItem => {
  const iconRaw = g?.icon ?? g?.image ?? g?.logo ?? ''
  return {
    label: String(g?.name ?? ''),
    value: g?.id ?? '',
    icon: iconRaw ? _normalizeImg(String(iconRaw), avatarCover) : undefined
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
  const [gameRes, typeRes] = (await Promise.all([get_game_list(), get_accompany_type_list()])) as any[]

  const portList: any[] = gameRes?.list || gameRes?.data?.list || []
  portSourceList.value = portList
  portOptions.value = [{ label: '全部', value: '' }].concat(
    portList.map((p: any) => ({ label: String(p?.name ?? ''), value: p?.id ?? p?.value ?? p?.name ?? '' }))
  )
  syncGameTypeOptions()

  const typeList: any[] = typeRes?.list || typeRes?.data?.list || typeRes?.data || []
  companionTypeOptions.value = [{ label: '不限', value: '' }].concat(
    typeList.map(t => ({ label: String(t?.name ?? ''), value: t?.id ?? t?.value ?? '' }))
  )
}

watch(
  () => filters.port,
  () => {
    syncGameTypeOptions()
  }
)

onMounted(async () => {
  await Promise.all([loadFilterData(), fetchBanner()])
  await fetchList(1, false)
})
</script>

<style lang="scss" scoped>
::v-deep(.el-input-number) {
  height: 33px;

  .el-input__wrapper {
    border-radius: 10px !important;
    background-color: #eff6ff;
    border: 0 !important;
  }

  .el-input__inner {
    height: 33px;
  }
}
</style>
