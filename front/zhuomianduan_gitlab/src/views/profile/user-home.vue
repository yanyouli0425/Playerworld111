<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col overflow-hidden">
      <div v-if="isNotFound"
        class="flex-1 rounded-[20px] bg-white border border-[#ECF4FF] flex items-center justify-center">
        <div class="text-[14px] text-[#969799]">{{ notFoundText }}</div>
      </div>

      <template v-else>
        <div class="rounded-[22px] overflow-hidden border border-solid border-[#ECF4FF] px-8 py-8 relative shrink-0">
          <img v-if="userBackgroundSrc" class="absolute inset-0 w-full h-full object-cover" :src="userBackgroundSrc"
            alt="" loading="lazy" decoding="async" @error="onBackgroundError" />
          <div v-if="userBackgroundSrc" class="absolute inset-0 bg-black/15" />

          <div class="relative z-10">
            <div class="flex items-center justify-between gap-6">
              <div class="flex items-center gap-6 min-w-0">
                <div class="size-[148px] rounded-full overflow-hidden bg-white/60 shrink-0 border-2 border-white">
                  <img class="w-full h-full object-cover" :src="avatarSrc" alt="" loading="lazy" decoding="async" />
                </div>
                <div class="min-w-0">
                  <div class="flex items-center gap-2 flex-wrap">
                    <div class="text-[22px] font-semibold text-white truncate">{{ nickname || '昵称' }}</div>
                    <CustomVipLevelBadge v-if="userVipBadgeVisible" :vip-id="userVipBadgeProps.vipId"
                      :level-name="userVipBadgeProps.levelName" :level-id="userVipBadgeProps.levelId" />
                  </div>
                  <div class="mt-3 text-white text-[16px] flex items-center gap-1">
                    ID：
                    <span class="cursor-pointer" @click="copyText(profile.invite_code)">
                      {{ profile.invite_code || '---' }}
                    </span>
                    <el-icon class="cursor-pointer text-[14px]" @click="copyText(profile.invite_code)">
                      <CopyDocument />
                    </el-icon>
                  </div>
                  <div class="mt-3 flex items-center gap-4 text-[14px] text-white/90">
                    <span class="cursor-pointer hover:text-white" @click="onToFollowList(0)">我的关注 <span
                        class="font-semibold text-white">{{ profile.following_count || 0 }}</span></span>
                    <span class="text-white/50">|</span>
                    <span class="cursor-pointer hover:text-white" @click="onToFollowList(1)">我的粉丝 <span
                        class="font-semibold text-white">{{ profile.follower_count || 0 }}</span></span>
                  </div>
                </div>
              </div>

              <div class="flex items-center gap-3 shrink-0 pt-2">
                <div
                  class="h-9 px-4 rounded-[10px] bg-white text-[#59A3FF] flex items-center justify-center cursor-pointer select-none"
                  role="button" tabindex="0" @click="onEditProfile">
                  编辑资料
                </div>
                <div v-if="clubId"
                  class="h-9 px-4 rounded-[10px] bg-[#59A3FF] text-white flex items-center justify-center cursor-pointer select-none"
                  role="button" tabindex="0" @click="onToClub">
                  我的俱乐部
                </div>
                <div v-if="profile.is_accompany"
                  class="h-9 px-4 rounded-[10px] bg-[#FF944A] text-white flex items-center justify-center cursor-pointer select-none"
                  role="button" tabindex="0" @click="onToCompanionHome">
                  陪玩主页
                </div>
              </div>
            </div>
          </div>
        </div>

        <div
          class="rounded-[20px] bg-white flex-1 min-h-0 border border-[#ECF4FF] p-5 overflow-hidden mt-4 flex flex-col">
          <div class="flex items-center gap-6 mb-4 border-b border-[#ECF4FF] pb-3 shrink-0">
            <div v-for="tab in tabs" :key="tab.key"
              class="text-[15px] cursor-pointer select-none pb-2 border-b-2 transition"
              :class="currentTab === tab.key ? 'text-[#333] font-semibold border-[#59A3FF]' : 'text-[#969799] border-transparent'"
              @click="changeTab(tab.key)">
              {{ tab.label }}
            </div>
          </div>

          <div ref="scrollRef" class="flex-1 min-h-0 overflow-y-auto pr-1" v-infinite-scroll="loadMore"
            :infinite-scroll-disabled="loading || noMore" :infinite-scroll-distance="100">
            <div
              class="columns-1 md:columns-3 xl:columns-4 2xl:columns-5 3xl:columns-6 4xl:columns-7 5xl:columns-8 gap-4 pb-2">
              <div v-for="item in postList" :key="item.id" class="mb-4 break-inside-avoid">
                <div
                  class="rounded-[16px] bg-white border border-[#D8D8D8] overflow-hidden shadow-[0_6px_18px_rgba(16,24,40,0.08)] cursor-pointer"
                  @click="navToPostDetail(item)">
                  <div class="relative">
                    <img class="w-full block object-cover min-h-[160px]" :src="item.cover" alt="" loading="lazy"
                      decoding="async" />
                  </div>
                  <div class="p-4">
                    <div
                      class="text-[14px] text-[#333] leading-5 overflow-hidden [display:-webkit-box] [-webkit-line-clamp:2] [-webkit-box-orient:vertical]">
                      {{ item.title }}
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-3">
                      <div class="min-w-0 flex items-center gap-2">
                        <img class="size-6 rounded-full" :src="item.user_avatar" alt="" loading="lazy"
                          decoding="async" />
                        <div class="text-[12px] text-[#333] truncate">{{ item.user_nickname }}</div>
                      </div>
                      <div class="flex items-center gap-1 cursor-pointer select-none" @click.stop="toggleLike(item)"
                        role="button" tabindex="0">
                        <img class="size-4" :src="item.is_liked ? likesActiveIcon : likesIcon" alt="" />
                        <div class="text-[12px] text-[#969799]">{{ item.like_count }}</div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="py-4 flex justify-center items-center w-full">
              <el-icon v-if="loading" class="is-loading text-[#999] text-xl">
                <Loading />
              </el-icon>
              <div v-else-if="noMore && postList.length > 0" class="text-[13px] text-[#999]">没有更多了</div>
              <div v-else-if="noMore && postList.length === 0" class="text-[13px] text-[#999] py-10">
                {{ emptyText }}
              </div>
            </div>
          </div>
        </div>
      </template>
    </div>

    <FollowListDialog v-model:visible="followDialogVisible" :user-id="userId" :initial-tab="followDialogTab" />
  </div>
