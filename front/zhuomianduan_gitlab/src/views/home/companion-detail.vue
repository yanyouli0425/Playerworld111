<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 overflow-hidden">
      <div class="flex items-center justify-between gap-4 shrink-0">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div class="flex-1 min-h-0 overflow-auto pr-2" ref="scrollRef">
        <div v-if="isNotFound"
          class="h-[520px] rounded-[20px] bg-white border border-[#ECF4FF] flex items-center justify-center">
          <div class="text-[14px] text-[#969799]">{{ notFoundText }}</div>
        </div>

        <template v-else>
          <div class="rounded-[22px] overflow-hidden border border-solid border-[#ECF4FF] px-8 py-8 relative">
            <img v-if="userBackgroundSrc" class="absolute inset-0 w-full h-full object-cover" :src="userBackgroundSrc"
              alt="" loading="lazy" decoding="async" @error="onBackgroundError" />
            <div v-if="userBackgroundSrc" class="absolute inset-0 bg-black/15" />

            <div class="relative z-10 flex items-center justify-between gap-6">
              <div class="flex items-start gap-6 min-w-0 relative">
                <div class="size-[148px] rounded-full overflow-hidden bg-white/60 shrink-0">
                  <img class="w-full h-full object-cover" :src="avatarSrc" alt="" loading="lazy" decoding="async" />
                  <div v-if="voiceIntro" class="w-[120px] max-w-full absolute -bottom-2 left-[14px]">
                    <custom-audio-bar :id="voiceIntroId" :voice="voiceIntro" :duration="voiceIntroDuration"
                      height="28px" radius="14px" :size="20" />
                  </div>
                </div>

                <div class="min-w-0 pt-2">
                  <div class="flex items-center gap-3 min-w-0">
                    <div class="text-[22px] font-semibold text-white truncate">{{ nickname }}</div>
                    <OnlineStatusBadge :state="detail?.accompany?.online_state"
                      :legacy-online="detail?.accompany?.is_online || detail?.accompany?.online" theme="glass" />
                  </div>

                  <div class="mt-3 flex items-center gap-6 flex-wrap">
                    <div class="text-white text-[16px] flex items-center gap-1">
                      ID：
                      <span class="cursor-pointer" @click="copyText(detail.accompany?.invite_code)">
                        {{ detail.accompany?.invite_code }}
                      </span>
                      <el-icon class="cursor-pointer text-[14px]" @click="copyText(detail.accompany?.invite_code)">
                        <CopyDocument />
                      </el-icon>
                    </div>
                    <div
                      class="h-6 rounded-full bg-[#ffffff] border border-solid border-[#59A3FF] text-[#59A3FF] text-[12px] flex items-center overflow-hidden">
                      <div class="bg-[#59A3FF] text-white h-full px-2 flex items-center justify-center">
                        {{ ratingScore }}分
                      </div>
                      <div class="flex-1 px-2 truncate max-w-[280px]">
                        {{ rankTagText }}
                      </div>
                    </div>
                  </div>

                  <div class="mt-4 flex items-center gap-3 flex-wrap">
                    <div class="h-7 px-4 rounded-[10px] bg-white text-[#969799] text-[12px] flex items-center gap-1.5">
                      <img class="w-4 h-4" :src="genderIcon(detail?.accompany?.gender || 0)" alt="" />
                      {{ ageText }}
                    </div>
                    <div class="h-7 px-4 rounded-[10px] bg-white text-[#59A3FF] text-[12px] flex items-center">
                      {{ companionTypeText }} {{ companionLevelText }}
                    </div>
                  </div>
                </div>
              </div>

              <div class="flex items-center gap-3 shrink-0 pt-2">
                <div
                  class="h-9 px-2 xl:px-6 rounded-[10px] bg-white text-[#59A3FF] flex items-center justify-center cursor-pointer select-none"
                  role="button" tabindex="0" @click="onFollow">
                  {{ detail?.accompany?.is_followed ? '已关注' : '关注Ta' }}
                </div>
                <div
                  class="h-9 px-2 xl:px-6 rounded-[10px] bg-white border border-[#59A3FF] text-[#59A3FF] flex items-center justify-center cursor-pointer select-none hover:bg-[#EFF6FF]"
                  role="button" tabindex="0" @click="onPrivateChat">
                  联系陪玩
                </div>
                <div v-if="clubId"
                  class="h-9 px-2 xl:px-6 rounded-[10px] bg-[#59A3FF] text-white flex items-center justify-center cursor-pointer select-none hover:opacity-90"
                  role="button" tabindex="0" @click="onToClub">
                  Ta的俱乐部
                </div>
                <div
                  class="h-9 px-2 xl:px-6 rounded-[10px] bg-[#FF944A] text-white flex items-center justify-center cursor-pointer select-none"
                  role="button" tabindex="0" @click="onToUserHome">
                  个人主页
                </div>
              </div>
            </div>
          </div>

          <div class="mt-4 flex items-center gap-3 flex-wrap">
            <div v-for="(tab, idx) in gameTabs" :key="String(tab.game_id ?? idx)"
              class="h-8 px-4 rounded-[10px] text-[12px] flex items-center cursor-pointer select-none border" :class="idx === currentGameIndex
                ? 'bg-[#59A3FF] border-[#59A3FF] text-white'
                : 'bg-white border-[#D8D8D8] text-[#969799] hover:bg-[#EFF6FF]'
                " @click="onSelectGame(idx)" role="button" tabindex="0">
              {{ tab.game_name || tab.name || '游戏' }}
            </div>
          </div>

          <div class="mt-4 rounded-[20px] bg-white border border-[#ECF4FF] p-6 flex gap-6">
            <div
              class="pw-companion-cover-carousel w-[444px] h-[263px] rounded-[16px] overflow-hidden bg-[#EFF6FF] shrink-0">
              <template v-if="homePhotoCarouselUrls.length">
                <el-carousel height="263px" :interval="homePhotoCarouselUrls.length > 1 ? 4500 : 0"
                  :autoplay="homePhotoCarouselUrls.length > 1"
                  :arrow="homePhotoCarouselUrls.length > 1 ? 'hover' : 'never'" class="h-full">
                  <el-carousel-item v-for="(url, idx) in homePhotoCarouselUrls" :key="`${idx}-${url}`">
                    <el-image class="pw-companion-cover-image block h-[263px] w-full cursor-pointer" :src="url"
                      :preview-src-list="homePhotoCarouselUrls" :initial-index="idx" fit="cover" preview-teleported
                      :hide-on-click-modal="true" />
                  </el-carousel-item>
                </el-carousel>
              </template>
              <div v-else class="flex h-full w-full items-center justify-center text-[14px] text-[#969799]">
                暂无主页图片
              </div>
            </div>
            <div class="flex-1 min-w-0 flex flex-col">
              <div class="flex items-end gap-1">
                <div class="text-[22px] font-bold text-[#333]">{{ price }}</div>
                <div class="text-[14px] text-[#333]">钻石/{{ priceUnitText }}</div>
              </div>

              <div class="mt-3 text-[14px] text-[#333]">最高段位：{{ rankText }}</div>
              <div class="mt-2 text-[12px] text-[#969799] leading-6">
                {{ introText }}
              </div>

              <div class="mt-auto flex items-center gap-3 pt-6">
                <div
                  class="h-10 px-8 rounded-[20px] text-white flex items-center justify-center cursor-pointer select-none bg-[linear-gradient(180deg,_#FF9C5E_0%,_#FFCD59_100%)]"
                  role="button" tabindex="0" @click="onReserve">
                  预约下单
                </div>
                <div
                  class="h-10 px-8 rounded-[20px] text-white flex items-center justify-center cursor-pointer select-none bg-[linear-gradient(180deg,_#59A3FF_0%,_#92C3FF_100%)]"
                  role="button" tabindex="0" @click="onImmediate">
                  立即下单
                </div>
              </div>
            </div>
          </div>

          <div class="mt-4 grid gap-4 grid-cols-[460px_1fr] pb-6">
            <div class="rounded-[20px] bg-white border border-[#ECF4FF] p-5 overflow-hidden">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <img class="w-5 h-5" :src="recommendIcon" alt="" />
                  <div class="text-[14px] font-semibold text-[#333]">相关推荐</div>
                </div>
                <div class="text-[12px] text-[#969799]">{{ relatedList.length }}个</div>
              </div>

              <div class="mt-4 flex flex-col gap-4">
                <div v-for="item in relatedList" :key="String(item.id || item.user_id || item.userId)"
                  class="rounded-[16px] bg-white border border-[#D8D8D8] p-4 shadow-[0_6px_18px_rgba(16,24,40,0.06)] cursor-pointer"
                  role="button" tabindex="0" @click="navToDetail(item)">
                  <div class="flex gap-4">
                    <div class="w-[154px] h-[154px] rounded-[14px] overflow-hidden bg-[#EFF6FF] shrink-0 relative">
                      <img class="w-full h-full object-cover" :src="normalizeImg(item.avatar || item.cover)" alt=""
                        loading="lazy" decoding="async" />
                      <div v-if="item.type_name || item.level_name"
                        class="absolute top-0 left-0 z-10 bg-[#59A3FF] text-[12px] text-white px-2 py-1 rounded-br-[10px]">
                        {{ item.type_name }} {{ item.level_name || '' }}
                      </div>
                      <div class="absolute bottom-1 left-4 right-4">
                        <custom-audio-bar v-if="item.voice_intro || item.voice"
                          :id="String(item.id || item.user_id || item.userId)" :voice="item.voice_intro || item.voice"
                          :duration="item.voice_intro_duration || item.voice_duration || item.duration || 0"
                          height="28px" radius="30px" />
                      </div>
                    </div>
                    <div class="flex-1 min-w-0 flex flex-col justify-between gap-2 h-[154px]">
                      <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0 flex items-center gap-2">
                          <div class="text-[18px] font-semibold text-[#333] truncate">{{ item.nickname }}</div>
                          <div class="text-[14px] text-[#969799] flex items-center gap-1 shrink-0">
                            <img class="w-4 h-4" :src="genderIcon(item.gender)" alt="" />
                            <div>{{ item.age ? `${item.age}岁` : '未知' }}</div>
                          </div>
                        </div>
                        <OnlineStatusBadge :state="item.online_state" :legacy-online="item.online" />
                      </div>

                      <div v-if="item.game_name" class="flex min-w-0 items-center gap-1 text-[12px] text-[#59A3FF]">
                        <img v-if="gameIconSrc(item)" :src="gameIconSrc(item)"
                          class="size-4 shrink-0 rounded object-cover" alt="" />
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
                        {{ item.intro }}
                      </div>

                      <div class="flex items-center justify-between pt-1">
                        <div class="flex items-end gap-1">
                          <div class="text-[18px] font-bold text-[#333]">{{ item.price }}</div>
                          <div class="text-[14px] text-[#333]">
                            钻石/{{ item.price_unit == 'hour' ? '小时' : '局' }}
                          </div>
                        </div>
                        <el-button class="!h-8 !px-4 !rounded-full !border-0 !text-white"
                          :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
                          @click.stop="onOrder(item)">
                          立即下单
                        </el-button>
                      </div>
                    </div>
                  </div>
                </div>
                <div v-if="!relatedList.length" class="text-[12px] text-[#969799] text-center py-8">暂无推荐</div>
              </div>
            </div>

            <div class="rounded-[20px] bg-white border border-[#ECF4FF] p-5 overflow-hidden">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <img class="w-5 h-5" :src="messageIcon" alt="" />
                  <div class="text-[14px] font-semibold text-[#333]">评论（共{{ reviewTotal }}条）</div>
                </div>
                <div class="text-[12px] text-[#969799] cursor-pointer select-none" role="button" tabindex="0" @click="
                  router.push({
                    name: 'home-companion-reviews',
                    params: { id: userId },
                    state: {
                      inheritedBreadcrumb: JSON.parse(
                        JSON.stringify(
                          breadcrumbItems.map(b => ({ label: b.label, path: b.path || '', position: b.position }))
                        )
                      )
                    }
                  })
                  ">
                  全部评价 &gt;
                </div>
              </div>

              <div class="mt-4 flex items-center gap-3 flex-wrap">
                <div
                  class="h-7 px-4 rounded-[10px] text-[12px] border-[#59A3FF] flex-center border cursor-pointer select-none"
                  :class="String(currentTagId) === ''
                    ? 'bg-[#59A3FF]  text-white'
                    : 'bg-[#ECF4FF]  text-[#59A3FF] hover:bg-[#EFF6FF]'
                    " role="button" tabindex="0" @click="onTagClick('')">
                  全部
                </div>
                <div v-for="tag in reviewTags" :key="String(tag.id)"
                  class="h-7 px-4 rounded-[10px] text-[12px] border-[#59A3FF] flex-center border cursor-pointer select-none"
                  :class="String(currentTagId) === String(tag.id)
                    ? 'bg-[#59A3FF]  text-white'
                    : 'bg-[#ECF4FF]  text-[#59A3FF] hover:bg-[#EFF6FF]'
                    " role="button" tabindex="0" @click="onTagClick(tag.id)">
                  {{ tag.name }}
                </div>
              </div>

              <div class="mt-4 flex flex-col gap-5">
                <div v-for="(rv, idx) in reviewList" :key="String(rv.id || idx)" class="flex gap-3">
                  <div class="size-[72px] rounded-full overflow-hidden bg-[#EFF6FF] shrink-0">
                    <img class="w-full h-full object-cover" :src="normalizeImg(rv.user_avatar)" alt="" loading="lazy"
                      decoding="async" />
                  </div>
                  <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-3">
                      <div class="text-[18px] font-medium text-[#333] truncate">
                        {{ rv.nickname || rv.name || '匿名用户' }}
                      </div>
                      <div class="text-[14px] text-[#C8C9CC] shrink-0">{{ rv.create_time || rv.created_at || '' }}</div>
                    </div>
                    <div v-if="rv.tags_text" class="mt-1 text-[14px] text-[#59A3FF]">{{ rv.tags_text }}</div>
                    <div class="mt-2 text-[16px] text-[#333] leading-6">
                      {{ rv.content || rv.text || '' }}
                    </div>
                  </div>
                </div>
                <div v-if="!reviewList.length" class="text-[12px] text-[#969799] text-center py-10">暂无评论</div>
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
  name: 'HomeCompanionDetail'
})

