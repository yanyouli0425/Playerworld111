<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 overflow-hidden">
      <div class="flex items-center justify-between gap-4 shrink-0">
        <custom-breadcrumb :items="breadcrumbItems" />
      </div>

      <div class="flex-1 min-h-0">
        <div v-if="isNotFound"
          class="h-[520px] rounded-[20px] bg-white border border-[#ECF4FF] flex items-center justify-center">
          <div class="text-[14px] text-[#969799]">{{ notFoundText }}</div>
        </div>

        <template v-else>
          <div class="grid gap-4 grid-cols-[1fr_360px] 4xl:grid-cols-[1fr_400px] h-full items-start">
            <div class="flex flex-col gap-4 min-w-0 w-full h-full overflow-auto pr-2" ref="scrollRef">
              <div class="rounded-[20px] bg-white border w-full border-[#ECF4FF] p-6">
                <div class="text-[18px] font-semibold text-[#333] mb-4">玩法说明</div>
                <div class="text-[14px] text-[#333] leading-7 w-full pw-html-content"
                  v-html="detail.detail || detail.description || '暂无说明'"></div>
                <!-- <div v-if="detail.images && detail.images.length > 0" class="mt-4 rounded-[12px] overflow-hidden">
                  <el-carousel height="360px" :interval="4500">
                    <el-carousel-item v-for="(img, idx) in detail.images" :key="idx">
                      <img
                        class="w-full h-full object-cover"
                        :src="normalizeImg(img)"
                        alt=""
                        loading="lazy"
                        decoding="async" />
                    </el-carousel-item>
                  </el-carousel>
                </div> -->
              </div>

              <div class="rounded-[20px] bg-white border border-[#ECF4FF] p-5">
                <div class="flex items-center gap-2 mb-4">
                  <img class="w-5 h-5" src="@/assets/home/recommend.png" alt="" />
                  <div class="text-[16px] font-semibold text-[#333]">相关推荐</div>
                </div>

                <div class="grid gap-4 lg:grid-cols-1 2xl:grid-cols-2 3xl:grid-cols-3 4xl:grid-cols-3 5xl:grid-cols-4">
                  <div v-for="item in relatedList" :key="String(item.id || item.user_id || item.userId)"
                    class="rounded-[16px] bg-white border border-[#D8D8D8] p-4 shadow-[0_6px_18px_rgba(16,24,40,0.06)] cursor-pointer"
                    role="button" tabindex="0" @click="navToDetail(item)">
                    <div class="flex gap-4">
                      <div class="w-[154px] h-[154px] rounded-[14px] overflow-hidden bg-[#EFF6FF] shrink-0 relative">
                        <img class="w-full h-full object-cover" :src="normalizeImg(item.cover || item.image)" alt=""
                          loading="lazy" decoding="async" />
                      </div>
                      <div class="flex-1 min-w-0 flex flex-col justify-between gap-2.5 h-[154px]">
                        <div class="flex items-center justify-between gap-3">
                          <div class="min-w-0 flex items-center gap-2">
                            <div class="text-[16px] font-semibold text-[#333] truncate">{{ item.title }}</div>
                          </div>
                        </div>

                        <div
                          class="text-[12px] text-[#969799] leading-5 overflow-hidden [display:-webkit-box] [-webkit-line-clamp:2] [-webkit-box-orient:vertical] flex-1">
                          {{ item.description || item.desc || '暂无说明' }}
                        </div>

                        <div class="flex items-center justify-between pt-1">
                          <div class="flex items-end gap-1">
                            <div class="text-[18px] font-bold text-[#333]">{{ item.price }}</div>
                            <div class="text-[14px] text-[#333]">
                              钻石/{{ item.price_unit == 'hour' ? '小时' : '局' }}
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div v-if="!relatedList.length" class="text-[12px] text-[#969799] text-center py-8 col-span-2">
                    暂无推荐
                  </div>
                </div>
              </div>
            </div>

            <div class="flex flex-col gap-4 min-w-0 h-full overflow-auto pr-2" ref="scrollRightRef">
              <div
                class="rounded-[20px] bg-white border border-[#ECF4FF] p-5 flex items-center justify-between gap-4 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                  <div class="size-[120px] rounded-full overflow-hidden bg-[#EFF6FF] shrink-0">
                    <img class="w-full h-full object-cover" :src="normalizeImg(detail.merchant_logo)" alt=""
                      loading="lazy" decoding="async" />
                  </div>
                  <div class="flex-1 flex-col gap-5">
                    <div class="text-[18px] font-semibold text-[#333] truncate">{{ detail.merchant_name }}</div>
                    <div
                      class="h-8 px-4 rounded-[10px] text-white text-[12px] flex items-center justify-center cursor-pointer select-none bg-[#59A3FF] shrink-0"
                      role="button" tabindex="0" @click="toShop(detail.merchant_id)">
                      进入俱乐部
                    </div>
                  </div>
                </div>
              </div>

              <div class="rounded-[20px] bg-white border border-[#ECF4FF] p-5 shrink-0">
                <div class="text-[18px] font-semibold text-[#333] leading-6 mb-2">{{ detail.title }}</div>
                <div class="text-[14px] text-[#666] leading-6 mb-4">{{ detail.description || '暂无简介' }}</div>

                <div class="flex flex-wrap items-end gap-3 mb-4 pb-4 border-b border-[#D8D8D8]">
                  <div class="flex items-end gap-1">
                    <div class="text-[24px] font-bold text-[#333] leading-none">{{ detail.price }}</div>
                    <div class="text-[14px] text-[#969799] ml-1 mb-0.5">
                      钻石/{{ detail.price_unit == 'hour' ? '小时' : '局' }}
                    </div>
                  </div>
                  <span v-if="minAccompanyCount > 0"
                    class="rounded-full bg-[#EFF6FF] px-3 py-1 text-[13px] text-[#59A3FF]">
                    至少 {{ minAccompanyCount }} 位陪玩
                  </span>
                </div>

                <div class="flex items-center gap-3">
                  <div
                    class="h-10 flex-1 rounded-[10px] border border-[#59A3FF] text-[#59A3FF] flex items-center justify-center cursor-pointer select-none hover:bg-[#EFF6FF]"
                    role="button" tabindex="0" @click="contactService">
                    联系客服
                  </div>
                  <div
                    class="h-10 flex-1 rounded-[10px] text-white flex items-center justify-center cursor-pointer select-none bg-[linear-gradient(180deg,_#59A3FF_0%,_#92C3FF_100%)]"
                    role="button" tabindex="0" @click="handleOrder">
                    立即下单
                  </div>
                </div>
              </div>

              <div class="rounded-[20px] bg-white border border-[#ECF4FF] p-5 shrink-0">
                <div class="flex items-center justify-between mb-4">
                  <div class="flex items-center gap-2">
                    <img class="w-5 h-5" src="@/assets/home/message.png" alt="" />
                    <div class="text-[14px] font-semibold text-[#333]">评论（共{{ reviewTotal }}条）</div>
                  </div>
                  <div class="text-[12px] text-[#969799] cursor-pointer" @click="toAllReviews">全部评价 &gt;</div>
                </div>

                <div class="flex items-center gap-2 flex-wrap mb-5">
                  <div
                    class="h-7 px-3 rounded-[10px] text-[12px] border flex items-center justify-center cursor-pointer select-none transition-colors"
                    :class="String(currentTagId) === ''
                      ? 'bg-[#59A3FF] border-[#59A3FF] text-white'
                      : 'bg-[#EFF6FF] border-[#59A3FF] text-[#59A3FF] hover:bg-[#59A3FF] hover:text-white'
                      " @click="changeTag('')">
                    全部 {{ reviewTotal }}
                  </div>
                  <div v-for="tag in reviewTags" :key="String(tag.id)"
                    class="h-7 px-3 rounded-[10px] text-[12px] border flex items-center justify-center cursor-pointer select-none transition-colors"
                    :class="String(currentTagId) === String(tag.id)
                      ? 'bg-[#59A3FF] border-[#59A3FF] text-white'
                      : 'bg-white border-[#59A3FF] text-[#59A3FF] hover:bg-[#EFF6FF]'
                      " @click="changeTag(tag.id)">
                    {{ tag.name }} {{ tag.count }}
                  </div>
                </div>

                <div class="flex flex-col gap-4">
                  <div v-for="(item, index) in reviewList" :key="index" class="flex gap-3">
                    <div class="w-10 h-10 rounded-full overflow-hidden bg-[#EFF6FF] shrink-0 cursor-pointer"
                      @click="navToUserHome(item.user_id)">
                      <img class="w-full h-full object-cover" :src="normalizeImg(item.user_avatar)" alt=""
                        loading="lazy" decoding="async" />
                    </div>
                    <div class="flex-1 min-w-0">
                      <div class="flex items-center justify-between">
                        <div class="text-[14px] font-semibold text-[#333] truncate cursor-pointer"
                          @click="navToUserHome(item.user_id)">
                          {{ item.user_nickname }}
                        </div>
                        <div class="text-[12px] text-[#969799]">{{ item.create_time }}</div>
                      </div>
                      <div v-if="item.tags_text" class="mt-1 text-[12px] text-[#59A3FF]">{{ item.tags_text }}</div>
                      <div class="mt-1 text-[13px] text-[#333] leading-5">{{ item.content }}</div>
                    </div>
                  </div>
                  <div v-if="!reviewList.length" class="text-[12px] text-[#969799] text-center py-6">暂无评价</div>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({
  name: 'HomePlayerDetail'
})

import { computed, ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import avatarFallback from '@/assets/common/avatar.png'
import CustomBreadcrumb from '@/components/common/CustomBreadcrumb.vue'
import { get_game_zone_detail, get_game_zone_reviews, get_game_zone_list } from '@/api/accompany'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'
import { checkLogin } from '@/utils/common'
import { parseMinAccompanyCount } from '@/composables/useZoneWithholdOrder'

const route = useRoute()
const router = useRouter()

const zoneId = String(route.params.id || '')
const isNotFound = ref(false)
const notFoundText = ref('玩法不存在或已下架')
const detail = ref<any>({})
const relatedList = ref<any[]>([])

const reviewList = ref<any[]>([])
const reviewTags = ref<any[]>([])
const reviewTotal = ref(0)
const currentTagId = ref<string | number>('')

const scrollRef = ref<HTMLElement | null>(null)
const scrollRightRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRef, `home-player-detail-left-${zoneId}`)
useKeepAliveScroll(scrollRightRef, `home-player-detail-right-${zoneId}`)

const normalizeImg = (url?: string) => _normalizeImg(url, avatarFallback)

const breadcrumbItems = computed(() => {
  const currentLabel = detail.value?.title ? `玩法详情（${detail.value.title}）` : '玩法详情'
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
          router.push('/home/player')
        }
      }
    }))
    newItems.push({ label: currentLabel, position: currentPos, path: route.fullPath, action: () => { } })
    return newItems
  }

  return [
    { label: '首页', path: '/' },
    { label: '玩法列表', path: '/home/player' },
    { label: currentLabel, position: currentPos, path: route.fullPath, action: () => { } }
  ]
})