</template>

<script setup lang="ts">
defineOptions({
  name: 'ProfileUserHome'
})

import { computed, ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessageBox } from 'element-plus'
import { Loading, CopyDocument } from '@element-plus/icons-vue'

import avatarFallback from '@/assets/common/avatar.png'
import likesIcon from '@/assets/common/likes.png'
import likesActiveIcon from '@/assets/common/likes_active.png'

import { get_user_profile } from '@/api/user'
import { get_user_posts, get_my_liked_post_list, get_my_collected_post_list, post_like } from '@/api/post'
import { normalizeImg as _normalizeImg, imageBase } from '@/utils/normalizeImg'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'
import { copyText, checkLogin } from '@/utils/common'
import { useUserStore } from '@/stores/user'
import FollowListDialog from '@/views/profile/components/FollowListDialog.vue'
import CustomVipLevelBadge from '@/components/custom-vip-level-badge/custom-vip-level-badge.vue'
import { pickVipBadgeProps } from '@/utils/vipLevelBadge'

const router = useRouter()
const userStore = useUserStore()

const normalizeImg = (url?: string) => _normalizeImg(url, avatarFallback)
const defaultBackground = ref('')

const isNotFound = ref(false)
const notFoundText = ref('用户不存在或已注销')
const profile = ref<Record<string, any>>({})

const userId = computed(() => String(userStore.userinfo?.id || profile.value?.user_id || profile.value?.id || ''))
const nickname = computed(() => String(profile.value?.nickname || userStore.userinfo?.nickname || ''))
const isMe = computed(
  () => !profile.value?.user_id || String(profile.value.user_id) === String(userStore.userinfo?.id)
)

const userVipBadgeProps = computed(() => {
  if (isMe.value) {
    const fromUserVip = pickVipBadgeProps(userStore.vipinfo || {}, 'userVip')
    if (fromUserVip.levelName) return fromUserVip
    return pickVipBadgeProps(profile.value || {}, 'profile')
  }
  return pickVipBadgeProps(profile.value || {}, 'profile')
})

const userVipBadgeVisible = computed(() => {
  const { levelName, vipId, levelId } = userVipBadgeProps.value
  return !!levelName && (!!vipId || !!levelId)
})
const avatarSrc = computed(() => normalizeImg(profile.value?.avatar || userStore.userinfo?.avatar))
const clubId = computed(() => {
  const id = profile.value?.club_id || profile.value?.merchant_id || profile.value?.club?.id
  return id ? String(id) : ''
})

const tabs = [
  { key: 'dynamic', label: '动态' },
  { key: 'liked', label: '赞过' },
  { key: 'collect', label: '收藏' }
] as const

type TabKey = (typeof tabs)[number]['key']
const currentTab = ref<TabKey>('dynamic')

const emptyText = computed(() => {
  if (currentTab.value === 'liked') return '暂无赞过的动态'
  if (currentTab.value === 'collect') return '暂无收藏的动态'
  return '暂无动态'
})

const backgroundFailed = ref(false)
onMounted(() => {
  if (imageBase) defaultBackground.value = `${imageBase}/app-static/common/bg_user_home.png`
})

