<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 overflow-hidden">
      <div class="flex items-center justify-between gap-4">
        <el-input v-model="keyword" class="!w-[360px] el-input-height-48 el-input-radius-14" size="large"
          placeholder="请输入帖子昵称" clearable @keyup.enter="onSearch">
          <template #prefix>
            <el-icon class="text-[#969799]">
              <Search />
            </el-icon>
          </template>
        </el-input>

        <div class="flex items-center gap-4">
          <div
            class="h-12 px-4 rounded-[10px] text-white flex items-center justify-center cursor-pointer select-none shrink-0"
            style="background-image: linear-gradient(360deg, #59a3ff 0%, #4acef9 100%)" role="button" tabindex="0"
            @click="onRelease">
            <img :src="releaseIcon" alt="" class="size-6" />
            <div class="pl-2 text-[16px]">发布动态</div>
          </div>
          <custom-diamond-recharge />
        </div>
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

        <div
          class="columns-1 md:columns-3 xl:columns-4 2xl:columns-5 3xl:columns-6 4xl:columns-7 5xl:columns-8 gap-4 pb-6">
          <div v-for="item in list" :key="item.id" class="mb-4 break-inside-avoid">
            <div
              class="rounded-[16px] bg-white border border-[#D8D8D8] overflow-hidden shadow-[0_6px_18px_rgba(16,24,40,0.08)] cursor-pointer"
              role="button" tabindex="0" @click="onItemClick(item)">
              <div class="relative">
                <img class="w-full block object-cover" :src="item.cover" alt="" loading="lazy" decoding="async" />
                <div v-if="item.type === 'ad'"
                  class="absolute top-0 right-0 px-3 py-1 text-[12px] text-white bg-black/35 rounded-bl-[10px]">
                  广告
                </div>
              </div>

              <div class="p-4">
                <div
                  class="text-[14px] text-[#333] leading-5 overflow-hidden [display:-webkit-box] [-webkit-line-clamp:2] [-webkit-box-orient:vertical]">
                  {{ item.title }}
                </div>

                <div class="mt-3 flex items-center justify-between gap-3" v-if="item.type !== 'ad'">
                  <div class="min-w-0 flex items-center gap-2">
                    <img class="size-6 rounded-full" :src="item.user_avatar" alt="" loading="lazy" decoding="async" />
                    <div class="text-[12px] text-[#333] truncate">{{ item.user_nickname }}</div>
                  </div>

                  <div class="flex items-center gap-1 cursor-pointer select-none" @click="toggleLike(item)"
                    role="button" tabindex="0">
                    <img class="size-4" :src="item.is_liked ? likesActiveIcon : likesIcon" alt="" />
                    <div class="text-[12px] text-[#969799]">{{ item.like_count }}</div>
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
  name: 'DynamicRecommend'
})

import { computed, onMounted, ref, onActivated, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import avatarImg from '@/assets/common/avatar.png'
import lunboImg from '@/assets/home/lunbo.jpg'
import releaseIcon from '@/assets/dynamic/release.png'
import likesIcon from '@/assets/common/likes.png'
import likesActiveIcon from '@/assets/common/likes_active.png'
import { get_post_list, post_like } from '@/api/post'
import { loadBanners, navigateByBanner, navigateByFeedAd, type BannerItem } from '@/utils/banner'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { checkLogin } from '@/utils/common'
import { usePostStore } from '@/stores/post'

const postStore = usePostStore()

const route = useRoute()
const router = useRouter()
const isFollowPage = computed(() => route.query.follow === '1')

const scrollRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRef, 'dynamic-recommend-scroll')

type PostItem = {
  id: string
  type: 'post' | 'ad'
  title: string
  images: string[]
  cover: string
  user_avatar: string
  user_nickname: string
  is_liked: boolean
  like_count: number
  link_type?: string
  link_value?: string
  link_name?: string
}

const keyword = ref('')
const loading = ref(false)
const page = ref(1)
const pageSize = 10
const noMore = ref(false)

const list = ref<PostItem[]>([])
const bannerItems = ref<BannerItem[]>([])

const normalizeImg = (url?: string, fallback?: string) => _normalizeImg(url, fallback)

const navToDetail = (id: string) => {
  if (!id) return
  router.push({
    name: 'dynamic-detail',
    params: { id }
  })
}

/** 与 App `home/index.vue` `navToDetail`：广告按 link_type 分流，帖子进详情 */
const onItemClick = (item: PostItem) => {
  if (!item.id) return
  if (item.type === 'ad') {
    navigateByFeedAd(router, {
      id: item.id,
      image: item.cover,
      link_type: item.link_type,
      link_value: item.link_value,
      link_name: item.link_name
    })
    return
  }
  navToDetail(item.id)
}

const mapPost = (raw: any): PostItem => {
  const images: string[] = Array.isArray(raw?.images) ? raw.images : []
  const mediaType = String(raw?.media_type || 'image')
  const cover =
    mediaType === 'video'
      ? String(raw?.video_cover || raw?.cover || '')
      : String(images?.[0] || raw?.image || '')
  return {
    id: String(raw?.id ?? ''),
    type: (raw?.type === 'ad' ? 'ad' : 'post') as 'post' | 'ad',
    title: String(raw?.title ?? ''),
    images,
    cover: normalizeImg(String(cover), lunboImg),
    user_avatar: normalizeImg(String(raw?.user_avatar ?? ''), avatarImg),
    user_nickname: String(raw?.user_nickname ?? ''),
    is_liked: Boolean(raw?.is_liked ?? false),
    like_count: Number(raw?.like_count ?? 0),
    link_type: raw?.link_type != null ? String(raw.link_type) : undefined,
    link_value: raw?.link_value != null ? String(raw.link_value) : undefined,
    link_name: raw?.link_name != null ? String(raw.link_name) : undefined
  }
}

const fetchBanner = async () => {
  const { items } = await loadBanners('home', lunboImg)
  bannerItems.value = items
}

const onBannerClick = (index: number) => {
  const item = bannerItems.value[index]
  if (!item) return
  navigateByBanner(router, item)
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

    if (isFollowPage.value) params.follow = 1

    const res: any = await get_post_list(params)
    const rows: any[] = res?.list || res?.data?.list || []
    const mapped = rows.map(mapPost)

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

const toggleLike = async (item: PostItem) => {
  if (!checkLogin()) return
  if (!item.id) return
  try {
    await post_like({ post_id: item.id })
    item.is_liked = !item.is_liked
    if (item.is_liked) item.like_count += 1
    else item.like_count = Math.max(0, item.like_count - 1)

    postStore.updatePostStatus(item.id, {
      is_liked: item.is_liked,
      like_count: item.like_count
    })
  } catch { }
}

const onRelease = () => {
  if (!checkLogin()) return
  router.push({ name: 'dynamic-release' })
}

watch(
  () => route.query.follow,
  () => {
    onSearch()
  }
)

onMounted(async () => {
  await Promise.all([fetchBanner(), fetchList(1, false)])
})

onActivated(() => {
  list.value.forEach(item => {
    if (postStore.postStatusMap.has(String(item.id))) {
      const status = postStore.postStatusMap.get(String(item.id))
      if (status) {
        if (status.is_liked !== undefined) item.is_liked = status.is_liked
        if (status.like_count !== undefined) item.like_count = status.like_count
      }
    }
  })
})
</script>
