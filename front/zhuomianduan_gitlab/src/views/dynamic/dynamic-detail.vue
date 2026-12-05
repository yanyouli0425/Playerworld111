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
          <div
            class="grid gap-4 grid-cols-[1fr_440px] lg:grid-cols-[1fr_340px] 2xl:grid-cols-[1fr_440px] 3xl:grid-cols-[1fr_540px] 4xl:grid-cols-[1fr_640px] 5xl:grid-cols-[1fr_740px] h-full items-start">
            <div
              class="flex flex-col min-w-0 w-full h-full bg-white rounded-[20px] overflow-hidden border border-[#ECF4FF]">
              <video
                v-if="detail.media_type === 'video' && detail.video"
                class="w-full h-full object-contain bg-black"
                :src="normalizeImg(detail.video)"
                :poster="normalizeImg(detail.video_cover)"
                controls
                preload="metadata" />
              <el-carousel v-else-if="detail.images && detail.images.length" height="100%" class="w-full h-full"
                :interval="0">
                <el-carousel-item v-for="(img, idx) in detail.images" :key="idx"
                  class="w-full h-full flex-center bg-black/5" style="display: flex">
                  <img class="max-w-full max-h-full object-contain" :src="normalizeImg(img.url)" alt="" loading="lazy"
                    decoding="async" />
                </el-carousel-item>
              </el-carousel>
            </div>

            <div class="flex flex-col gap-4 min-w-0 h-full rounded-[20px] bg-white border border-[#ECF4FF]">
              <div class="p-5 flex items-center justify-between gap-4 shrink-0">
                <div class="flex items-center gap-3 min-w-0 cursor-pointer" @click="navToUserHome(detail.user_id)">
                  <div class="w-12 h-12 rounded-full overflow-hidden bg-[#EFF6FF] shrink-0">
                    <img class="w-full h-full object-cover" :src="normalizeImg(detail.user?.avatar)" alt=""
                      loading="lazy" decoding="async" />
                  </div>
                  <div class="text-[16px] font-semibold text-[#333] truncate">{{ detail.user?.nickname }}</div>
                </div>
                <div class="flex items-center gap-3">
                  <div v-if="!isMe"
                    class="h-8 px-4 rounded-[10px] text-[12px] flex items-center justify-center cursor-pointer select-none shrink-0 transition-colors"
                    :class="isFollowed ? 'bg-[#F7F8FA] text-[#969799]' : 'bg-[#59A3FF] text-white'" role="button"
                    tabindex="0" @click="toggleFollow">
                    {{ isFollowed ? '已关注' : '关注Ta' }}
                  </div>
                  <div v-else
                    class="h-8 px-4 rounded-[10px] text-[12px] flex items-center justify-center cursor-pointer select-none shrink-0 bg-[#F7F8FA] text-[#333] transition-colors hover:bg-[#EFF6FF]"
                    role="button" tabindex="0" @click="handleDelete">
                    删除动态
                  </div>
                </div>
              </div>

              <div class="flex-1 overflow-auto pr-2 px-4" ref="scrollRightRef">
                <div class="text-[16px] font-bold text-[#333] mb-3 leading-6">{{ detail.title }}</div>
                <div class="text-[14px] text-[#333] leading-6 mb-4 whitespace-pre-wrap">{{ detail.content }}</div>

                <div class="flex flex-wrap gap-2 mb-4" v-if="detail.tags && detail.tags.length">
                  <div v-for="(tag, idx) in detail.tags" :key="idx"
                    class="px-3 py-1 rounded-full bg-[#EFF6FF] text-[#59A3FF] text-[12px] cursor-pointer"
                    @click="goTagPosts(tag)">
                    #{{ tag.name }}
                  </div>
                </div>

                <div class="text-[12px] text-[#969799] mb-5 pb-5 border-b border-[#ECF4FF]">
                  发布于 {{ detail.time }}
                </div>

                <div class="flex items-center justify-between mb-4">
                  <div class="text-[14px] font-semibold text-[#333]">全部评论（{{ commentTotal }}）</div>
                </div>

                <div class="flex flex-col gap-5">
                  <div v-for="(item, index) in commentList" :key="item.id || index" class="flex gap-3">
                    <div class="w-10 h-10 rounded-full overflow-hidden bg-[#EFF6FF] shrink-0 cursor-pointer"
                      @click="navToUserHome(item.user_id)">
                      <img class="w-full h-full object-cover" :src="normalizeImg(item.user_avatar)" alt=""
                        loading="lazy" decoding="async" />
                    </div>
                    <div class="flex-1 min-w-0">
                      <div class="flex items-center gap-2 mb-1">
                        <div class="text-[14px] font-semibold text-[#333] truncate cursor-pointer"
                          @click="navToUserHome(item.user_id)">
                          {{ item.user_nickname }}
                        </div>
                        <div v-if="item.user_id === detail.user_id"
                          class="px-1.5 rounded bg-[#EFF6FF] text-[#59A3FF] text-[10px]">
                          作者
                        </div>
                      </div>
                      <div class="text-[13px] text-[#333] leading-5 mb-1">{{ item.content }}</div>
                      <div class="flex items-center gap-3">
                        <div class="text-[12px] text-[#969799]">{{ timeFormat(item.create_time) }}</div>
                        <div class="text-[12px] text-[#969799] cursor-pointer" @click="showReplyInput(item)">回复</div>
                      </div>

                      <div v-if="item.replies && item.replies.length > 0" class="mt-3 flex flex-col gap-3">
                        <div v-for="(reply, rIdx) in item.replies" :key="reply.id || rIdx" class="flex gap-3">
                          <div class="w-8 h-8 rounded-full overflow-hidden bg-[#EFF6FF] shrink-0 cursor-pointer"
                            @click="navToUserHome(reply.user_id)">
                            <img class="w-full h-full object-cover" :src="normalizeImg(reply.user_avatar)" alt=""
                              loading="lazy" decoding="async" />
                          </div>
                          <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                              <div class="text-[13px] font-semibold text-[#333] truncate cursor-pointer"
                                @click="navToUserHome(reply.user_id)">
                                {{ reply.user_nickname }}
                              </div>
                              <div v-if="reply.user_id === detail.user_id"
                                class="px-1.5 rounded bg-[#EFF6FF] text-[#59A3FF] text-[10px]">
                                作者
                              </div>
                            </div>
                            <div class="text-[13px] text-[#333] leading-5 mb-1">
                              <span v-if="reply.replyTo" class="text-[#969799] mr-1">回复 {{ reply.replyTo }}:</span>
                              {{ reply.content }}
                            </div>
                            <!-- <div class="flex items-center gap-3">
                              <div class="text-[12px] text-[#969799]">{{ timeFormat(reply.create_time) }}</div>
                              <div class="text-[12px] text-[#969799] cursor-pointer" @click="showReplyInput(item)">
                                回复
                              </div>
                            </div> -->
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div v-if="!commentList.length" class="text-[12px] text-[#969799] text-center py-6">暂无评论</div>
                </div>
              </div>

              <div class="p-4 border-t border-[#ECF4FF] shrink-0 flex items-center gap-3">
                <div class="flex-1 relative">
                  <el-input v-model="commentInput"
                    :placeholder="currentReplyComment ? `回复 ${currentReplyComment.user_nickname}:` : '说点什么...'"
                    class="el-input-height-48 el-input-radius-20 reply-input" @keyup.enter="submitComment"
                    ref="commentInputRef">
                    <template #suffix>
                      <el-button type="primary" class="!h-10 !rounded-full !px-6" @click="submitComment">
                        发送
                      </el-button>
                    </template>
                  </el-input>
                </div>
                <div class="flex items-center gap-3 ml-2 shrink-0">
                  <div class="flex items-center gap-1 cursor-pointer select-none" @click="toggleLike">
                    <img :src="isLiked ? likesActiveIcon : likesIcon" class="w-6 h-6" alt="" />
                    <span class="text-[13px] text-[#333]">{{ likeCount || 0 }}</span>
                  </div>
                  <div class="flex items-center gap-1 cursor-pointer select-none" @click="toggleCollect">
                    <img :src="isCollected ? collectActiveIcon : collectIcon" class="w-6 h-6" alt="" />
                    <span class="text-[13px] text-[#333]">{{ collectCount || 0 }}</span>
                  </div>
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
  name: 'DynamicDetail'
})

