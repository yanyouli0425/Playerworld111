<template>
  <div class="h-full w-full rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6 overflow-hidden">
    <div class="flex h-full min-h-0 w-full flex-col gap-4 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div class="min-h-0 flex-1 flex gap-4 overflow-hidden">
        <div
          class="flex min-h-0 w-[420px] shrink-0 flex-col overflow-hidden rounded-[16px] border border-[#D8D8D8] bg-white">
          <div class="min-h-0 flex-1 overflow-y-auto p-5" :class="{ 'pointer-events-none opacity-60': isOrderCreated }">
            <div class="mb-4 flex gap-3 rounded-[12px] bg-[#F4F9FF] p-3">
              <img v-if="zoneInfo.image" class="size-20 shrink-0 rounded-[10px] object-cover"
                :src="normalizeImg(zoneInfo.image)" alt="" />
              <div class="min-w-0 flex-1">
                <div class="line-clamp-2 text-[15px] font-semibold text-[#333]">{{ zoneInfo.title }}</div>
                <div class="mt-2 text-[#FF4D4F]">
                  <span class="text-[20px] font-bold">{{ zoneInfo.price }}</span>
                  <span class="text-[13px] text-[#969799]"> 钻石 / {{ priceUnitLabel }}</span>
                </div>
              </div>
            </div>

            <div class="mb-4 rounded-[10px] bg-[#EFF6FF] px-3 py-2.5 text-[13px] leading-relaxed text-[#59A3FF]">
              {{ accompanyCountTip }}
            </div>

            <div class="flex flex-col gap-5">
              <div>
                <div class="mb-2 text-[14px] text-[#969799]">性别要求</div>
                <div class="flex gap-2">
                  <div v-for="g in genderOptions" :key="g.value"
                    :class="pillClass(ruleForm.gender_requirement === g.value)"
                    @click="!isOrderCreated && (ruleForm.gender_requirement = g.value)">
                    {{ g.name }}
                  </div>
                </div>
              </div>
              <div>
                <div class="mb-2 text-[14px] text-[#969799]">服务时长</div>
                <custom-positive-integer-stepper v-model="ruleForm.duration" :disabled="isOrderCreated" />
              </div>
              <div>
                <div class="mb-2 text-[14px] text-[#969799]">其他要求</div>
                <el-input v-model="ruleForm.remark" type="textarea" :rows="4" maxlength="200" show-word-limit
                  placeholder="如果有其他要求请输入" :disabled="isOrderCreated" />
              </div>
            </div>
          </div>

          <div class="shrink-0 border-t border-[#F0F0F0] p-4 flex flex-col gap-3">
            <div v-if="!isOrderCreated"
              class="w-full h-11 rounded-[12px] bg-[#59A3FF] text-white text-[14px] flex items-center justify-center cursor-pointer select-none hover:opacity-90"
              :class="{ 'opacity-50 cursor-not-allowed pointer-events-none': isSubmitting }" role="button" tabindex="0"
              @click="!isSubmitting && handleSubmit()">
              <el-icon v-if="isSubmitting" class="is-loading mr-1.5">
                <Loading />
              </el-icon>
              立即下单
            </div>
            <template v-else-if="isOrderExpired">
              <div
                class="w-full h-11 rounded-[12px] bg-[#59A3FF] text-white text-[14px] flex items-center justify-center cursor-pointer select-none hover:opacity-90"
                role="button" tabindex="0" @click="onReorder">
                派单完成
              </div>
            </template>
            <template v-else>
              <div v-if="list.length"
                class="w-full h-11 rounded-[12px] text-[14px] flex items-center justify-center cursor-pointer select-none"
                :class="!canConfirmOrder
                  ? 'bg-[#59A3FF]/50 text-white cursor-not-allowed pointer-events-none'
                  : 'bg-[#59A3FF] text-white hover:opacity-90'" role="button" tabindex="0"
                @click="canConfirmOrder && goConfirmOrder(ruleForm)">
                {{ confirmOrderBtnText }}
              </div>
              <div
                class="w-full h-11 rounded-[12px] bg-white border border-[#59A3FF] text-[#59A3FF] text-[14px] flex items-center justify-center cursor-pointer select-none hover:bg-[#EFF6FF]"
                :class="{ 'opacity-50 cursor-not-allowed pointer-events-none': isClosing }" role="button" tabindex="0"
                @click="!isClosing && (showCloseModal = true)">
                <el-icon v-if="isClosing" class="is-loading mr-1.5">
                  <Loading />
                </el-icon>
                关闭扣单
              </div>
            </template>
          </div>
        </div>

        <div ref="listPanelRef"
          class="min-h-0 flex-1 overflow-y-auto rounded-[16px] border border-[#D8D8D8] bg-white p-5">
          <template v-if="isOrderCreated || list.length">
            <div v-if="isOrderCreated && !isOrderExpired && expireCountdownText"
              class="mb-4 rounded-[10px] bg-[#FFF7E6] px-4 py-2 text-[13px] text-[#E6A23C]">
              派单剩余时间约 {{ expireCountdownText }}，请尽快选择陪玩下单
            </div>
            <div v-if="isOrderCreated && !list.length" class="flex flex-col items-center justify-center py-16">
              <img :src="paidanImg" class="w-[180px]" alt="" />
              <p class="mt-4 max-w-[360px] text-center text-[14px] leading-7 text-[#969799]">
                正在努力派单中，请在该页面稍等片刻
                <br />
                平均 {{ autoCloseTime }} 分钟内可派单完毕~
              </p>
            </div>
            <div v-if="list.length">
              <div class="mb-4 flex items-center justify-between">
                <span class="text-[14px] text-[#666]">至少选择 {{ minAccompanyCount }} 位陪玩，可多选</span>
                <span class="text-[14px]" :class="canConfirmOrder ? 'text-[#59A3FF]' : 'text-[#E6A23C]'">
                  已选 {{ selectedCount }} 人
                </span>
              </div>
              <div v-for="item in list" :key="item._listKey"
                class="mb-4 flex cursor-pointer gap-4 rounded-[16px] border p-4 transition"
                :class="isSelected(item) ? 'border-[#59A3FF] bg-[#F8FBFF]' : 'border-[#ECF4FF] bg-white'"
                @click="toggleSelect(item)">
                <div class="relative size-[154px] shrink-0 overflow-hidden rounded-[15px] bg-[#EFF6FF]"
                  @click.stop="onDetail(item)">
                  <img class="h-full w-full object-cover" :src="normalizeImg(String(item.avatar))" alt="" />
                  <div v-if="item.game_card_type_name || item.game_card_level_name"
                    class="absolute left-0 top-0 rounded-br-[10px] bg-[#59A3FF] px-2 py-0.5 text-[11px] text-white">
                    {{ item.game_card_type_name }} {{ item.game_card_level_name }}
                  </div>
                  <div v-if="item.game_card_voice_intro" class="absolute bottom-1 left-2 right-2" @click.stop>
                    <custom-audio-bar :id="String(item._listKey)" :voice="String(item.game_card_voice_intro)"
                      :duration="Number(item.game_card_voice_intro_duration) || 0" height="28px" radius="30px"
                      :size="20" />
                  </div>
                </div>
                <div class="min-w-0 flex-1 flex flex-col justify-between gap-2">
                  <div class="flex items-center gap-2">
                    <span class="truncate text-[16px] font-semibold text-[#333]">{{ item.nickname }}</span>
                    <img class="size-4 shrink-0" :src="genderIcon(Number(item.gender))" alt="" />
                    <span class="text-[13px] text-[#969799] shrink-0">{{ item.age }}岁</span>
                  </div>
                  <div v-if="item.game_name" class="mt-1 flex min-w-0 items-center gap-1 text-[12px] text-[#59A3FF]">
                    <img v-if="gameIconSrc(item)" :src="gameIconSrc(item)" class="size-4 shrink-0 rounded object-cover"
                      alt="" />
                    <span class="truncate">{{ item.game_name }}</span>
                  </div>
                  <div
                    class="mt-2 inline-flex h-6 max-w-full items-center overflow-hidden rounded-full border border-[#59A3FF] text-[12px] min-w-0">
                    <span class="shrink-0 bg-[#59A3FF] px-2 h-full flex-center text-white">{{ item.rating }}分</span>
                    <span class="truncate px-2 text-[#59A3FF] min-w-0">{{ item.game_card_rank_tag }}</span>
                  </div>
                  <p class="mt-2 truncate text-[12px] text-[#666]">{{ item.game_card_intro || '暂无简介' }}</p>
                </div>
                <div class="flex justify-end">
                  <span class="text-[12px] text-[#59A3FF]" @click.stop="onDetail(item)">查看详情</span>
                </div>
              </div>
            </div>
          </template>
          <div v-else class="flex h-full items-center justify-center text-[14px] text-[#969799]">
            填写左侧要求后点击「立即下单」开始派单
          </div>
        </div>
      </div>
    </div>

    <el-dialog v-model="showCloseModal" title="提示" width="400px">
      <p class="text-[14px] text-[#666]">确定要关闭扣单吗？</p>
      <template #footer>
        <el-button @click="showCloseModal = false">取消</el-button>
        <el-button type="primary" :loading="isCloseModalLoading" @click="handleCloseConfirm">确定</el-button>
      </template>
    </el-dialog>

    <el-dialog v-model="showReorderModal" title="提示" width="400px">
      <p class="text-[14px] text-[#666]">是否要重新下单？</p>
      <template #footer>
        <el-button @click="showReorderModal = false">取消</el-button>
        <el-button type="primary" @click="handleReorderConfirm">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'HomePlayerWithholdOrder' })