const minAccompanyCount = computed(() =>
  parseMinAccompanyCount(detail.value?.required_accompany_count ?? detail.value?.accompany_count)
)

const getDetail = async () => {
  if (!zoneId) {
    isNotFound.value = true
    notFoundText.value = '参数错误'
    return
  }
  try {
    const res: any = await get_game_zone_detail({ id: zoneId })
    const info = res?.data?.info || res?.info || res?.data || {}
    if (info && (info.id || info.title)) {
      detail.value = info
      isNotFound.value = false
    } else {
      isNotFound.value = true
      notFoundText.value = res?.msg || '玩法不存在或已下架'
    }
  } catch (e) {
    isNotFound.value = true
  }
}

const getReviews = async () => {
  if (!zoneId || isNotFound.value) return
  try {
    const params: any = {
      zone_id: zoneId,
      page: 1,
      limit: 5,
      tag_id: currentTagId.value || undefined
    }
    const res: any = await get_game_zone_reviews(params)
    if (res?.code === 1 || res?.data) {
      const data = res.data || res
      reviewList.value = (data.list || []).map((item: any) => ({
        ...item,
        tags_text: (item.tags || []).map((t: any) => t.name).join(' | ')
      }))
      reviewTotal.value = data.total || 0
      if (!currentTagId.value && data.tags) {
        reviewTags.value = data.tags
      }
    }
  } catch (e) { }
}