import { computed, ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import avatarFallback from '@/assets/common/avatar.png'
import likesIcon from '@/assets/common/likes.png'
import likesActiveIcon from '@/assets/common/likes_active.png'
import collectIcon from '@/assets/common/collection.png' // need to check if exists, fallback to star
import collectActiveIcon from '@/assets/common/collection_active.png'
import CustomBreadcrumb from '@/components/common/CustomBreadcrumb.vue'
import {
  get_post_detail,
  post_like,
  post_collect,
  post_comment,
  get_comment_list,
  follow_user,
  delete_my_post
} from '@/api/post'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'
import { checkLogin } from '@/utils/common'
import { useUserStore } from '@/stores/user'
import { usePostStore } from '@/stores/post'

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()
const postStore = usePostStore()

const postId = String(route.params.id || '')
const isNotFound = ref(false)
const notFoundText = ref('帖子不存在或已删除')
const detail = ref<any>({})

const commentList = ref<any[]>([])
const commentTotal = ref(0)
const commentInput = ref('')
const currentReplyComment = ref<any>(null)
const commentInputRef = ref<any>(null)

const isFollowed = ref(false)
const isLiked = ref(false)
const likeCount = ref(0)
const isCollected = ref(false)
const collectCount = ref(0)

const scrollRightRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRightRef, `dynamic-detail-right-${postId}`)