import { computed, ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { CopyDocument } from '@element-plus/icons-vue'
import avatarFallback from '@/assets/common/avatar.png'
import genderImg from '@/assets/common/gender.png'
import nanImg from '@/assets/common/nan.png'
import nvImg from '@/assets/common/nv.png'
import messageIcon from '@/assets/home/message.png'
import recommendIcon from '@/assets/home/recommend.png'
import { get_accompany_detail, get_related_accompany, get_review_list } from '@/api/accompany'
import { follow_user } from '@/api/post'
import { ElMessage, ElMessageBox } from 'element-plus'
import CustomBreadcrumb from '@/components/common/CustomBreadcrumb.vue'
import OnlineStatusBadge from '@/components/OnlineStatusBadge.vue'
import { resolveGameIconSrc } from '@/utils/gameDisplay'
import { normalizeImg as _normalizeImg, imageBase } from '@/utils/normalizeImg'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'
import { copyText, checkLogin } from '@/utils/common'
import { navigateCompanionOrder } from '@/utils/companionOrder'
import { openPrivateChat } from '@/utils/openImChat'

const route = useRoute()
const router = useRouter()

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

const breadcrumbItems = computed(() => {
  const currentLabel = nickname.value ? `陪玩主页（${nickname.value}）` : '陪玩主页'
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
    newItems.push({ label: currentLabel, position: currentPos, path: route.fullPath, action: () => { } })
    return newItems
  }

  return [
    { label: '首页', path: '/' },
    { label: previousName.value, action: goBackList },
    { label: currentLabel, position: currentPos, path: route.fullPath, action: () => { } }
  ]
})

