<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 overflow-hidden">
      <!-- Breadcrumb -->
      <div class="flex items-center justify-between gap-4 shrink-0">
        <custom-breadcrumb :items="breadcrumbItems" />
      </div>

      <div v-if="isNotFound" class="flex-1 flex items-center justify-center">
        <el-empty :description="notFoundText">
          <el-button type="primary" @click="router.back()">返回</el-button>
        </el-empty>
      </div>

      <!-- Scrollable content -->
      <div v-else class="flex-1 min-h-0 overflow-auto pr-2">
        <!-- Banner / Header：全幅背景 + Logo 浮动，简介环绕展示 -->
        <div class="club-header relative rounded-[20px] overflow-hidden min-h-[160px] p-6 mb-4">
          <div class="absolute inset-0 bg-cover bg-center opacity-50" :style="{ backgroundImage: `url(${bgClub})` }" />

          <div class="relative z-10 w-full">
            <div
              class="club-header-logo float-left mr-5 mb-2 w-[148px] h-[148px] rounded-[16px] overflow-hidden bg-white shadow-sm">
              <img :src="clubInfo.logo" class="w-full h-full object-cover" alt="" />
            </div>

            <div class="flex items-center gap-4 flex-wrap min-w-0 mb-2">
              <div class="text-[24px] font-bold text-white truncate">{{ clubInfo.club_name }}</div>
              <el-button v-if="userStore.userinfo?.is_accompany == 1 && applyBtnConfig.show"
                class="!shrink-0 !bg-white/20 !border-white/30 !text-white !h-8 !px-4 !rounded-full hover:!bg-white/30 transition-colors"
                @click="handleApplyClick">
                {{ applyBtnConfig.text }}
              </el-button>
            </div>

            <div class="club-header-desc text-[14px] text-white/90 leading-[1.85] text-justify">
              {{ clubInfo.description || '暂无简介' }}
            </div>

            <div class="clear-both flex items-center justify-end gap-3 flex-wrap pt-3">
              <div
                class="h-8 px-5 rounded-[10px] bg-white text-[#59A3FF] text-[13px] flex items-center justify-center cursor-pointer select-none hover:bg-white/95"
                role="button" tabindex="0" @click="goClubQa">
                常见问题
              </div>
              <div
                class="h-8 px-5 rounded-[10px] bg-[#59A3FF] text-white text-[13px] flex items-center justify-center cursor-pointer select-none hover:opacity-90"
                role="button" tabindex="0" @click="toChat">
                联系客服
              </div>
            </div>
          </div>
        </div>

        <!-- 近期活动 -->
        <div v-if="activityList.length > 0" class="bg-white rounded-[20px] p-6 border border-[#ECF4FF] shrink-0 mb-4">
          <div class="flex items-center gap-2 mb-4">
            <div class="w-1 h-4 bg-[#59A3FF] rounded-full"></div>
            <div class="text-[18px] font-bold text-[#333]">近期活动</div>
          </div>

          <div
            class="grid grid-cols-1 md:grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 3xl:grid-cols-4 4xl:grid-cols-5 5xl:grid-cols-6 gap-4">
            <div v-for="item in activityList" :key="item.id"
              class="rounded-[16px] border border-[#D8D8D8] overflow-hidden shadow-[0_6px_18px_rgba(16,24,40,0.04)] hover:shadow-md transition-shadow cursor-pointer flex flex-col"
              @click="goActivityDetail(item)">
              <img :src="item.cover" class="w-full h-[140px] object-cover shrink-0" />
              <div class="p-4 flex flex-col gap-2 flex-1">
                <div class="text-[16px] font-bold text-[#333] truncate">{{ item.title }}</div>
                <div
                  class="text-[12px] text-[#666] overflow-hidden [display:-webkit-box] [-webkit-line-clamp:2] [-webkit-box-orient:vertical] min-h-[36px]">
                  {{ item.description }}
                </div>
                <div class="flex items-center justify-between mt-auto pt-2">
                  <div class="flex items-center gap-1 bg-[#F7F8FA] px-2 py-1 rounded-full text-[12px] text-[#999]">
                    <el-icon>
                      <Calendar />
                    </el-icon>
                    {{ formatDate(item.start_time) }} - {{ formatDate(item.end_time) }}
                  </div>
                  <div
                    class="h-7 px-4 rounded-full text-white text-[12px] flex items-center justify-center cursor-pointer select-none shrink-0 transition-colors"
                    :class="item.is_registered || item.activity_status === 'ended'
                      ? 'bg-[#D8D8D8]'
                      : 'bg-[#59A3FF] hover:bg-[#59A3FF]/90'
                      " @click.stop="handleRegisterClick(item)">
                    {{ item.is_registered ? '已报名' : getActivityStatusText(item.activity_status) }}
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Tabs and Content -->
        <div class="bg-white rounded-[20px] border border-[#ECF4FF] flex-1 min-h-[400px] flex flex-col overflow-hidden">
          <div class="flex items-center gap-8 px-6 pt-4 border-b border-[#F7F8FA] shrink-0">
            <div class="pb-3 text-[16px] cursor-pointer select-none relative transition-colors"
              :class="currentTab === 0 ? 'text-[#59A3FF] font-bold' : 'text-[#333] hover:text-[#59A3FF]'"
              @click="currentTab = 0">
              玩法专区
              <div v-if="currentTab === 0"
                class="absolute bottom-0 left-1/2 -translate-x-1/2 w-8 h-1 bg-[#59A3FF] rounded-full"></div>
            </div>
            <div class="pb-3 text-[16px] cursor-pointer select-none relative transition-colors"
              :class="currentTab === 1 ? 'text-[#59A3FF] font-bold' : 'text-[#333] hover:text-[#59A3FF]'"
              @click="currentTab = 1">
              店铺陪玩
              <div v-if="currentTab === 1"
                class="absolute bottom-0 left-1/2 -translate-x-1/2 w-8 h-1 bg-[#59A3FF] rounded-full"></div>
            </div>
          </div>

          <div class="flex-1 overflow-auto p-6 flex flex-col" v-infinite-scroll="loadMore"
            :infinite-scroll-disabled="loading || noMore" :infinite-scroll-distance="240">
            <!-- 玩法专区 -->
            <div v-if="currentTab === 0"
              class="grid grid-cols-2 xl:grid-cols-2 2xl:grid-cols-3 4xl:grid-cols-4 5xl:grid-cols-5 gap-4 pb-6">
              <div v-for="item in dataList" :key="item.id"
                class="flex gap-3 bg-white rounded-[16px] border border-[#ECF4FF] p-4 shadow-[0_6px_18px_rgba(16,24,40,0.04)] cursor-pointer hover:shadow-md transition-shadow"
                @click="goGameZoneDetail(item)">
                <img :src="item.image" class="w-[154px] h-[154px] rounded-[12px] object-cover shrink-0" />
                <div class="flex-1 min-w-0 flex flex-col justify-between">
                  <div>
                    <div class="text-[16px] font-bold text-[#333] truncate">{{ item.title }}</div>
                    <div
                      class="text-[13px] text-[#666] mt-2 overflow-hidden [display:-webkit-box] [-webkit-line-clamp:4] [-webkit-box-orient:vertical] leading-relaxed">
                      {{ item.description || '暂无描述' }}
                    </div>
                  </div>
                  <div class="flex items-center justify-between">
                    <div class="flex items-end gap-1">
                      <div class="text-[18px] font-bold text-[#333]">{{ item.price }}</div>
                      <div class="text-[14px] text-[#333]">钻石/{{ item.price_unit == 'hour' ? '小时' : '局' }}</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- 店铺陪玩 -->
            <div v-if="currentTab === 1"
              class="grid grid-cols-2 xl:grid-cols-2 3xl:grid-cols-3 4xl:grid-cols-4 5xl:grid-cols-5 gap-4 pb-6">
              <div v-for="item in dataList" :key="item.id"
                class="rounded-[16px] bg-white border border-[#D8D8D8] overflow-hidden shadow-[0_6px_18px_rgba(16,24,40,0.08)] cursor-pointer"
                role="button" tabindex="0" @click="goGameCardDetail(item)">
                <div class="p-4 flex gap-4">
                  <div class="w-[154px] h-[154px] rounded-[15px] overflow-hidden relative shrink-0 bg-[#EFF6FF]">
                    <img class="absolute inset-0 w-full h-full object-cover" :src="item.avatar" alt="" loading="lazy"
                      decoding="async" />
                    <div class="absolute top-0 left-0 bg-[#59A3FF] text-[12px] text-white px-2 py-1 rounded-br-[10px]">
                      {{ item.type_name }} {{ item.level_name || '' }}
                    </div>
                    <div v-if="item.voice_intro" class="absolute bottom-1 left-4 z-10 right-4">
                      <custom-audio-bar :id="item.id" :voice="item.voice_intro" :duration="item.voice_intro_duration"
                        height="28px" radius="30px" :size="20" />
                    </div>
                  </div>

                  <div class="flex-1 min-w-0 flex flex-col justify-between gap-2 h-[154px] 2xl:h-[154px]">
                    <div class="flex items-center justify-between gap-3">
                      <div class="min-w-0 flex items-center gap-2">
                        <div class="text-[16px] 2xl:text-[18px] font-semibold text-[#333] truncate">
                          {{ item.nickname }}
                        </div>
                        <div class="text-[12px] 2xl:text-[14px] text-[#969799] flex items-center gap-1 shrink-0">
                          <img class="w-4 h-4" :src="genderIcon(item.gender)" alt="" />
                          <div>{{ item.age ? `${item.age}岁` : '未知' }}</div>
                        </div>
                      </div>
                      <OnlineStatusBadge :state="item.online_state" />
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
                      {{ item.intro || '暂无简介' }}
                    </div>

                    <div class="flex items-center justify-between pt-1">
                      <div class="flex items-end gap-1">
                        <div class="text-[16px] 2xl:text-[18px] font-bold text-[#333]">{{ item.price }}</div>
                        <div class="text-[12px] 2xl:text-[14px] text-[#333]">
                          钻石/{{ item.price_unit == 'hour' ? '小时' : '局' }}
                        </div>
                      </div>
                      <el-button
                        class="!h-7 2xl:!h-8 !px-3 2xl:!px-4 !rounded-full !border-0 !text-white !text-[12px] 2xl:!text-[14px]"
                        :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
                        @click.stop="onOrder(item)">
                        立即下单
                      </el-button>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="flex items-center justify-center pb-6 mt-auto">
              <div v-if="loading" class="text-[12px] text-[#999]">加载中...</div>
              <div v-else-if="noMore && dataList.length > 0" class="text-[12px] text-[#999]">没有更多了</div>
              <div v-else-if="noMore && dataList.length === 0" class="text-[12px] text-[#999]">暂无数据</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 申请入驻 -->
    <el-dialog v-model="applyDialogVisible" title="申请入驻" width="440px" align-center append-to-body destroy-on-close
      :close-on-click-modal="false" @closed="applyRemark = ''">
      <div class="text-[14px] text-[#666] mb-3">申请备注</div>
      <el-input v-model="applyRemark" type="textarea" :rows="6" maxlength="200" show-word-limit
        placeholder="请输入申请备注/自我介绍" />
      <template #footer>
        <el-button type="primary" class="!w-full !h-11 !rounded-[10px]" :loading="applySubmitting" @click="submitApply">
          提交申请
        </el-button>
      </template>
    </el-dialog>

    <!-- 申请退出 -->
    <el-dialog v-model="leaveDialogVisible" title="申请退出" width="440px" align-center append-to-body destroy-on-close
      :close-on-click-modal="false" @closed="leaveReason = ''">
      <div class="text-[14px] text-[#666] mb-3">退出原因</div>
      <el-input v-model="leaveReason" type="textarea" :rows="6" maxlength="200" show-word-limit placeholder="请输入退出原因" />
      <template #footer>
        <el-button type="primary" class="!w-full !h-11 !rounded-[10px]" :loading="leaveSubmitting" @click="submitLeave">
          提交申请
        </el-button>
      </template>
    </el-dialog>

    <!-- 待审核 -->
    <el-dialog v-model="pendingDialogVisible" title="入驻审核" width="400px" align-center append-to-body>
      <div class="text-center py-2">
        <div class="text-[16px] font-semibold text-[#333]">已提交申请</div>
        <div class="mt-2 text-[14px] text-[#999]">请耐心等待审核</div>
        <div v-if="myClubStatus.data?.apply_time" class="mt-3 text-[13px] text-[#999]">
          申请时间：{{ myClubStatus.data.apply_time }}
        </div>
      </div>
      <template #footer>
        <el-button type="primary" class="!w-full !rounded-[10px]" :loading="statusRefreshing"
          @click="refreshClubStatus">
          刷新状态
        </el-button>
      </template>
    </el-dialog>

    <!-- 驳回 -->
    <el-dialog v-model="rejectDialogVisible" title="您的入驻申请已被拒绝" width="440px" align-center append-to-body
      :close-on-click-modal="false" @closed="rejectHandled = false">
      <div class="rounded-[12px] bg-[#FFF2F0] px-4 py-3">
        <div class="text-[13px] font-medium text-[#FF4D4F]">驳回原因</div>
        <div class="mt-2 text-[13px] leading-relaxed text-[#FF4D4F]">
          {{ myClubStatus.data?.audit_remark || myClubStatus.data?.remark || '审核不通过' }}
        </div>
      </div>
      <template #footer>
        <div class="flex gap-3 w-full">
          <el-button class="flex-1 !rounded-[10px]" @click="rejectDialogVisible = false">返回</el-button>
          <el-button type="primary" class="flex-1 !rounded-[10px]" @click="onRejectReapply">重新入驻</el-button>
        </div>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
