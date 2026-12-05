<template>
  <div class="h-full w-full overflow-hidden rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6">
    <div
      class="flex h-full min-h-0 flex-col overflow-hidden rounded-[20px] border border-solid border-[#ECF4FF] bg-[#F4F9FF] p-6">
      <div class="mb-5 shrink-0">
        <h1 class="text-[20px] font-bold text-[#333]">我的邀请</h1>
      </div>

      <!-- 顶部统计（左：与钱包「我的收益」同结构；右：邀请人数 + invitation 背景图） -->
      <div class="mb-6 grid shrink-0 grid-cols-2 gap-4 w-[600px] lg:w-full xl:w-[560px]">
        <div
          class="relative min-h-[168px] overflow-hidden rounded-[24px] bg-[#FAFCFF] px-5 py-7 shadow-sm"
          :style="{ backgroundImage: `url(${earningsBg})`, backgroundSize: 'cover', backgroundPosition: 'right' }">
          <div class="relative z-[1] flex h-full flex-col justify-between gap-4 pr-[72px]">
            <div class="text-[20px] font-bold leading-none text-[#fff]">
              {{ earningsDisplay }}
              <span v-if="earningsSuffix" class="ml-1 text-[14px] font-semibold">{{ earningsSuffix }}</span>
            </div>
            <div class="text-[16px] font-semibold text-[#fff]">我的收益</div>
            <el-button
              native-type="button"
              plain
              class="!h-[36px] w-fit !rounded-full !border-0 !bg-[#ffffff] !px-5 !text-[#59A3FF]"
              @click="onWithdraw">
              提现
            </el-button>
          </div>
        </div>

        <div
          class="relative min-h-[168px] overflow-hidden rounded-[24px] bg-[#FAFCFF] px-5 py-7 shadow-sm border border-solid border-[#C9E5FF]"
          :style="{
            backgroundImage: `url(${invitationBg})`,
            backgroundSize: 'cover',
            backgroundPosition: 'right'
          }">
          <div class="relative z-[1] flex h-full flex-col justify-between gap-4 pr-[72px]">
            <div class="text-[20px] font-bold leading-none text-[#fff]">{{ inviteCount }}</div>
            <div class="text-[16px] font-semibold text-[#fff]">邀请人数</div>
            <el-button native-type="button" plain class="!h-[36px] w-fit invisible" @click="onWithdraw">提现</el-button>
          </div>
        </div>
      </div>

      <div class="text-[16px] font-semibold text-[#333]">邀请记录</div>
      <div class="mt-3 shrink-0">
        <el-input
          v-model="keyword"
          class="!w-[280px] max-w-full el-input-height-48 el-input-radius-14"
          placeholder="输入用户昵称或ID进行搜索"
          clearable>
          <template #prefix>
            <el-icon class="text-[#969799]"><Search /></el-icon>
          </template>
        </el-input>
      </div>

      <div
        ref="scrollRef"
        v-loading="loading"
        class="invite-records-scroll mt-5 min-h-0 flex-1 overflow-y-auto pr-1"
        v-infinite-scroll="loadMore"
        :infinite-scroll-disabled="loading || loadingMore || noMore"
        :infinite-scroll-distance="160"
        :infinite-scroll-immediate="false">
        <div v-if="filteredList.length" class="grid grid-cols-1 gap-4 lg:grid-cols-2 xl:grid-cols-3">
          <div
            v-for="(item, idx) in filteredList"
            :key="rowKey(item, idx)"
            class="flex gap-4 rounded-[14px] bg-[#EFF6FF]/90 px-4 py-4 shadow-[0_4px_14px_rgba(16,24,40,0.05)]">
            <div class="size-[52px] shrink-0 overflow-hidden rounded-full bg-white">
              <img class="size-full object-cover" :src="avatarUrl(item.avatar)" alt="" loading="lazy" />
            </div>
            <div class="min-w-0 flex-1">
              <div class="flex items-start justify-between gap-2">
                <div class="truncate text-[15px] font-bold text-[#333]">{{ item.nickname || '用户' }}</div>
                <div class="shrink-0 text-[16px] font-bold text-[#59A3FF]">+{{ item.amount ?? '0' }}</div>
              </div>
              <div class="mt-2 flex items-center justify-between gap-2 text-[12px] text-[#969799]">
                <span class="truncate">ID：{{ item.invitee_id ?? item.user_id ?? '—' }}</span>
                <span class="shrink-0">{{ item.create_time || '' }}</span>
              </div>
            </div>
          </div>
        </div>
        <el-empty v-else-if="!loading" description="暂无邀请记录" class="py-16" />

        <div v-if="loadingMore" class="flex justify-center py-4 text-[13px] text-[#969799]">加载中…</div>
        <div v-else-if="noMore && rawList.length > 0" class="flex justify-center py-4 text-[12px] text-[#C8C9CC]">
          没有更多了
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'ProfileInvite' })