const isNotFound = ref(false)
const notFoundText = ref('陪玩不存在或已注销')

const detail = ref<any>({})
const relatedList = ref<any[]>([])

const reviewList = ref<any[]>([])
const reviewTotal = ref(0)
const reviewTags = ref<any[]>([])
const currentTagId = ref<string | number>('')

const currentGameIndex = ref(0)

const normalizeImg = (url?: string) => _normalizeImg(url, avatarFallback)

const userId = String(route.params.id || '')
const targetGameId = String(route.query.gameId || '')

const nickname = computed(() => String(detail.value?.accompany?.nickname || ''))
const avatarSrc = computed(() => normalizeImg(detail.value?.accompany?.avatar))
function gameIconSrc(item: Record<string, unknown>) {
  return resolveGameIconSrc(item)
}
const genderIcon = (gender: number) => {
  if (gender === 1) return nanImg
  if (gender === 2) return nvImg
  return genderImg
}
const ageText = computed(() => {
  const age = Number(detail.value?.accompany?.age || 0)
  return age ? `${age}` : '未知'
})

const companionTypeText = computed(() => {
  const typeName = String(
    detail.value?.game_card?.type_name || detail.value?.accompany?.type_name || detail.value?.accompany?.typeName || ''
  )
  if (typeName.includes('技术')) return '技术陪'
  if (typeName.includes('娱乐')) return '娱乐陪'
  return typeName ? typeName : '技术陪'
})