const userBackgroundSrc = computed(() => {
  if (backgroundFailed.value) return defaultBackground.value
  const bg = profile.value?.background_image || profile.value?.home_background || ''
  if (bg) return normalizeImg(String(bg))
  return defaultBackground.value
})

const onBackgroundError = () => {
  backgroundFailed.value = true
}

const getProfile = async () => {
  if (!checkLogin()) return
  const uid = userStore.userinfo?.id
  if (!uid) {
    isNotFound.value = true
    notFoundText.value = '请先登录'
    return
  }
  try {
    const data: any = await get_user_profile({ user_id: String(uid) })
    if (!data || (!data.user_id && !data.id)) {
      isNotFound.value = true
      notFoundText.value = '用户不存在或已注销'
      profile.value = {}
      return
    }
    isNotFound.value = false
    profile.value = data
  } catch {
    isNotFound.value = true
    notFoundText.value = '用户不存在或已注销'
  }
}

interface PostItem {
  id: string | number
  title: string
  cover: string
  user_avatar: string
  user_nickname: string
  is_liked: boolean
  like_count: number
  [key: string]: any
}

const postList = ref<PostItem[]>([])
const loading = ref(false)
const noMore = ref(false)
const page = ref(1)
const pageSize = 12

const mapPost = (raw: any): PostItem => {
  let cover = avatarFallback
  if (raw.images?.length) cover = normalizeImg(raw.images[0])
  else if (raw.image) cover = normalizeImg(raw.image)

  return {
    ...raw,
    id: raw.id,
    title: raw.title || '',
    cover,
    user_avatar: normalizeImg(raw.user_avatar || raw.avatar || profile.value?.avatar),
    user_nickname: raw.user_nickname || raw.nickname || nickname.value || '我',
    is_liked: !!raw.is_liked,
    like_count: Number(raw.like_count || raw.likes || 0)
  }
}

const fetchList = async (pageNo: number, append: boolean) => {
  if (loading.value || !userId.value) return
  loading.value = true
  try {
    const params: Record<string, unknown> = {
      page: pageNo,
      limit: pageSize,
      user_id: userId.value
    }
    let res: any
    if (currentTab.value === 'dynamic') {
      res = await get_user_posts(params)
    } else if (currentTab.value === 'liked') {
      res = await get_my_liked_post_list({ page: pageNo, limit: pageSize })
    } else {
      res = await get_my_collected_post_list({ page: pageNo, limit: pageSize })
    }

    const rows: any[] = res?.list || []
    const mapped = rows.map(mapPost)
    if (append) postList.value = postList.value.concat(mapped)
    else postList.value = mapped
    page.value = pageNo
    noMore.value = mapped.length < pageSize
  } catch {
    noMore.value = true
  } finally {
    loading.value = false
  }
}

const changeTab = async (key: TabKey) => {
  if (currentTab.value === key) return
  currentTab.value = key
  noMore.value = false
  page.value = 1
  await fetchList(1, false)
}

const loadMore = async () => {
  if (loading.value || noMore.value) return
  await fetchList(page.value + 1, true)
}

const toggleLike = async (item: PostItem) => {
  if (!checkLogin() || !item.id) return
  if (item.is_liked) {
    try {
      await ElMessageBox.confirm('确认取消点赞吗？', '提示', { type: 'warning' })
    } catch {
      return
    }
  }
  try {
    await post_like({ post_id: item.id })
    item.is_liked = !item.is_liked
    if (item.is_liked) item.like_count += 1
    else item.like_count = Math.max(0, item.like_count - 1)
    if (currentTab.value === 'liked' && !item.is_liked) {
      postList.value = postList.value.filter(p => p.id !== item.id)
    }
  } catch { /* ignore */ }
}

const navToPostDetail = (item: PostItem) => {
  if (!item.id) return
  router.push({ name: 'dynamic-detail', params: { id: String(item.id) } }).catch(() => { })
}

const onEditProfile = () => {
  if (!checkLogin()) return
  router.push({ name: 'profile-account' }).catch(() => { })
}

const followDialogVisible = ref(false)
const followDialogTab = ref<0 | 1>(0)

const onToFollowList = (type: 0 | 1) => {
  if (!userId.value) return
  followDialogTab.value = type
  followDialogVisible.value = true
}

const onToClub = () => {
  if (!clubId.value) return
  router.push({ name: 'home-club-detail', params: { id: clubId.value } }).catch(() => { })
}

const onToCompanionHome = () => {
  if (!userId.value) return
  router.push({ name: 'home-companion-detail', params: { id: userId.value } }).catch(() => { })
}

const scrollRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRef, 'profile-user-home-scroll')

onMounted(async () => {
  await getProfile()
  if (!isNotFound.value) await fetchList(1, false)
})
</script>