const normalizeImg = (url?: string) => _normalizeImg(url, avatarFallback)
const timeFormat = (time: number) => {
  if (!time) return ''
  const date = new Date(time * 1000)
  const now = new Date()
  if (
    date.getFullYear() === now.getFullYear() &&
    date.getMonth() === now.getMonth() &&
    date.getDate() === now.getDate()
  ) {
    return new Date(time * 1000).format('HH:mm')
  }
  return new Date(time * 1000).format('yyyy-MM-dd HH:mm')
}

const isMe = computed(() => {
  return detail.value.user_id && String(detail.value.user_id) === String(userStore.userinfo?.id)
})

/** 动态 > 动态详情；点击「动态」始终进入推荐列表（router.push），不使用 history.back */
const breadcrumbItems = computed(() => [
  { label: '动态', path: '/dynamic/recommend' },
  { label: '动态详情', path: '' }
])

const getDetail = async () => {
  if (!postId) {
    isNotFound.value = true
    notFoundText.value = '参数错误'
    return
  }
  try {
    const data: any = await get_post_detail({ id: postId })
    if (!data.id) {
      isNotFound.value = true
      notFoundText.value = '帖子不存在或已删除'
      return
    }

    const images = (data.images || []).map((item: string) => ({ url: item }))
    detail.value = {
      ...data,
      images,
      time: new Date(data.create_time * 1000).format('yyyy-MM-dd HH:mm')
    }

    isNotFound.value = false
    likeCount.value = data.like_count || 0
    collectCount.value = data.collect_count || 0
    isLiked.value = !!data.is_liked
    isCollected.value = !!data.is_collected
    isFollowed.value = !!data.user?.is_followed

    postStore.updatePostStatus(postId, {
      like_count: likeCount.value,
      collect_count: collectCount.value,
      comment_count: commentTotal.value,
      is_liked: isLiked.value,
      is_collected: isCollected.value
    })
  } catch (e) {
    isNotFound.value = true
  }
}