defineOptions({
  name: 'HomeClubDetail'
})

import { computed, onActivated, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Calendar } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import CustomBreadcrumb from '@/components/common/CustomBreadcrumb.vue'
import OnlineStatusBadge from '@/components/OnlineStatusBadge.vue'
import {
  get_club_detail,
  get_club_activity_list,
  get_my_club_status,
  get_club_game_zone_list,
  get_club_game_card_list,
  apply_accompany_club,
  leave_accompany_club
} from '@/api/club'
import { useUserStore } from '@/stores/user'
import { resolveGameIconSrc } from '@/utils/gameDisplay'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { checkLogin } from '@/utils/common'
import { navigateCompanionOrder } from '@/utils/companionOrder'
import { openClubCsChat } from '@/utils/openImChat'
import bgClub from '@/assets/home/bg_club.png'
import nanImg from '@/assets/common/nan.png'
import nvImg from '@/assets/common/nv.png'
import genderImg from '@/assets/common/gender.png'
import '@/utils/date-utils' // To extend Date

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()

const clubId = ref(route.params.id as string)
const clubInfo = ref<any>({})
const isNotFound = ref(false)
const notFoundText = ref('俱乐部不存在或已下架')
const activityList = ref<any[]>([])
const myClubStatus = ref<any>({ status: 'none', data: null })

