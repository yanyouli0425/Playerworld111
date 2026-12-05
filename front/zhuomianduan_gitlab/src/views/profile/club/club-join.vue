<template>
  <div class="h-full w-full overflow-hidden rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6">
    <div class="flex h-full min-h-0 flex-col gap-4 overflow-hidden">
      <div
        class="flex min-h-0 flex-1 flex-col overflow-hidden rounded-[20px] border border-solid border-[#ECF4FF] bg-[#F4F9FF] p-6">
        <div v-if="pageLoading" class="flex flex-1 items-center justify-center py-20">
          <el-icon class="is-loading text-[#59A3FF]" :size="32"><Loading /></el-icon>
        </div>

        <div v-else-if="clubPhase === 'in_club'" class="flex flex-1 items-center justify-center py-20 text-[#999]">
          正在跳转俱乐部主页…
        </div>

        <!-- 待审核 -->
        <div
          v-else-if="clubPhase === 'pending'"
          class="mx-auto flex w-full max-w-[560px] flex-col gap-6 rounded-[16px] border border-[#ECF4FF] bg-white p-8 shadow-sm">
          <div class="flex items-center gap-4">
            <img
              v-if="statusData?.logo"
              :src="clubLogoUrl(statusData.logo)"
              alt=""
              class="h-20 w-20 shrink-0 rounded-[12px] object-cover" />
            <div class="min-w-0 flex-1">
              <div class="truncate text-[18px] font-semibold text-[#333]">{{ statusData?.club_name || '俱乐部' }}</div>
              <div class="mt-2 text-[13px] text-[#999]">申请时间：{{ statusData?.apply_time || '—' }}</div>
            </div>
          </div>
          <div class="rounded-[12px] bg-[#F4F9FF] px-4 py-3 text-[14px] text-[#333]">当前状态：待审核</div>
          <el-button
            class="!h-11 !rounded-[10px] !border-0 !text-white"
            :loading="statusRefreshing"
            :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
            @click="refreshClubStatus">
            刷新状态
          </el-button>
        </div>

        <!-- 选择俱乐部列表 -->
        <div v-else class="flex min-h-0 flex-1 flex-col gap-5">
          <div class="text-[18px] font-semibold text-[#333]">选择俱乐部</div>

          <div class="flex shrink-0 gap-3">
            <el-input
              v-model="keyword"
              class="!w-[360px] el-input-height-48 el-input-radius-14"
              size="large"
              placeholder="请输入俱乐部名称"
              clearable
              @keyup.enter="onSearch">
              <template #prefix>
                <el-icon class="text-[#969799]"><Search /></el-icon>
              </template>
            </el-input>
            <!-- <el-button type="primary" class="!h-10 !rounded-[10px]" @click="onSearch">搜索</el-button> -->
          </div>

          <div v-loading="listLoading" class="min-h-0 flex-1 overflow-y-auto">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
              <button
                v-for="row in clubList"
                :key="String(row.id)"
                type="button"
                class="flex w-full cursor-pointer select-none gap-4 rounded-[14px] border bg-white p-4 text-left transition hover:border-[#59A3FF]/50"
                :class="
                  String(selectedClubId) === String(row.id)
                    ? 'border-[#59A3FF] ring-1 ring-[#59A3FF]/30'
                    : 'border-[#E8E8E8]'
                "
                @click="selectedClubId = row.id">
                <div class="h-[88px] w-[88px] shrink-0 overflow-hidden rounded-[12px] bg-[#f5f5f5]">
                  <img v-if="row.logo" :src="clubLogoUrl(row.logo)" alt="" class="h-full w-full object-cover" />
                  <div v-else class="flex h-full w-full items-center justify-center text-[12px] text-[#bbb]">LOGO</div>
                </div>
                <div class="min-w-0 flex-1 py-0.5">
                  <div class="truncate text-[15px] font-semibold text-[#333]">{{ row.club_name || '—' }}</div>
                  <div class="mt-2 space-y-1 text-[12px] leading-snug text-[#666]">
                    <div>
                      <span class="text-[#999]">负责人姓名：</span>
                      {{ ownerName(row) }}
                    </div>
                    <div>
                      <span class="text-[#999]">负责人手机号：</span>
                      {{ ownerMobile(row) }}
                    </div>
                    <div class="truncate">
                      <span class="text-[#999]">负责人邮箱：</span>
                      {{ ownerEmail(row) }}
                    </div>
                  </div>
                </div>
              </button>
            </div>
            <el-empty v-if="!listLoading && !clubList.length" description="暂无俱乐部" class="py-12" />
          </div>

          <div class="flex shrink-0 flex-wrap items-center justify-between gap-4 border-t border-[#ECF4FF] pt-4">
            <el-button
              class="!h-11 !min-w-[140px] !rounded-[10px] !border-0 !text-white"
              :disabled="!selectedClubId"
              :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
              @click="openApplyDialog">
              申请加入
            </el-button>
            <el-pagination
              v-model:current-page="page"
              :page-size="pageSize"
              :total="total"
              :pager-count="7"
              layout="total, prev, pager, next"
              background
              @current-change="loadClubList" />
          </div>
        </div>
      </div>
    </div>

    <!-- 驳回原因：进入页面或从待审核退回后提示，可重新提交 -->
    <el-dialog
      v-model="rejectDialogVisible"
      title="驳回原因"
      width="440px"
      align-center
      append-to-body
      class="pw-club-reject-dialog"
      :close-on-click-modal="false"
      @closed="onRejectDialogClosed">
      <div class="rounded-[12px] bg-[#FFF2F0] px-4 py-3">
        <div class="text-[13px] font-medium text-[#FF4D4F]">驳回原因</div>
        <div class="mt-2 text-[13px] leading-relaxed text-[#FF4D4F]">{{ rejectRemark || '—' }}</div>
      </div>
      <template #footer>
        <el-button type="primary" class="!w-full !rounded-[10px]" @click="onRejectReapply">重新提交</el-button>
      </template>
    </el-dialog>

    <!-- 申请理由 -->
    <el-dialog
      v-model="applyDialogVisible"
      title="申请理由"
      width="440px"
      align-center
      append-to-body
      class="pw-club-apply-dialog"
      destroy-on-close
      :close-on-click-modal="false"
      @closed="applyRemark = ''">
      <el-input
        v-model="applyRemark"
        type="textarea"
        :rows="6"
        maxlength="200"
        show-word-limit
        placeholder="请填写申请理由"
        class="pw-club-apply-textarea" />
      <template #footer>
        <el-button type="primary" class="!w-full !h-11 !rounded-[10px]" :loading="applySubmitting" @click="submitApply">
          提交
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'ProfileClubJoin' })