const companionLevelText = computed(() => {
  const level = String(
    detail.value?.game_card?.level_name ||
    detail.value?.accompany?.level_name ||
    detail.value?.accompany?.levelName ||
    ''
  ).trim()
  return level
})

const gameTabs = computed(() => {
  const cards = detail.value?.game_cards || []
  if (Array.isArray(cards) && cards.length) return cards
  if (detail.value?.game_card) return [detail.value.game_card]
  return []
})

/** 当前选中游戏名片的主页图（与 detail.home_photos 一致，含单图兜底） */
const homePhotoCarouselUrls = computed(() => {
  const list = detail.value?.home_photos || []
  if (Array.isArray(list) && list.length) {
    const urls = list
      .map((item: unknown) => {
        if (typeof item === 'string') return item.trim() ? normalizeImg(item) : ''
        if (item && typeof item === 'object') {
          const raw = String(
            (item as Record<string, unknown>).responseUrl || (item as Record<string, unknown>).url || ''
          ).trim()
          return raw ? normalizeImg(raw) : ''
        }
        return ''
      })
      .filter(Boolean) as string[]
    if (urls.length) return urls
  }
  const fb = detail.value?.game_card?.home_image || detail.value?.game_card?.home_photo || ''
  return fb ? [normalizeImg(String(fb))] : []
})

