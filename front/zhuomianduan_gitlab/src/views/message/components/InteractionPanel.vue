<template>
  <div class="flex h-full min-h-0 flex-col">
    <div class="flex shrink-0 items-center justify-between border-b border-[#ECF4FF] px-6 py-4">
      <div class="flex items-center gap-2">
        <el-avatar :size="40" :src="iconSrc" />
        <span class="text-[16px] font-semibold text-[#333]">互动通知</span>
      </div>
      <custom-diamond-recharge class="shrink-0" />
    </div>

    <div v-infinite-scroll="loadMore"
      class="min-h-0 flex-1 overflow-y-auto bg-white mx-6 my-4 rounded-[16px] border border-[#ECF4FF]"
      :infinite-scroll-disabled="loading || noMore">
      <div v-for="(item, idx) in list" :key="item.id ?? idx"
        class="flex cursor-pointer gap-4 px-5 py-4 border-b border-[#F5F5F5] last:border-0 hover:bg-[#F8FBFF]"
        @click="goUserHome(item)">
        <el-avatar :size="48" :src="normalizeImg(item.actor_avatar)" />
        <div class="min-w-0 flex-1">
          <div class="flex items-center justify-between gap-2">
            <span class="text-[15px] font-semibold text-[#333]">{{ item.actor_name }}</span>
            <span class="shrink-0 text-[12px] text-[#969799]">{{ formatDate(item.create_time) }}</span>
          </div>
          <p class="mt-2 text-[14px] text-[#666] leading-relaxed">{{ item.description }}</p>
        </div>
      </div>
      <div v-if="!loading && !list.length" class="py-16 text-center text-[#969799] text-[14px]">暂无互动通知</div>
      <div v-if="loading" class="py-8 text-center text-[13px] text-[#969799]">加载中...</div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { IM_SYSTEM_AVATAR } from '@/config/im'
import { get_interaction_notification_list } from '@/api/message'
import { markImMessageAsRead } from '@/utils/goeasy'
import { IM_SCENE } from '@/utils/goeasy'
import { normalizeImg } from '@/utils/normalizeImg'
import CustomDiamondRecharge from '@/components/custom-diamond-recharge/custom-diamond-recharge.vue'

const emit = defineEmits<{ (e: 'read'): void }>()

const router = useRouter()

function goUserHome(item: any) {
  const id = item?.actor_id ?? item?.user_id
  if (!id) return
  router.push({ name: 'home-user-detail', params: { id: String(id) } }).catch(() => { })
}

const iconSrc = IM_SYSTEM_AVATAR.interaction
const list = ref<any[]>([])
const page = ref(1)
const limit = 20
const loading = ref(false)
const noMore = ref(false)

function formatDate(t: unknown) {
  if (!t) return ''
  const d = new Date(typeof t === 'number' ? (Number(t) > 1e12 ? Number(t) : Number(t) * 1000) : String(t))
  if (Number.isNaN(d.getTime())) return ''
  return `${d.getMonth() + 1}月${d.getDate()}日`
}

async function fetchPage(reset: boolean) {
  if (loading.value) return
  loading.value = true
  try {
    const data = await get_interaction_notification_list({ page: page.value, limit })
    const rows = Array.isArray(data?.list) ? data.list : []
    if (reset) list.value = rows
    else list.value.push(...rows)
    noMore.value = rows.length < limit
  } catch {
    if (reset) list.value = []
    noMore.value = true
  } finally {
    loading.value = false
  }
}

function loadMore() {
  if (loading.value || noMore.value) return
  page.value += 1
  void fetchPage(false)
}

onMounted(async () => {
  page.value = 1
  await fetchPage(true)
  try {
    await markImMessageAsRead('interaction', IM_SCENE.PRIVATE)
    emit('read')
  } catch {
    /* ignore */
  }
})
</script>