const applyDialogVisible = ref(false)
const applyRemark = ref('')
const applySubmitting = ref(false)
const leaveDialogVisible = ref(false)
const leaveReason = ref('')
const leaveSubmitting = ref(false)
const pendingDialogVisible = ref(false)
const rejectDialogVisible = ref(false)
const rejectHandled = ref(false)
const statusRefreshing = ref(false)

const currentTab = ref(0) // 0: 玩法专区, 1: 店铺陪玩
const dataList = ref<any[]>([])
const page = ref(1)
const pageSize = 10
const loading = ref(false)
const noMore = ref(false)

const breadcrumbItems = computed(() => {
  const currentLabel = '店铺详情'
  const currentPos = window.history.state?.position || 0

  const mapShopLabel = (label: string) => {
    if (label === '俱乐部' || label === '俱乐部列表') return '店铺列表'
    return label
  }

  if (window.history.state?.inheritedBreadcrumb) {
    const inherited = window.history.state.inheritedBreadcrumb as any[]
    const newItems = inherited.map(item => ({
      label: mapShopLabel(String(item.label || '')),
      path: item.path,
      position: item.position
    }))
    newItems.push({ label: currentLabel, position: currentPos, path: '' })
    return newItems
  }

  return [
    { label: '首页', path: '/home/companion', position: 0 },
    { label: '店铺列表', path: '/home/clubs', position: 0 },
    { label: currentLabel, position: currentPos, path: '' }
  ]
})