import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { Search } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { get_invite_stats, get_commission_log } from '@/api/distribution'
import { normalizeImg } from '@/utils/normalizeImg'
import avatarFallback from '@/assets/common/avatar.png'
import earningsBg from '@/assets/profile/earnings_bg.png'
import invitationBg from '@/assets/profile/invitation.png'

type CommissionRow = {
  id?: string | number
  nickname?: string
  avatar?: string
  amount?: string | number
  invitee_id?: string | number
  user_id?: string | number
  create_time?: string
}

const loading = ref(false)
const loadingMore = ref(false)
const stats = ref<{ total_commission?: string | number; invite_count?: number }>({})
const rawList = ref<CommissionRow[]>([])
const keyword = ref('')
const scrollRef = ref<HTMLElement | null>(null)

const pageSize = 12
const nextPage = ref(1)
const total = ref(0)
const noMore = ref(false)

const inviteCount = computed(() => Number(stats.value.invite_count ?? 0))

const earningsSuffix = '钻石'

const earningsDisplay = computed(() => {
  const v = stats.value.total_commission
  if (v === undefined || v === null || v === '') return '0'
  return String(v)
})

function avatarUrl(u?: string) {
  return normalizeImg(u, avatarFallback)
}

function rowKey(row: CommissionRow, idx: number) {
  return String(row.id ?? row.invitee_id ?? row.user_id ?? idx)
}

const filteredList = computed(() => {
  const q = keyword.value.trim().toLowerCase()
  if (!q) return rawList.value
  return rawList.value.filter(r => {
    const nick = String(r.nickname || '').toLowerCase()
    const id = String(r.invitee_id ?? r.user_id ?? '')
    return nick.includes(q) || id.includes(q)
  })
})

async function loadStats() {
  const data: any = await get_invite_stats()
  const raw = data && typeof data === 'object' ? data : {}
  stats.value = (raw as any).info ?? raw
}

async function fetchRecords(reset: boolean) {
  if (reset) {
    nextPage.value = 1
    rawList.value = []
    noMore.value = false
    total.value = 0
  }
  if (noMore.value && !reset) return

  const firstBatch = rawList.value.length === 0
  if (firstBatch) loading.value = true
  else loadingMore.value = true

  try {
    const data: any = await get_commission_log({ page: nextPage.value, limit: pageSize })
    const list: CommissionRow[] = Array.isArray(data?.list) ? data.list : []
    const t = Number(data?.total ?? 0)
    if (!Number.isNaN(t) && t > 0) total.value = t

    rawList.value = reset ? list : [...rawList.value, ...list]

    if (list.length === 0) {
      noMore.value = true
    } else {
      nextPage.value += 1
      if (list.length < pageSize) {
        noMore.value = true
      } else if (total.value > 0 && rawList.value.length >= total.value) {
        noMore.value = true
      }
    }
  } finally {
    loading.value = false
    loadingMore.value = false
  }
}

async function loadMore() {
  await fetchRecords(false)
}

/** 关键词仅前端筛选；若结果过少可继续上拉向服务端请求下一页 */
watch(keyword, () => {
  void nextTick(() => {
    tryScrollFill()
  })
})

async function tryScrollFill() {
  const el = scrollRef.value
  if (!el || keyword.value.trim()) return
  if (noMore.value || loading.value || loadingMore.value) return
  const pad = 80
  if (el.scrollHeight <= el.clientHeight + pad) {
    await fetchRecords(false)
    await nextTick()
    tryScrollFill()
  }
}

function onWithdraw() {
  ElMessage.info('提现请使用手机客户端完成')
}

onMounted(async () => {
  await loadStats()
  await fetchRecords(true)
  await nextTick()
  tryScrollFill()
})
</script>
