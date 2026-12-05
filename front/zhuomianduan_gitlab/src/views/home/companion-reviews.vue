<template>
  <div
    class="h-full w-full bg-[#59A3FF]/20 flex-col gap-4 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <custom-breadcrumb :items="breadcrumbItems" />
    <div class="flex-1 min-h-0">
      <div class="w-full h-full bg-white rounded-[20px] flex flex-col shadow-[0_2px_12px_rgba(0,0,0,0.04)]">
        <!-- 评论头部 -->
        <div class="p-6 pb-4 shrink-0">
          <div class="flex items-center gap-2 mb-4">
            <img class="w-6 h-6" src="@/assets/home/message.png" alt="" />
            <div class="text-[16px] font-bold text-[#333]">评论</div>
            <div class="text-[14px] text-[#969799]">（共{{ reviewTotal }}条）</div>
          </div>

          <div class="flex items-center gap-3 flex-wrap">
            <div
              class="h-[30px] px-4 rounded-[10px] flex items-center justify-center text-[13px] cursor-pointer select-none transition-colors border border-solid"
              :class="
                !currentTagId
                  ? 'bg-[#59A3FF] text-white border-[#59A3FF]'
                  : 'bg-[#ECF4FF] text-[#59A3FF] border-[#59A3FF]'
              "
              @click="onTagClick('')">
              全部 {{ reviewTotal }}
            </div>
            <div
              v-for="tag in reviewTags"
              :key="tag.id"
              class="h-[30px] px-4 rounded-[10px] flex items-center justify-center text-[13px] cursor-pointer select-none transition-colors border border-solid"
              :class="
                String(currentTagId) === String(tag.id)
                  ? 'bg-[#59A3FF] text-white border-[#59A3FF]'
                  : 'bg-[#ECF4FF] text-[#59A3FF] border-[#59A3FF]'
              "
              @click="onTagClick(tag.id)">
              {{ tag.name }} {{ tag.count || 0 }}
            </div>
          </div>
        </div>

        <!-- 评论列表 -->
        <div
          class="flex-1 min-h-0 overflow-auto px-6 pb-6"
          ref="scrollRef"
          v-infinite-scroll="loadMore"
          :infinite-scroll-disabled="loading || noMore"
          infinite-scroll-distance="50">
          <div v-if="reviewList.length > 0" class="flex flex-col">
            <div
              v-for="item in reviewList"
              :key="item.id"
              class="flex gap-4 py-5 border-b border-[#F5F5F5] last:border-b-0">
              <img
                class="size-[72px] rounded-full object-cover shrink-0 bg-[#f0f0f0]"
                :src="normalizeImg(item.user_avatar)"
                alt="" />
              <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between mb-2">
                  <div class="text-[15px] font-bold text-[#333] truncate pr-4">
                    {{ item.nickname || item.user_nickname }}
                  </div>
                  <div class="text-[12px] text-[#999] shrink-0">
                    {{ item.created_at || item.create_time }}
                  </div>
                </div>

                <div class="flex items-center gap-2 mb-2 flex-wrap" v-if="item.tags && item.tags.length">
                  <div
                    v-for="(t, i) in item.tags"
                    :key="i"
                    class="text-[12px] text-[#59A3FF] bg-[#EFF6FF] px-2 py-0.5 rounded">
                    {{ t.name }}
                  </div>
                </div>

                <div class="text-[14px] text-[#666] leading-relaxed break-words">
                  {{ item.content }}
                </div>
              </div>
            </div>

            <!-- 加载状态 -->
            <div class="py-4 flex justify-center items-center">
              <el-icon v-if="loading" class="is-loading text-[#999] text-xl"><Loading /></el-icon>
              <div v-else-if="noMore" class="text-[13px] text-[#999]">没有更多评论了</div>
            </div>
          </div>
          <div v-else-if="!loading" class="py-20 flex justify-center text-[#999] text-[14px]">暂无评价</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({
  name: 'HomeCompanionReviews'
})

import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { get_review_list } from '@/api/accompany'
import { Loading } from '@element-plus/icons-vue'
import CustomBreadcrumb from '@/components/common/CustomBreadcrumb.vue'
import avatarFallback from '@/assets/common/avatar.png'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'

const route = useRoute()
const router = useRouter()
const userId = String(route.params.id || '')

const previousPath = ref(String(history.state?.back || '/home/companion'))
const previousName = computed(() => {
  if (previousPath.value.includes('/home/companion/')) return '陪玩主页'
  if (previousPath.value.includes('/home/companion')) return '陪玩列表'
  if (previousPath.value.includes('/home/player')) return '玩法列表'
  if (previousPath.value.includes('/home/clubs') || previousPath.value.includes('/home/shop')) return '店铺列表'
  if (previousPath.value.includes('/dynamic/recommend')) return '推荐动态'
  if (previousPath.value.includes('/dynamic/follow')) return '关注动态'
  return '返回上一页'
})

const goBackList = () => {
  if (window.history.state?.back) {
    router.back()
  } else {
    router.push({ path: '/home/companion' })
  }
}

const breadcrumbItems = computed(() => {
  const currentPos = window.history.state?.position || 0

  if (window.history.state?.inheritedBreadcrumb) {
    const inherited = window.history.state.inheritedBreadcrumb as any[]
    const newItems = inherited.map(item => ({
      label: item.label,
      path: item.path,
      position: item.position,
      action: () => {
        if (typeof item.position === 'number' && typeof currentPos === 'number') {
          router.go(item.position - currentPos)
        } else if (item.path) {
          router.push(item.path)
        } else {
          router.push('/home/companion')
        }
      }
    }))
    newItems.push({ label: '用户评价', position: currentPos, path: route.fullPath, action: () => {} })
    return newItems
  }

  return [
    { label: '首页', path: '/' },
    { label: previousName.value, action: goBackList },
    { label: '用户评价', position: currentPos, path: route.fullPath, action: () => {} }
  ]
})

const normalizeImg = (url?: string) => _normalizeImg(url, avatarFallback)

const currentTagId = ref<string | number>('')
const reviewTotal = ref(0)
const reviewTags = ref<any[]>([])
const reviewList = ref<any[]>([])
const loading = ref(false)
const page = ref(1)
const limit = ref(15)
const noMore = ref(false)

const scrollRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRef, `home-companion-reviews-${userId}`)

const onTagClick = (id: string | number) => {
  if (String(currentTagId.value) === String(id)) return
  currentTagId.value = id
  page.value = 1
  reviewList.value = []
  noMore.value = false
  loadMore()
}

const loadMore = async () => {
  if (loading.value || noMore.value || !userId) return
  loading.value = true

  try {
    const res: any = await get_review_list({
      accompany_user_id: userId,
      limit: limit.value,
      page: page.value,
      tag_id: currentTagId.value
    })

    const data = res?.data || res || {}
    const rows = data?.list || []

    if (page.value === 1) {
      reviewList.value = rows
      reviewTotal.value = Number(data?.total || 0)
      reviewTags.value = Array.isArray(data?.tags) ? data.tags : []
    } else {
      reviewList.value = [...reviewList.value, ...rows]
    }

    if (rows.length < limit.value) {
      noMore.value = true
    } else {
      page.value++
    }
  } catch (error) {
    console.error(error)
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  loadMore()
})
</script>

<style lang="scss" scoped></style>