import { Loading, Search } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { get_club_list, get_my_club_status, apply_accompany_club } from '@/api/club'
import { checkLogin } from '@/utils/common'
import { normalizeImg } from '@/utils/normalizeImg'

const router = useRouter()

const breadcrumbItems = [
  { label: '加入俱乐部', path: '/profile/club' },
  { label: '选择俱乐部', path: '' }
]

const pageLoading = ref(true)
const listLoading = ref(false)
const statusRefreshing = ref(false)
const applySubmitting = ref(false)

/** none | pending | rejected | in_club */
const clubPhase = ref<'none' | 'pending' | 'rejected' | 'in_club'>('none')
const statusData = ref<any>(null)

const keyword = ref('')
const page = ref(1)
const pageSize = 12
const total = ref(0)
const clubList = ref<any[]>([])
const selectedClubId = ref<string | number>('')

const rejectDialogVisible = ref(false)
const rejectRemark = ref('')
const rejectHandled = ref(false)

const applyDialogVisible = ref(false)
const applyRemark = ref('')

const clubLogoUrl = (logo: string) => {
  if (!logo) return ''
  if (/^https?:\/\//i.test(String(logo))) return logo
  return normalizeImg(logo)
}

const ownerName = (row: any) =>
  row.owner_name || row.real_name || row.contact_name || row.leader_name || row.principal_name || '—'

const ownerMobile = (row: any) =>
  row.owner_mobile || row.mobile || row.contact_mobile || row.leader_mobile || row.phone || '—'

const ownerEmail = (row: any) => row.owner_email || row.email || row.contact_email || row.leader_email || '—'

const parseClubListResponse = (raw: any) => {
  let list = raw?.list ?? raw?.rows ?? raw?.data?.list
  if (!Array.isArray(list)) {
    list = Array.isArray(raw) ? raw : []
  }
  const t = Number(raw?.total ?? raw?.count ?? raw?.data?.total ?? 0)
  return { list, total: Number.isFinite(t) ? t : 0 }
}

const loadClubList = async () => {
  listLoading.value = true
  try {
    const raw: any = await get_club_list({
      page: page.value,
      limit: pageSize,
      keyword: keyword.value.trim() || undefined,
      name: keyword.value.trim() || undefined
    })
    const { list, total: serverTotal } = parseClubListResponse(raw)
    clubList.value = list
    total.value = serverTotal > 0 ? serverTotal : list.length
  } catch {
    clubList.value = []
    total.value = 0
  } finally {
    listLoading.value = false
  }
}

const onSearch = () => {
  page.value = 1
  loadClubList()
}

const fetchClubStatus = async () => {
  try {
    const raw: any = await get_my_club_status()
    const payload = raw?.status != null ? raw : (raw?.data ?? raw ?? {})
    const status = String(payload.status || 'none')
    statusData.value = payload.data ?? null

    if (status === 'club' && statusData.value?.id) {
      clubPhase.value = 'in_club'
      await router.replace({ path: `/home/club/${statusData.value.id}` })
      return
    }
    if (status === 'pending') {
      clubPhase.value = 'pending'
      return
    }
    if (status === 'rejected') {
      clubPhase.value = 'rejected'
      rejectRemark.value = String(statusData.value?.audit_remark || statusData.value?.remark || '')
      if (!rejectHandled.value) {
        rejectDialogVisible.value = true
      }
      return
    }
    clubPhase.value = 'none'
  } catch {
    clubPhase.value = 'none'
    statusData.value = null
  }
}

const refreshClubStatus = async () => {
  statusRefreshing.value = true
  try {
    await fetchClubStatus()
    if (clubPhase.value === 'none') {
      await loadClubList()
      ElMessage.success('状态已更新')
    }
  } finally {
    statusRefreshing.value = false
  }
}

const onRejectReapply = () => {
  rejectHandled.value = true
  rejectDialogVisible.value = false
  clubPhase.value = 'none'
  if (statusData.value?.id) {
    selectedClubId.value = statusData.value.id
  }
  loadClubList()
}

const onRejectDialogClosed = () => {
  if (clubPhase.value === 'rejected' && !rejectHandled.value) {
    clubPhase.value = 'none'
    loadClubList()
  }
}

const openApplyDialog = () => {
  if (!selectedClubId.value) {
    ElMessage.warning('请先选择一个俱乐部')
    return
  }
  applyRemark.value = ''
  applyDialogVisible.value = true
}

const submitApply = async () => {
  const remark = applyRemark.value.trim()
  if (!remark) {
    ElMessage.warning('请填写申请理由')
    return
  }
  applySubmitting.value = true
  try {
    await apply_accompany_club({
      merchant_id: selectedClubId.value,
      apply_remark: remark
    })
    ElMessage.success('提交成功')
    applyDialogVisible.value = false
    rejectHandled.value = false
    await fetchClubStatus()
  } finally {
    applySubmitting.value = false
  }
}

onMounted(async () => {
  if (!checkLogin()) return
  pageLoading.value = true
  try {
    await fetchClubStatus()
    if (clubPhase.value !== 'pending' && clubPhase.value !== 'in_club') {
      await loadClubList()
    }
  } finally {
    pageLoading.value = false
  }
})
</script>

<style scoped lang="scss">
.pw-club-search :deep(.el-input__wrapper) {
  border-radius: 14px;
  min-height: 44px;
}
.pw-club-apply-dialog :deep(.el-dialog__body) {
  padding-top: 8px;
}
.pw-club-apply-textarea :deep(.el-textarea__inner) {
  border-radius: 12px;
  background: #f4f9ff;
  border: 1px solid #c9e5ff;
  min-height: 140px;
}
</style>