const price = computed(() => Number(detail.value?.game_card?.price || detail.value?.game_card?.unit_price || 0))
const priceUnitText = computed(() => (String(detail.value?.game_card?.price_unit || '') === 'hour' ? '小时' : '局'))
const rankText = computed(() => String(detail.value?.game_card?.rank || detail.value?.game_card?.rank_text || ''))
const introText = computed(() =>
  String(detail.value?.game_card?.desc || detail.value?.game_card?.intro || detail.value?.accompany?.signature || '')
)
const ratingScore = computed(() => {
  const v = Number(detail.value?.game_card?.rating ?? detail.value?.accompany?.rating ?? 0)
  return v || 0
})

const rankTagText = computed(() => {
  const v =
    detail.value?.game_card?.rank_tag ?? detail.value?.game_card?.rank_name ?? detail.value?.game_card?.game_name ?? ''
  return String(v || '')
})

const voiceIntro = computed(() => String(detail.value?.game_card?.voice_intro || detail.value?.game_card?.voice || ''))
const voiceIntroDuration = computed(() =>
  Number(detail.value?.game_card?.voice_intro_duration || detail.value?.game_card?.voice_duration || 0)
)
const voiceIntroId = computed(() => String(detail.value?.game_card?.id || detail.value?.accompany?.id || userId))