const normalizeImg = (url?: string) => _normalizeImg(url)

function gameIconSrc(item: Record<string, unknown>) {
  return resolveGameIconSrc(item)
}

const genderIcon = (gender: number | string) => {
  if (gender == 1 || gender == '1') return nanImg
  if (gender == 2 || gender == '2') return nvImg
  return genderImg
}

const formatDate = (timeStr: string) => {
  if (!timeStr) return ''
  try {
    return new Date(timeStr.replace(/-/g, '/')).format('yyyy/MM/dd')
  } catch (e) {
    return timeStr
  }
}

const fetchClubDetail = async () => {
  try {
    const res: any = await get_club_detail({ id: clubId.value })
    const info = res?.info || res
    if (info && (info.id || info.club_name)) {
      clubInfo.value = info
      if (clubInfo.value.logo) clubInfo.value.logo = normalizeImg(clubInfo.value.logo)
      isNotFound.value = false
      return
    }
    clubInfo.value = {}
    isNotFound.value = true
    notFoundText.value = res?.msg || '俱乐部不存在或已下架'
  } catch {
    clubInfo.value = {}
    isNotFound.value = true
    notFoundText.value = '俱乐部不存在或已下架'
  }
}

const fetchActivityList = async () => {
  try {
    const res: any = await get_club_activity_list({ merchant_id: clubId.value })
    if (res && res.list) {
      activityList.value = res.list.map((item: any) => ({
        ...item,
        cover: normalizeImg(item.cover)
      }))
    }
  } catch (e) { }
}

