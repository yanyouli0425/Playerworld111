<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 overflow-hidden">
      <div class="flex items-center justify-between gap-4 shrink-0">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div v-if="isNotFound"
        class="flex-1 rounded-[20px] bg-white border border-[#ECF4FF] flex items-center justify-center">
        <div class="text-[14px] text-[#969799]">{{ notFoundText }}</div>
      </div>

      <template v-else>
        <div class="rounded-[22px] overflow-hidden border border-solid border-[#ECF4FF] px-8 py-8 relative shrink-0">
          <img v-if="userBackgroundSrc" class="absolute inset-0 w-full h-full object-cover" :src="userBackgroundSrc"
            alt="" loading="lazy" decoding="async" @error="onBackgroundError" />
          <div v-if="userBackgroundSrc" class="absolute inset-0 bg-black/15" />

          <div class="relative z-10 flex items-center justify-between gap-6">
            <div class="flex items-center gap-6 min-w-0">
              <div class="size-[148px] rounded-full overflow-hidden bg-white/60 shrink-0 border-2 border-white">
                <img class="w-full h-full object-cover" :src="avatarSrc" alt="" loading="lazy" decoding="async" />
              </div>

              <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                  <div class="text-[22px] font-semibold text-white truncate">{{ nickname || '用户' }}</div>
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
                  <span>Ta的关注 <span class="font-semibold text-white">{{ profile.following_count || 0 }}</span></span>
                  <span class="text-white/50">|</span>
                  <span>Ta的粉丝 <span class="font-semibold text-white">{{ profile.follower_count || 0 }}</span></span>
                </div>
              </div>
            </div>

            <div class="flex items-center gap-3 shrink-0">
              <div class="h-9 px-2 xl:px-6 rounded-[10px] flex items-center justify-center cursor-pointer select-none"
                :class="profile.is_followed ? 'bg-transparent text-white border border-white' : 'bg-white text-[#59A3FF]'"
                role="button" tabindex="0" @click="onFollow">
                {{ profile.is_followed ? '已关注' : '关注Ta' }}
              </div>
              <div v-if="showPrivateChat"
                class="h-9 px-2 xl:px-6 rounded-[10px] bg-white border border-[#59A3FF] text-[#59A3FF] flex items-center justify-center cursor-pointer select-none hover:bg-[#EFF6FF]"
                role="button" tabindex="0" @click="onPrivateChat">
                聊一聊
              </div>
              <div v-if="profile.is_accompany"
                class="h-9 px-2 xl:px-6 rounded-[10px] bg-[#59A3FF] text-white flex items-center justify-center cursor-pointer select-none hover:opacity-90"
                role="button" tabindex="0" @click="onToCompanionHome">
                Ta的陪玩主页
              </div>
            </div>
          </div>
        </div>

        <div class="rounded-[20px] bg-white border border-[#ECF4FF] p-5 overflow-hidden flex-1 min-h-0 flex flex-col">
          <div class="flex items-center gap-2 mb-4 shrink-0">
            <img class="w-5 h-5" src="@/assets/dynamic/dynamic.png" alt="" />
            <div class="text-[16px] font-semibold text-[#333]">Ta的动态</div>
          </div>

          <div ref="scrollRef" class="flex-1 min-h-0 overflow-y-auto pr-1" v-infinite-scroll="loadMore"
            :infinite-scroll-disabled="loading || noMore" :infinite-scroll-distance="100">
            <div class="columns-1 md:columns-2 xl:columns-3 2xl:columns-4 gap-4 pb-2">
              <div v-for="item in postList" :key="item.id" class="mb-4 break-inside-avoid">
                <div
                  class="rounded-[16px] bg-white border border-[#D8D8D8] overflow-hidden shadow-[0_6px_18px_rgba(16,24,40,0.08)] cursor-pointer"
                  @click="navToPostDetail(item)">
                  <div class="relative">
                    <img class="w-full block object-cover" :src="item.cover" alt="" loading="lazy" decoding="async" />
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
              <div v-else-if="noMore && postList.length > 0" class="text-[13px] text-[#999]">没有更多动态了</div>
              <div v-else-if="noMore && postList.length === 0" class="text-[13px] text-[#999] py-10">暂无动态</div>
            </div>
          </div>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({
  name: 'HomeUserDetail'
})

import { computed, ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Loading, CopyDocument } from '@element-plus/icons-vue'