const getComments = async () => {
  if (!postId || isNotFound.value) return
  try {
    const data: any = await get_comment_list({
      post_id: postId,
      page: 1,
      limit: 100 // load all for simplicity, or handle pagination later
    })
    commentTotal.value = data.total !== undefined ? data.total : 0
    commentList.value = Array.isArray(data) ? data : data.list || []
  } catch (e) { }
}

const toggleFollow = async () => {
  if (!checkLogin()) return
  if (!detail.value.user?.user_id) return
  if (isFollowed.value) {
    try {
      await ElMessageBox.confirm('确定不再关注Ta了吗？', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      })
    } catch {
      return
    }

    try {
      await follow_user({ followed_user_id: detail.value.user.user_id })
      isFollowed.value = false
      ElMessage.success('已取消关注')
    } catch { }
    return
  }
  try {
    await follow_user({ followed_user_id: detail.value.user.user_id })
    isFollowed.value = true
    ElMessage.success('关注成功')
  } catch { }
}

const toggleLike = async () => {
  if (!checkLogin()) return
  if (!postId) return
  if (isLiked.value) {
    try {
      await ElMessageBox.confirm('确认取消点赞吗？', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      })
    } catch {
      return
    }
  }

  try {
    await post_like({ post_id: postId })
    isLiked.value = !isLiked.value
    if (isLiked.value) likeCount.value += 1
    else likeCount.value = Math.max(0, likeCount.value - 1)

    postStore.updatePostStatus(postId, {
      is_liked: isLiked.value,
      like_count: likeCount.value
    })
  } catch { }
}

const toggleCollect = async () => {
  if (!checkLogin()) return
  if (!postId) return
  if (isCollected.value) {
    try {
      await ElMessageBox.confirm('确认取消收藏吗？', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      })
    } catch {
      return
    }
  }

  try {
    await post_collect({ post_id: postId })
    isCollected.value = !isCollected.value
    if (isCollected.value) collectCount.value += 1
    else collectCount.value = Math.max(0, collectCount.value - 1)

    postStore.updatePostStatus(postId, {
      is_collected: isCollected.value,
      collect_count: collectCount.value
    })
  } catch { }
}

const showReplyInput = (comment: any) => {
  if (!checkLogin()) return
  currentReplyComment.value = comment
  commentInput.value = ''
  setTimeout(() => {
    commentInputRef.value?.focus()
  }, 100)
}

const submitComment = async () => {
  if (!checkLogin()) return
  if (!commentInput.value.trim()) {
    ElMessage.warning('请输入评论内容')
    return
  }

  const pid = currentReplyComment.value ? currentReplyComment.value.id : 0

  try {
    await post_comment({
      post_id: postId,
      content: commentInput.value,
      pid
    })
    ElMessage.success('评论已提交，需管理员审核')
    commentInput.value = ''
    currentReplyComment.value = null
  } catch { }
}

const handleDelete = async () => {
  if (!postId) return
  try {
    await ElMessageBox.confirm('确认删除该动态吗？', '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    })
  } catch {
    return
  }

  try {
    await delete_my_post({ post_id: postId })
    ElMessage.success('删除成功')
    postStore.markPostAsDeleted(postId)
    router.push('/dynamic/recommend')
  } catch { }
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
            position: 'position' in b ? b.position : undefined
          }))
        )
      )
    }
  })
}

const goTagPosts = (tag: any) => {
  // maybe navigate to tag search
}

onMounted(async () => {
  await getDetail()
  if (!isNotFound.value) {
    getComments()
  }
})
</script>

<style scoped>
:deep(.el-carousel__indicators) {
  margin-bottom: 10px;
}

:deep(.reply-input) {
  height: 48px;

  .el-input__wrapper {
    padding-right: 0;
    background-color: #f5f5f5 !important;
    border-radius: 10px !important;
  }

  .el-button {
    height: 48px !important;
    border-radius: 10px !important;
  }
}
</style>