const fetchMyClubStatus = async () => {
  if (userStore.userinfo?.is_accompany != 1) return
  try {
    const res: any = await get_my_club_status()
    const payload = res?.status != null ? res : (res?.data ?? res ?? {})
    if (payload) {
      myClubStatus.value = payload
      clubInfo.value.is_member = payload.status === 'club' && String(payload.data?.id) === String(clubId.value)
    }
  } catch { }
}

const refreshClubStatus = async () => {
  statusRefreshing.value = true
  try {
    await fetchMyClubStatus()
    if (myClubStatus.value.status === 'club' && String(myClubStatus.value.data?.id) === String(clubId.value)) {
      pendingDialogVisible.value = false
      ElMessage.success('已通过审核')
    } else if (myClubStatus.value.status === 'pending') {
      ElMessage.info('仍在审核中，请耐心等待')
    } else if (myClubStatus.value.status === 'rejected') {
      pendingDialogVisible.value = false
      rejectDialogVisible.value = true
    } else {
      pendingDialogVisible.value = false
      ElMessage.success('状态已更新')
    }
  } finally {
    statusRefreshing.value = false
  }
}

const applyBtnConfig = computed(() => {
  const { status, data } = myClubStatus.value
  const currentId = clubId.value

  if (status === 'none') {
    return { show: true, text: '申请入驻', action: 'apply' }
  }

  if (data?.id != currentId) {
    return { show: false }
  }

  if (status === 'club') {
    return { show: true, text: '已加入', action: 'leave' }
  }
  if (status === 'pending') {
    return { show: true, text: '审核中', action: 'pending' }
  }
  if (status === 'rejected') {
    return { show: true, text: '已驳回', action: 'rejected' }
  }

  return { show: false }
})

const handleApplyClick = () => {
  if (!checkLogin()) return
  const config = applyBtnConfig.value
  if (!config.show) return

  if (config.action === 'apply') {
    applyRemark.value = ''
    applyDialogVisible.value = true
  } else if (config.action === 'leave') {
    leaveReason.value = ''
    leaveDialogVisible.value = true
  } else if (config.action === 'pending') {
    pendingDialogVisible.value = true
  } else if (config.action === 'rejected') {
    rejectHandled.value = false
    rejectDialogVisible.value = true
  }
}

const submitApply = async () => {
  const remark = applyRemark.value.trim()
  if (!remark) {
    ElMessage.warning('请输入申请备注')
    return
  }
  applySubmitting.value = true
  try {
    await apply_accompany_club({
      merchant_id: clubId.value,
      apply_remark: remark
    })
    ElMessage.success('已提交申请，请耐心等待审核')
    applyDialogVisible.value = false
    await fetchMyClubStatus()
    if (myClubStatus.value.status === 'pending') {
      pendingDialogVisible.value = true
    }
  } finally {
    applySubmitting.value = false
  }
}