import avatarFallback from '@/assets/common/avatar.png'
import likesIcon from '@/assets/common/likes.png'
import likesActiveIcon from '@/assets/common/likes_active.png'

import { get_user_profile } from '@/api/user'
import { follow_user, post_like, get_user_posts } from '@/api/post'
import { normalizeImg as _normalizeImg, imageBase } from '@/utils/normalizeImg'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'
import { copyText, checkLogin } from '@/utils/common'
import { openPrivateChat } from '@/utils/openImChat'
import { useUserStore } from '@/stores/user'
import CustomVipLevelBadge from '@/components/custom-vip-level-badge/custom-vip-level-badge.vue'
import { pickVipBadgeProps } from '@/utils/vipLevelBadge'

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()

const userId = String(route.params.id || '')

const normalizeImg = (url?: string) => _normalizeImg(url, avatarFallback)
const defaultBackground = ref('')

const isNotFound = ref(false)
const notFoundText = ref('用户不存在或已注销')

const profile = ref<Record<string, any>>({})
const nickname = computed(() => String(profile.value?.nickname || ''))
const userVipBadgeProps = computed(() => pickVipBadgeProps(profile.value || {}, 'profile'))
const userVipBadgeVisible = computed(() => {
  const { levelName, vipId, levelId } = userVipBadgeProps.value
  return !!levelName && (!!vipId || !!levelId)
})
const showPrivateChat = computed(() => {
  const myId = userStore.userinfo?.id
  if (!myId || !userId) return true
  return String(myId) !== String(userId)
})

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
  const currentLabel = '个人主页'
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

const avatarSrc = computed(() => normalizeImg(profile.value?.avatar))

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

const getDetail = async () => {
  if (!userId) {
    isNotFound.value = true
    notFoundText.value = '参数错误'
    return
  }
  try {
    const data: any = await get_user_profile({ user_id: userId })
    if (!data || (!data.user_id && !data.id)) {
      profile.value = {}
      isNotFound.value = true
      notFoundText.value = '用户不存在或已注销'
      return
    }
    isNotFound.value = false
    profile.value = data
  } catch {
    profile.value = {}
    isNotFound.value = true
    notFoundText.value = '用户不存在或已注销'
  }
}

const onFollow = () => {
  if (!checkLogin()) return
  if (profile.value?.is_followed) {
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
    const targetId = profile.value?.user_id || profile.value?.id || userId
    if (!targetId) return
    await follow_user({ followed_user_id: targetId })
    ElMessage.success('操作成功')
    profile.value.is_followed = !profile.value.is_followed
  } catch { /* request 拦截器已提示错误 */ }
}

const onToCompanionHome = () => {
  if (!userId) return
  router.push({ name: 'home-companion-detail', params: { id: userId } }).catch(() => { })
}

const onPrivateChat = () => {
  if (!checkLogin()) return
  const uid = profile.value?.user_id || profile.value?.id || userId
  if (!uid) return
  openPrivateChat(router, String(uid), {
    title: nickname.value || '用户',
    avatar: avatarSrc.value
  })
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
const pageSize = 10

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
    user_nickname: raw.user_nickname || raw.nickname || nickname.value || 'Ta',
    is_liked: !!raw.is_liked,
    like_count: Number(raw.like_count || raw.likes || 0)
  }
}

const fetchList = async (pageNo: number, append: boolean) => {
  if (loading.value || !userId) return
  loading.value = true
  try {
    const params = {
      page: pageNo,
      limit: pageSize,
      user_id: userId
    }

    const res: any = await get_user_posts(params)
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

const loadMore = async () => {
  if (loading.value || noMore.value) return
  await fetchList(page.value + 1, true)
}

const toggleLike = async (item: PostItem) => {
  if (!checkLogin() || !item.id) return
  try {
    await post_like({ post_id: item.id })
    item.is_liked = !item.is_liked
    if (item.is_liked) item.like_count += 1
    else item.like_count = Math.max(0, item.like_count - 1)
  } catch { /* ignore */ }
}

const navToPostDetail = (item: PostItem) => {
  if (!item.id) return
  router.push({ name: 'dynamic-detail', params: { id: String(item.id) } }).catch(() => { })
}

const scrollRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRef, `home-user-detail-${userId}`)

onMounted(() => {
  getDetail()
  fetchList(1, false)
})
</script>

<style lang="scss" scoped></style>
