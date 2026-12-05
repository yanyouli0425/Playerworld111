<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 overflow-hidden">
      <div class="flex items-center justify-between gap-4">
        <el-input v-model="keyword" class="!w-[360px] el-input-height-48 el-input-radius-14" size="large"
          placeholder="请输入店铺名称" clearable @keyup.enter="onSearch">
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
        <!-- <div v-if="bannerItems.length" class="rounded-[18px] overflow-hidden bg-white mb-4">
          <el-carousel height="300px" :interval="4500">
            <el-carousel-item v-for="(item, idx) in bannerItems" :key="item.id ?? idx">
              <img
                class="w-full h-full object-cover cursor-pointer"
                :src="item.image"
                alt=""
                loading="lazy"
                decoding="async"
                @click="onBannerClick(idx)" />
            </el-carousel-item>
          </el-carousel>
        </div> -->

        <div
          class="grid gap-4 grid-cols-1 lg:grid-cols-2 xl:grid-cols-2 2xl:grid-cols-3 3xl:grid-cols-3 4xl:grid-cols-4 5xl:grid-cols-5 pb-6">
          <div v-for="item in list" :key="item.id"
            class="rounded-[16px] bg-white border border-[#D8D8D8] overflow-hidden shadow-[0_6px_18px_rgba(16,24,40,0.08)] cursor-pointer"
            @click="onEnter(item.id)">
            <div class="px-4 py-3 flex items-center justify-between gap-3">
              <div class="min-w-0 flex items-center gap-2">
                <img class="w-4 h-4" :src="shopIcon" alt="" />
                <div class="text-[14px] font-semibold text-[#59A3FF] truncate">{{ item.name }}</div>
              </div>
              <div class="flex items-center gap-3 shrink-0">
                <div class="text-[12px] text-[#59A3FF] cursor-pointer select-none hover:underline"
                  @click.stop="onContactCs(item)" role="button" tabindex="0">
                  联系客服
                </div>
                <div class="text-[12px] text-[#969799] cursor-pointer select-none hover:text-[#59A3FF]"
                  @click.stop="onEnter(item.id)" role="button" tabindex="0">
                  进入俱乐部 &gt;
                </div>
              </div>
            </div>

            <div class="px-4 pb-4 flex gap-4">
              <div class="w-[154px] h-[154px] rounded-[12px] overflow-hidden shrink-0 bg-[#EFF6FF]">
                <img class="w-full h-full object-cover" :src="item.cover" alt="" loading="lazy" decoding="async" />
              </div>
              <div class="flex-1 min-w-0 flex flex-col justify-between gap-2">
                <div
                  class="text-[12px] text-[#969799] leading-5 overflow-hidden [display:-webkit-box] [-webkit-line-clamp:4] [-webkit-box-orient:vertical]">
                  {{ item.desc || '暂无简介' }}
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
  name: 'HomeClub'
})

import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import lunboImg from '@/assets/home/lunbo.jpg'
import shopIcon from '@/assets/home/shop_icon.png'
import coverImg from '@/assets/home/lunbo.jpg'
import { get_club_list } from '@/api/club'
import { loadBanners, navigateByBanner, type BannerItem } from '@/utils/banner'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { openClubCsChat } from '@/utils/openImChat'
import { checkLogin } from '@/utils/common'

const router = useRouter()
const scrollRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRef, 'home-clubs-scroll')

const keyword = ref('')
const loading = ref(false)
const page = ref(1)
const pageSize = 10
const noMore = ref(false)

type ShopItem = {
  id: string
  name: string
  desc: string
  cover: string
}

const list = ref<ShopItem[]>([])
const bannerItems = ref<BannerItem[]>([])

const fetchBanner = async () => {
  const { items } = await loadBanners('merchant', lunboImg)
  bannerItems.value = items
}

const onBannerClick = (index: number) => {
  const item = bannerItems.value[index]
  if (!item) return
  navigateByBanner(router, item)
}

const normalizeImg = (url?: string) => _normalizeImg(url, coverImg)

const mapItem = (raw: any): ShopItem => {
  return {
    id: String(raw?.id ?? ''),
    name: String(raw?.club_name ?? raw?.name ?? ''),
    desc: String(raw?.description ?? raw?.desc ?? ''),
    cover: normalizeImg(String(raw?.logo ?? raw?.cover ?? ''))
  }
}

const fetchList = async (pageNo: number, append: boolean) => {
  if (loading.value) return
  loading.value = true
  try {
    const params: any = {
      page: pageNo,
      limit: pageSize
    }
    if (keyword.value) params.keyword = keyword.value

    const res: any = await get_club_list(params)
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

const onContactCs = (item: ShopItem) => {
  if (!item?.id) return
  if (!checkLogin()) return
  openClubCsChat(router, item.id, { title: item.name })
}

const onEnter = (id: string) => {
  if (!id) return
  router.push({
    name: 'home-club-detail',
    params: { id },
    state: {
      inheritedBreadcrumb: [
        { label: '首页', path: '/', position: window.history.state?.position ? window.history.state.position - 1 : 0 },
        { label: '俱乐部', path: '/home/clubs', position: window.history.state?.position || 0 }
      ]
    }
  })
}

onMounted(async () => {
  await Promise.all([fetchBanner(), onSearch()])
})
</script>
