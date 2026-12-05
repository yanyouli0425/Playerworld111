<template>
  <el-dialog :model-value="visible" width="520px" align-center destroy-on-close class="pw-follow-list-dialog"
    :show-close="false" @update:model-value="emit('update:visible', $event)">
    <div class="relative px-6 pb-6 pt-2">
      <button type="button"
        class="absolute right-4 top-2 z-10 flex size-8 cursor-pointer items-center justify-center border-0 bg-transparent p-0"
        aria-label="关闭" @click="onClose">
        <img :src="dialogCloseIcon" class="size-6 object-contain" alt="" />
      </button>

      <el-tabs v-model="activeTab" class="pw-follow-tabs" @tab-change="onTabChange">
        <el-tab-pane label="关注" name="0" />
        <el-tab-pane label="粉丝" name="1" />
      </el-tabs>

      <div ref="scrollRef" class="max-h-[600px] min-h-[280px] overflow-y-auto" v-infinite-scroll="loadMore"
        :infinite-scroll-disabled="loading || noMore" :infinite-scroll-distance="80">
        <div v-for="item in list" :key="itemKey(item)"
          class="flex items-center justify-between gap-3 border-b border-[#F0F0F0] py-3 last:border-b-0">
          <div class="flex min-w-0 flex-1 cursor-pointer items-center gap-3" @click="onUserClick(item)">
            <img class="size-12 shrink-0 rounded-full object-cover bg-[#EFF6FF]" :src="itemAvatar(item)" alt="" />
            <div class="truncate text-[15px] font-medium text-[#333]">{{ item.nickname || '用户' }}</div>
          </div>
          <div
            class="h-8 px-5 rounded-[10px] text-[13px] flex items-center justify-center cursor-pointer select-none min-w-[88px] shrink-0"
            :class="isPrimaryFollowActionBtn(item)
              ? 'bg-[#59A3FF] text-white hover:opacity-90'
              : 'bg-white text-[#59A3FF] border border-[#59A3FF]'" role="button" tabindex="0"
            @click.stop="onFollowAction(item)">
            {{ followBtnText(item) }}
          </div>
        </div>

        <div v-if="loading" class="py-6 text-center text-[13px] text-[#969799]">加载中...</div>
        <div v-else-if="!list.length" class="py-12 text-center text-[13px] text-[#969799]">暂无数据</div>
        <div v-else-if="noMore" class="py-4 text-center text-[12px] text-[#969799]">没有更多了</div>
      </div>
    </div>
  </el-dialog>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import avatarFallback from '@/assets/common/avatar.png'
import { get_following_list, get_followers_list } from '@/api/user'
import { follow_user } from '@/api/post'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { getFollowBtnText, isPrimaryFollowAction, isMutualFollowing } from '@/utils/follow'
import dialogCloseIcon from '@/assets/common/dialog_close.png'

type FollowItem = Record<string, any>

const props = defineProps<{
  visible: boolean
  userId: string
  /** 0=关注 1=粉丝，与手机端 follow-list 一致 */
  initialTab?: 0 | 1
}>()

const emit = defineEmits<{
  (e: 'update:visible', value: boolean): void
}>()

const router = useRouter()
const normalizeImg = (url?: string) => _normalizeImg(url, avatarFallback)

const activeTab = ref('0')
const list = ref<FollowItem[]>([])
const loading = ref(false)
const noMore = ref(false)
const page = ref(1)
const pageSize = 20
const scrollRef = ref<HTMLElement | null>(null)

const onClose = () => {
  emit('update:visible', false)
}

const itemKey = (item: FollowItem) => String(item.user_id || item.id || item.nickname)
const itemAvatar = (item: FollowItem) => normalizeImg(item.avatar)
const targetUserId = (item: FollowItem) => String(item.user_id || item.id || '')

const isFollowingTab = () => activeTab.value === '0'
const currentTab = (): 'following' | 'fans' => (isFollowingTab() ? 'following' : 'fans')

const followBtnText = (item: FollowItem) => getFollowBtnText(item, currentTab())

const isPrimaryFollowActionBtn = (item: FollowItem) => isPrimaryFollowAction(item, currentTab())

const resetAndLoad = async () => {
  page.value = 1
  noMore.value = false
  list.value = []
  await fetchList(1, false)
}

const fetchList = async (pageNo: number, append: boolean) => {
  if (!props.userId || loading.value) return
  loading.value = true
  try {
    const params = { page: pageNo, limit: pageSize, user_id: props.userId }
    const res: any = isFollowingTab()
      ? await get_following_list(params)
      : await get_followers_list(params)
    const rows: FollowItem[] = res?.list || (Array.isArray(res) ? res : [])
    if (append) list.value = list.value.concat(rows)
    else list.value = rows
    page.value = pageNo
    noMore.value = rows.length < pageSize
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

const onTabChange = () => {
  void resetAndLoad()
}

const onUserClick = (item: FollowItem) => {
  const id = targetUserId(item)
  if (!id) return
  onClose()
  router.push({ name: 'home-user-detail', params: { id } }).catch(() => { })
}

const doFollow = async (item: FollowItem) => {
  const id = targetUserId(item)
  if (!id) return
  try {
    await follow_user({ followed_user_id: id })
    item.is_mutual_following = true
  } catch { /* request 拦截器已提示错误 */ }
}

const doUnfollow = async (item: FollowItem) => {
  const id = targetUserId(item)
  if (!id) return
  try {
    await follow_user({ followed_user_id: id })
    const idx = list.value.findIndex(row => targetUserId(row) === id)
    if (idx === -1) return
    if (isFollowingTab()) {
      list.value.splice(idx, 1)
    } else {
      list.value[idx].is_mutual_following = false
    }
  } catch { /* request 拦截器已提示错误 */ }
}

const onFollowAction = async (item: FollowItem) => {
  if (isFollowingTab()) {
    await doUnfollow(item)
    return
  }
  if (isMutualFollowing(item)) {
    await doUnfollow(item)
    return
  }
  await doFollow(item)
}

watch(
  () => [props.visible, props.userId, props.initialTab] as const,
  ([show, uid, tab]) => {
    if (!show || !uid) return
    activeTab.value = String(tab ?? 0)
    void resetAndLoad()
  }
)
</script>

<style scoped lang="scss">
:deep(.pw-follow-tabs .el-tabs__header) {
  margin-bottom: 8px;
}
</style>