const getRelated = async () => {
  try {
    const res: any = await get_game_zone_list({ page: 1, limit: 4 })
    console.log(res)
    relatedList.value = res?.list || []
  } catch (e) { }
}
const changeTag = (id: string | number) => {
  if (currentTagId.value === id) return
  currentTagId.value = id
  getReviews()
}

const navToDetail = (item: any) => {
  router.push({
    name: 'home-player-detail',
    params: { id: String(item.id) },
    state: {
      inheritedBreadcrumb: JSON.parse(
        JSON.stringify(
          breadcrumbItems.value.map(b => ({
            label: b.label,
            path: b.path || '',
            position: b.position
          }))
        )
      )
    }
  })
}

const navToUserHome = (userId: string) => {
  if (!userId) return
  router.push({
    name: 'home-user-detail',
    params: { id: userId },
    state: {
      inheritedBreadcrumb: JSON.parse(
        JSON.stringify(
          breadcrumbItems.value.map(b => ({
            label: b.label,
            path: b.path || '',
            position: b.position
          }))
        )
      )
    }
  })
}

const toShop = (shopId: string) => {
  if (!shopId) return
  router.push({
    name: 'home-club-detail',
    params: { id: String(shopId) }
  })
}

const contactService = () => {
  if (!checkLogin()) return
  const mid = detail.value.merchant_id
  if (!mid) {
    ElMessage.warning('暂无店铺客服')
    return
  }
  router.push({
    path: '/message',
    query: {
      peer: String(mid),
      chatType: 'cs',
      title: detail.value.merchant_name || '店铺客服'
    }
  })
}