const submitLeave = async () => {
  const reason = leaveReason.value.trim()
  if (!reason) {
    ElMessage.warning('请输入退出原因')
    return
  }
  leaveSubmitting.value = true
  try {
    await leave_accompany_club({ leave_reason: reason })
    ElMessage.success('退出申请已提交')
    leaveDialogVisible.value = false
    await fetchMyClubStatus()
  } finally {
    leaveSubmitting.value = false
  }
}

const onRejectReapply = () => {
  rejectHandled.value = true
  rejectDialogVisible.value = false
  myClubStatus.value = { status: 'none', data: null }
  applyRemark.value = ''
  applyDialogVisible.value = true
}

const getActivityStatusText = (status: string) => {
  const map: Record<string, string> = {
    ongoing: '立即报名',
    upcoming: '即将开始',
    ended: '已结束'
  }
  return map[status] || '立即报名'
}

const handleRegisterClick = (item: any) => {
  if (!checkLogin()) return
  if (item.is_registered) {
    ElMessage.warning('您已报名该活动')
    return
  }
  if (item.activity_status === 'ended') {
    return
  }
  // If desktop needs a register modal, we should use MessageBox, but wait, the design for activity register was done in activity-detail.
  // Let's redirect to activity detail so user can register there.
  goActivityDetail(item)
}

const goClubQa = () => {
  if (!clubId.value) return
  router.push({
    name: 'home-club-qa',
    params: { id: clubId.value },
    query: { club_name: clubInfo.value.club_name || '' },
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

const toChat = () => {
  const id = String(clubInfo.value.id || clubId.value)
  if (!id) return
  if (!checkLogin()) return
  openClubCsChat(router, id, {
    title: clubInfo.value.club_name || '店铺客服',
    avatar: clubInfo.value.logo
  })
}

const goActivityDetail = (item: any) => {
  if (!item.id) return
  router.push({
    name: 'announcement-activity-detail',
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

const goGameZoneDetail = (item: any) => {
  if (!item.id) return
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

const goGameCardDetail = (item: any) => {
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

const onOrder = (item: any) => {
  navigateCompanionOrder(
    router,
    {
      accompany_id: item?.accompany_id ?? item?.accompanyId,
      user_id: item?.user_id ?? item?.userId ?? item?.uid,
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

const fetchList = async (pageNo: number, append: boolean) => {
  if (loading.value || isNotFound.value) return
  loading.value = true
  try {
    const params: any = {
      merchant_id: clubId.value,
      page: pageNo,
      limit: pageSize
    }

    let res: any
    if (currentTab.value === 0) {
      res = await get_club_game_zone_list(params)
    } else {
      res = await get_club_game_card_list(params)
    }

    const rows = res?.list || res?.data?.list || []
    const mapped = rows.map((r: any) => {
      if (currentTab.value === 0) {
        return {
          ...r,
          image: normalizeImg(r.image)
        }
      } else {
        return {
          ...r,
          avatar: normalizeImg(r.avatar || r.home_image),
          game_icon: normalizeImg(r.game_icon || r.game?.icon || '')
        }
      }
    })

    if (append) dataList.value = dataList.value.concat(mapped)
    else dataList.value = mapped

    page.value = pageNo
    noMore.value = mapped.length < pageSize
  } catch (e) {
    noMore.value = true
  } finally {
    loading.value = false
  }
}

const onSearch = async () => {
  noMore.value = false
  await fetchList(1, false)
}

const loadMore = async () => {
  if (loading.value || noMore.value) return
  await fetchList(page.value + 1, true)
}

watch(currentTab, () => {
  dataList.value = []
  onSearch()
})

const initPage = async () => {
  clubId.value = route.params.id as string
  await fetchClubDetail()
  if (isNotFound.value) return
  await fetchActivityList()
  await fetchMyClubStatus()
  await onSearch()
}

watch(
  () => userStore.userinfo?.is_accompany,
  val => {
    if (val == 1) fetchMyClubStatus()
  }
)

watch(
  () => route.params.id,
  () => {
    initPage()
  }
)

onMounted(() => {
  initPage()
})

onActivated(() => {
  if (userStore.userinfo?.is_accompany == 1) {
    fetchMyClubStatus()
  }
})
</script>

<style scoped lang="scss">
.club-header-desc {
  overflow-wrap: anywhere;
  word-break: break-word;
}
</style>