import { computed, onActivated, onMounted, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { Loading } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import CustomBreadcrumb from '@/components/common/CustomBreadcrumb.vue'
import { parseMinAccompanyCount, useZoneWithholdOrder } from '@/composables/useZoneWithholdOrder'
import { checkLogin } from '@/utils/common'
import { imageBase, normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { loadZoneWithholdForm, type ZoneInfoSnapshot } from '@/utils/zoneWithholdSession'
import { resolveGameIconSrc } from '@/utils/gameDisplay'
import avatarCover from '@/assets/common/avatar.png'
import genderImg from '@/assets/common/gender.png'
import nanImg from '@/assets/common/nan.png'
import nvImg from '@/assets/common/nv.png'

const route = useRoute()
const paidanImg = `${imageBase.replace(/\/$/, '')}/app-static/home/paidan.png`
const normalizeImg = (u?: string) => _normalizeImg(u || '', avatarCover)

const zoneInfo = ref<ZoneInfoSnapshot>({
  zone_id: '',
  title: '',
  price: '',
  price_unit: 'hour',
  image: '',
  description: '',
  gender_requirement: 'none',
  merchant_id: '',
  required_accompany_count: 1
})

const {
  listPanelRef,
  isOrderCreated,
  isOrderExpired,
  autoCloseTime,
  expireCountdownText,
  isSubmitting,
  isClosing,
  showCloseModal,
  isCloseModalLoading,
  showReorderModal,
  list,
  selectedCount,
  canConfirmOrder,
  confirmOrderBtnText,
  accompanyCountTip,
  minAccompanyCount,
  restoreDispatchSession,
  submitWithhold,
  handleCloseConfirm,
  onReorder,
  handleReorderConfirm,
  isSelected,
  toggleSelect,
  onDetail,
  goConfirmOrder,
  resumeDispatchSession
} = useZoneWithholdOrder(zoneInfo)

const ruleForm = reactive({
  gender_requirement: 'none',
  duration: 1,
  remark: ''
})

const genderOptions = [
  { name: '不限', value: 'none' },
  { name: '男', value: 'male' },
  { name: '女', value: 'female' }
]

const priceUnitLabel = computed(() => (zoneInfo.value.price_unit === 'hour' ? '小时' : '局'))

const breadcrumbItems = computed(() => [
  { label: '玩法列表', path: '/home/player' },
  {
    label: zoneInfo.value.title ? `玩法详情（${zoneInfo.value.title}）` : '玩法详情',
    path: `/home/player/${zoneInfo.value.zone_id}`
  },
  { label: '玩法下单', path: '' }
])

const pillClass = (active: boolean) =>
  [
    'h-8 px-4 rounded-[10px] text-[14px] border flex items-center justify-center cursor-pointer select-none transition',
    active ? 'bg-[#59A3FF] border-[#59A3FF] text-white' : 'bg-white border-[#D8D8D8] text-[#969799] hover:bg-[#EFF6FF]'
  ].join(' ')

const genderIcon = (gender: number) => {
  if (gender === 1) return nanImg
  if (gender === 2) return nvImg
  return genderImg
}

function gameIconSrc(item: Record<string, unknown>) {
  return resolveGameIconSrc(item)
}

function syncZoneFromRoute() {
  const q = route.query
  zoneInfo.value = {
    zone_id: String(q.zone_id || route.params.id || ''),
    title: String(q.title || ''),
    price: String(q.price || ''),
    price_unit: String(q.price_unit || 'hour'),
    image: String(q.image || ''),
    description: String(q.description || ''),
    gender_requirement: String(q.gender_requirement || 'none'),
    merchant_id: String(q.merchant_id || ''),
    required_accompany_count: parseMinAccompanyCount(q.required_accompany_count ?? q.accompany_count)
  }
  const g = zoneInfo.value.gender_requirement
  if (['none', 'male', 'female'].includes(g)) {
    ruleForm.gender_requirement = g
  }
}

function handleSubmit() {
  if (!checkLogin()) return
  if (!ruleForm.duration || ruleForm.duration < 1) {
    ElMessage.warning('请填写服务时长')
    return
  }
  void submitWithhold({
    gender_requirement: ruleForm.gender_requirement,
    duration: ruleForm.duration,
    remark: ruleForm.remark.trim()
  })
}

onMounted(() => {
  if (!checkLogin()) return
  syncZoneFromRoute()
  if (!zoneInfo.value.zone_id) {
    ElMessage.warning('玩法信息异常')
    return
  }
  const saved = loadZoneWithholdForm()
  if (saved?.zoneInfo?.zone_id === zoneInfo.value.zone_id) {
    ruleForm.duration = saved.duration || 1
    ruleForm.remark = saved.remark || ''
    if (saved.gender_requirement) ruleForm.gender_requirement = saved.gender_requirement
  }
  void restoreDispatchSession()
})

onActivated(() => {
  if (isOrderCreated.value && !isOrderExpired.value) {
    resumeDispatchSession()
    return
  }
  void restoreDispatchSession()
})

watch(() => route.query, syncZoneFromRoute)
</script>