const handleOrder = () => {
  if (!checkLogin()) return
  if (!zoneId) {
    ElMessage.warning('玩法信息异常')
    return
  }
  router.push({
    name: 'home-player-withhold-order',
    params: { id: zoneId },
    query: {
      zone_id: zoneId,
      title: detail.value.title || '',
      price: String(detail.value.price ?? ''),
      price_unit: String(detail.value.price_unit || 'hour'),
      image: String(detail.value.images?.[0] || detail.value.cover || ''),
      description: String(detail.value.description || ''),
      gender_requirement: String(detail.value.gender_requirement || 'none'),
      merchant_id: String(detail.value.merchant_id || ''),
      required_accompany_count: String(minAccompanyCount.value)
    }
  })
}

const toAllReviews = () => {
  router.push({
    name: 'home-companion-reviews',
    params: { id: zoneId },
    query: { type: 'zone' },
    state: {
      inheritedBreadcrumb: JSON.parse(
        JSON.stringify(
          breadcrumbItems.value.map(b => ({
            label: b.label,
            path: b.path || '',
            position: b.position
          }))
        )
      )
    }
  })
}

onMounted(async () => {
  await getDetail()
  if (!isNotFound.value) {
    getReviews()
    getRelated()
  }
})
</script>

<style scoped lang="scss">
:deep(.el-carousel__container) {
  border-radius: 12px;
}

:deep(.pw-html-content) {
  img {
    max-width: 100% !important;
    height: auto !important;
    border-radius: 12px;
  }
}
</style>