const backgroundFailed = ref(false)
const defaultBackground = computed(() => {
  if (!imageBase) return ''
  return `${imageBase}/app-static/common/bg_user_home.png`
})
const userBackgroundSrc = computed(() => {
  return defaultBackground.value
  // if (backgroundFailed.value) return defaultBackground.value
  // const bg =
  //   detail.value?.accompany?.accompany_home_background ||
  //   detail.value?.accompany?.home_background ||
  //   detail.value?.accompany?.home_bg ||
  //   ''
  // console.log(bg, 'bg')
  // if (bg) return normalizeImg(String(bg))
  // return defaultBackground.value
})
const onBackgroundError = () => {
  backgroundFailed.value = true
}

const processHomePhotos = (card: any) => {
  const list = card?.home_photos || []
  const toPath = (item: unknown): string => {
    if (typeof item === 'string') return item.trim()
    if (item && typeof item === 'object') {
      return String((item as Record<string, unknown>).responseUrl || (item as Record<string, unknown>).url || '').trim()
    }
    return ''
  }
  if (Array.isArray(list) && list.length) {
    return list
      .map(toPath)
      .map(s => (s ? normalizeImg(s) : ''))
      .filter(Boolean)
  }
  if (card?.home_image) return [normalizeImg(String(card.home_image))]
  if (card?.home_photo) return [normalizeImg(String(card.home_photo))]
  return []
}

const onSelectGame = (idx: number) => {
  currentGameIndex.value = idx
  const cards = gameTabs.value || []
  const card = cards[idx] || null
  if (!card) return
  detail.value.game_card = card
  detail.value.home_photos = processHomePhotos(card)
}

const onTagClick = (id: string | number) => {
  if (String(currentTagId.value) === String(id)) return
  currentTagId.value = id
  if (userId) getReviews(userId)
}

const getReviews = async (uid: string) => {
  const res: any = await get_review_list({
    accompany_user_id: uid,
    limit: 10,
    page: 1,
    tag_id: currentTagId.value
  })
  const data = res?.data || res || {}
  const rows = data?.list || []
  reviewList.value = (rows || []).map((it: any) => ({
    ...it,
    tags_text: (it?.tags || [])
      .map((t: any) => t?.name)
      .filter(Boolean)
      .join(' | ')
  }))
  reviewTotal.value = Number(data?.total || 0)
  reviewTags.value = Array.isArray(data?.tags) ? data.tags : []
}

const getRelated = async (accompanyId: string | number) => {
  const res: any = await get_related_accompany({ accompany_id: accompanyId, limit: 10 })
  console.log(res)
  relatedList.value = res?.data?.list || res?.list || []
}

const getDetail = async () => {
  if (!userId) {
    isNotFound.value = true
    notFoundText.value = '参数错误'
    return
  }
  get_accompany_detail({ user_id: userId })
    .then((res: any) => {
      isNotFound.value = false

      let selectedGameCard: any = {}
      const cards = Array.isArray(res?.game_cards) ? res.game_cards : []
      if (cards.length) {
        if (targetGameId)
          selectedGameCard = cards.find((c: any) => String(c?.game_id) === String(targetGameId)) || cards[0]
        else selectedGameCard = cards[0]
      } else {
        selectedGameCard = res?.game_card || {}
      }
      res.game_card = selectedGameCard
      res.home_photos = processHomePhotos(selectedGameCard)
      detail.value = res

      if (cards.length) {
        const idx = targetGameId ? cards.findIndex((c: any) => String(c?.game_id) === String(targetGameId)) : 0
        currentGameIndex.value = idx >= 0 ? idx : 0
      } else {
        currentGameIndex.value = 0
      }

      getReviews(String(res.accompany.user_id))
      getRelated(String(res.accompany.id))
    })
    .catch(err => {
      console.log(err, 'err')
      detail.value = {}
      relatedList.value = []
      isNotFound.value = true
      notFoundText.value = err?.msg || '陪玩不存在或已注销'
    })
}

const navToDetail = (item: any) => {
  const uid = item?.user_id || item?.userId || item?.id
  const gid = item?.game_id || item?.gameId || ''
  if (!uid) return
  router.push({
    name: 'home-companion-detail',
    params: { id: String(uid) },
    query: gid ? { gameId: String(gid) } : undefined,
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

const goBackList = () => {
  if (window.history.state?.back) {
    router.back()
  } else {
    router.push({ path: '/home/companion' })
  }
}

const onFollow = () => {
  if (!checkLogin()) return
  const isFollowed = detail.value?.accompany?.is_followed
  if (isFollowed) {
    ElMessageBox.confirm('确定不再关注TA了吗？', '温馨提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    })
      .then(() => {
        handleFollow()
      })
      .catch(() => { })
  } else {
    handleFollow()
  }
}

const handleFollow = async () => {
  try {
    const targetId = detail.value?.accompany?.user_id || detail.value?.accompany?.id
    if (!targetId) return
    const res: any = await follow_user({ followed_user_id: targetId })
    ElMessage.success(res.msg || '操作成功')
    if (detail.value?.accompany) {
      detail.value.accompany.is_followed = !detail.value.accompany.is_followed
    }
  } catch (error) {
    console.error(error)
  }
}
const clubId = computed(() => {
  const acc = detail.value?.accompany || {}
  const id = acc.club_id || acc.merchant_id || acc.club?.id
  return id ? String(id) : ''
})

const onToClub = () => {
  if (!clubId.value) return
  router.push({ name: 'home-club-detail', params: { id: clubId.value } }).catch(() => { })
}

const onPrivateChat = () => {
  if (!checkLogin()) return
  const uid = detail.value?.accompany?.user_id || userId
  if (!uid) return
  openPrivateChat(router, String(uid), {
    title: nickname.value || '陪玩',
    avatar: avatarSrc.value
  })
}

const onToUserHome = () => {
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
const buildOrderPayload = () => {
  const acc = detail.value?.accompany || {}
  const card = detail.value?.game_card || {}
  return {
    accompany_id: acc.id,
    user_id: acc.user_id,
    game_card_id: card.id,
    game_name: card.game_name,
    nickname: acc.nickname,
    avatar: acc.avatar,
    intro: card.desc || card.intro || acc.signature,
    type_name: card.type_name,
    level_name: card.level_name,
    rating: card.rating ?? acc.rating,
    rank_tag: card.rank_tag ?? card.rank_name,
    gender: acc.gender,
    age: acc.age,
    price: card.price ?? card.unit_price,
    price_unit: card.price_unit
  }
}

const onReserve = () => {
  navigateCompanionOrder(router, buildOrderPayload(), 'reserve')
}

const onImmediate = () => {
  navigateCompanionOrder(router, buildOrderPayload(), 'now')
}

const onOrder = (item: any) => {
  navigateCompanionOrder(
    router,
    {
      accompany_id: item?.accompany_id ?? item?.accompanyId,
      user_id: item?.user_id ?? item?.userId,
      game_card_id: item?.id,
      game_name: item?.game_name ?? item?.gameName,
      nickname: item?.nickname,
      avatar: item?.avatar ?? item?.home_image,
      intro: item?.intro,
      type_name: item?.type_name,
      level_name: item?.level_name,
      rating: item?.rating,
      rank_tag: item?.rank_tag,
      gender: item?.gender,
      age: item?.age,
      price: item?.price,
      price_unit: item?.price_unit
    },
    'now'
  )
}

const scrollRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRef, `home-companion-detail-${userId}-${targetGameId}`)

onMounted(() => {
  getDetail()
})
</script>

<style lang="scss" scoped>
.pw-companion-cover-carousel {
  :deep(.el-carousel__container) {
    height: 263px;
  }

  :deep(.el-carousel__indicators--horizontal) {
    bottom: 8px;
  }
}

.pw-companion-cover-image :deep(.el-image__inner) {
  width: 100%;
  height: 263px;
  object-fit: cover;
}
</style>
